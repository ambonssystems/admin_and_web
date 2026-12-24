<?php

namespace App\Services;

use App\Models\MarketingSetting;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/** Sends partner emails (OTP, approval) from the admin-configured sender; uses the SMTP saved in Marketing > Email when set. */
class PartnerMail
{
    /** $as 'verify' = codes. 'noreply' = welcome and notice mails; falls back to the verify address while empty. */
    public static function sender(string $as = 'verify'): array
    {
        $verify = MarketingSetting::getVal('otp_sender_email', 'verify@ambons.com') ?: 'verify@ambons.com';

        return [
            $as === 'noreply' ? (MarketingSetting::getVal('noreply_sender_email') ?: $verify) : $verify,
            MarketingSetting::getVal('otp_sender_name', 'Ambons Systems') ?: 'Ambons Systems',
        ];
    }

    public static ?string $lastError = null;

    /** SMTP password is stored encrypted (APP_KEY) and only decrypted here. */
    public static function password(): ?string
    {
        $v = MarketingSetting::getVal('otp_smtp_password');
        if (!$v) return null;
        try { return \Illuminate\Support\Facades\Crypt::decryptString($v); } catch (\Throwable) { return null; }
    }

    /** @param array{subject:string, html:string, text:string} $r from MailTemplate::render */
    public static function sendRendered(string $to, array $r, string $as = 'noreply'): bool
    {
        return self::send($to, $r['subject'], $r['html'], $r['text'], $as);
    }

    public static function send(string $to, string $subject, string $html, ?string $text = null, string $as = 'noreply'): bool
    {
        [$from, $name] = self::sender($as);
        $mailer = null;
        $host = MarketingSetting::getVal('otp_smtp_host');
        if ($host) {
            $port = (int) (MarketingSetting::getVal('otp_smtp_port', '465') ?: 465);
            Config::set('mail.mailers.partner_smtp', [
                'transport' => 'smtp', 'host' => $host, 'port' => $port,
                'username' => MarketingSetting::getVal('otp_smtp_username'), 'password' => self::password(),
                'scheme' => $port === 465 ? 'smtps' : 'smtp',
            ]);
            $mailer = 'partner_smtp';
        }
        try {
            Mail::mailer($mailer)->send([], [], function ($m) use ($to, $from, $name, $subject, $html, $text) {
                $m->to($to)->from($from, $name)->subject($subject)->html($html);
                if ($text) $m->text($text);
            });

            return true;
        } catch (\Throwable $e) {
            self::$lastError = $e->getMessage();
            Log::warning('Partner mail failed: ' . $e->getMessage());

            return false;
        }
    }

    public static function layout(string $title, string $bodyHtml): string
    {
        return '<div style="font-family:Arial,Helvetica,sans-serif;max-width:520px;margin:0 auto;padding:24px;color:#0d0f1a">'
            . '<p style="font-size:20px;margin:0 0 16px;color:#2f3fe6">Ambons Systems</p>'
            . '<h2 style="font-size:18px;font-weight:600;margin:0 0 12px">' . e($title) . '</h2>' . $bodyHtml
            . '<p style="font-size:12px;color:#6b7080;margin-top:28px">If you did not request this, you can ignore this email.</p></div>';
    }
}
