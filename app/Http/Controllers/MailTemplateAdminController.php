<?php

namespace App\Http\Controllers;

use App\Models\MarketingSetting;
use App\Services\MailTemplate;
use App\Services\PartnerMail;
use App\Services\PartnerOtp;
use Illuminate\Support\Str;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Admin > Ambons Website > OTP & Test setup: the shared email template (settings, logo, reset, live preview). */
class MailTemplateAdminController extends Controller
{
    private function unauth(Request $r): ?JsonResponse
    {
        return $r->session()->get('ambons_admin_logged_in', false) ? null : response()->json(['message' => 'Unauthenticated'], 401);
    }

    private function payload(): array
    {
        return ['template' => MailTemplate::settings(), 'defaults' => MailTemplate::defaults(), 'default_html' => collect(array_keys(MailTemplate::SLOTS))->mapWithKeys(fn ($k) => [MailTemplate::SLOTS[$k] => MailTemplate::defaultHtml($k)])->all(), 'logo_url' => MailTemplate::logo(MailTemplate::settings())[0] ?? null];
    }

    public function show(Request $request): JsonResponse
    {
        return $this->unauth($request) ?? response()->json($this->payload());
    }

    public function save(Request $request): JsonResponse
    {
        if ($r = $this->unauth($request)) return $r;
        $d = $request->validate([
            'subject' => ['required', 'string', 'max:200'], 'heading' => ['required', 'string', 'max:200'], 'body' => ['required', 'string', 'max:600'],
            'brand_name' => ['required', 'string', 'max:80'], 'footer_copyright' => ['required', 'string', 'max:200'], 'address' => ['required', 'string', 'max:250'],
            'website_url' => ['required', 'url', 'max:200'], 'support_email' => ['required', 'email', 'max:120'],
            'privacy_url' => ['required', 'url', 'max:250'], 'terms_url' => ['required', 'url', 'max:250'],
            'user_subject' => ['nullable', 'string', 'max:200'], 'user_heading' => ['nullable', 'string', 'max:200'], 'user_body' => ['nullable', 'string', 'max:600'], 'user_steps' => ['nullable', 'string', 'max:600'],
            'otp_mode' => ['nullable', 'in:fields,html'], 'user_mode' => ['nullable', 'in:fields,html'], 'partner_mode' => ['nullable', 'in:fields,html'],
            'otp_html' => ['nullable', 'string', 'max:60000'], 'user_html' => ['nullable', 'string', 'max:60000'], 'partner_html' => ['nullable', 'string', 'max:60000'],
            'partner_subject' => ['nullable', 'string', 'max:200'], 'partner_heading' => ['nullable', 'string', 'max:200'], 'partner_body' => ['nullable', 'string', 'max:600'], 'partner_steps' => ['nullable', 'string', 'max:600'],
        ]);
        $clean = MailTemplate::clean($d);
        foreach (['otp' => 'Verification code', 'user' => 'Welcome (User)', 'partner' => 'Welcome (Partner)'] as $slot => $label) {
            if (($clean[$slot . '_mode'] ?? '') !== 'html') continue;
            $html = $clean[$slot . '_html'] ?? '';
            if (trim(strip_tags($html)) === '') return response()->json(['message' => "$label: the HTML code cannot be empty.", 'errors' => [$slot . '_html' => ["$label: the HTML code cannot be empty."]]], 422);
            if ($slot === 'otp' && !str_contains($html, '{{code}}')) return response()->json(['message' => 'Verification code: the HTML must contain {{code}}.', 'errors' => ['otp_html' => ['Verification code: the HTML must contain {{code}}.']]], 422);
        }
        MarketingSetting::setVal(MailTemplate::KEY, json_encode(MailTemplate::clean($d + ['logo' => MailTemplate::settings()['logo']])), true, 'partner_otp');

        return response()->json(['message' => 'Email template saved.'] + $this->payload());
    }

    public function reset(Request $request): JsonResponse
    {
        if ($r = $this->unauth($request)) return $r;
        MarketingSetting::where('key', MailTemplate::KEY)->delete();

        return response()->json(['message' => 'Email template reset to default.'] + $this->payload());
    }

    /** PNG/JPG only: SVG is not shown by Gmail and Outlook. */
    public function logo(Request $request): JsonResponse
    {
        if ($r = $this->unauth($request)) return $r;
        if ($request->boolean('remove')) {
            MarketingSetting::setVal(MailTemplate::KEY, json_encode(MailTemplate::clean(['logo' => ''] + MailTemplate::saved())), true, 'partner_otp');

            return response()->json(['message' => 'Logo removed. The header shows the brand name.'] + $this->payload());
        }
        $request->validate(['logo' => ['required', 'file', 'mimes:png,jpg,jpeg', 'max:1024', 'dimensions:min_width=40,min_height=40']], ['logo.mimes' => 'Use a PNG or JPG logo (email apps do not show SVG).']);
        $dir = public_path('uploads/mail');
        @mkdir($dir, 0755, true);
        $name = 'logo-' . time() . '.' . $request->file('logo')->extension();
        $request->file('logo')->move($dir, $name);
        MarketingSetting::setVal(MailTemplate::KEY, json_encode(MailTemplate::clean(['logo' => '/uploads/mail/' . $name] + MailTemplate::saved())), true, 'partner_otp');

        return response()->json(['message' => 'Logo updated.'] + $this->payload());
    }

    /** Sample data for the editor preview and the test send, per template kind. */
    private function sample(string $kind): array
    {
        return match ($kind) {
            'welcome_user' => ['name' => 'Priya', 'business' => 'Sharma Medicals', 'product' => 'Medical store website', 'status' => 'Pending review',
                'details' => ['Business name' => 'Sharma Medicals', 'Product' => 'Medical store website', 'Account status' => 'Pending review']],
            'welcome_partner' => ['name' => 'Priya', 'status' => 'Under review', 'details' => ['Name' => 'Priya', 'Area' => 'Bengaluru Urban, Karnataka', 'Application status' => 'Under review']],
            default => ['code' => '482913', 'name' => 'Priya', 'minutes' => max(1, min(60, (int) request()->input('minutes', PartnerOtp::settings()['expiry_min'])))],
        };
    }

    private function kind(Request $request): string
    {
        return in_array($request->input('kind'), ['welcome_user', 'welcome_partner'], true) ? $request->input('kind') : 'otp';
    }

    /** Renders the email with the unsaved form values; the editor shows it in an iframe. */
    public function preview(Request $request): JsonResponse
    {
        if ($r = $this->unauth($request)) return $r;
        MailTemplate::$previewBase = $request->getSchemeAndHttpHost();
        $kind = $this->kind($request);
        $r = MailTemplate::render($kind, $this->sample($kind), (array) $request->input('template', []));

        return response()->json(['html' => $r['html'], 'subject' => $r['subject']]);
    }

    /** Sends the template being edited (with unsaved values) to the saved test recipient. */
    public function test(Request $request): JsonResponse
    {
        if ($r = $this->unauth($request)) return $r;
        $to = MarketingSetting::getVal('otp_test_recipient') ?: 'info@ambons.com';
        $kind = $this->kind($request);
        PartnerMail::$lastError = null;
        $ok = PartnerMail::sendRendered($to, MailTemplate::render($kind, $this->sample($kind), (array) $request->input('template', [])));
        if (!$ok) return response()->json(['message' => 'Could not send: ' . Str::limit(PartnerMail::$lastError ?: 'unknown error', 300)], 422);

        return response()->json(['message' => 'Test email sent to ' . $to . (config('mail.default') === 'log' && !MarketingSetting::getVal('otp_smtp_host') ? ' (no SMTP host saved, so it was only written to the mail log)' : '.')]);
    }
}
