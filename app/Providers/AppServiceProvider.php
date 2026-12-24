<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // @feature('key') ... @endfeature : shows the block only when the logged-in store's plan includes the feature.
        \Illuminate\Support\Facades\Blade::if('feature', fn (string $key) => ($s = \App\Services\Entitlements::currentStore()) && $s->can($key));

        // Admin sign-in: limited only while that account has two-factor off.
        \Illuminate\Support\Facades\RateLimiter::for('admin-login', fn ($r) => \App\Models\AdminUser::where('email', strtolower(trim((string) $r->input('email'))))->first()?->requiresTwoFactor()
            ? \Illuminate\Cache\RateLimiting\Limit::none() : \Illuminate\Cache\RateLimiting\Limit::perMinute(10)->by($r->ip()));

        // Partner OTP emails: per-IP cap so nobody can mail-bomb addresses through the form.
        \Illuminate\Support\Facades\RateLimiter::for('partner-otp', fn ($r) => \Illuminate\Cache\RateLimiting\Limit::perHour(30)->by($r->ip()));

        // Published content changed: refresh sitemap.xml and notify IndexNow (skipped on local hosts).
        $touch = fn ($path) => fn ($m) => \App\Services\SeoTools::contentChanged($path($m));
        \App\Models\Blog::saved($touch(fn ($m) => '/blog/' . $m->slug));
        \App\Models\Blog::deleted($touch(fn ($m) => null));
        \App\Models\PseoPage::saved($touch(fn ($m) => '/' . $m->slug));
        \App\Models\PseoPage::deleted($touch(fn ($m) => null));
        \App\Models\CustomPage::saved($touch(fn ($m) => '/' . $m->slug));
        \App\Models\CustomPage::deleted($touch(fn ($m) => null));
        \App\Models\SeoPage::saved($touch(fn ($m) => $m->page_path));
    }
}

