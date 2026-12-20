<?php

namespace App\Services;

use App\Models\EmailTemplate;
use App\Models\MarketingSetting;

class EmailBuilderService
{
    public static function defaultHeaderHtml(): string
    {
        return <<<'HTML'
<div style="background:#0d0f1a;color:#ffffff;padding:22px 28px;border-radius:16px 16px 0 0;font-family:Inter,Arial,sans-serif;">
  <table width="100%" cellpadding="0" cellspacing="0" role="presentation">
    <tr>
      <td>
        {{email_logo}}
        <span style="display:block;font-size:12px;color:#aab0cf;margin-top:4px;">Websites, Mobile Apps &amp; Business Systems</span>
      </td>
      <td align="right">
        <a href="https://ambons.com" style="display:inline-block;background:#2f3fe6;color:#ffffff;text-decoration:none;font-size:12px;font-weight:700;padding:8px 16px;border-radius:999px;">Visit Website</a>
      </td>
    </tr>
  </table>
</div>
HTML;
    }

    public static function defaultSignatureHtml(): string
    {
        return <<<'HTML'
<div style="margin-top:24px;padding-top:16px;border-top:1px solid #d7daf1;font-family:Inter,Arial,sans-serif;font-size:13px;color:#0d0f1a;line-height:1.6;">
  <p style="margin:0;font-weight:700;font-size:14px;">Warm regards,</p>
  <p style="margin:4px 0 0;font-weight:800;color:#2f3fe6;">Ambons Systems Team</p>
  <p style="margin:2px 0 0;color:#474c62;">Websites · Mobile Apps · Custom Software</p>
  <p style="margin:4px 0 0;color:#474c62;">📞 +91 88845 60800 &nbsp;|&nbsp; ✉️ info@ambons.com</p>
</div>
HTML;
    }

    public static function defaultFooterHtml(): string
    {
        return <<<'HTML'
<div style="background:#eef0fd;color:#474c62;padding:20px 28px;border-radius:0 0 16px 16px;font-family:Inter,Arial,sans-serif;font-size:12px;text-align:center;line-height:1.6;">
  <div style="margin-bottom:8px;">{{email_logo_center}}</div>
  <p style="margin:0;font-weight:600;color:#0d0f1a;">© 2026 Ambons Systems · Bengaluru, India</p>
  <p style="margin:6px 0 0;">
    <a href="https://ambons.com" style="color:#2f3fe6;text-decoration:none;margin:0 8px;">Website</a> ·
    <a href="https://ambons.com/blog" style="color:#2f3fe6;text-decoration:none;margin:0 8px;">Blog</a> ·
    <a href="https://ambons.com/privacy-policy" style="color:#2f3fe6;text-decoration:none;margin:0 8px;">Privacy Policy</a>
  </p>
</div>
HTML;
    }

    public static function renderLogoHtml(bool $centered = false): string
    {
        $logoUrl = trim((string) MarketingSetting::getVal('email_logo_url', ''));
        if ($logoUrl === '') {
            $site = \App\Models\SiteContent::first();
            $logoUrl = trim((string) ($site?->brand['footer_logo_url'] ?? $site?->brand['logo_url'] ?? ''));
        }
        $height = max(18, min(72, (int) MarketingSetting::getVal('email_logo_height', '34')));

        if ($logoUrl !== '') {
            $abs = str_starts_with($logoUrl, 'http') ? \App\Services\Media::plain($logoUrl) : url($logoUrl);
            $margin = $centered ? 'margin:0 auto;' : '';
            return '<img src="' . e($abs) . '" alt="Ambons Systems" style="height:' . $height . 'px;width:auto;max-width:200px;display:block;' . $margin . 'object-fit:contain;">';
        }

        $color = $centered ? '#0d0f1a' : '#ffffff';
        return '<span style="font-size:22px;font-weight:900;letter-spacing:0.5px;color:' . $color . ';">AMBONS</span>';
    }

    public static function ensureDefaultsSeeded(): void
    {
        if (MarketingSetting::where('key', 'email_header_html')->doesntExist()) {
            MarketingSetting::setVal('email_header_html', self::defaultHeaderHtml(), true, 'email');
        }
        if (MarketingSetting::where('key', 'email_signature_html')->doesntExist()) {
            MarketingSetting::setVal('email_signature_html', self::defaultSignatureHtml(), true, 'email');
        }
        if (MarketingSetting::where('key', 'email_footer_html')->doesntExist()) {
            MarketingSetting::setVal('email_footer_html', self::defaultFooterHtml(), true, 'email');
        }
        if (MarketingSetting::where('key', 'email_logo_height')->doesntExist()) {
            MarketingSetting::setVal('email_logo_height', '34', true, 'email');
        }
    }

    public static function assembleHtml(EmailTemplate $template, ?string $recipientName = null, ?string $recipientEmail = null): string
    {
        self::ensureDefaultsSeeded();

        $headerRow = MarketingSetting::where('key', 'email_header_html')->first();
        $sigRow = MarketingSetting::where('key', 'email_signature_html')->first();
        $footerRow = MarketingSetting::where('key', 'email_footer_html')->first();

        $header = ($template->include_header && $headerRow && $headerRow->is_active) ? (string) $headerRow->value : '';
        $signature = ($template->include_signature && $sigRow && $sigRow->is_active) ? (string) $sigRow->value : '';
        $footer = ($template->include_footer && $footerRow && $footerRow->is_active) ? (string) $footerRow->value : '';

        $body = (string) $template->html_body;
        $full = '<div style="max-width:620px;margin:0 auto;background:#ffffff;border:1px solid #d7daf1;border-radius:16px;overflow:hidden;font-family:Inter,Arial,sans-serif;color:#0d0f1a;">'
            . $header
            . '<div style="padding:26px 28px;font-size:15px;line-height:1.7;">'
            . $body
            . $signature
            . '</div>'
            . $footer
            . '</div>';

        return str_replace(
            ['{{name}}', '{{email}}', '{{email_logo}}', '{{email_logo_center}}'],
            [e($recipientName ?: 'Friend'), e($recipientEmail ?: ''), self::renderLogoHtml(false), self::renderLogoHtml(true)],
            $full
        );
    }
}

