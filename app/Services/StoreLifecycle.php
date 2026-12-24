<?php

namespace App\Services;

use App\Models\MarketingSetting;
use App\Models\Plan;
use App\Models\Store;
use Illuminate\Support\Str;

/**
 * Store website life: free trial -> (build + preview) -> choose plan + pay -> admin marks paid -> FSDA check -> live.
 * Trial or plan over = site closed to the public, data kept for good, paying brings it back. Every step returns null on success or an error string.
 */
class StoreLifecycle
{
    private const RESERVED = ['www', 'admin', 'api', 'mail', 'app', 'store', 'demo', 'ambons', 'support', 'blog', 'login', 'signup', 'testlive', 'ambonsmedical', 'medicalstore', 'basic', 'starter', 'gold', 'platinum', 'staging', 'dev', 'test', 'cdn', 'static', 'assets', 'ftp', 'webmail', 'cpanel', 'ns1', 'ns2'];

    public static function trialPlan(): ?Plan
    {
        return Plan::where('is_trial', true)->where('is_active', true)->where('product', 'medical-store')->orderBy('sort_order')->first();
    }

    /** A web address from the store name (store.ambons.com), unique and never a reserved word. Opens a sample site at once. */
    public static function assignSubdomain(Store $s): void
    {
        if ($s->subdomain) return;
        $base = trim(substr(trim(preg_replace('/[^a-z0-9]+/', '-', strtolower(Str::ascii($s->store_name))), '-'), 0, 24), '-');
        if (strlen($base) < 3) $base = 'store-' . $s->id;
        $name = $base;
        for ($i = 2; in_array($name, self::RESERVED, true) || Store::where('subdomain', $name)->where('id', '!=', $s->id)->exists(); $i++) $name = $base . '-' . $i;
        $s->update(['subdomain' => $name]);
    }

    public static function startTrial(Store $s, string $licence, string $subdomain): ?string
    {
        $licence = strtoupper(preg_replace('/\s+/', '', trim($licence)));
        $subdomain = strtolower(trim($subdomain));
        if ($s->trial_started_at) return 'A free trial was already used for this store.';
        if (!preg_match('/^[A-Z0-9\/\-.]{5,40}$/', $licence)) return 'Enter a valid drug licence number.';
        if (!preg_match('/^[a-z0-9](?:[a-z0-9-]{1,28})[a-z0-9]$/', $subdomain) || in_array($subdomain, self::RESERVED, true)) return 'Choose a web address of 3 to 30 letters, numbers or hyphens.';
        if (Store::where('drug_licence_no', $licence)->where('id', '!=', $s->id)->exists()) return 'A free trial was already used with this drug licence number.';
        if (Store::where('subdomain', $subdomain)->where('id', '!=', $s->id)->exists()) return 'This web address is taken. Try another.';
        $plan = self::trialPlan();
        if (!$plan) return 'The free trial is not available right now.';

        $s->update(['drug_licence_no' => $licence, 'subdomain' => $subdomain, 'plan_id' => $plan->id, 'site_status' => 'trial',
            'trial_started_at' => now(), 'trial_ends_at' => $plan->trialEnd(now()), 'trial_reminders' => 0]);

        return null;
    }

    public static function choosePlan(Store $s, Plan $p): ?string
    {
        self::expire($s);
        if ($p->is_trial || $p->contact_only || $p->price <= 0 || !$p->is_active || $p->product !== 'medical-store') return 'This plan is not available.';
        if (in_array($s->site_status, ['live', 'fsda_review'], true)) return 'Your site is already being activated.';
        $s->update(['selected_plan_id' => $p->id, 'site_status' => 'payment_pending', 'payment_ref' => $s->payment_ref ?: 'AMB' . strtoupper(Str::random(7))]);

        return null;
    }

    public static function markPaid(Store $s): ?string
    {
        if ($s->site_status !== 'payment_pending') return 'This store is not waiting for payment.';
        $s->update(['site_status' => 'fsda_review', 'paid_at' => now()]);
        self::mail($s, 'Payment received', ['We have received your payment. Our team is now checking your drug licence with FSDA.', 'We will email you as soon as your website is live.']);

        return null;
    }

    public static function approve(Store $s): ?string
    {
        if ($s->site_status !== 'fsda_review') return 'This store is not in FSDA review.';
        $ends = $s->selectedPlan?->billing === 'monthly' ? now()->addMonth() : now()->addYear();
        $s->update(['site_status' => 'live', 'plan_id' => $s->selected_plan_id, 'plan_ends_at' => $ends, 'paused_at' => null, 'trial_ends_at' => null, 'fsda_note' => null]);
        $s->refresh();
        if ($s->can('qr_tracking') && !\App\Models\StoreQr::where('store_id', $s->id)->exists()) \App\Models\StoreQr::make($s);   // the QR stand
        self::mail($s, 'Your website is live', ['Your drug licence is verified and your store website is now live.']);

        return null;
    }

    public static function reject(Store $s, string $note): ?string
    {
        if ($s->site_status !== 'fsda_review') return 'This store is not in FSDA review.';
        $s->update(['site_status' => 'fsda_rejected', 'fsda_note' => $note ?: null]);
        self::mail($s, 'We could not verify your licence', array_filter(['We could not verify your drug licence with FSDA, so your website is not live yet.', $note ? "Note:\n" . $note : null, 'Please contact support to sort this out.']));

        return null;
    }

    /** Closes the site if its trial or paid period is over and saves a zip copy. Nothing is deleted. A payment already under way stays in its step. */
    public static function expire(Store $s): bool
    {
        if ($s->paused_at || !$s->isDue()) return false;
        $what = $s->site_status === 'live' ? 'plan' : 'free trial';
        $s->update(['site_status' => in_array($s->site_status, ['trial', 'live'], true) ? 'paused' : $s->site_status, 'paused_at' => now()]);
        try { SiteArchive::make($s); } catch (\Throwable $e) { report($e); }   // a failed copy must not keep a finished site open
        self::mail($s, "Your $what has ended", ["Your $what has ended and your website is closed to the public.", 'Your data is safe with us. Choose a plan and pay to open your website again.']);

        return true;
    }

    /** Nightly: trial reminders and closing finished trials and plans. @return array{reminded:int,paused:int} */
    public static function maintenance(): array
    {
        $r = ['reminded' => 0, 'paused' => 0];
        foreach (Store::whereIn('site_status', ['trial', 'payment_pending', 'fsda_rejected', 'live'])->whereNull('paused_at')->get() as $s) {
            if (self::expire($s)) {
                $r['paused']++;
            } elseif ($s->site_status === 'trial' && $s->trial_ends_at) {
                $left = now()->diffInHours($s->trial_ends_at, false);
                $long = $s->trial_started_at && $s->trial_started_at->diffInHours($s->trial_ends_at) > 169;   // a 1-week trial gets no "1 week left" mail on day one
                foreach ([[2, 24, 'Your free trial ends tomorrow'], [1, 168, 'Your free trial ends in 1 week']] as [$bit, $hours, $title]) {
                    if ($left <= $hours && !($s->trial_reminders & $bit) && ($bit === 2 || $long)) {
                        self::mail($s, $title, ['Your free trial is ending soon.', 'Choose a plan from your dashboard to keep your website open after the trial.']);
                        $s->update(['trial_reminders' => $s->trial_reminders | $bit | ($bit === 2 ? 1 : 0)]);
                        $r['reminded']++;
                        break;
                    }
                }
            }
        }

        return $r;
    }

    private static function mail(Store $s, string $heading, array $lines): void
    {
        if (!$s->email) return;
        PartnerMail::sendRendered($s->email, MailTemplate::render('notice', ['name' => $s->owner_name, 'subject' => $heading . ' | Ambons Systems', 'heading' => $heading, 'lines' => $lines,
            'cta' => 'Open dashboard', 'cta_url' => route('store.dashboard')]));
    }

    /** UI always speaks in weeks. */
    public static function weeksLeft(Store $s): ?string
    {
        if (!$s->trial_ends_at) return null;
        $days = now()->diffInDays($s->trial_ends_at, false);
        if ($s->trial_ends_at->isPast()) return 'ended';
        $w = (int) ceil(max($days, 0.01) / 7);

        return $w <= 1 ? 'less than 1 week left' : "{$w} weeks left";
    }

    public static function payInfo(): array
    {
        return ['upi' => MarketingSetting::getVal('pay_upi_id', ''), 'note' => MarketingSetting::getVal('pay_note', ''), 'qr' => MarketingSetting::getVal('pay_qr', '')];
    }
}
