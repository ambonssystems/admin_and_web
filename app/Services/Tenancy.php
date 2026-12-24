<?php

namespace App\Services;

use App\Models\Store;

/** Which store (if any) a request host belongs to: <subdomain>.<base domain>. */
class Tenancy
{
    /** Site states in which a store's address opens. Paused, rejected, deleted or never-created stores get a 404. */
    public const OPEN = ['none', 'trial', 'payment_pending', 'fsda_review', 'live'];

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

    /** The public address of a store's site. */
    public static function url(Store $s): string
    {
        if ($s->custom_domain) return 'https://' . $s->custom_domain;

        return config('app.store_urls') === 'subdomain'
            ? 'https://' . $s->subdomain . '.' . config('app.store_domain')
            : rtrim((string) config('app.url'), '/') . '/s/' . $s->subdomain;
    }

    /** A store's own domain (with or without www), or null. Never matches Ambons' own hosts. */
    public static function byDomain(string $host): ?Store
    {
        $host = preg_replace('/^www\./', '', strtolower(rtrim($host, '.')));
        $base = self::baseDomain();
        if ($host === $base || str_ends_with($host, '.' . $base) || !str_contains($host, '.') || filter_var($host, FILTER_VALIDATE_IP)) return null;

        return self::open(Store::where('custom_domain', $host));
    }

    public static function store(string $label): ?Store
    {
        return $label === '' ? null : self::open(Store::where('subdomain', $label));
    }

    /** Every store whose website opens right now. */
    public static function openStores(): \Illuminate\Support\Collection
    {
        return Store::whereIn('site_status', self::OPEN)->whereNull('data_deleted_at')->whereNotNull('subdomain')->orderBy('store_name')->get()
            ->reject(fn (Store $s) => $s->isClosed())->values();
    }

    private static function open($query): ?Store
    {
        $s = $query->whereIn('site_status', self::OPEN)->whereNull('data_deleted_at')->first();

        return $s && !$s->isClosed() ? $s : null;   // closes the minute the trial or plan ends
    }
}
