<?php

namespace App\Services;

use App\Models\MarketingSetting;
use App\Models\SiteContent;

/** One editable email look for every Ambons mail (OTP, test, approve / reject). Stored in marketing_settings `mail_template`. */
class MailTemplate
{
    public const KEY = 'mail_template';

    /** Admin preview only: load the logo from the host the admin is on (APP_URL may differ locally). */
    public static ?string $previewBase = null;

    /** Used only to build the default HTML-code view: placeholders stay as {{tokens}}. */
    private static bool $tokens = false;

    public const SLOTS = ['otp' => 'otp', 'welcome_user' => 'user', 'welcome_partner' => 'partner'];

    public static function defaults(): array
    {
        return [
            'logo' => '',   // empty = built-in Ambons mark
            'brand_name' => 'Ambons Systems',
            'subject' => '{code} is your Ambons verification code',
            'heading' => 'Verify your email',
            'body' => 'Use the code below to verify your email address and continue with your Ambons application.',
            'footer_copyright' => '© {year} Ambons Systems. All rights reserved.',
            'address' => 'Ambons Systems, Bengaluru, Karnataka, India',
            'website_url' => 'https://ambons.com',
            'support_email' => 'info@ambons.com',
            'privacy_url' => 'https://ambons.com/privacy-policy',
            'terms_url' => 'https://ambons.com/terms',
            'otp_mode' => 'fields', 'user_mode' => 'fields', 'partner_mode' => 'fields',
            'otp_html' => '', 'user_html' => '', 'partner_html' => '',
            // welcome mails ({name} {business} {product} {status} can be used)
            'user_subject' => 'Welcome to Ambons Systems',
            'user_heading' => 'Welcome to Ambons Systems',
            'user_body' => 'Thank you for signing up, {name}. Your account for {business} has been created.',
            'user_steps' => "Our team reviews your account.\nYou can log in now and start a free trial of your website.\nWe will email you when anything changes.",
            'partner_subject' => 'We have received your partner application',
            'partner_heading' => 'Application received',
            'partner_body' => 'Thank you for applying to become an Ambons partner, {name}. Your application is now under review.',
            'partner_steps' => "Our team checks your ID and documents.\nYou will get an email once a decision is made.\nAfter approval you can log in and see your status.",
        ];
    }

    /** Only what the admin changed (so new defaults still reach untouched fields). */
    public static function saved(): array
    {
        $saved = json_decode((string) MarketingSetting::getVal(self::KEY, ''), true);

        return is_array($saved) ? array_filter($saved, fn ($v) => is_string($v) && trim($v) !== '') : [];
    }

    public static function settings(): array
    {
        return array_merge(self::defaults(), self::saved());
    }

    /** Keep only known keys, as trimmed strings. */
    public static function clean(array $in): array
    {
        $out = [];
        foreach (array_keys(self::defaults()) as $k) {
            if (!isset($in[$k]) || !is_string($in[$k])) continue;
            $out[$k] = str_ends_with($k, '_html') ? self::stripScripts(mb_substr($in[$k], 0, 60000))
                : (str_ends_with($k, '_mode') ? ($in[$k] === 'html' ? 'html' : 'fields') : trim(mb_substr($in[$k], 0, str_ends_with($k, 'body') || str_ends_with($k, 'steps') ? 600 : 300)));
        }

        return $out;
    }

    /** Custom HTML is email-only: no script, embedded frames, event handlers or javascript: links. */
    public static function stripScripts(string $html): string
    {
        $html = preg_replace('#<\s*(script|iframe|object|embed)\b[^>]*>.*?<\s*/\s*\1\s*>#is', '', $html);
        $html = preg_replace('#<\s*/?\s*(script|iframe|object|embed)\b[^>]*>#i', '', $html);
        $html = preg_replace('#\son[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)#i', '', $html);

        return trim(preg_replace('#(href|src)\s*=\s*(["\'])\s*javascript:[^"\']*\2#i', '$1=$2#$2', $html));
    }

    /** Plain-text part made from the HTML. */
    public static function htmlToText(string $html): string
    {
        $html = preg_replace('#<(style|head|title)\b.*?</\1>#is', '', $html);
        $html = preg_replace('#<a\b[^>]*href=["\']([^"\']+)["\'][^>]*>(.*?)</a>#is', '$2 ($1)', $html);
        $html = preg_replace('#<\s*br\s*/?>|</(p|div|tr|h[1-6]|li|table)>#i', "\n", $html);
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/[ \t\x{00A0}\x{200C}\x{034F}]+/u', ' ', $text);

        return trim(preg_replace("/\n\s*\n\s*\n+/", "\n\n", preg_replace('/ *\n */', "\n", $text)));
    }

    /** Default HTML for the code view: the fields-mode email with {{placeholders}} left in. */
    public static function defaultHtml(string $kind): string
    {
        self::$tokens = true;
        try {
            $v = match ($kind) {
                'welcome_user' => ['name' => '{{name}}', 'business' => '{{business_name}}', 'product' => '{{product}}', 'status' => 'Pending review', 'details' => ['Business name' => '{{business_name}}', 'Product' => '{{product}}', 'Account status' => 'Pending review']],
                'welcome_partner' => ['name' => '{{name}}', 'status' => 'Under review', 'details' => ['Name' => '{{name}}', 'Application status' => 'Under review']],
                default => ['code' => '{{code}}', 'name' => '{{name}}', 'minutes' => '{{minutes}}'],
            };

            return self::render($kind, $v, ['otp_mode' => 'fields', 'user_mode' => 'fields', 'partner_mode' => 'fields'])['html'];
        } finally {
            self::$tokens = false;
        }
    }

    /** Mail logo, else the site logo from Admin > Logo & Favicon (PNG/JPG/WebP only: Gmail and Outlook hide SVG). [absolute url, width, height] at 40px height. null = brand name as text. */
    public static function logo(array $t): ?array
    {
        $site = (string) (SiteContent::first()?->brand['logo_url'] ?? '');
        foreach ([$t['logo'] ?? '', $site] as $path) {
            $remote = str_starts_with($path, 'http');   // Cloudinary logo: size read once, then cached
            if ($path === '' || (!$remote && !is_file($file = public_path(ltrim($path, '/'))))) continue;
            [$w, $h] = $remote ? \Illuminate\Support\Facades\Cache::remember('logo-size:' . md5($path), 86400, fn () => @getimagesize(\App\Services\Media::plain($path)) ?: [0, 0]) : (@getimagesize($file) ?: [0, 0]);
            if (!$w || !$h) continue;
            $base = rtrim(self::$previewBase ?: (string) config('app.url'), '/');

            return [self::$tokens ? '{{logo_url}}' : ($remote ? \App\Services\Media::plain($path) : $base . $path), (int) round($w * 40 / $h), 40];
        }

        return null;
    }

    /** Brand colours follow the site's UI palette. */
    public static function brand(): array
    {
        $theme = SiteContent::first()?->theme ?? [];
        $ok = fn ($v, $d) => is_string($v) && preg_match('/^#[0-9a-fA-F]{6}$/', $v) ? $v : $d;

        return ['blue' => $ok($theme['blue'] ?? null, '#2f3fe6'), 'ink' => $ok($theme['blue_ink'] ?? null, '#ffffff')];
    }

    private static function fill(string $s, array $v): string
    {
        return strtr($s, ['{code}' => $v['code'] ?? '', '{name}' => $v['name'] ?? '', '{minutes}' => (string) ($v['minutes'] ?? ''), '{year}' => self::$tokens ? '{{year}}' : date('Y'),
            '{business}' => $v['business'] ?? '', '{product}' => $v['product'] ?? '', '{status}' => $v['status'] ?? '']);
    }

    /**
     * @param string $kind otp | notice | welcome_user | welcome_partner
     * @param array  $v    otp: code, name, minutes · notice: name, heading, lines[]
     * @return array{subject:string, html:string, text:string}
     */
    public static function render(string $kind, array $v, ?array $override = null): array
    {
        $t = array_merge(self::settings(), $override ? self::clean($override) : []);
        $t['footer_copyright'] = self::fill($t['footer_copyright'], $v);
        $name = trim((string) ($v['name'] ?? ''));

        if ($kind === 'otp') {
            $subject = self::fill($t['subject'], $v);
            $heading = self::fill($t['heading'], $v);
            $lines = [self::fill($t['body'], $v)];
            $pre = 'Your verification code is ' . ($v['code'] ?? '');
        } elseif (str_starts_with($kind, 'welcome_')) {
            $p = $kind === 'welcome_user' ? 'user_' : 'partner_';
            $subject = self::fill($t[$p . 'subject'], $v);
            $heading = self::fill($t[$p . 'heading'], $v);
            $lines = [self::fill($t[$p . 'body'], $v)];
            $steps = array_values(array_filter(array_map('trim', explode("\n", self::fill($t[$p . 'steps'], $v)))));
            $details = (array) ($v['details'] ?? []);
            $v['cta'] = $kind === 'welcome_user' ? 'Login' : 'Check my status';
            $v['cta_url'] = self::$tokens ? '{{login_url}}' : rtrim((string) config('app.url'), '/') . '/login';
            $pre = $lines[0];
        } else {
            $subject = (string) $v['subject'];
            $heading = (string) $v['heading'];
            $lines = (array) $v['lines'];
            $pre = (string) ($lines[0] ?? $heading);
        }

        $data = ['t' => $t, 'brand' => self::brand(), 'logo' => self::logo($t), 'heading' => $heading, 'lines' => $lines, 'name' => $name, 'preheader' => $pre,
            'details' => $details ?? [], 'steps' => $steps ?? [], 'code' => $kind === 'otp' ? ($v['code'] ?? '') : null, 'minutes' => $v['minutes'] ?? null, 'cta' => $v['cta'] ?? null, 'ctaUrl' => $v['cta_url'] ?? null];
        $slot = self::SLOTS[$kind] ?? null;
        if ($slot && ($t[$slot . '_mode'] ?? '') === 'html' && trim($t[$slot . '_html'] ?? '') !== '') {
            $map = ['{{name}}' => e($name), '{{business_name}}' => e((string) ($v['business'] ?? '')), '{{product}}' => e((string) ($v['product'] ?? '')), '{{code}}' => e((string) ($v['code'] ?? '')),
                '{{minutes}}' => e((string) ($v['minutes'] ?? '')), '{{login_url}}' => rtrim((string) config('app.url'), '/') . '/login', '{{logo_url}}' => $data['logo'][0] ?? '', '{{year}}' => date('Y')];
            $html = strtr($t[$slot . '_html'], $map);

            return ['subject' => $subject, 'html' => $html, 'text' => self::htmlToText($html)];
        }
        $html = view('emails.layout', $data)->render();

        $text = ($name ? "Hi {$name},\n\n" : '') . $heading . "\n\n" . implode("\n\n", $lines) . "\n\n";
        foreach ($details ?? [] as $k => $val) $text .= "$k: $val\n";
        if (!empty($steps)) $text .= "\nNext steps:\n" . implode("\n", array_map(fn ($s, $i) => ($i + 1) . '. ' . $s, $steps, array_keys($steps))) . "\n\nQuestions? Write to " . $t['support_email'] . "\n\n";
        if ($kind === 'otp') {
            $text .= 'Your verification code is ' . ($v['code'] ?? '') . "\nExpires in " . ($v['minutes'] ?? '') . " minutes.\n\nDo not share this code with anyone.\nIf you didn't request this, you can safely ignore this email.\n\n";
        } elseif (!empty($v['cta'])) {
            $text .= $v['cta'] . ': ' . $v['cta_url'] . "\n\n";
        }
        $text .= "--\n" . $t['footer_copyright'] . "\n" . $t['address'] . "\n" . $t['website_url'] . ' | ' . $t['support_email'] . "\nPrivacy: " . $t['privacy_url'] . "\nTerms: " . $t['terms_url'] . "\n";

        return ['subject' => $subject, 'html' => $html, 'text' => $text];
    }
}
