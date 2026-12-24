<?php

namespace App\Services;

use App\Models\Partner;
use App\Models\Plan;
use App\Models\Store;
use App\Models\TestUser;

/** Exactly one test store user per plan that is switched on, each with its own website on a developer PC (trial. / basic. / ... / enterprise.). */
class PlanTestUsers
{
    private const SITES = [0 => 'basic', 1 => 'starter', 2 => 'gold', 3 => 'platinum', 4 => 'enterprise'];   // by plan level

    public static function sync(): void
    {
        if (!app()->environment(['local', 'testing'])) return;   // the live server shares its database: no test users there
        $plans = Plan::where('product', 'medical-store')->where('is_active', true)->orderBy('sort_order')->get();
        // Users of plans that are gone or switched off go away, so the list never outgrows the plans.
        TestUser::where('type', 'store')->where('email', 'like', 'plan-%@ambons.test')->whereNotIn('plan_id', $plans->pluck('id'))->delete();
        foreach ($plans as $plan) {
            $u = TestUser::where('plan_id', $plan->id)->first();
            if ($u) {
                $u->update(['name' => 'Test · ' . $plan->name]);
            } else {
                $email = 'plan-' . $plan->id . '@ambons.test';
                $mobile = (string) (9000100000 + $plan->id);
                if (Partner::where('email', $email)->orWhere('mobile', $mobile)->exists() || TestUser::where('email', $email)->orWhere('mobile', $mobile)->exists()) continue;
                $u = TestUser::create(['name' => 'Test · ' . $plan->name, 'email' => $email, 'mobile' => $mobile, 'type' => 'store', 'status' => 'approved', 'is_enabled' => true, 'plan_id' => $plan->id]);
            }
            $subdomain = $plan->is_trial ? 'trial' : (self::SITES[$plan->level] ?? null);
            if ($subdomain) self::website($u, $plan, $subdomain);
        }
    }

    /** Hidden from user lists and counts (is_demo), like the public demo store. */
    private static function website(TestUser $u, Plan $plan, string $subdomain): void
    {
        if (Store::where('subdomain', $subdomain)->orWhere('email', $u->email)->orWhere('mobile', $u->mobile)->exists()) return;
        Store::create(['store_name' => $plan->name . ' Test Store', 'owner_name' => $u->name, 'email' => $u->email, 'mobile' => $u->mobile, 'city' => 'Lucknow', 'status' => 'approved',
            'subdomain' => $subdomain, 'site_status' => 'live', 'plan_id' => $plan->id, 'is_demo' => true, 'setup_done_at' => now()]);
    }

    public static function storeFor(TestUser $u): ?Store
    {
        return $u->email ? Store::where('is_demo', true)->where('email', $u->email)->first() : null;
    }

    /** Plan test users first, smallest plan to biggest; then the other test users, newest first. */
    public static function ordered()
    {
        $price = Plan::get()->mapWithKeys(fn (Plan $p) => [$p->id => $p->yearlyPrice()]);
        $sort = Plan::pluck('sort_order', 'id');
        $users = TestUser::orderByDesc('id')->get();
        $names = Plan::pluck('name', 'id');
        $with = $users->whereNotNull('plan_id')->sortBy(fn ($u) => sprintf('%012.2f-%05d-%05d', $price[$u->plan_id] ?? 0, $sort[$u->plan_id] ?? 0, $u->plan_id))->values();

        return $with->concat($users->whereNull('plan_id')->values())->map(fn ($u) => $u->toArray() + ['plan_name' => $names[$u->plan_id] ?? null]);
    }
}
