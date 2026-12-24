<?php

namespace App\Http\Controllers;

use App\Models\Partner;
use App\Models\PartnerLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Admin review of partner applications. Uses the existing admin session flag. */
class PartnerAdminController extends Controller
{
    private function guard(Request $request): ?RedirectResponse
    {
        return $request->session()->get('ambons_admin_logged_in', false)
            ? null
            : redirect('/admin');
    }

    private function unauth(Request $request): ?JsonResponse
    {
        return $request->session()->get('ambons_admin_logged_in', false)
            ? null
            : response()->json(['message' => 'Unauthenticated'], 401);
    }

    private function row(Partner $p): array
    {
        return $p->only(['id', 'name', 'mobile', 'email', 'seen_at', 'created_at', 'state', 'district', 'km_range', 'status', 'admin_note'])
            + [
                'id_type' => $p->dl_file_path ? 'Aadhaar + DL' : 'Aadhaar',
                'public_token' => $p->public_token,
                'selfie' => $this->doc($p->selfie_file_path),
                'location' => $this->loc($p->latitude, $p->longitude, $p->loc_accuracy, $p->loc_at),
                'selfie_location' => $this->loc($p->selfie_lat, $p->selfie_lng, $p->selfie_accuracy, $p->selfie_at),
                'docs' => [
                    'aadhaar' => $this->doc($p->id_file_path),
                    'aadhaar_back' => $this->doc($p->aadhaar_back_path),
                    'dl' => $this->doc($p->dl_file_path),
                    'dl_back' => $this->doc($p->dl_back_path),
                ],
                'is_locked' => (bool) $p->is_locked,
                'lock_note' => $p->lock_note,
                'locked_at' => $p->locked_at?->format('d M Y, h:i A'),
                'logs' => PartnerLog::where('partner_id', $p->id)->latest('id')->limit(30)->get()
                    ->map(fn ($l) => ['action' => $l->action, 'note' => $l->note, 'admin' => $l->admin_name, 'at' => $l->created_at->format('d M Y, h:i A')])->all(),
                'applied' => $p->created_at->format('d M Y, h:i A'),
                'reviewed' => $p->reviewed_at?->format('d M Y, h:i A'),
                'terms' => ($t = \App\Services\PartnerTerms::last($p)) ? ['version' => $t->version, 'auto' => ($t->source ?? 'signup') === 'backfill', 'at' => \Illuminate\Support\Carbon::parse($t->accepted_at)->format('d M Y, h:i A'), 'ip' => $t->ip, 'ua' => $t->user_agent] : null,
            ];
    }

    private function loc($lat, $lng, $acc, $at): ?array
    {
        return $lat === null ? null : [
            'lat' => (float) $lat, 'lng' => (float) $lng, 'accuracy' => round((float) $acc),
            'at' => $at?->format('d M Y, h:i A'),
            'map' => 'https://www.google.com/maps?q=' . (float) $lat . ',' . (float) $lng,
        ];
    }

    private function doc(?string $path): ?array
    {
        return $path ? ['is_pdf' => strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'pdf'] : null;
    }

    /** JSON list for the admin SPA "Partners" tab. */
    public function list(Request $request): JsonResponse
    {
        if ($r = $this->unauth($request)) return $r;

        $f = $request->query('status');
        $new = fn ($q) => $q->where('status', 'pending')->whereNull('seen_at');
        $counts = Partner::selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status')->all();
        $counts['all'] = array_sum($counts);
        $counts['new'] = $new(Partner::query())->count();
        $counts['pending'] = max(0, ($counts['pending'] ?? 0) - $counts['new']);   // pending = already opened by admin

        return response()->json([
            'prefs' => $this->prefs($request),
            'reasons' => \App\Models\PartnerRejectionReason::where('is_active', true)->orderBy('position')->orderBy('id')->pluck('text'),
            'counts' => $counts,
            'partners' => Partner::query()
                ->when($f === 'new', $new)
                ->when($f === 'pending', fn ($q) => $q->where('status', 'pending')->whereNotNull('seen_at'))
                ->when(in_array($f, ['approved', 'rejected'], true), fn ($q) => $q->where('status', $f))
                ->latest()->get()->map(fn ($p) => $this->row($p))->values(),
        ]);
    }

    private function prefsKey(Request $request): string
    {
        return 'pt_prefs_' . (int) $request->session()->get('ambons_admin_id', 0);
    }

    /** Active tab + sort remembered per admin user. */
    private function prefs(Request $request): array|object
    {
        $d = json_decode((string) \App\Models\MarketingSetting::getVal($this->prefsKey($request), ''), true);

        return is_array($d) ? $d : (object) [];
    }

    public function savePrefs(Request $request): JsonResponse
    {
        if ($r = $this->unauth($request)) return $r;
        $d = $request->validate([
            'filter' => ['required', 'in:new,pending,approved,rejected,all'],
            'sort' => ['required', 'in:applied,name,area,status'],
            'dir' => ['required', 'in:asc,desc'],
        ]);
        \App\Models\MarketingSetting::setVal($this->prefsKey($request), json_encode($d), true, 'partner_prefs');

        return response()->json(['prefs' => $d]);
    }

    /** Rejection reasons (Admin > Ambons Website > Policy & Pages). */
    public function reasons(Request $request): JsonResponse
    {
        if ($r = $this->unauth($request)) return $r;

        return response()->json(['reasons' => \App\Models\PartnerRejectionReason::orderBy('position')->orderBy('id')->get(['id', 'text', 'is_active'])]);
    }

    public function addReason(Request $request): JsonResponse
    {
        if ($r = $this->unauth($request)) return $r;
        $d = $request->validate(['text' => ['required', 'string', 'max:200', new \App\Rules\Plain('text')]]);
        $m = \App\Models\PartnerRejectionReason::create(['text' => trim($d['text']), 'position' => (int) \App\Models\PartnerRejectionReason::max('position') + 1]);

        return response()->json(['reason' => $m->only(['id', 'text', 'is_active'])], 201);
    }

    public function updateReason(Request $request, \App\Models\PartnerRejectionReason $reason): JsonResponse
    {
        if ($r = $this->unauth($request)) return $r;
        $d = $request->validate(['text' => ['sometimes', 'required', 'string', 'max:200', new \App\Rules\Plain('text')], 'is_active' => ['sometimes', 'boolean']]);
        $reason->update($d);

        return response()->json(['reason' => $reason->only(['id', 'text', 'is_active'])]);
    }

    public function deleteReason(Request $request, \App\Models\PartnerRejectionReason $reason): JsonResponse
    {
        if ($r = $this->unauth($request)) return $r;
        $reason->delete();

        return response()->json(['ok' => true]);
    }

    public function reorderReasons(Request $request): JsonResponse
    {
        if ($r = $this->unauth($request)) return $r;
        $d = $request->validate(['ids' => ['required', 'array'], 'ids.*' => ['integer']]);
        foreach ($d['ids'] as $i => $id) \App\Models\PartnerRejectionReason::whereKey($id)->update(['position' => $i + 1]);

        return response()->json(['ok' => true]);
    }

    /** Opening the details popup marks a new request as seen (moves it from New to Pending). */
    public function seen(Request $request, Partner $partner): JsonResponse
    {
        if ($r = $this->unauth($request)) return $r;
        if (!$partner->seen_at) $partner->forceFill(['seen_at' => now()])->save();

        return response()->json(['ok' => true]);
    }

    public function decide(Request $request, Partner $partner, string $decision): JsonResponse
    {
        if ($r = $this->unauth($request)) return $r;
        abort_unless(in_array($decision, ['approve', 'reject'], true), 404);

        $data = $request->validate(['admin_note' => ['nullable', 'string', 'max:1000', new \App\Rules\Plain('text')]]);

        $partner->update([
            'status' => $decision === 'approve' ? 'approved' : 'rejected',
            'admin_note' => trim((string) ($data['admin_note'] ?? '')) ?: null,
            'reviewed_at' => now(),
            'seen_at' => $partner->seen_at ?? now(),
        ]);
        PartnerLog::add($partner->id, $partner->name, $partner->status, $partner->admin_note);
        if ($partner->email) {
            $login = route('partner.login');
            $approve = $decision === 'approve';
            \App\Services\PartnerMail::sendRendered($partner->email, \App\Services\MailTemplate::render('notice', [
                'name' => $partner->name,
                'subject' => $approve ? 'Your Ambons partner application is approved' : 'Update on your Ambons partner application',
                'heading' => $approve ? 'Your application is approved' : 'Your application was not approved',
                'lines' => $approve ? ['Welcome aboard! Your partner application has been approved.', 'You can check your status any time with Partner login.']
                    : array_filter(['We could not approve your partner application this time.', $partner->admin_note ? "Reason:\n" . $partner->admin_note : null, 'You can check your status any time with Partner login.']),
                'cta' => 'Partner login', 'cta_url' => $login,
            ]));
        }

        return response()->json(['message' => 'Application ' . $partner->status . '.', 'partner' => $this->row($partner)]);
    }

    private const OTP_KEYS = ['otp_length', 'otp_expiry_min', 'otp_resend_seconds', 'otp_sender_email', 'otp_sender_name', 'otp_test_enabled', 'otp_test_code'];

    public function otpSettings(Request $request): JsonResponse
    {
        if ($r = $this->unauth($request)) return $r;

        return response()->json(['settings' => \App\Services\PartnerOtp::settings() + $this->smtpInfo()]);
    }

    /** SMTP fields shared with Marketing > Email. The password is never sent back, only whether one is saved. */
    private function smtpInfo(): array
    {
        $g = fn ($k) => \App\Models\MarketingSetting::getVal($k) ?? '';

        return ['noreply_email' => $g('noreply_sender_email'), 'marketing_email' => $g('smtp_from_email'), 'smtp_host' => $g('otp_smtp_host'), 'smtp_port' => $g('otp_smtp_port') ?: '465', 'smtp_username' => $g('otp_smtp_username'), 'smtp_password_set' => $g('otp_smtp_password') !== '', 'test_recipient' => $g('otp_test_recipient') ?: 'info@ambons.com'];
    }

    public function sendOtpTestEmail(Request $request): JsonResponse
    {
        if ($r = $this->unauth($request)) return $r;
        $to = \App\Models\MarketingSetting::getVal('otp_test_recipient') ?: 'info@ambons.com';
        \App\Services\PartnerMail::$lastError = null;
        $ok = \App\Services\PartnerMail::sendRendered($to, \App\Services\MailTemplate::render('otp', ['code' => '123456', 'name' => 'Test user', 'minutes' => \App\Services\PartnerOtp::settings()['expiry_min']]), 'verify');
        if (!$ok) return response()->json(['message' => 'Could not send: ' . (\Illuminate\Support\Str::limit(\App\Services\PartnerMail::$lastError ?: 'unknown error', 300))], 422);
        $driver = config('mail.default');

        return response()->json(['message' => 'Test email sent to ' . $to . ($driver === 'log' && !\App\Models\MarketingSetting::getVal('otp_smtp_host') ? ' (no SMTP host saved, so it was only written to the mail log)' : '.')]);
    }

    public function saveOtpSettings(Request $request): JsonResponse
    {
        if ($r = $this->unauth($request)) return $r;
        $d = $request->validate([
            'length' => ['required', 'in:6'],
            'expiry_min' => ['required', 'integer', 'min:1', 'max:60'],
            'resend_seconds' => ['required', 'integer', 'min:15', 'max:600'],
            'sender_email' => ['required', 'email', 'max:190'],
            'noreply_email' => ['nullable', 'email', 'max:190'],
            'marketing_email' => ['nullable', 'email', 'max:190'],
            'sender_name' => ['required', 'string', 'max:80', new \App\Rules\Plain('title')],
            'test_enabled' => ['required', 'boolean'],
            'test_code' => ['nullable', 'string', 'max:6'],
            'smtp_host' => ['nullable', 'string', 'max:190', 'regex:/^[A-Za-z0-9.-]+$/'],
            'smtp_port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'smtp_username' => ['nullable', 'string', 'max:190', new \App\Rules\Plain('text')],
            'smtp_password' => ['nullable', 'string', 'max:255'],
            'test_recipient' => ['nullable', 'email', 'max:190'],
        ]);
        if ($d['test_enabled'] && !preg_match('/^\d{' . $d['length'] . '}$/', (string) $d['test_code'])) {
            return response()->json(['message' => 'The test code must be exactly ' . $d['length'] . ' digits.', 'errors' => ['test_code' => ['The test code must be exactly ' . $d['length'] . ' digits.']]], 422);
        }
        foreach (['length' => 'otp_length', 'expiry_min' => 'otp_expiry_min', 'resend_seconds' => 'otp_resend_seconds', 'sender_email' => 'otp_sender_email', 'sender_name' => 'otp_sender_name', 'test_code' => 'otp_test_code'] as $k => $key) {
            \App\Models\MarketingSetting::setVal($key, (string) ($d[$k] ?? ''), true, 'partner_otp');
        }
        // empty = keep using the verify address; the marketing one is the same setting Marketing > Email shows
        if (array_key_exists('noreply_email', $d)) \App\Models\MarketingSetting::setVal('noreply_sender_email', (string) $d['noreply_email'], true, 'partner_otp');
        if (!empty($d['marketing_email'])) \App\Models\MarketingSetting::setVal('smtp_from_email', $d['marketing_email'], true, 'email');
        \App\Models\MarketingSetting::setVal('otp_test_enabled', $d['test_enabled'] ? '1' : '0', true, 'partner_otp');
        foreach (['smtp_host', 'smtp_port', 'smtp_username', 'test_recipient'] as $k) {
            if (array_key_exists($k, $d)) \App\Models\MarketingSetting::setVal('otp_' . $k, (string) $d[$k], true, 'partner_otp');
        }
        if (!empty($d['smtp_password'])) \App\Models\MarketingSetting::setVal('otp_smtp_password', \Illuminate\Support\Facades\Crypt::encryptString($d['smtp_password']), true, 'partner_otp');

        return response()->json(['message' => 'OTP settings saved.', 'settings' => \App\Services\PartnerOtp::settings() + $this->smtpInfo()]);
    }

    /** Lock (note required) or unlock a partner; the partner sees a warning on their status page. */
    public function lock(Request $request, Partner $partner): JsonResponse
    {
        if ($r = $this->unauth($request)) return $r;
        $lock = $request->boolean('lock');
        $data = $request->validate(['note' => [$lock ? 'required' : 'nullable', 'string', 'max:1000', new \App\Rules\Plain('text')]]);
        $note = trim((string) ($data['note'] ?? '')) ?: null;

        $partner->update($lock
            ? ['is_locked' => true, 'lock_note' => $note, 'locked_at' => now()]
            : ['is_locked' => false, 'lock_note' => null, 'locked_at' => null]);
        PartnerLog::add($partner->id, $partner->name, $lock ? 'locked' : 'unlocked', $note);

        return response()->json(['message' => $lock ? 'Partner locked.' : 'Partner unlocked.', 'partner' => $this->row($partner->fresh())]);
    }

    /** Edit details, status and replace documents (multipart form). */
    public function update(Request $request, Partner $partner): JsonResponse
    {
        if ($r = $this->unauth($request)) return $r;
        $img = ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'];
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', new \App\Rules\Plain('name')],
            'mobile' => ['required', 'regex:/^[6-9][0-9]{9}$/'],
            'email' => ['nullable', 'email', 'max:190'],
            'state' => ['required', 'string', 'max:80', new \App\Rules\Plain('title')],
            'district' => ['required', 'string', 'max:80', new \App\Rules\Plain('title')],
            'km_range' => ['required', 'integer', 'min:1', 'max:1000'],
            'status' => ['required', 'in:pending,approved,rejected'],
            'aadhaar_file' => $img, 'aadhaar_back' => $img, 'dl_file' => $img, 'dl_back' => $img,
            'selfie_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:5120'],
        ], ['mobile.regex' => 'Enter a valid 10-digit Indian mobile number.']);

        $cols = ['aadhaar_file' => 'id_file_path', 'aadhaar_back' => 'aadhaar_back_path', 'dl_file' => 'dl_file_path', 'dl_back' => 'dl_back_path', 'selfie_file' => 'selfie_file_path'];
        $fill = collect($data)->only(['name', 'mobile', 'email', 'state', 'district', 'km_range', 'status'])->all();
        $replaced = [];
        foreach ($cols as $field => $col) {
            if ($f = $request->file($field)) {
                if ($partner->{$col}) Storage::disk('local')->delete($partner->{$col});
                $fill[$col] = \App\Services\Media::putPrivate($f, 'partner-ids');
                $replaced[] = $field;
            }
        }
        if ($fill['status'] !== $partner->status) $fill['reviewed_at'] = $fill['status'] === 'pending' ? null : now();
        $partner->update($fill);
        PartnerLog::add($partner->id, $partner->name, 'edited', $replaced ? 'Replaced: ' . implode(', ', $replaced) : null);

        return response()->json(['message' => 'Partner updated.', 'partner' => $this->row($partner->fresh())]);
    }

    public function destroy(Request $request, Partner $partner): JsonResponse
    {
        if ($r = $this->unauth($request)) return $r;
        $this->remove($partner);

        return response()->json(['message' => 'Partner deleted.']);
    }

    private function remove(Partner $partner): void
    {
        Storage::disk('local')->delete(array_filter([$partner->id_file_path, $partner->aadhaar_back_path, $partner->dl_file_path, $partner->dl_back_path, $partner->selfie_file_path]));
        PartnerLog::add($partner->id, $partner->name, 'deleted', 'Application and private files removed');
        $partner->delete();
    }

    /** Applications that are clearly test or sample entries. Nothing else can be bulk deleted. */
    private function testRows(): \Illuminate\Support\Collection
    {
        return Partner::orderBy('id')->get()->filter(fn (Partner $p) => preg_match('/@(example\.(com|org|net)|[^@]+\.(test|example|invalid))$/i', (string) $p->email)
            || preg_match('/\b(test|demo|sample|dummy)\b/i', (string) $p->name))->values();
    }

    public function testApplications(Request $request): JsonResponse
    {
        if ($r = $this->unauth($request)) return $r;

        return response()->json(['rows' => $this->testRows()->map(fn (Partner $p) => ['id' => $p->id, 'name' => $p->name, 'email' => $p->email])]);
    }

    public function cleanTestApplications(Request $request): JsonResponse
    {
        if ($r = $this->unauth($request)) return $r;
        $ids = array_map('intval', $request->validate(['ids' => ['required', 'array', 'max:500'], 'ids.*' => ['integer']])['ids']);
        $rows = $this->testRows()->whereIn('id', $ids);
        $rows->each(fn (Partner $p) => $this->remove($p));

        return response()->json(['message' => 'Removed ' . $rows->count() . ' test application' . ($rows->count() === 1 ? '' : 's') . '.']);
    }

    public function idFile(Request $request, Partner $partner, string $doc = 'aadhaar'): StreamedResponse|RedirectResponse
    {
        if ($r = $this->guard($request)) return $r;

        $path = match ($doc) {
            'dl' => $partner->dl_file_path, 'dl_back' => $partner->dl_back_path, 'selfie' => $partner->selfie_file_path,
            'aadhaar_back' => $partner->aadhaar_back_path, default => $partner->id_file_path,
        };
        abort_unless($path && Storage::disk('local')->exists($path), 404);
        $disk = Storage::disk('local');

        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $mime = ['pdf' => 'application/pdf', 'png' => 'image/png', 'webp' => 'image/webp'][$ext] ?? 'image/jpeg';

        return $disk->response($path, 'partner-' . $partner->id . '-' . $doc . '.' . $ext, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="partner-' . $partner->id . '-' . $doc . '.' . $ext . '"',
            'Cache-Control' => 'private, no-store',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }
}
