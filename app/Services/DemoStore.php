<?php

namespace App\Services;

use App\Models\Plan;
use App\Models\Store;

/** The public demo store (ambonsmedical.ambons.com). It always sits on the top plan so every feature shows. Hidden from user lists, counts and logins. */
class DemoStore
{
    public const SUBDOMAIN = 'ambonsmedical';

    public static function topPlan(): ?Plan
    {
        return Plan::where('product', 'medical-store')->where('is_active', true)->where('is_trial', false)->get()
            ->sortByDesc(fn (Plan $p) => sprintf('%014.2f-%05d', $p->yearlyPrice(), $p->sort_order))->first();
    }

    public static function sync(): ?Store
    {
        $plan = self::topPlan();
        if (!$plan) return Store::where('is_demo', true)->first();
        $s = Store::where('is_demo', true)->first() ?? Store::create([
            'store_name' => 'Ambons Medical (demo)', 'owner_name' => 'Ambons demo', 'mobile' => '0000000000', 'email' => 'demo@ambons.invalid', 'city' => 'Bengaluru',
            'status' => 'approved', 'is_demo' => true, 'subdomain' => self::SUBDOMAIN, 'site_status' => 'live',
        ]);
        if ($s->plan_id !== $plan->id || $s->site_status !== 'live') $s->update(['plan_id' => $plan->id, 'site_status' => 'live', 'trial_ends_at' => null]);

        return $s;
    }
}
