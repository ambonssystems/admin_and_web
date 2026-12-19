<?php

namespace App\Services;

use App\Models\Partner;
use App\Models\Store;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/** Welcome / application-received mails. Sent after the response; a failure is logged and never breaks signup. */
class WelcomeMail
{
    public static function user(Store $s): array
    {
        $product = $s->product ? (DB::table('demo_products')->where('slug', $s->product)->value('name') ?: $s->product) : '-';

        return MailTemplate::render('welcome_user', ['name' => $s->owner_name, 'business' => $s->store_name, 'product' => $product, 'status' => 'Pending review',
            'details' => ['Business name' => $s->store_name, 'Product' => $product, 'Account status' => 'Pending review']]);
    }

    public static function partner(Partner $p): array
    {
        return MailTemplate::render('welcome_partner', ['name' => $p->name, 'status' => 'Under review',
            'details' => ['Name' => $p->name, 'Area' => $p->district . ', ' . $p->state, 'Application status' => 'Under review']]);
    }

    public static function queueUser(Store $s): void
    {
        self::queue($s->email, fn () => self::user($s));
    }

    public static function queuePartner(Partner $p): void
    {
        self::queue($p->email, fn () => self::partner($p));
    }

    private static function queue(?string $to, \Closure $build): void
    {
        if (!$to) return;
        dispatch(function () use ($to, $build) {
            try {
                if (!PartnerMail::sendRendered($to, $build())) Log::warning('Welcome mail was not sent: ' . PartnerMail::$lastError);
            } catch (\Throwable $e) {
                Log::warning('Welcome mail failed: ' . $e->getMessage());
            }
        })->afterResponse();
    }
}
