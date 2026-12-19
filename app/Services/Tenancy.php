<?php

namespace App\Services;

use App\Models\Store;

/** Which store (if any) a request host belongs to: <subdomain>.<base domain>. */
class Tenancy
{
    /** Site states in which a store's address opens. Paused, rejected, deleted or never-created stores get a 404. */
    public const OPEN = ['trial', 'payment_pending', 'fsda_review', 'live'];

    public static function baseDomain(): string
    {
        return strtolower((string) config('app.base_domain'));
    }

    /** null = not a store host (main site, www, other domains); string = the subdomain label; '' = a subdomain that can never be a store (e.g. a.b.base). */
    public static function label(string $host): ?string
    {
        $host = strtolower(rtrim($host, '.'));
        $base = self::baseDomain();
        if ($base === '' || $host === $base || !str_ends_with($host, '.' . $base)) return null;
        $label = substr($host, 0, -strlen($base) - 1);
        if ($label === 'www') return null;

        return preg_match('/^[a-z0-9](?:[a-z0-9-]{1,28})[a-z0-9]$/', $label) ? $label : '';
    }

    public static function store(string $label): ?Store
    {
        if ($label === '') return null;

        return Store::where('subdomain', $label)->whereIn('site_status', self::OPEN)->whereNull('data_deleted_at')->first();
    }
}
