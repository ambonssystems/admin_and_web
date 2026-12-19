<?php

namespace App\Services;

use App\Models\Partner;
use App\Models\Plan;
use App\Models\TestUser;

/** One test store user per plan, each with its own login (email + mobile) and the fixed Test OTP code. */
class PlanTestUsers
{
    public static function sync(): void
    {
        foreach (Plan::where('product', 'medical-store')->get() as $plan) {
            $email = 'plan-' . $plan->id . '@ambons.test';
            $mobile = (string) (9000100000 + $plan->id);
            $u = TestUser::where('plan_id', $plan->id)->first();
            if ($u) {
                $u->update(['name' => 'Test · ' . $plan->name]);
                continue;
            }
            if (Partner::where('email', $email)->orWhere('mobile', $mobile)->exists() || TestUser::where('email', $email)->orWhere('mobile', $mobile)->exists()) continue;
            TestUser::create(['name' => 'Test · ' . $plan->name, 'email' => $email, 'mobile' => $mobile, 'type' => 'store', 'status' => 'approved', 'is_enabled' => true, 'plan_id' => $plan->id]);
        }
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
