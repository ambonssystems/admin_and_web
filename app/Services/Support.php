<?php

namespace App\Services;

use App\Models\Store;
use App\Models\StoreProduct;
use App\Models\StoreQr;
use App\Models\SupportStaff;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/** Who is supporting, whether the store has allowed it, and the fixed list of one-click fixes. */
class Support
{
    public const HOURS = 2;   // and never past the chat: closing it ends the permission

    public const CONSENT = 'Our team asks to open your store panel and run fixes, to solve this problem. They can see and change your store details, stock and bills. They cannot pay, change your plan or change your admin address. It ends when this chat is closed, or after 2 hours.';

    /** One click each. They touch one store only; "views" clears the site's page cache. No shell, no free text. */
    public const COMMANDS = [
        'status' => ['Check website', 'Address, plan, status and end date.'],
        'health' => ['Check store details', 'Setup, licence and pharmacist details that are missing or expired.'],
        'stock' => ['Recheck stock', 'Sets In stock, Low and Out from the quantities.'],
        'qr' => ['Make QR', 'Creates the store QR if it has none.'],
        'logins' => ['Unblock login', 'Clears waiting login codes so a new one can be sent.'],
        'address' => ['Reset admin address', 'The admin address goes back to /admin.'],
        'design' => ['Reset design', 'The website goes back to the Ambons design.'],
        'views' => ['Refresh pages', 'Clears cached page templates.'],
    ];

    public static function isAdmin(Request $r): bool
    {
        return (bool) $r->session()->get('ambons_admin_logged_in', false);
    }

    public static function staff(Request $r): ?SupportStaff
    {
        return ($id = $r->session()->get('staff_id')) ? SupportStaff::where('is_active', true)->find($id) : null;
    }

    public static function who(Request $r): string
    {
        return self::staff($r)?->name ?? (self::isAdmin($r) ? 'Ambons admin' : 'Store owner');
    }

    /** The end of the store's running permission, or null when support may not come in. */
    public static function allowedUntil(Store $s): ?string
    {
        return DB::table('support_grants')->where('store_id', $s->id)->whereNull('revoked_at')->where('expires_at', '>', now())->max('expires_at');
    }

    public static function revoke(int $storeId): void
    {
        DB::table('support_grants')->where('store_id', $storeId)->whereNull('revoked_at')->update(['revoked_at' => now(), 'updated_at' => now()]);
    }

    public static function log(Store $s, string $who, string $action): void
    {
        DB::table('support_logs')->insert(['store_id' => $s->id, 'who' => $who, 'action' => $action, 'created_at' => now(), 'updated_at' => now()]);
    }

    public static function run(Store $s, string $command, string $who): string
    {
        abort_unless(isset(self::COMMANDS[$command]), 422, 'Unknown command.');
        self::log($s, $who, 'Ran: ' . self::COMMANDS[$command][0]);

        return match ($command) {
            'status' => implode("\n", [
                'Website: ' . ($s->subdomain ? Tenancy::url($s) : 'no web address yet'),
                'Admin: ' . ($s->subdomain ? $s->adminUrl() : '-'),
                'Status: ' . ($s->site_status ?: 'none') . ($s->isClosed() ? ' (closed to the public)' : ''),
                'Plan: ' . ($s->plan?->name ?? 'none') . ($s->plan_ends_at ? ', ends ' . $s->plan_ends_at->format('j M Y') : ''),
            ]),
            'health' => self::health($s),
            'stock' => self::restock($s),
            'qr' => StoreQr::where('store_id', $s->id)->exists() ? 'The store already has a QR.' : (StoreQr::make($s) ? 'QR created.' : 'Could not create the QR.'),
            'logins' => DB::table('partner_otps')->where('purpose', 'login')->where('mobile', 'store:' . $s->id)->delete() . ' waiting login codes cleared.',
            'address' => $s->forceFill(['admin_slug' => null])->save() ? 'Admin address is /admin again.' : 'Not changed.',
            'design' => $s->forceFill(['theme_id' => null])->save() ? 'The website uses the Ambons design.' : 'Not changed.',
            'views' => Artisan::call('view:clear') === 0 ? 'Page cache cleared.' : 'Could not clear the cache.',
        };
    }

    private static function health(Store $s): string
    {
        $bad = [];
        if (!$s->setup_done_at) $bad[] = 'First time setup is not finished.';
        foreach (['drug_licence_no' => 'Drug licence number', 'licence_holder' => 'Licence holder', 'store_address' => 'Store address', 'pharmacist_name' => 'Pharmacist name'] as $k => $label) {
            if (!$s->getRawOriginal($k)) $bad[] = "$label is missing.";
        }
        if ($s->licence_valid_upto && substr((string) $s->licence_valid_upto, 0, 10) < now()->toDateString()) $bad[] = 'The drug licence has expired.';

        return $bad ? implode("\n", $bad) : 'All main details are filled.';
    }

    private static function restock(Store $s): string
    {
        $n = 0;
        foreach (StoreProduct::where('store_id', $s->id)->whereNotNull('qty')->get() as $p) {
            $p->save();   // saving works the status out from the quantity
            if ($p->wasChanged('status')) $n++;
        }

        return "$n medicines corrected.";
    }
}
