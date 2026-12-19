<?php

namespace App\Services;

use App\Models\Store;

/**
 * The one place that decides what a store may use: its plan's feature switches and limits.
 * Use $store->can('key') / $store->limit('key'), the @feature('key') Blade directive or the "feature:key" route middleware.
 * Add a feature = one row in Admin > Plans > Features; it shows up in every plan editor.
 */
class Entitlements
{
    private static array $cache = [];

    private static function map(Store $s): array
    {
        if ($s->site_status === 'paused' || $s->data_deleted_at || !$s->plan_id) return [];
        if ($s->plan?->is_trial && $s->trial_ends_at?->isPast()) return [];   // trial over, waiting for the nightly pause

        return self::$cache[$s->id . ':' . $s->plan_id] ??= ($s->plan?->featureMap() ?? []);
    }

    public static function can(Store $s, string $feature): bool
    {
        return (bool) (self::map($s)[$feature]['enabled'] ?? false);
    }

    public static function limit(Store $s, string $feature): ?int
    {
        $f = self::map($s)[$feature] ?? null;

        return $f && $f['enabled'] ? $f['limit'] : 0;
    }

    /** The logged-in store of this request (a real store account), if any. */
    public static function currentStore(): ?Store
    {
        $id = session('store_id');
        if ($id) return Store::find($id);
        // A test store user has no stored Store: a live, unsaved one on that user's plan gives the same feature checks.
        $tu = \App\Models\TestUser::where('is_enabled', true)->where('type', 'store')->whereNotNull('plan_id')->find(session('test_user_id'));

        return $tu ? new Store(['plan_id' => $tu->plan_id, 'site_status' => 'live', 'store_name' => $tu->name]) : null;
    }
}
