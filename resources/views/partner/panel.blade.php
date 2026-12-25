{{-- The store owner's own panel: menu, plan and version, and nothing from the marketing site. --}}
@php
    $site = \Database\Seeders\AmbonsCmsSeeder::ensureSeeded();
    $brand = $site->brand ?? [];
    $theme = $site->theme ?? [];
    $ps = \App\Services\Entitlements::currentStore();
    $planName = $ps?->plan?->name ?? 'No plan yet';
    $menu = [
        ['store.dashboard', 'Dashboard', 'dashboard-square-01'],
        ['store.billing', 'POS', 'invoice-01'],
        ['store.stock', 'My stock', 'package'],
        ['store.alerts', 'Alerts', 'notification-03'],
        ['store.bills', 'Bills', 'task-01'],
        ['store.app', 'Store app', 'smart-phone-01'],
        ['store.themes', 'Design', 'paint-board'],
        ['store.setup', 'Edit store', 'store-01'],
    ];
    if ($ps?->terminal_on) $menu[] = ['store.support', 'Terminal', 'customer-support'];
    // only what the plan switches on in Ambons admin
    $needs = ['store.billing' => 'stock_manual', 'store.stock' => 'stock_manual', 'store.alerts' => 'stock_manual', 'store.bills' => 'stock_manual', 'store.app' => 'pos_app', 'store.themes' => 'website_builder'];
    $alerts = $ps?->id ? \App\Models\StoreProduct::where('store_id', $ps->id)->alerting()->count() : 0;
    $locked = array_keys(array_filter($needs, fn ($k) => !$ps || !\App\Services\Entitlements::can($ps, $k)));   // shown with a lock, not opened
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="robots" content="noindex, nofollow">
<title>@yield('title', 'My store') | {{ $ps?->store_name ?? 'Ambons Systems' }}</title>
@if ($favicon = $ps?->favicon ?: $ps?->logo)<link rel="icon" href="{{ $favicon }}">@elseif (!empty($brand['favicon_url']))<link rel="icon" href="{{ $brand['favicon_url'] }}">@endif
<script>(function () { try { var t = localStorage.getItem('ambons-panel-theme'); if (t === 'dark' || t === 'light') document.documentElement.dataset.theme = t; } catch (e) {} })();</script>
@include('partials.fonts')
@vite(['resources/css/app.css', 'resources/js/app.js'])
@include('partials.theme-vars')
</head>
<body class="bg-lav/50 text-ink font-body text-[16px] leading-[1.6] antialiased">
<div class="md:grid md:grid-cols-[232px_minmax(0,1fr)] min-h-screen">
    <aside class="print:!hidden hidden md:flex flex-col gap-3 sticky top-4 h-[calc(100vh-32px)] ml-4 my-4 rounded-[26px] bg-paper p-4 shadow-sm">
        <a href="{{ route('store.dashboard') }}" class="px-2 pt-1 pb-3 border-b border-line">@include('partner.store-logo')</a>
        <nav aria-label="Store panel" class="grid gap-1">
            @foreach ($menu as [$route, $label, $icon])
                @if (in_array($route, $locked, true))<span class="flex items-center gap-3 min-h-[46px] px-3.5 rounded-2xl font-display font-medium text-[15px] text-mute opacity-60" title="Not in your plan"><x-icon :name="$icon" /><span>{{ $label }}</span><x-icon name="square-lock-02" class="ml-auto" /><span class="sr-only">Not in your plan</span></span>@continue @endif
                <a href="{{ route($route) }}" @if (request()->routeIs($route)) aria-current="page" @endif class="flex items-center gap-3 min-h-[46px] px-3.5 rounded-2xl font-display font-medium text-[15px] {{ request()->routeIs($route) ? 'bg-lav text-bluetext' : 'text-mute hover:bg-lav/60 hover:text-ink' }}"><x-icon :name="$icon" /><span>{{ $label }}</span>@if ($route === 'store.alerts' && $alerts)<span class="ml-auto rounded-full bg-blue text-blueink text-xs px-2 py-0.5">{{ $alerts }}</span>@endif</a>
            @endforeach
        </nav>
    </aside>
    <div class="min-w-0 p-4 md:p-6 pb-24 md:pb-6 grid grid-cols-1 gap-5 content-start">
        <header class="print:!hidden flex items-center gap-3 flex-wrap">
            <a href="{{ route('store.dashboard') }}" class="md:hidden min-w-0 max-md:[&_img]:max-w-[104px] max-md:[&>span]:max-w-[104px]">@include('partner.store-logo')</a>
            <span class="inline-flex items-center min-h-11 rounded-full bg-paper px-3 md:px-5 font-display font-medium text-[13px] md:text-[15px] text-bluetext shadow-sm whitespace-nowrap">{{ $planName }} · V-{{ config('app.version') }}</span>
            @if ($ps && ($end = $ps->expiryNotice()))@include('partials.expiry-notice', ['store' => $ps])@endif
            <div class="flex items-center gap-1.5 md:gap-2 ml-auto">
                <button type="button" id="panelTheme" data-no-busy aria-label="Change theme" title="Change theme" class="w-11 h-11 rounded-full border border-line bg-paper text-ink grid place-items-center cursor-pointer"><x-icon name="moon-02" /></button>
                <details id="profileMenu" class="relative">
                    <summary aria-label="Account menu" class="list-none [&::-webkit-details-marker]:hidden w-11 h-11 rounded-full border border-line bg-paper overflow-hidden grid place-items-center cursor-pointer">
                        @if ($favicon)<img src="{{ $favicon }}" alt="{{ $ps->store_name }}" class="w-full h-full object-contain">@else<span class="font-display font-semibold text-bluetext">{{ mb_strtoupper(mb_substr($ps?->store_name ?? 'M', 0, 1)) }}</span>@endif
                    </summary>
                    <div class="absolute right-0 top-[52px] z-50 w-52 rounded-2xl border border-line bg-paper p-2 grid gap-1">
                        <a href="{{ route('store.account') }}" class="flex items-center gap-3 min-h-11 px-3 rounded-xl text-[15px] text-ink hover:bg-lav"><x-icon name="square-lock-02" />Password and security</a>
                        <a href="{{ route('store.setup') }}" class="flex items-center gap-3 min-h-11 px-3 rounded-xl text-[15px] text-ink hover:bg-lav"><x-icon name="user" />Edit profile</a>
                        <button type="button" data-theme-switch data-no-busy class="flex items-center gap-3 min-h-11 px-3 rounded-xl text-[15px] text-ink hover:bg-lav cursor-pointer"><x-icon name="paint-board" />Theme change</button>
                        <form method="post" action="{{ route('partner.logout') }}">@csrf<button type="submit" class="w-full flex items-center gap-3 min-h-11 px-3 rounded-xl text-[15px] text-danger hover:bg-lav cursor-pointer"><x-icon name="logout-01" />Log out</button></form>
                    </div>
                </details>
            </div>
        </header>
        @if (session('support_store'))
        <div role="status" class="print:!hidden flex items-center gap-3 flex-wrap rounded-2xl bg-danger/10 text-danger text-sm px-4 py-3"><span class="flex-1">Support session. The owner allowed this. Your actions are on their record.</span>
            <form method="post" action="{{ route('partner.logout') }}">@csrf<button class="btn btn-sm border border-danger/40 bg-paper text-danger">End session</button></form></div>
        @endif
        <main class="min-w-0">@yield('content')</main>
    </div>
</div>
<nav aria-label="Store panel" class="print:!hidden md:hidden fixed bottom-0 inset-x-0 z-40 bg-paper border-t border-line grid grid-flow-col auto-cols-[minmax(68px,1fr)] overflow-x-auto px-2 pt-1.5 pb-[max(0.5rem,env(safe-area-inset-bottom))]">
    @foreach ($menu as [$route, $label, $icon])
        @if (in_array($route, $locked, true))<span class="flex flex-col items-center justify-center gap-0.5 min-h-[52px] rounded-2xl text-[11px] font-semibold text-mute opacity-50" title="Not in your plan"><x-icon name="square-lock-02" /><span>{{ $label }}</span></span>@continue @endif
        <a href="{{ route($route) }}" @if (request()->routeIs($route)) aria-current="page" @endif class="flex flex-col items-center justify-center gap-0.5 min-h-[52px] rounded-2xl text-[11px] font-semibold {{ request()->routeIs($route) ? 'bg-lav text-bluetext' : 'text-mute' }}"><x-icon :name="$icon" /><span>{{ $label }}</span></a>
    @endforeach
</nav>
</body>
</html>
