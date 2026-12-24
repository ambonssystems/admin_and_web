<?php

namespace App\Services;

use App\Models\Plan;
use App\Models\Store;
use App\Models\StoreProduct;
use Illuminate\Support\Facades\Schema;

/**
 * The public demo store (/s/medicalstore): an ordinary store with its own profile, stock, theme and panel, exactly what a customer gets.
 * It always sits on the top plan so every feature shows. Hidden from user lists and counts.
 */
class DemoStore
{
    public const SUBDOMAIN = 'medicalstore';
    private const OLD = 'ambonsmedical';   // its address before; live and testlive share the row

    /** The demo store's own panel: every theme is open to it. Plan test users are is_demo too, so the address counts as well. */
    public static function is(Store $s): bool
    {
        return $s->is_demo && $s->subdomain === self::SUBDOMAIN;
    }

    public static function topPlan(): ?Plan
    {
        return Plan::where('product', 'medical-store')->where('is_active', true)->where('is_trial', false)->get()
            ->sortByDesc(fn (Plan $p) => sprintf('%03d-%014.2f-%05d', $p->level ?? 0, $p->yearlyPrice(), $p->sort_order))->first();
    }

    public static function sync(): ?Store
    {
        $plan = self::topPlan();
        $find = fn () => Store::where('is_demo', true)->whereIn('subdomain', [self::SUBDOMAIN, self::OLD])->first();
        if (!$plan) return $find();
        $s = $find() ?? Store::create([
            'store_name' => 'Ambons Medical Store', 'owner_name' => 'Ambons demo', 'mobile' => '0000000000', 'email' => 'demo@ambons.invalid', 'city' => 'Bengaluru',
            'status' => 'approved', 'is_demo' => true, 'subdomain' => self::SUBDOMAIN, 'site_status' => 'live',
        ]);
        if ($s->plan_id !== $plan->id || $s->site_status !== 'live' || $s->subdomain !== self::SUBDOMAIN) $s->update(['plan_id' => $plan->id, 'site_status' => 'live', 'trial_ends_at' => null, 'subdomain' => self::SUBDOMAIN]);
        // an old migration calls this before the later columns exist
        if (Schema::hasColumn('stores', 'custom_domain') && !StoreProduct::where('store_id', $s->id)->exists()) self::fill($s);

        return $s;
    }

    /** A starting profile and stock from the sample data, so the demo site and its panel are not empty. From then on the panel owns them. */
    private static function fill(Store $s): void
    {
        $file = collect([base_path('store-demo'), dirname(base_path()) . '/store-demo'])->map(fn ($d) => $d . '/demo-store/store-data-demo.json')->first(fn ($f) => is_file($f));
        if (!$file) return;
        $d = json_decode(file_get_contents($file), true);
        $en = $d['en'] ?? [];
        $c = $d['common'] ?? [];
        $s->forceFill(array_filter([
            'setup_done_at' => $s->setup_done_at ?? now(), 'store_name' => 'Ambons Medical Store', 'city' => 'Lucknow', 'state' => 'Uttar Pradesh', 'pincode' => '226024', 'store_address' => $en['storeAddress'] ?? null, 'store_type' => 'retail',
            'licence_holder' => $en['holderName'] ?? null, 'licence_address' => $en['holderAddress'] ?? null, 'licence_valid_upto' => '2030-03-31',
            'drug_licence_no' => $c['dl20b'] ?? null, 'drug_licence_no2' => $c['dl21b'] ?? null, 'gstin' => $c['gstin'] ?? null,
            'pharmacist_name' => $en['pharmacistName'] ?? null, 'pharmacist_reg_no' => $c['pharmacistReg'] ?? null,
        ]) + ($s->mobile === '0000000000' ? ['mobile' => '9000000000'] : []))->save();
        foreach ($d['stock'] ?? [] as $r) {
            StoreProduct::create(['store_id' => $s->id, 'category' => $r['category'], 'name' => $r['brand'], 'salt' => $r['salt'] ?? null, 'pack' => $r['pack'] ?? null,
                'mrp' => $r['mrp'] ?? 0, 'status' => (int) ($r['status'] ?? 0), 'rx' => (bool) ($r['rx'] ?? false), 'on_website' => true]);
        }
    }
}
