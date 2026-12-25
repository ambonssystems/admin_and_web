<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>Ambons Admin — Content Panel</title>
    <link rel="icon" id="admFaviconLink" href="{{ $site->brand['favicon_url'] ?? '' }}">
    @include('partials.fonts')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('partials.theme-vars')
</head>
<body class="bg-lav/50 text-ink font-body antialiased min-h-screen">

    {{-- LOGIN VIEW (Zero-reload AJAX) --}}
    @unless ($authenticated)
    <section id="admLogin" @class(['relative overflow-hidden min-h-screen flex flex-col bg-paper p-4 sm:p-6 [--art-h:clamp(190px,38svh,340px)]'])>
        <x-login-art />
        <div class="relative z-10 flex-1 grid place-items-center py-6 px-2 pb-[var(--art-h)]">
            <form id="admLoginForm" data-art-card autocomplete="off" class="w-full max-w-[400px] rounded-[28px] border border-line bg-paper p-7 sm:p-8 shadow-sm grid gap-4">
                <x-login-logo />
                <h2 class="font-display font-medium text-[28px] text-ink">Admin Login</h2>
                <div id="loginStep1" class="grid gap-4">
                <label class="grid gap-1.5 text-sm font-medium text-mute">
                    <span>Email</span>
                    <input id="loginEmail" type="email" autocomplete="username" required class="h-[46px] rounded-2xl border border-line bg-lav/40 px-4 text-base text-ink focus:border-blue focus:bg-paper focus:outline-none">
                </label>
                <label class="grid gap-1.5 text-sm font-medium text-mute">
                    <span>Password</span>
                    <input id="loginPass" type="password" placeholder="Enter your password" autocomplete="current-password" required class="h-[46px] rounded-2xl border border-line bg-lav/40 px-4 text-base text-ink focus:border-blue focus:bg-paper focus:outline-none">
                </label>
                </div>
                <div id="loginStep2" class="hidden grid gap-3">
                    <p class="text-sm text-mute">Open your authenticator app and enter the 6-digit code. You can also use one of your backup codes.</p>
                    <label class="grid gap-1.5 text-sm font-medium text-mute">
                        <span>Verification code</span>
                        <input id="loginCode" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="14" placeholder="123456" class="h-[46px] rounded-2xl border border-line bg-lav/40 px-4 text-base tracking-[0.25em] text-ink focus:border-blue focus:bg-paper focus:outline-none">
                    </label>
                    <label class="inline-flex items-center gap-2.5 text-sm text-ink cursor-pointer select-none"><input id="loginRemember" type="checkbox" class="w-4 h-4 accent-blue"><span>Remember this device for 30 days</span></label>
                    <button type="button" id="loginBack" class="justify-self-start text-sm text-bluetext hover:underline cursor-pointer">Use a different account</button>
                </div>
                <p id="loginErr" class="hidden text-sm font-medium text-danger bg-danger/10 rounded-xl px-3 py-2"></p>
                <x-admin-button type="submit" id="loginSubmit" variant="primary" class="w-full min-h-[48px] text-base">
                    Sign in
                </x-admin-button>
                <div class="flex items-center justify-between pt-2 border-t border-line text-xs text-mute">
                    <span>Protected Admin Area</span>
                </div>
            </form>
        </div>
    </section>
    @endunless

    {{-- ADMIN SHELL (Main Tab: Ambons ONLY — clean & uncluttered) --}}
    @if ($authenticated)
    <div id="admShell" @class(['md:grid md:grid-cols-[248px_minmax(0,1fr)] min-h-screen'])>
        {{-- Desktop Left Sidebar (hidden on mobile < md) --}}
        <aside class="hidden md:flex flex-col sticky top-4 h-[calc(100vh-32px)] ml-4 my-4 rounded-[26px] border border-line bg-paper p-4 gap-2 shadow-xs">
            <a href="/admin" id="admSideBrand" class="px-2.5 pt-1 pb-4 border-b border-line">
                <x-brand-logo :brand="$site->brand ?? []" :max-h="48" :max-w="180" :word-size="25" fallback-slogan="Admin Panel" />
            </a>

            <nav aria-label="Admin navigation" class="grid gap-1 pt-2">
                <button
                    type="button"
                    data-main-tab="ambons"
                    aria-current="page"
                    class="flex items-center gap-3 w-full min-h-[46px] px-3.5 rounded-2xl bg-lav text-bluetext font-display font-medium text-[15px] cursor-pointer transition-colors"
                >
                    <x-icon name="globe-02" size="text-[20px]" />
                    <span>Ambons</span>
                    <span id="sideLeadsBadge" class="hidden ml-auto text-xs font-semibold bg-blue text-blueink rounded-full px-2 py-0.5">0</span>
                </button>
                <button
                    type="button"
                    data-main-tab="marketing"
                    aria-current="false"
                    class="flex items-center gap-3 w-full min-h-[46px] px-3.5 rounded-2xl text-mute font-display font-medium text-[15px] hover:bg-lav/60 hover:text-ink cursor-pointer transition-colors"
                >
                    <x-icon name="sparkles" size="text-[20px]" />
                    <span>Marketing</span>
                </button>
                <button
                    type="button"
                    data-main-tab="partners"
                    aria-current="false"
                    class="flex items-center gap-3 w-full min-h-[46px] px-3.5 rounded-2xl text-mute font-display font-medium text-[15px] hover:bg-lav/60 hover:text-ink cursor-pointer transition-colors"
                >
                    <x-icon name="user-group" size="text-[20px]" />
                    <span>Partners</span>
                    <span data-pt-newdot hidden class="ml-auto min-w-[20px] h-5 px-1.5 rounded-full bg-danger text-blueink text-[11px] font-medium inline-flex items-center justify-center"></span>
                </button>
                <button
                    type="button"
                    data-main-tab="stores"
                    aria-current="false"
                    class="flex items-center gap-3 w-full min-h-[46px] px-3.5 rounded-2xl text-mute font-display font-medium text-[15px] hover:bg-lav/60 hover:text-ink cursor-pointer transition-colors"
                >
                    <x-icon name="store-01" size="text-[20px]" />
                    <span>Stores</span>
                    <span data-pl-badge hidden class="ml-auto min-w-[20px] h-5 px-1.5 rounded-full bg-danger text-blueink text-[11px] font-medium inline-flex items-center justify-center"></span>
                </button>
                <button
                    type="button"
                    data-main-tab="plans"
                    aria-current="false"
                    class="flex items-center gap-3 w-full min-h-[46px] px-3.5 rounded-2xl text-mute font-display font-medium text-[15px] hover:bg-lav/60 hover:text-ink cursor-pointer transition-colors"
                >
                    <x-icon name="money-bag-02" size="text-[20px]" />
                    <span>Plans</span>
                </button>
                <button
                    type="button"
                    data-main-tab="help"
                    aria-current="false"
                    class="flex items-center gap-3 w-full min-h-[46px] px-3.5 rounded-2xl text-mute font-display font-medium text-[15px] hover:bg-lav/60 hover:text-ink cursor-pointer transition-colors"
                >
                    <x-icon name="customer-support" size="text-[20px]" />
                    <span class="whitespace-nowrap">Customer Help</span>
                    <span data-help-badge hidden class="ml-auto min-w-[20px] h-5 px-1.5 rounded-full bg-danger text-blueink text-[11px] font-medium inline-flex items-center justify-center"></span>
                </button>
                <button
                    type="button"
                    data-main-tab="builder"
                    aria-current="false"
                    class="flex items-center gap-3 w-full min-h-[46px] px-3.5 rounded-2xl text-mute font-display font-medium text-[15px] hover:bg-lav/60 hover:text-ink cursor-pointer transition-colors"
                >
                    <x-icon name="layout-01" size="text-[20px]" />
                    <span class="whitespace-nowrap">Website Builder</span>
                </button>
                <button
                    type="button"
                    data-main-tab="security"
                    aria-current="false"
                    class="flex items-center gap-3 w-full min-h-[46px] px-3.5 rounded-2xl text-mute font-display font-medium text-[15px] hover:bg-lav/60 hover:text-ink cursor-pointer transition-colors"
                >
                    <x-icon name="security-check" size="text-[20px]" />
                    <span class="whitespace-nowrap">Security</span>
                </button>
                <button
                    type="button"
                    data-main-tab="scaling"
                    aria-current="false"
                    class="flex items-center gap-3 w-full min-h-[46px] px-3.5 rounded-2xl text-mute font-display font-medium text-[15px] hover:bg-lav/60 hover:text-ink cursor-pointer transition-colors"
                >
                    <x-icon name="chart-increase" size="text-[20px]" />
                    <span class="whitespace-nowrap">Scaling</span>
                </button>
            </nav>

            <div class="mt-auto grid gap-1.5 border-t border-line pt-3">
                <button type="button" data-open-modal="adminProfileModal" class="flex items-center gap-2.5 w-full p-2 rounded-2xl border border-line bg-lav/25 hover:border-blue text-left cursor-pointer transition-colors">
                    <div id="sideAdminAvatar" class="w-9 h-9 rounded-full {{ empty($adminUser?->avatar_path) ? 'bg-blue text-blueink' : '' }} font-display font-semibold text-xs grid place-items-center overflow-hidden shrink-0">
                        @if (!empty($adminUser?->avatar_path))
                            <img src="{{ $adminUser->avatar_path }}" alt="Admin" class="w-full h-full object-contain">
                        @else
                            {{ strtoupper(substr($adminUser->name ?? 'A', 0, 1)) }}
                        @endif
                    </div>
                    <div class="min-w-0 flex-1">
                        <b id="sideAdminName" class="block text-xs font-display font-semibold text-ink truncate">{{ $adminUser->name ?? 'Ambons Admin' }}</b>
                        <span id="sideAdminRole" class="block text-[11px] text-mute truncate">{{ $adminUser->role ?? 'Super Admin' }}</span>
                    </div>
                </button>
            </div>
        </aside>

        {{-- Right Workspace --}}
        <div class="min-w-0 flex flex-col">
            {{-- Mobile Topbar (< md) --}}
            <header class="md:hidden sticky top-0 z-40 bg-paper/95 backdrop-blur-md border-b border-line px-4 h-14 flex items-center justify-between gap-2">
                <div id="admMobBrand">
                    <x-brand-logo :brand="$site->brand ?? []" :max-h="30" :max-w="150" :word-size="22" fallback-slogan="Admin Panel" />
                </div>
                <div class="flex items-center gap-2">
                    <a href="/" target="_blank" rel="noopener" aria-label="View website" class="w-11 h-11 rounded-full bg-paper text-ink grid place-items-center">
                        <x-icon name="globe-02" size="text-[18px]" />
                    </a>
                    <button type="button" id="admThemeMob" aria-label="Toggle theme" class="w-11 h-11 rounded-full bg-paper text-ink grid place-items-center cursor-pointer">
                        <x-icon name="moon-02" size="text-[18px]" />
                    </button>
                    <x-admin-menu :logo="$site->brand['favicon_url'] ?? null" />
                </div>
            </header>

            {{-- Main Content Area (full width on desktop, pb-24 on mobile for fixed bottom nav) --}}
            <main class="flex-1 w-full px-4 sm:px-6 lg:px-8 pt-6 pb-24 md:pb-12 space-y-5">
                <x-admin-topbar :logo="$site->brand['favicon_url'] ?? null" />
                <div id="mainTab-ambons" class="space-y-5">
                {{-- Header Row --}}
                <div class="flex items-center justify-between gap-3 flex-wrap">
                    <div>
                        <h1 class="font-display font-semibold text-[26px] sm:text-[32px] leading-tight text-ink">Ambons Website</h1>
                        <p class="text-sm text-mute mt-0.5">Edit any section below — changes go live on your Ambons homepage instantly via AJAX.</p>
                    </div>
                </div>

                {{-- Sub-section Pills inside Ambons tab (Zero-reload AJAX switch) --}}
                <div id="secTabs" role="tablist" class="flex gap-2 overflow-x-auto md:flex-wrap no-scrollbar pb-1">
                    <button type="button" role="tab" data-sec="brand_hero" aria-selected="true" class="sec-pill shrink-0 inline-flex items-center gap-2 min-h-[42px] px-4 rounded-full text-sm font-display font-medium cursor-pointer bg-blue text-blueink">
                        <x-icon name="home-01" size="text-[17px]" /><span>Brand &amp; Hero</span>
                    </button>
                    <button type="button" role="tab" data-sec="colors" aria-selected="false" class="sec-pill shrink-0 inline-flex items-center gap-2 min-h-[42px] px-4 rounded-full text-sm font-display font-medium cursor-pointer border border-line bg-paper text-ink">
                        <x-icon name="paint-board" size="text-[17px]" /><span>UI &amp; Font Colors</span>
                    </button>
                    <button type="button" role="tab" data-sec="marquee" aria-selected="false" class="sec-pill shrink-0 inline-flex items-center gap-2 min-h-[42px] px-4 rounded-full text-sm font-display font-medium cursor-pointer border border-line bg-paper text-ink">
                        <x-icon name="layers-01" size="text-[17px]" /><span>Marquee Fields</span>
                    </button>
                    <button type="button" role="tab" data-sec="services" aria-selected="false" class="sec-pill shrink-0 inline-flex items-center gap-2 min-h-[42px] px-4 rounded-full text-sm font-display font-medium cursor-pointer border border-line bg-paper text-ink">
                        <x-icon name="grid-view" size="text-[17px]" /><span>What We Build</span>
                    </button>
                    <button type="button" role="tab" data-sec="how" aria-selected="false" class="sec-pill shrink-0 inline-flex items-center gap-2 min-h-[42px] px-4 rounded-full text-sm font-display font-medium cursor-pointer border border-line bg-paper text-ink">
                        <x-icon name="settings-01" size="text-[17px]" /><span>How We Work</span>
                    </button>
                    <button type="button" role="tab" data-sec="contact_footer" aria-selected="false" class="sec-pill shrink-0 inline-flex items-center gap-2 min-h-[42px] px-4 rounded-full text-sm font-display font-medium cursor-pointer border border-line bg-paper text-ink">
                        <x-icon name="call" size="text-[17px]" /><span>Contact &amp; Footer</span>
                    </button>
                    <button type="button" role="tab" data-sec="pages" aria-selected="false" class="sec-pill shrink-0 inline-flex items-center gap-2 min-h-[42px] px-4 rounded-full text-sm font-display font-medium cursor-pointer border border-line bg-paper text-ink">
                        <x-icon name="license" size="text-[17px]" /><span>Policy &amp; Pages</span>
                    </button>
                    <button type="button" role="tab" data-sec="chat_leads" aria-selected="false" class="sec-pill shrink-0 inline-flex items-center gap-2 min-h-[42px] px-4 rounded-full text-sm font-display font-medium cursor-pointer border border-line bg-paper text-ink">
                        <x-icon name="notification-02" size="text-[17px]" /><span>Chat &amp; Leads</span>
                        <span id="pillLeadsBadge" class="hidden text-xs font-semibold bg-blue text-blueink rounded-full px-1.5 py-0.5">0</span>
                    </button>
                    <button type="button" role="tab" data-sec="otp" aria-selected="false" class="sec-pill shrink-0 inline-flex items-center gap-2 min-h-[42px] px-4 rounded-full text-sm font-display font-medium cursor-pointer border border-line bg-paper text-ink">
                        <x-icon name="key-01" size="text-[17px]" /><span>OTP &amp; Test setup</span>
                    </button>
                </div>

                {{-- 1. BRAND, SEO & HERO --}}
                <div id="panel-brand_hero" class="space-y-5">
                    <div class="ab-wide grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_220px] gap-5 items-stretch">
                        <x-admin-card title="Logo & Favicon" subtitle="Header/Admin logo, separate dark-footer logo, and browser favicon — all in one row">
                        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-[repeat(3,minmax(0,1fr))_minmax(0,0.75fr)] gap-4">
                            {{-- 1. Brand Logo (Header & Admin) --}}
                            <div class="rounded-2xl border border-line bg-lav/25 p-4 space-y-3 flex flex-col">
                                <div class="flex items-center justify-between gap-2">
                                    <b class="font-display text-sm font-semibold text-ink">1. Header &amp; Admin Logo</b>
                                    <button type="button" id="removeLogoBtn" title="Remove" aria-label="Remove" class="hidden w-9 h-9 shrink-0 place-items-center rounded-full border bg-paper cursor-pointer border-danger/40 text-danger hover:border-danger"><i class="hgi-stroke hgi-delete-02 text-[18px] leading-none pointer-events-none" aria-hidden="true"></i></button>
                                </div>
                                <div id="logoPreviewBox" class="min-h-[80px] rounded-xl border border-dashed border-line bg-paper p-3 flex items-center justify-center">
                                    <span class="text-xs text-mute text-center">Using text wordmark (PNG / SVG / WebP)</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <input type="file" id="logoFileInput" accept="image/png,image/jpeg,image/webp" hidden>
                                    <x-admin-button id="uploadLogoBtn" variant="primary" icon="upload-01" class="!min-h-[38px] !px-3.5 text-xs">Upload Logo</x-admin-button>
                                </div>
                                <div class="mt-auto pt-2 border-t border-line/70 space-y-1.5">
                                    <div class="flex items-center justify-between text-xs font-semibold text-mute">
                                        <span>Size</span>
                                        <span id="logoSizeLabel" class="font-mono font-semibold text-ink">36px</span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <input id="bLogoHeight" type="range" min="20" max="80" step="2" value="36" class="flex-1 accent-blue cursor-pointer">
                                        <x-admin-button id="saveLogoSizeBtn" icon="tick-02" class="!min-h-[34px] !px-3 text-xs">Save</x-admin-button>
                                    </div>
                                </div>
                            </div>

                            {{-- 2. Separate Footer Logo (Dark Background) --}}
                            <div class="rounded-2xl border border-line bg-lav/25 p-4 space-y-3 flex flex-col">
                                <div class="flex items-center justify-between gap-2">
                                    <b class="font-display text-sm font-semibold text-ink">2. Footer Logo</b>
                                    <button type="button" id="removeFooterLogoBtn" title="Remove" aria-label="Remove" class="hidden w-9 h-9 shrink-0 place-items-center rounded-full border bg-paper cursor-pointer border-danger/40 text-danger hover:border-danger"><i class="hgi-stroke hgi-delete-02 text-[18px] leading-none pointer-events-none" aria-hidden="true"></i></button>
                                </div>
                                <div id="footerLogoPreviewBox" class="min-h-[80px] rounded-xl border border-dashed border-footerink/20 bg-night p-3 flex items-center justify-center">
                                    <span class="text-xs text-footerink/60 text-center">Falls back to main logo if empty</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <input type="file" id="footerLogoFileInput" accept="image/png,image/jpeg,image/webp" hidden>
                                    <x-admin-button id="uploadFooterLogoBtn" variant="primary" icon="upload-01" class="!min-h-[38px] !px-3.5 text-xs">Upload Footer Logo</x-admin-button>
                                </div>
                                <div class="mt-auto pt-2 border-t border-line/70 space-y-1.5">
                                    <div class="flex items-center justify-between text-xs font-semibold text-mute">
                                        <span>Footer Size</span>
                                        <span id="footerLogoSizeLabel" class="font-mono font-semibold text-ink">36px</span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <input id="bFooterLogoHeight" type="range" min="20" max="80" step="2" value="36" class="flex-1 accent-blue cursor-pointer">
                                        <x-admin-button id="saveFooterLogoSizeBtn" icon="tick-02" class="!min-h-[34px] !px-3 text-xs">Save</x-admin-button>
                                    </div>
                                </div>
                            </div>

                            {{-- 3. Login & sign up page logo (one logo for every login/signup page) --}}
                            <div class="rounded-2xl border border-line bg-lav/25 p-4 space-y-3 flex flex-col">
                                <div class="flex items-center justify-between gap-2">
                                    <b class="font-display text-sm font-semibold text-ink">3. Login Page Logo</b>
                                    <button type="button" id="removeLoginLogoBtn" title="Remove" aria-label="Remove" class="hidden w-9 h-9 shrink-0 place-items-center rounded-full border bg-paper cursor-pointer border-danger/40 text-danger hover:border-danger"><i class="hgi-stroke hgi-delete-02 text-[18px] leading-none pointer-events-none" aria-hidden="true"></i></button>
                                </div>
                                <div id="loginLogoPreviewBox" class="min-h-[80px] rounded-xl border border-dashed border-line bg-paper p-3 flex items-center justify-center">
                                    <span class="text-xs text-mute text-center">Using the text Ambons Systems</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <input type="file" id="loginLogoFileInput" accept="image/png,image/jpeg,image/webp" hidden>
                                    <x-admin-button id="uploadLoginLogoBtn" variant="primary" class="!min-h-[38px] !px-3.5 text-xs">Upload Login Logo</x-admin-button>
                                </div>
                                <div class="mt-auto pt-2 border-t border-line/70 space-y-1.5">
                                    <div class="flex items-center justify-between text-xs font-semibold text-mute"><span>Logo size</span><span id="loginLogoMobLabel" class="font-mono font-semibold text-ink">28px</span></div>
                                    <div class="flex items-center gap-2">
                                        <input id="loginLogoMobH" type="range" min="16" max="56" step="2" value="28" class="flex-1 accent-blue cursor-pointer">
                                        <x-admin-button id="saveLoginLogoMobBtn" class="!min-h-[34px] !px-3 text-xs">Save</x-admin-button>
                                    </div>
                                    <div id="loginLogoMobPreview" class="rounded-lg border border-line bg-paper px-3 py-2 flex items-center min-h-[40px]" aria-label="Preview"></div>
                                    <p class="text-[11px] text-mute">Used on every login and sign up page. PNG at 2x.</p>
                                </div>
                            </div>

                            {{-- 4. Browser Favicon (last, narrow, square preview) --}}
                            <div class="rounded-2xl border border-line bg-lav/25 p-4 space-y-3 flex flex-col">
                                <div class="flex items-center justify-between gap-2">
                                    <b class="font-display text-sm font-semibold text-ink">4. Browser Favicon</b>
                                    <button type="button" id="removeFaviconBtn" title="Remove" aria-label="Remove" class="hidden w-9 h-9 shrink-0 place-items-center rounded-full border bg-paper cursor-pointer border-danger/40 text-danger hover:border-danger"><i class="hgi-stroke hgi-delete-02 text-[18px] leading-none pointer-events-none" aria-hidden="true"></i></button>
                                </div>
                                <div id="faviconPreviewBox" class="aspect-square w-full max-w-[150px] mx-auto rounded-xl border border-dashed border-line bg-paper p-3 flex items-center justify-center gap-3">
                                    <span class="text-xs text-mute text-center">No custom favicon uploaded yet</span>
                                </div>
                                <div class="flex items-center gap-2 mt-auto">
                                    <input type="file" id="faviconFileInput" accept=".ico,image/x-icon,image/png,image/webp" hidden>
                                    <x-admin-button id="uploadFaviconBtn" variant="primary" class="!min-h-[38px] !px-3.5 text-xs">Upload Favicon</x-admin-button>
                                </div>
                                <p class="text-[11px] text-mute pt-2 border-t border-line/70">ICO, PNG, SVG (32×32 or 64×64)</p>
                            </div>
                        </div>
                    </x-admin-card>
                        <x-admin-card title="Logo slogan" class="!p-4">
                            <x-slot:header>
                                <x-toggle id="sgShow" label="Show" />
                                <x-admin-button id="sgSave" variant="primary" icon="tick-02" class="!min-h-[34px] !px-3 text-xs">Save</x-admin-button>
                            </x-slot:header>
                            <div class="grid gap-3.5">
                                <div class="rounded-xl border border-line bg-paper min-h-[84px] px-3 py-3 flex items-center overflow-hidden"><div id="sgPreview" class="min-w-0 max-w-full"></div></div>
                                <label class="grid gap-1 text-xs font-medium text-mute"><span>Slogan text</span><input id="sgText" maxlength="40" placeholder="Systems" class="h-[38px] rounded-xl border border-line bg-paper px-3 text-sm text-ink focus:border-blue focus:outline-none w-full"></label>
                                <div class="grid gap-1.5 text-xs font-medium text-mute"><span>Position</span><div class="flex flex-wrap gap-1.5"><button type="button" data-sg-position="above" class="inline-flex items-center justify-center min-h-[28px] px-2.5 rounded-full border border-line text-[11px] font-medium cursor-pointer">Up</button><button type="button" data-sg-position="below" class="inline-flex items-center justify-center min-h-[28px] px-2.5 rounded-full border border-line text-[11px] font-medium cursor-pointer">Down</button></div></div>
                                <div class="grid gap-1.5 text-xs font-medium text-mute"><span>Alignment</span><div class="flex flex-wrap gap-1.5"><button type="button" data-sg-align="left" class="inline-flex items-center justify-center min-h-[28px] px-2.5 rounded-full border border-line text-[11px] font-medium cursor-pointer">Left</button><button type="button" data-sg-align="center" class="inline-flex items-center justify-center min-h-[28px] px-2.5 rounded-full border border-line text-[11px] font-medium cursor-pointer">Center</button><button type="button" data-sg-align="right" class="inline-flex items-center justify-center min-h-[28px] px-2.5 rounded-full border border-line text-[11px] font-medium cursor-pointer">Right</button></div></div>
                                <div class="grid gap-1.5 text-xs font-medium text-mute">
                                    <div class="flex items-center justify-between"><span>Font size</span><span id="sgPxLabel" class="font-mono text-ink">11px</span></div>
                                    <input id="sgPx" type="range" min="9" max="20" step="1" value="11" class="w-full accent-blue cursor-pointer">
                                </div>
                            </div>
                        </x-admin-card>
                    </div>
                    <x-admin-card id="cldCard" title="Cloudinary" subtitle="Logos, favicon, banners and other site images are stored on Cloudinary in their original size. ID documents and people's photos always stay on our server.">
                        <x-slot:header>
                            <span id="cldState" class="text-xs text-mute"></span>
                        </x-slot:header>
                        <form id="cldForm" class="grid grid-cols-1 sm:grid-cols-2 gap-4" autocomplete="off">
                            <label class="grid gap-1 text-xs font-medium text-mute"><span>Cloud name</span><input id="cldCloud" maxlength="80" class="h-[42px] rounded-xl bg-lav/40 px-3 text-sm text-ink focus:outline-none focus:ring-2 focus:ring-blue/40 w-full"></label>
                            <label class="grid gap-1 text-xs font-medium text-mute"><span>Folder</span><input id="cldFolder" maxlength="60" placeholder="ambons" class="h-[42px] rounded-xl bg-lav/40 px-3 text-sm text-ink focus:outline-none focus:ring-2 focus:ring-blue/40 w-full"></label>
                            <label class="grid gap-1 text-xs font-medium text-mute"><span>API key</span><input id="cldKey" maxlength="80" class="h-[42px] rounded-xl bg-lav/40 px-3 text-sm text-ink focus:outline-none focus:ring-2 focus:ring-blue/40 w-full"></label>
                            <label class="grid gap-1 text-xs font-medium text-mute"><span>API secret</span><input id="cldSecret" type="password" maxlength="120" autocomplete="new-password" class="h-[42px] rounded-xl bg-lav/40 px-3 text-sm text-ink focus:outline-none focus:ring-2 focus:ring-blue/40 w-full"></label>
                            <p id="cldMsg" class="sm:col-span-2 text-xs text-mute min-h-[16px]" role="status"></p>
                            <div class="sm:col-span-2 flex flex-wrap justify-end gap-2">
                                <x-admin-button id="cldTest" class="!min-h-[38px] !px-4 text-xs">Test connection</x-admin-button>
                                <x-admin-button id="cldSave" variant="primary" class="!min-h-[38px] !px-4 text-xs">Save</x-admin-button>
                            </div>
                        </form>
                    </x-admin-card>
                    <x-admin-card title="Header &amp; Brand Identity" subtitle="Wordmark, navigation labels and top CTA button">
                        <form id="formBrand" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="sm:col-span-2 flex items-center justify-between gap-3 rounded-xl bg-lav/40 px-3.5 py-3">
                                <span class="grid gap-0.5"><span class="text-sm font-medium text-ink">Doodle animations on the website</span><span class="text-xs text-mute">Small stick-figure gags and the rotating headline. Off for everyone when this is switched off. Saves at once.</span></span>
                                <x-toggle id="bDoodle" label="" />
                            </div>
                            <label class="grid gap-1 text-xs font-semibold text-mute"><span>Wordmark</span><input id="bWordmark" class="h-[44px] rounded-xl border border-line bg-lav/35 px-3.5 text-sm text-ink focus:border-blue focus:bg-paper focus:outline-none"></label>
                            <label class="grid gap-1 text-xs font-semibold text-mute"><span>Submark</span><input id="bSubmark" class="h-[44px] rounded-xl border border-line bg-lav/35 px-3.5 text-sm text-ink focus:border-blue focus:bg-paper focus:outline-none"></label>
                            <label class="grid gap-1 text-xs font-semibold text-mute"><span>Highlight Pill Label (blank to hide)</span><input id="bNavHiLabel" class="h-[44px] rounded-xl border border-line bg-lav/35 px-3.5 text-sm text-ink focus:border-blue focus:bg-paper focus:outline-none"></label>
                            <label class="grid gap-1 text-xs font-semibold text-mute"><span>Highlight Pill URL</span><input id="bNavHiUrl" class="h-[44px] rounded-xl border border-line bg-lav/35 px-3.5 text-sm text-ink focus:border-blue focus:bg-paper focus:outline-none"></label>
                            <label class="grid gap-1 text-xs font-semibold text-mute"><span>Nav: Services Label</span><input id="bNavSrv" class="h-[44px] rounded-xl border border-line bg-lav/35 px-3.5 text-sm text-ink focus:border-blue focus:bg-paper focus:outline-none"></label>
                            <label class="grid gap-1 text-xs font-semibold text-mute"><span>Nav: How We Work Label</span><input id="bNavHow" class="h-[44px] rounded-xl border border-line bg-lav/35 px-3.5 text-sm text-ink focus:border-blue focus:bg-paper focus:outline-none"></label>
                            <label class="grid gap-1 text-xs font-semibold text-mute"><span>Nav: Contact Label</span><input id="bNavCon" class="h-[44px] rounded-xl border border-line bg-lav/35 px-3.5 text-sm text-ink focus:border-blue focus:bg-paper focus:outline-none"></label>
                            <label class="grid gap-1 text-xs font-semibold text-mute"><span>Nav: Become a partner Label</span><input id="bNavPartner" class="h-[44px] rounded-xl border border-line bg-lav/35 px-3.5 text-sm text-ink focus:border-blue focus:bg-paper focus:outline-none"></label>
                            <label class="grid gap-1 text-xs font-semibold text-mute"><span>Nav: Login button label</span><input id="bCtaLabel" class="h-[44px] rounded-xl border border-line bg-lav/35 px-3.5 text-sm text-ink focus:border-blue focus:bg-paper focus:outline-none"></label>
                            <div class="sm:col-span-2 flex justify-end">
                                <x-admin-button type="submit" variant="primary" icon="tick-02">Save Header &amp; Brand</x-admin-button>
                            </div>
                        </form>
                    </x-admin-card>

                    <x-admin-card title="Hero Section" subtitle="Main headline, intro paragraph, CTA buttons, drawing labels and 3 trust points">
                        <x-slot:header>
                            <x-toggle data-sec-toggle="hero" label="Show on website" />
                        </x-slot:header>
                        <form id="formHero" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <label class="sm:col-span-2 grid gap-1 text-xs font-semibold text-mute"><span>Hero Headline</span><input id="hHeadline" class="h-[44px] rounded-xl border border-line bg-lav/35 px-3.5 text-sm font-semibold text-ink focus:border-blue focus:bg-paper focus:outline-none"></label>
                            <label class="sm:col-span-2 grid gap-1 text-xs font-semibold text-mute"><span>Hero Subtitle</span><textarea id="hSubtitle" rows="3" class="rounded-xl border border-line bg-lav/35 p-3.5 text-sm text-ink focus:border-blue focus:bg-paper focus:outline-none"></textarea></label>
                            <label class="grid gap-1 text-xs font-semibold text-mute"><span>Primary Button Label</span><input id="hCta1" class="h-[44px] rounded-xl border border-line bg-lav/35 px-3.5 text-sm text-ink focus:border-blue focus:bg-paper focus:outline-none"></label>
                            <label class="grid gap-1 text-xs font-semibold text-mute"><span>Secondary Button Label</span><input id="hCta2" class="h-[44px] rounded-xl border border-line bg-lav/35 px-3.5 text-sm text-ink focus:border-blue focus:bg-paper focus:outline-none"></label>
                            <label class="grid gap-1 text-xs font-semibold text-mute"><span>Drawing Top Label</span><input id="hDrawLabel" class="h-[44px] rounded-xl border border-line bg-lav/35 px-3.5 text-sm text-ink focus:border-blue focus:bg-paper focus:outline-none"></label>
                            <label class="grid gap-1 text-xs font-semibold text-mute"><span>Drawing Browser URL</span><input id="hDrawUrl" class="h-[44px] rounded-xl border border-line bg-lav/35 px-3.5 text-sm text-ink focus:border-blue focus:bg-paper focus:outline-none"></label>
                            <label class="grid gap-1 text-xs font-semibold text-mute"><span>Mockup product price</span><input id="hDrawPrice" class="h-[44px] rounded-xl border border-line bg-lav/35 px-3.5 text-sm text-ink focus:border-blue focus:bg-paper focus:outline-none"></label>
                            <label class="grid gap-1 text-xs font-semibold text-mute"><span>Mockup property price</span><input id="hDrawProp" class="h-[44px] rounded-xl border border-line bg-lav/35 px-3.5 text-sm text-ink focus:border-blue focus:bg-paper focus:outline-none"></label>
                            <div class="sm:col-span-2 grid grid-cols-1 sm:grid-cols-3 gap-3 pt-1">
                                <label class="grid gap-1 text-xs font-semibold text-mute"><span>Highlight 1</span><input id="hHl0" class="h-[42px] rounded-xl border border-line bg-lav/35 px-3 text-sm text-ink"></label>
                                <label class="grid gap-1 text-xs font-semibold text-mute"><span>Highlight 2</span><input id="hHl1" class="h-[42px] rounded-xl border border-line bg-lav/35 px-3 text-sm text-ink"></label>
                                <label class="grid gap-1 text-xs font-semibold text-mute"><span>Highlight 3</span><input id="hHl2" class="h-[42px] rounded-xl border border-line bg-lav/35 px-3 text-sm text-ink"></label>
                                <label class="grid gap-1 text-xs font-semibold text-mute"><span>Highlight 4</span><input id="hHl3" class="h-[42px] rounded-xl border border-line bg-lav/35 px-3 text-sm text-ink"></label>
                            </div>
                            <div class="sm:col-span-2 flex justify-end">
                                <x-admin-button type="submit" variant="primary" icon="tick-02">Save Hero Section</x-admin-button>
                            </div>
                        </form>
                    </x-admin-card>

                    <x-admin-card title="Business & System Settings" subtitle="Control live server developer tools like the Admin Artisan Terminal">
                        <div class="flex items-center justify-between gap-4 flex-wrap">
                            <div>
                                <b class="block font-display text-sm font-semibold text-ink">Enable Live Admin Terminal</b>
                                <p class="text-xs text-mute">Show the 1:1 Terminal button in the header and allow running migration / cache / custom Artisan commands on live server.</p>
                            </div>
                            <label class="inline-flex items-center gap-2.5 cursor-pointer select-none">
                                <span id="sysTermToggleLabel" class="text-xs font-semibold text-success">Enabled</span>
                                <input type="checkbox" id="sysTerminalToggle" checked class="w-4 h-4 accent-blue cursor-pointer">
                            </label>
                        </div>
                    </x-admin-card>

                    <x-admin-card title="SEO Meta Tags" subtitle="Browser title and Google search description">
                        <form id="formSeo" class="grid gap-3.5">
                            <label class="grid gap-1 text-xs font-semibold text-mute"><span>Page Title</span><input id="sTitle" class="h-[44px] rounded-xl border border-line bg-lav/35 px-3.5 text-sm text-ink"></label>
                            <label class="grid gap-1 text-xs font-semibold text-mute"><span>Meta Description</span><textarea id="sDesc" rows="2" class="rounded-xl border border-line bg-lav/35 p-3.5 text-sm text-ink"></textarea></label>
                            <div class="flex justify-end">
                                <x-admin-button type="submit" variant="primary" icon="tick-02">Save SEO</x-admin-button>
                            </div>
                        </form>
                    </x-admin-card>
                </div>

                {{-- 1B. UI & FONT COLORS (30% Settings Left + 70% Real Live Website Preview Right) --}}
                <div id="panel-colors" class="hidden space-y-5">
                    {{-- Nested tabs: Ambons site + one tab per registered demo product (demo_products table, rendered by demos.js) --}}
                    <div id="cuTabs" role="tablist" class="flex items-center gap-1 overflow-x-auto no-scrollbar max-w-full w-fit rounded-full border border-line bg-lav/50 p-1">
                        <button type="button" role="tab" data-cu-tab="ambons" aria-selected="true" class="cu-tab shrink-0 min-h-[36px] px-4 rounded-full text-sm font-display font-medium cursor-pointer whitespace-nowrap bg-blue text-blueink">Ambons Systems website</button>
                        <span id="cuProductTabs" class="contents"></span>
                        <button type="button" id="cuAddProduct" aria-label="Add a demo product" class="shrink-0 w-9 h-9 rounded-full text-ink hover:bg-paper grid place-items-center cursor-pointer"><i class="hgi-stroke hgi-add-01 text-[18px]"></i></button>
                    </div>
                    <div id="cuPane-ambons">
                    <div class="grid grid-cols-1 lg:grid-cols-[minmax(300px,30%)_minmax(0,1fr)] gap-5 items-start">
                        {{-- LEFT 30%: Compact Color Controls --}}
                        <x-admin-card title="UI & Font Colors" subtitle="Auto-saves live to real website" class="lg:max-h-[calc(100vh-140px)] lg:overflow-y-auto">
                            <x-slot:header>
                                <div class="flex items-center gap-1.5">
                                    <x-admin-button id="resetColorsBtn" icon="refresh" class="!min-h-[34px] !px-2.5 text-xs">Reset</x-admin-button>
                                    <x-admin-button id="saveColorsTopBtn" variant="primary" icon="tick-02" class="!min-h-[34px] !px-3 text-xs">Save</x-admin-button>
                                </div>
                            </x-slot:header>

                            <div class="mb-4">
                                <p class="text-[11px] font-semibold uppercase tracking-wider text-mute mb-2">Quick Palettes</p>
                                <div id="colorPresetsGrid" class="grid grid-cols-2 gap-2"></div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div class="rounded-2xl border border-line bg-lav/15 p-3 space-y-2">
                                    <p class="text-[10px] font-semibold uppercase tracking-wider text-mute">Brand &amp; Buttons</p>
                                    <div class="grid gap-1.5">
                                        <label class="flex items-center gap-2 rounded-xl border border-line bg-paper px-2 py-1.5 cursor-pointer">
                                            <input type="color" data-theme-key="blue" class="w-7 h-7 rounded-md border-0 bg-transparent cursor-pointer shrink-0">
                                            <span class="min-w-0 flex-1"><b class="block text-[11px] font-semibold text-ink truncate">Primary Brand</b><small data-theme-hex="blue" class="block font-mono text-[10px] text-mute"></small></span>
                                        </label>
                                        <label class="flex items-center gap-2 rounded-xl border border-line bg-paper px-2 py-1.5 cursor-pointer">
                                            <input type="color" data-theme-key="blue_ink" class="w-7 h-7 rounded-md border-0 bg-transparent cursor-pointer shrink-0">
                                            <span class="min-w-0 flex-1"><b class="block text-[11px] font-semibold text-ink truncate">Button Text</b><small data-theme-hex="blue_ink" class="block font-mono text-[10px] text-mute"></small></span>
                                        </label>
                                        <label class="flex items-center gap-2 rounded-xl border border-line bg-paper px-2 py-1.5 cursor-pointer">
                                            <input type="color" data-theme-key="blue_text" class="w-7 h-7 rounded-md border-0 bg-transparent cursor-pointer shrink-0">
                                            <span class="min-w-0 flex-1"><b class="block text-[11px] font-semibold text-ink truncate">Link / Accent</b><small data-theme-hex="blue_text" class="block font-mono text-[10px] text-mute"></small></span>
                                        </label>
                                    </div>
                                </div>

                                <div class="rounded-2xl border border-line bg-lav/15 p-3 space-y-2">
                                    <p class="text-[10px] font-semibold uppercase tracking-wider text-mute">Fonts &amp; Background</p>
                                    <div class="grid gap-1.5">
                                        <label class="flex items-center gap-2 rounded-xl border border-line bg-paper px-2 py-1.5 cursor-pointer">
                                            <input type="color" data-theme-key="paper" class="w-7 h-7 rounded-md border-0 bg-transparent cursor-pointer shrink-0">
                                            <span class="min-w-0 flex-1"><b class="block text-[11px] font-semibold text-ink truncate">Page Background</b><small data-theme-hex="paper" class="block font-mono text-[10px] text-mute"></small></span>
                                        </label>
                                        <label class="flex items-center gap-2 rounded-xl border border-line bg-paper px-2 py-1.5 cursor-pointer">
                                            <input type="color" data-theme-key="ink" class="w-7 h-7 rounded-md border-0 bg-transparent cursor-pointer shrink-0">
                                            <span class="min-w-0 flex-1"><b class="block text-[11px] font-semibold text-ink truncate">Main Heading</b><small data-theme-hex="ink" class="block font-mono text-[10px] text-mute"></small></span>
                                        </label>
                                        <label class="flex items-center gap-2 rounded-xl border border-line bg-paper px-2 py-1.5 cursor-pointer">
                                            <input type="color" data-theme-key="mute" class="w-7 h-7 rounded-md border-0 bg-transparent cursor-pointer shrink-0">
                                            <span class="min-w-0 flex-1"><b class="block text-[11px] font-semibold text-ink truncate">Muted / Body</b><small data-theme-hex="mute" class="block font-mono text-[10px] text-mute"></small></span>
                                        </label>
                                    </div>
                                </div>

                                <div class="rounded-2xl border border-line bg-lav/15 p-3 space-y-2">
                                    <p class="text-[10px] font-semibold uppercase tracking-wider text-mute">Cards, Borders &amp; Grid</p>
                                    <div class="grid gap-1.5">
                                        <label class="flex items-center gap-2 rounded-xl border border-line bg-paper px-2 py-1.5 cursor-pointer">
                                            <input type="color" data-theme-key="lav" class="w-7 h-7 rounded-md border-0 bg-transparent cursor-pointer shrink-0">
                                            <span class="min-w-0 flex-1"><b class="block text-[11px] font-semibold text-ink truncate">Card Tint</b><small data-theme-hex="lav" class="block font-mono text-[10px] text-mute"></small></span>
                                        </label>
                                        <label class="flex items-center gap-2 rounded-xl border border-line bg-paper px-2 py-1.5 cursor-pointer">
                                            <input type="color" data-theme-key="line" class="w-7 h-7 rounded-md border-0 bg-transparent cursor-pointer shrink-0">
                                            <span class="min-w-0 flex-1"><b class="block text-[11px] font-semibold text-ink truncate">Borders &amp; Lines</b><small data-theme-hex="line" class="block font-mono text-[10px] text-mute"></small></span>
                                        </label>
                                        <label class="flex items-center gap-2 rounded-xl border border-line bg-paper px-2 py-1.5 cursor-pointer">
                                            <input type="color" data-theme-key="grid" class="w-7 h-7 rounded-md border-0 bg-transparent cursor-pointer shrink-0">
                                            <span class="min-w-0 flex-1"><b class="block text-[11px] font-semibold text-ink truncate">Hero Grid</b><small data-theme-hex="grid" class="block font-mono text-[10px] text-mute"></small></span>
                                        </label>
                                    </div>
                                </div>

                                <div class="rounded-2xl border border-line bg-lav/15 p-3 space-y-2">
                                    <p class="text-[10px] font-semibold uppercase tracking-wider text-mute">Footer</p>
                                    <div class="grid gap-1.5">
                                        <label class="flex items-center gap-2 rounded-xl border border-line bg-paper px-2 py-1.5 cursor-pointer">
                                            <input type="color" data-theme-key="night" class="w-7 h-7 rounded-md border-0 bg-transparent cursor-pointer shrink-0">
                                            <span class="min-w-0 flex-1"><b class="block text-[11px] font-semibold text-ink truncate">Footer Bg</b><small data-theme-hex="night" class="block font-mono text-[10px] text-mute"></small></span>
                                        </label>
                                        <label class="flex items-center gap-2 rounded-xl border border-line bg-paper px-2 py-1.5 cursor-pointer">
                                            <input type="color" data-theme-key="footer_ink" class="w-7 h-7 rounded-md border-0 bg-transparent cursor-pointer shrink-0">
                                            <span class="min-w-0 flex-1"><b class="block text-[11px] font-semibold text-ink truncate">Footer Font</b><small data-theme-hex="footer_ink" class="block font-mono text-[10px] text-mute"></small></span>
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-5 pt-3 border-t border-line">
                                <x-admin-button id="saveColorsBtn" variant="primary" icon="tick-02" class="w-full">Save Frontend Colors</x-admin-button>
                            </div>
                        </x-admin-card>

                        {{-- RIGHT 70%: Real Live Website Preview (iframe) --}}
                        <div class="rounded-[24px] border border-line bg-paper overflow-hidden shadow-xs flex flex-col">
                            <div class="px-4 py-3 border-b border-line bg-lav/30 flex items-center justify-between gap-3 flex-wrap">
                                <div class="flex items-center gap-2">
                                    <span class="w-2.5 h-2.5 rounded-full bg-danger"></span>
                                    <span class="w-2.5 h-2.5 rounded-full bg-warn"></span>
                                    <span class="w-2.5 h-2.5 rounded-full bg-success"></span>
                                    <span class="ml-2 text-xs font-mono text-mute">{{ url('/') }} — Live Real Website</span>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <button type="button" data-preview-mode="desktop" class="pv-mode-btn inline-flex items-center gap-1.5 min-h-[34px] px-3 rounded-full text-xs font-medium bg-blue text-blueink cursor-pointer">
                                        <x-icon name="globe-02" size="text-[15px]" /><span>Desktop</span>
                                    </button>
                                    <button type="button" data-preview-mode="mobile" class="pv-mode-btn inline-flex items-center gap-1.5 min-h-[34px] px-3 rounded-full text-xs font-medium border border-line bg-paper text-ink cursor-pointer">
                                        <x-icon name="smart-phone-01" size="text-[15px]" /><span>Mobile 375px</span>
                                    </button>
                                    <button type="button" id="reloadPreviewBtn" title="Reload preview" class="w-8 h-8 rounded-full border border-line bg-paper text-ink grid place-items-center hover:border-blue cursor-pointer">
                                        <x-icon name="refresh" size="text-[15px]" />
                                    </button>
                                </div>
                            </div>
                            <div class="bg-lav/40 p-3 flex justify-center overflow-x-auto">
                                <iframe
                                    id="liveSitePreviewFrame"
                                    src="/"
                                    title="Ambons Systems Real Live Website Preview"
                                    class="w-full h-[calc(100vh-210px)] min-h-[620px] rounded-2xl border border-line bg-paper shadow-sm transition-all duration-300"
                                ></iframe>
                            </div>
                        </div>
                    </div>
                    </div>
                    <div id="cuPane-demo" hidden></div>
                </div>

                {{-- 2. MARQUEE FIELDS --}}
                <div id="panel-marquee" class="hidden">
                    <x-admin-card title="Scrolling Niche Strip (Fields we build for)" subtitle="Add, rename or remove industries shown in the animated marquee">
                        <x-slot:header>
                            <div class="flex items-center gap-4 flex-wrap">
                                <x-toggle data-sec-toggle="marquee" label="Show on website" />
                                <x-admin-button id="addMarqueeBtn" icon="add-01">Add Field</x-admin-button>
                            </div>
                        </x-slot:header>
                        <div id="marqueeEditorList" class="grid gap-3"></div>
                        <div class="flex justify-end mt-5">
                            <x-admin-button id="saveMarqueeBtn" variant="primary" icon="tick-02">Save Marquee Fields</x-admin-button>
                        </div>
                    </x-admin-card>
                </div>

                {{-- 3. SERVICES (WHAT WE BUILD) --}}
                <div id="panel-services" class="hidden">
                    <x-admin-card title="What We Build — 4 Service Cards" subtitle="Edit section heading, card titles, descriptions and comma-separated chips">
                        <x-slot:header>
                            <x-toggle data-sec-toggle="services" label="Show on website" />
                        </x-slot:header>
                        <label class="grid gap-1 text-xs font-semibold text-mute mb-4 max-w-md">
                            <span>Section Heading</span>
                            <input id="srvHeading" class="h-[44px] rounded-xl border border-line bg-lav/35 px-3.5 text-sm font-semibold text-ink">
                        </label>
                        <div id="servicesEditorList" class="grid grid-cols-1 md:grid-cols-2 gap-4"></div>
                        <div class="flex justify-end mt-5">
                            <x-admin-button id="saveServicesBtn" variant="primary" icon="tick-02">Save Services</x-admin-button>
                        </div>
                    </x-admin-card>
                </div>

                {{-- 4. HOW WE WORK --}}
                <div id="panel-how" class="hidden">
                    <x-admin-card title="How a Project Goes" subtitle="Timeline heading, intro, 4 steps, the product preview and the two highlight cards">
                        <x-slot:header>
                            <x-toggle data-sec-toggle="how" label="Show on website" />
                        </x-slot:header>
                        <div class="grid gap-4">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                <label class="grid gap-1 text-xs font-semibold text-mute"><span>Section Heading</span><input id="howHeading" class="h-[44px] rounded-xl border border-line bg-lav/35 px-3.5 text-sm font-semibold text-ink"></label>
                                <label class="grid gap-1 text-xs font-semibold text-mute"><span>Preview title</span><input id="howSideTitle" class="h-[44px] rounded-xl border border-line bg-lav/35 px-3.5 text-sm font-semibold text-ink"></label>
                            </div>
                            <label class="grid gap-1 text-xs font-semibold text-mute"><span>Intro Paragraph</span><textarea id="howIntro" rows="2" class="rounded-xl border border-line bg-lav/35 p-3 text-sm text-ink"></textarea></label>
                            <label class="grid gap-1 text-xs font-semibold text-mute"><span>Preview caption</span><textarea id="howSideBody" rows="3" class="rounded-xl border border-line bg-lav/35 p-3 text-sm text-ink"></textarea></label>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                <label class="grid gap-1 text-xs font-semibold text-mute"><span>Preview image / video URL (mp4, webm, jpg, png; empty = built-in dashboard)</span><input id="howMediaUrl" placeholder="/uploads/preview.mp4" class="h-[44px] rounded-xl border border-line bg-lav/35 px-3.5 text-sm text-ink focus:border-blue focus:bg-paper focus:outline-none"></label>
                                <label class="grid gap-1 text-xs font-semibold text-mute"><span>Preview window label</span><input id="howMediaLabel" class="h-[44px] rounded-xl border border-line bg-lav/35 px-3.5 text-sm text-ink focus:border-blue focus:bg-paper focus:outline-none"></label>
                            </div>
                            @foreach ([0, 1] as $ci)
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                    <label class="grid gap-1 text-xs font-semibold text-mute"><span>Card {{ $ci + 1 }} title</span><input id="howCard{{ $ci }}Title" class="h-[44px] rounded-xl border border-line bg-lav/35 px-3.5 text-sm text-ink focus:border-blue focus:bg-paper focus:outline-none"></label>
                                    <label class="grid gap-1 text-xs font-semibold text-mute"><span>Card {{ $ci + 1 }} points (one per line)</span><textarea id="howCard{{ $ci }}Items" rows="3" class="rounded-xl border border-line bg-lav/35 p-3 text-sm text-ink"></textarea></label>
                                </div>
                            @endforeach
                            <div id="howStepsList" class="grid grid-cols-1 md:grid-cols-2 gap-3.5 pt-2"></div>
                            <div class="flex justify-end">
                                <x-admin-button id="saveHowBtn" variant="primary" icon="tick-02">Save How We Work</x-admin-button>
                            </div>
                        </div>
                    </x-admin-card>
                </div>

                {{-- 5. CONTACT & FOOTER --}}
                <div id="panel-contact_footer" class="hidden space-y-5">
                    <x-admin-card title="Contact Section" subtitle="Heading, Hindi line, email, phone and support address">
                        <x-slot:header>
                            <x-toggle data-sec-toggle="contact" label="Show on website" />
                        </x-slot:header>
                        <form id="formContact" class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <label class="sm:col-span-2 grid gap-1 text-xs font-semibold text-mute"><span>Heading</span><input id="cHeading" class="h-[44px] rounded-xl border border-line bg-lav/35 px-3.5 text-sm font-semibold text-ink"></label>
                            <label class="sm:col-span-2 grid gap-1 text-xs font-semibold text-mute"><span>Subtitle</span><input id="cSubtitle" class="h-[44px] rounded-xl border border-line bg-lav/35 px-3.5 text-sm text-ink"></label>
                            <label class="grid gap-1 text-xs font-semibold text-mute"><span>Secondary Line</span><input id="cHindi" class="h-[44px] rounded-xl border border-line bg-lav/35 px-3.5 text-sm text-ink"></label>
                            <label class="grid gap-1 text-xs font-semibold text-mute"><span>Chat CTA Button Label</span><input id="cChatCta" class="h-[44px] rounded-xl border border-line bg-lav/35 px-3.5 text-sm text-ink"></label>
                            <label class="grid gap-1 text-xs font-semibold text-mute"><span>Email</span><input id="cEmail" class="h-[44px] rounded-xl border border-line bg-lav/35 px-3.5 text-sm text-ink"></label>
                            <label class="grid gap-1 text-xs font-semibold text-mute"><span>Phone</span><input id="cPhone" class="h-[44px] rounded-xl border border-line bg-lav/35 px-3.5 text-sm text-ink"></label>
                            <label class="sm:col-span-2 grid gap-1 text-xs font-semibold text-mute"><span>Support Email</span><input id="cSupport" class="h-[44px] rounded-xl border border-line bg-lav/35 px-3.5 text-sm text-ink"></label>
                            <div class="sm:col-span-2 flex justify-end">
                                <x-admin-button type="submit" variant="primary" icon="tick-02">Save Contact</x-admin-button>
                            </div>
                        </form>
                    </x-admin-card>

                    <x-admin-card title="Footer" subtitle="Tagline, giant outline wordmark and copyright line">
                        <form id="formFooter" class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <label class="sm:col-span-2 grid gap-1 text-xs font-semibold text-mute"><span>Tagline</span><input id="fTagline" class="h-[44px] rounded-xl border border-line bg-lav/35 px-3.5 text-sm text-ink"></label>
                            <label class="grid gap-1 text-xs font-semibold text-mute"><span>Giant Wordmark</span><input id="fGiant" class="h-[44px] rounded-xl border border-line bg-lav/35 px-3.5 text-sm text-ink"></label>
                            <label class="grid gap-1 text-xs font-semibold text-mute"><span>Copyright Line</span><input id="fCopy" class="h-[44px] rounded-xl border border-line bg-lav/35 px-3.5 text-sm text-ink"></label>
                            <div class="sm:col-span-2 flex justify-end">
                                <x-admin-button type="submit" variant="primary" icon="tick-02">Save Footer</x-admin-button>
                            </div>
                        </form>
                    </x-admin-card>
                </div>

                {{-- 5B. POLICY & CUSTOM PAGES CMS --}}
                <div id="panel-pages" class="hidden space-y-5">
                    <div class="grid grid-cols-1 xl:grid-cols-[1.15fr_0.85fr] gap-5 items-start">
                        <x-admin-card title="Add / Edit Policy or Custom Page" subtitle="Manage Play Privacy, Privacy Policy, Terms, Refund Policy or any new footer page">
                            <form id="formCustomPage" class="grid gap-3.5">
                                <input type="hidden" id="pgId">
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <label class="grid gap-1 text-xs font-semibold text-mute"><span>Page Title *</span><input id="pgTitle" required placeholder="Play Privacy Policy" class="h-[42px] rounded-xl border border-line bg-lav/30 px-3 text-sm font-semibold text-ink"></label>
                                    <label class="grid gap-1 text-xs font-semibold text-mute"><span>URL Slug (auto if blank)</span><input id="pgSlug" placeholder="play-privacy" class="h-[42px] rounded-xl border border-line bg-lav/30 px-3 text-sm font-mono text-ink"></label>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-center">
                                    <label class="grid gap-1 text-xs font-semibold text-mute">
                                        <span>Footer Column</span>
                                        <select id="pgCol" class="h-[42px] rounded-xl border border-line bg-lav/30 px-3 text-sm text-ink">
                                            <option value="legal">Legal &amp; Play</option>
                                            <option value="company">Company</option>
                                        </select>
                                    </label>
                                    <label class="flex items-center gap-2 text-xs font-medium text-ink pt-4 cursor-pointer"><input id="pgShowFooter" type="checkbox" checked class="w-4 h-4 accent-blue">Show in Footer</label>
                                    <label class="flex items-center gap-2 text-xs font-medium text-ink pt-4 cursor-pointer"><input id="pgActive" type="checkbox" checked class="w-4 h-4 accent-blue">Published (Active)</label>
                                </div>
                                <label class="grid gap-1 text-xs font-semibold text-mute">
                                    <span>Page Content * (Separate sections with a blank line; first line of each block becomes a heading)</span>
                                    <textarea id="pgContent" rows="8" required class="rounded-xl border border-line bg-lav/30 p-3 text-sm text-ink"></textarea>
                                </label>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <label class="grid gap-1 text-xs font-semibold text-mute"><span>Meta Title (SEO)</span><input id="pgMetaTitle" class="h-[42px] rounded-xl border border-line bg-lav/30 px-3 text-sm text-ink"></label>
                                    <label class="grid gap-1 text-xs font-semibold text-mute"><span>Meta Description (SEO)</span><input id="pgMetaDesc" class="h-[42px] rounded-xl border border-line bg-lav/30 px-3 text-sm text-ink"></label>
                                </div>
                                <div class="flex justify-end gap-2">
                                    <x-admin-button id="pgClearBtn">New Page</x-admin-button>
                                    <x-admin-button type="submit" variant="primary" icon="tick-02">Save Page</x-admin-button>
                                </div>
                            </form>
                        </x-admin-card>

                        <x-admin-card title="All Policy & Custom Pages" subtitle="Edit, toggle visibility in footer, or open live">
                            <div id="customPagesList" class="divide-y divide-line"></div>
                        </x-admin-card>
                    </div>
                    <x-admin-card class="ab-wide" title="Rejection reasons" subtitle="Quick reasons shown as chips when you reject a partner application. The chosen ones go to the partner's status page and email.">
                        <div id="rrList" class="divide-y divide-line"></div>
                        <form id="rrAddForm" class="mt-4 flex flex-wrap gap-2">
                            <input id="rrNew" maxlength="200" placeholder="Add a reason, e.g. The selfie is blurry" class="h-[42px] flex-1 min-w-[220px] rounded-xl border border-line bg-paper px-3 text-sm text-ink focus:border-blue focus:outline-none">
                            <x-admin-button type="submit" variant="primary" icon="add-01">Add reason</x-admin-button>
                        </form>
                    </x-admin-card>
                
                    <x-admin-card class="ab-wide" title="Partner terms" subtitle="Shown at /partner-terms (direct link only). Paste from Google Docs to keep headings, lists, links and emphasis. The version is only stored with each partner's consent record; changing it does not ask anyone to accept again.">
                        <x-slot:header><x-admin-button id="ptermsSave" variant="primary" icon="tick-02" class="!min-h-[34px] !px-3 text-xs">Save</x-admin-button></x-slot:header>
                        <div id="ptermsErr" class="hidden mb-3 text-sm font-medium text-danger bg-danger/10 rounded-xl px-3 py-2"></div>
                        <div class="grid gap-3">
                            <label class="grid gap-1 text-xs font-medium text-mute sm:max-w-[200px]"><span>Version</span><input id="ptermsVersion" maxlength="40" class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink focus:border-blue focus:outline-none"></label>
                            <div class="grid gap-1 text-xs font-medium text-mute"><span>Terms text</span><div id="ptermsEditor"></div></div>
                        </div>
                    </x-admin-card>

                    <x-admin-card class="ab-wide" title="User policy" subtitle="Shown publicly at /user-policy. Paste from Google Docs to keep headings, lists, links and emphasis.">
                        <x-slot:header><x-admin-button id="upolSave" variant="primary" icon="tick-02" class="!min-h-[34px] !px-3 text-xs">Save</x-admin-button></x-slot:header>
                        <div id="upolErr" class="hidden mb-3 text-sm font-medium text-danger bg-danger/10 rounded-xl px-3 py-2"></div>
                        <div id="upolEditor"></div>
                    </x-admin-card>
                </div>

                {{-- 6. CHAT SETTINGS, OPENAI 24/7 BOT & LIVE LEADS --}}
                <div id="panel-chat_leads" class="hidden space-y-5">
                    {{-- Top Bar: OpenAI 24/7 Bot Status + Settings Popup Button --}}
                    <div class="rounded-[24px] border border-line bg-paper px-5 py-4 flex items-center justify-between gap-3 flex-wrap">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-2xl bg-lav text-bluetext grid place-items-center shrink-0">
                                <x-icon name="sparkles" size="text-[20px]" />
                            </div>
                            <div>
                                <div class="flex items-center gap-2 flex-wrap">
                                    <b class="font-display text-sm font-semibold text-ink">Website Chat OpenAI 24/7 Bot</b>
                                    <span id="aiBotStatusBadge" class="px-2.5 py-0.5 rounded-full bg-lav text-mute text-[11px] font-semibold">Not Configured</span>
                                </div>
                                <p class="text-xs text-mute">Attach your OpenAI API key, strict guardrails &amp; company knowledge control file (.txt / .md)</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <x-toggle data-sec-toggle="chat" label="Show chat widget" />
                            <button type="button" data-open-modal="aiBotModal" class="inline-flex items-center gap-2 min-h-[38px] px-4 rounded-full bg-blue text-blueink text-xs font-display font-medium cursor-pointer">
                                <span>Configure OpenAI Bot &amp; Rules</span>
                            </button>
                        </div>
                    </div>

                    <x-admin-card class="ab-wide" title="Incoming Chat Leads" subtitle="Messages submitted by visitors in the website chat box (real-time AJAX)">
                        <div id="leadsList" class="divide-y divide-line"></div>
                    </x-admin-card>

                    <x-admin-card title="Chat Widget Copy" subtitle="Customize greeting, quick-reply buttons and fallback auto-reply">
                        <form id="formChat" class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <label class="grid gap-1 text-xs font-semibold text-mute"><span>Chat Title</span><input id="chTitle" class="h-[44px] rounded-xl border border-line bg-lav/35 px-3.5 text-sm text-ink"></label>
                            <label class="grid gap-1 text-xs font-semibold text-mute"><span>Chat Subtitle</span><input id="chSub" class="h-[44px] rounded-xl border border-line bg-lav/35 px-3.5 text-sm text-ink"></label>
                            <label class="sm:col-span-2 grid gap-1 text-xs font-semibold text-mute"><span>Greeting Message</span><input id="chGreet" class="h-[44px] rounded-xl border border-line bg-lav/35 px-3.5 text-sm text-ink"></label>
                            <label class="sm:col-span-2 grid gap-1 text-xs font-semibold text-mute"><span>Quick Replies (comma separated)</span><input id="chQuick" class="h-[44px] rounded-xl border border-line bg-lav/35 px-3.5 text-sm text-ink"></label>
                            <label class="sm:col-span-2 grid gap-1 text-xs font-semibold text-mute"><span>Fallback Auto-Reply (used when OpenAI is OFF)</span><textarea id="chReply" rows="2" class="rounded-xl border border-line bg-lav/35 p-3 text-sm text-ink"></textarea></label>
                            <div class="sm:col-span-2 flex justify-end">
                                <x-admin-button type="submit" variant="primary" icon="tick-02">Save Chat Settings</x-admin-button>
                            </div>
                        </form>
                    </x-admin-card>

                    {{-- POPUP MODAL: OpenAI API Key, Strict Rules & Knowledge Control File --}}
                    <dialog id="aiBotModal" class="w-[min(860px,94vw)] max-h-[88vh] rounded-[28px] border border-line bg-paper p-0 shadow-2xl overflow-hidden">
                        <div class="px-6 py-4 bg-lav/35 border-b border-line flex items-center justify-between gap-3 sticky top-0 z-10">
                            <div>
                                <h3 class="font-display font-semibold text-base text-ink">OpenAI 24/7 Website Chat Bot — Strict Rules &amp; Control File</h3>
                                <p class="text-xs text-mute">Bot only answers from your verified Knowledge Control File and refuses off-topic questions</p>
                            </div>
                            <button type="button" data-close-modal="aiBotModal" class="w-9 h-9 rounded-full border border-line bg-paper hover:border-blue grid place-items-center cursor-pointer font-medium text-sm">✕</button>
                        </div>
                        <form id="formAiBot" class="p-6 overflow-y-auto max-h-[calc(88vh-76px)] space-y-4">
                            <div class="rounded-2xl border border-line bg-lav/25 px-4 py-3 flex items-center justify-between gap-3 flex-wrap">
                                <label class="inline-flex items-center gap-2 text-sm font-display font-medium text-ink cursor-pointer">
                                    <input type="checkbox" id="aiEnabled" class="w-4 h-4 accent-blue cursor-pointer">Enable OpenAI 24/7 Bot on Website Chat
                                </label>
                                <span id="aiKeySavedTag" class="hidden text-xs font-mono font-semibold text-success bg-success/15 px-2.5 py-1 rounded-full"></span>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <label class="sm:col-span-1 grid gap-1 text-xs font-semibold text-mute">
                                    <span>OpenAI API Key (leave blank to keep saved)</span>
                                    <input id="aiApiKey" type="password" placeholder="sk-proj-..." class="h-[40px] rounded-xl border border-line bg-lav/30 px-3 font-mono text-xs text-ink">
                                </label>
                                <label class="grid gap-1 text-xs font-semibold text-mute">
                                    <span>OpenAI Model</span>
                                    <select id="aiModel" class="h-[40px] rounded-xl border border-line bg-lav/30 px-3 text-sm font-semibold text-ink">
                                        <option value="gpt-4o-mini">gpt-4o-mini (Fast &amp; Low Cost)</option>
                                        <option value="gpt-4o">gpt-4o (High Accuracy)</option>
                                        <option value="gpt-4.1-mini">gpt-4.1-mini</option>
                                        <option value="gpt-4.1">gpt-4.1</option>
                                    </select>
                                </label>
                                <label class="grid gap-1 text-xs font-semibold text-mute">
                                    <span>Strictness / Temperature (0.1 = strict)</span>
                                    <input id="aiTemp" type="number" min="0" max="0.7" step="0.1" value="0.2" class="h-[40px] rounded-xl border border-line bg-lav/30 px-3 text-sm font-mono text-ink">
                                </label>
                            </div>

                            <label class="grid gap-1 text-xs font-semibold text-mute">
                                <span>Strict System Rules &amp; Guardrails (prevents off-topic / fake answers)</span>
                                <textarea id="aiRules" rows="5" required class="rounded-xl border border-line bg-lav/25 p-3 font-mono text-xs text-ink leading-relaxed"></textarea>
                            </label>

                            <div class="grid gap-1.5">
                                <div class="flex items-center justify-between gap-2 flex-wrap">
                                    <span class="text-xs font-semibold text-mute">Company Knowledge &amp; Control File (Bot ONLY uses facts written here)</span>
                                    <div class="flex items-center gap-2">
                                        <input type="file" id="aiKnowledgeFile" accept=".txt,.md,.csv,.json" hidden>
                                        <button type="button" id="aiUploadFileBtn" class="inline-flex items-center gap-1.5 h-[32px] px-3 rounded-full border border-line bg-paper hover:border-blue text-xs font-medium text-ink cursor-pointer">
                                            <span>Upload .txt / .md Control File</span>
                                        </button>
                                        <button type="button" id="aiResetDefaultsBtn" class="h-[32px] px-3 rounded-full border border-line bg-paper hover:border-blue text-xs font-medium text-mute cursor-pointer">Reset Defaults</button>
                                    </div>
                                </div>
                                <textarea id="aiKnowledge" rows="8" required class="rounded-xl border border-line bg-lav/25 p-3 font-mono text-xs text-ink leading-relaxed"></textarea>
                            </div>

                            <label class="grid gap-1 text-xs font-semibold text-mute">
                                <span>Off-Topic Refusal Message (when visitor asks unrelated questions)</span>
                                <input id="aiFallback" required class="h-[40px] rounded-xl border border-line bg-lav/25 px-3 text-xs text-ink">
                            </label>

                            <div class="flex justify-end gap-2 pt-2 border-t border-line">
                                <button type="button" data-close-modal="aiBotModal" class="min-h-[40px] px-4 rounded-full border border-line text-xs font-medium text-ink cursor-pointer">Close</button>
                                <x-admin-button type="submit" variant="primary" icon="tick-02">Save OpenAI Bot &amp; Rules</x-admin-button>
                            </div>
                        </form>
                    </dialog>
                </div>
                <div id="panel-otp" class="hidden">
<div class="grid xl:grid-cols-2 gap-5 items-start">
<div class="grid gap-5 min-w-0">
    <x-admin-card title="Email OTP settings" subtitle="Used for partner applications and partner login. The SMTP password is stored encrypted.">
        <x-slot:header>
            <x-admin-button id="otpTestBtn" icon="mail-01" class="!min-h-[34px] !px-3 text-xs">Send test email</x-admin-button>
            <x-admin-button id="otpSaveBtn" variant="primary" icon="tick-02" class="!min-h-[34px] !px-3 text-xs">Save</x-admin-button>
        </x-slot:header>
        <div id="otpErr" class="hidden mb-3 text-sm text-danger bg-danger/10 rounded-xl px-3 py-2"></div>
        <div class="grid sm:grid-cols-2 gap-4">
            <label class="grid gap-1 text-xs font-medium text-mute"><span>Code length</span>
                <select id="otpLength" data-ui-select class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink focus:border-blue focus:outline-none w-full"><option value="6">6 digits</option></select></label>
            <label class="grid gap-1 text-xs font-medium text-mute"><span>Expiry (minutes)</span><input id="otpExpiry" type="number" min="1" max="60" class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink focus:border-blue focus:outline-none w-full"></label>
            <label class="grid gap-1 text-xs font-medium text-mute"><span>Resend wait (seconds)</span><input id="otpResend" type="number" min="15" max="600" class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink focus:border-blue focus:outline-none w-full"></label>
            <label class="grid gap-1 text-xs font-medium text-mute"><span>Verification code sender</span><input id="otpSender" type="email" class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink focus:border-blue focus:outline-none w-full"></label>
            <label class="grid gap-1 text-xs font-medium text-mute"><span>No-reply sender (welcome, notices)</span><input id="otpNoreply" type="email" class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink focus:border-blue focus:outline-none w-full"></label>
            <label class="grid gap-1 text-xs font-medium text-mute"><span>Marketing sender (campaigns)</span><input id="otpMarketing" type="email" class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink focus:border-blue focus:outline-none w-full"></label>
            <label class="grid gap-1 text-xs font-medium text-mute"><span>Sender name</span><input id="otpSenderName"  class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink focus:border-blue focus:outline-none w-full"></label>
        </div>
        <div class="mt-5 grid sm:grid-cols-2 gap-4">
            <label class="grid gap-1 text-xs font-medium text-mute"><span>SMTP host</span><input id="otpSmtpHost" placeholder="smtp.hostinger.com" class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink focus:border-blue focus:outline-none w-full"></label>
            <label class="grid gap-1 text-xs font-medium text-mute"><span>SMTP port (465 = SSL)</span><input id="otpSmtpPort" type="number" class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink focus:border-blue focus:outline-none w-full"></label>
            <label class="grid gap-1 text-xs font-medium text-mute"><span>SMTP username</span><input id="otpSmtpUser" autocomplete="off" class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink focus:border-blue focus:outline-none w-full"></label>
            <label class="grid gap-1 text-xs font-medium text-mute"><span>SMTP password</span><input id="otpSmtpPass" type="password" autocomplete="new-password" placeholder="Leave blank to keep the saved one" class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink focus:border-blue focus:outline-none w-full"></label>
        </div>
        <div class="mt-5 grid sm:grid-cols-2 gap-4">
            <label class="grid gap-1 text-xs font-medium text-mute"><span>Test email recipient</span><input id="otpTestTo" type="email" placeholder="info@ambons.com" class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink focus:border-blue focus:outline-none w-full"><small class="font-normal">Used by the Send test email button.</small></label>
        </div>
        <div class="mt-5 rounded-2xl border border-line bg-lav/30 p-4 grid gap-3 sm:grid-cols-[auto_minmax(0,220px)] sm:items-end">
            <label class="flex items-start gap-3 cursor-pointer"><input type="checkbox" id="otpTestOn" class="mt-1 w-4 h-4 accent-blue">
                <span class="text-sm text-ink">Test OTP mode<small class="block text-xs text-mute font-normal">Test users (below) sign in with the fixed code and no email is sent. Real partners always get a real code.</small></span></label>
            <label class="grid gap-1 text-xs font-medium text-mute"><span>Fixed test code</span><input id="otpTestCode" inputmode="numeric" maxlength="6" class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink focus:border-blue focus:outline-none w-full"></label>
        </div>
    </x-admin-card>

    <x-admin-card title="Test users" subtitle="Demo partner and store accounts. They sign in with the fixed Test OTP code and never appear in the real Partners list or counts.">
        <x-slot:header><x-admin-button id="tuNewBtn" variant="primary" icon="add-01" class="!min-h-[34px] !px-3 text-xs">Add test user</x-admin-button></x-slot:header>
        <form id="tuForm" hidden class="mb-4 rounded-2xl border border-line bg-lav/30 p-4 grid gap-3 sm:grid-cols-2">
            <div id="tuErr" class="hidden sm:col-span-2 text-sm text-danger bg-danger/10 rounded-xl px-3 py-2"></div>
            <label class="grid gap-1 text-xs font-medium text-mute"><span>Name</span><input name="name" maxlength="120" required class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink focus:border-blue focus:outline-none w-full"></label>
            <label class="grid gap-1 text-xs font-medium text-mute"><span>Email</span><input name="email" type="email" class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink focus:border-blue focus:outline-none w-full"></label>
            <label class="grid gap-1 text-xs font-medium text-mute"><span>Mobile (10 digits)</span><input name="mobile" inputmode="numeric" maxlength="10" class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink focus:border-blue focus:outline-none w-full"></label>
            <div class="grid grid-cols-2 gap-3">
                <label class="grid gap-1 text-xs font-medium text-mute"><span>Type</span><select name="type" data-ui-select class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink focus:border-blue focus:outline-none w-full"><option value="partner">Partner</option><option value="store">Store</option></select></label>
                <label class="grid gap-1 text-xs font-medium text-mute"><span>Status</span><select name="status" data-ui-select class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink focus:border-blue focus:outline-none w-full"><option value="approved">Approved</option><option value="pending">Pending</option><option value="rejected">Rejected</option><option value="locked">Locked</option></select></label>
            </div>
            <div class="sm:col-span-2 flex gap-2 justify-end">
                <x-admin-button id="tuCancel" icon="cancel-01" class="!min-h-[36px] !px-4 text-xs">Cancel</x-admin-button>
                <x-admin-button id="tuSave" variant="primary" icon="tick-02" class="!min-h-[36px] !px-4 text-xs">Save</x-admin-button>
            </div>
        </form>
        <div id="tuList" class="grid gap-2"></div>
    </x-admin-card>
</div>
<div class="min-w-0">
    <x-admin-card title="Email template" subtitle="Live preview of every Ambons email. Edit the fields and the preview updates.">
        <x-slot:header>
            <x-admin-button id="mtReset" icon="refresh" class="!min-h-[34px] !px-3 text-xs">Reset</x-admin-button>
            <x-admin-button id="mtTest" icon="mail-01" class="!min-h-[34px] !px-3 text-xs">Test send</x-admin-button>
            <x-admin-button id="mtSave" variant="primary" icon="tick-02" class="!min-h-[34px] !px-3 text-xs">Save</x-admin-button>
        </x-slot:header>
        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
            <div class="flex flex-wrap gap-1.5" id="mtKinds">
                <button type="button" data-mt-kind="otp" class="inline-flex items-center justify-center min-h-[34px] px-3.5 rounded-full border border-line text-xs font-medium cursor-pointer">OTP code</button>
                <button type="button" data-mt-kind="user" class="inline-flex items-center justify-center min-h-[34px] px-3.5 rounded-full border border-line text-xs font-medium cursor-pointer">Welcome (User)</button>
                <button type="button" data-mt-kind="partner" class="inline-flex items-center justify-center min-h-[34px] px-3.5 rounded-full border border-line text-xs font-medium cursor-pointer">Welcome (Partner)</button>
            </div>
            <div class="flex gap-1.5" id="mtModes">
                <button type="button" data-mt-mode="fields" class="inline-flex items-center justify-center min-h-[34px] px-3.5 rounded-full border border-line text-xs font-medium cursor-pointer">Fields</button>
                <button type="button" data-mt-mode="html" class="inline-flex items-center justify-center min-h-[34px] px-3.5 rounded-full border border-line text-xs font-medium cursor-pointer">HTML code</button>
            </div>
        </div>
        <div class="flex items-center justify-between gap-2 mb-2">
            <p id="mtSubject" class="text-xs text-mute truncate min-w-0"></p>
            <div class="inline-flex rounded-full border border-line p-0.5 shrink-0">
                <button type="button" data-mt-view="desktop" class="px-3 min-h-[28px] rounded-full text-xs font-medium cursor-pointer bg-blue text-blueink">Desktop</button>
                <button type="button" data-mt-view="mobile" class="px-3 min-h-[28px] rounded-full text-xs font-medium cursor-pointer text-ink">Mobile</button>
            </div>
        </div>
        <div class="rounded-2xl border border-line bg-lav/50 overflow-hidden grid place-items-start justify-items-center">
            <iframe id="mtFrame" title="Email preview" class="bg-transparent border-0" style="width:100%;height:640px" sandbox="allow-same-origin"></iframe>
        </div>
        <div id="mtErr" class="hidden mt-3 text-sm text-danger bg-danger/10 rounded-xl px-3 py-2"></div>
        <div class="mt-4 flex items-center gap-3 rounded-2xl border border-line p-3">
            <img id="mtLogo" alt="" hidden class="h-11 max-w-[120px] rounded-lg border border-line object-contain bg-paper"><span id="mtLogoNone" class="h-11 px-3 grid place-items-center rounded-lg border border-line bg-lav/40 text-xs text-ink">No logo</span>
            <div class="min-w-0 flex-1 text-xs text-mute">Email logo (PNG or JPG, 2x size, light background works best). With no logo the header shows the brand name as text.</div>
            <input id="mtLogoFile" type="file" accept="image/png,image/jpeg" hidden>
            <x-admin-button id="mtLogoBtn" icon="image-upload" class="!min-h-[34px] !px-3 text-xs">Change</x-admin-button>
            <x-admin-button id="mtLogoRm" icon="delete-02" title="Remove" aria-label="Remove" class="!min-h-[36px] !px-3" />
        </div>
        <div id="mtHtmlWrap" hidden class="mt-4 grid gap-2">
            <label class="grid gap-1 text-xs font-medium text-mute"><span>Custom HTML code (paste your own email HTML)</span>
                <textarea id="mtHtml" rows="14" spellcheck="false" class="rounded-xl border border-line bg-paper px-3 py-2 text-xs text-ink focus:border-blue focus:outline-none w-full font-mono"></textarea></label>
            <p class="text-xs text-mute">Placeholders: <code>@{{name}}</code> <code>@{{business_name}}</code> <code>@{{product}}</code> <code>@{{code}}</code> <code>@{{minutes}}</code> <code>@{{login_url}}</code> <code>@{{logo_url}}</code> <code>@{{year}}</code>. Script tags are removed on save. The plain-text part is made from the HTML. The OTP template must contain <code>@{{code}}</code>.</p>
        </div>
        <div class="mt-4 grid sm:grid-cols-2 gap-3" id="mtFields">
            <label class="grid gap-1 text-xs font-medium text-mute sm:col-span-2"><span>Subject</span><input data-mt="subject" class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink focus:border-blue focus:outline-none w-full"></label>
            <label data-mt-grp="fields" class="grid gap-1 text-xs font-medium text-mute"><span>Brand name</span><input data-mt="brand_name" class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink focus:border-blue focus:outline-none w-full"></label>
            <label data-mt-grp="fields" class="grid gap-1 text-xs font-medium text-mute"><span>Heading</span><input data-mt="heading" class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink focus:border-blue focus:outline-none w-full"></label>
            <label data-mt-grp="fields" class="grid gap-1 text-xs font-medium text-mute sm:col-span-2"><span>Body text</span><textarea data-mt="body" rows="3" class="rounded-xl border border-line bg-paper px-3 py-2 text-sm text-ink focus:border-blue focus:outline-none w-full"></textarea></label>
            <label data-mt-grp="fields" data-mt-only="welcome" class="grid gap-1 text-xs font-medium text-mute sm:col-span-2"><span>Next steps (one per line)</span><textarea data-mt="steps" rows="4" class="rounded-xl border border-line bg-paper px-3 py-2 text-sm text-ink focus:border-blue focus:outline-none w-full"></textarea></label>
            <label data-mt-grp="fields" class="grid gap-1 text-xs font-medium text-mute sm:col-span-2"><span>Footer copyright (use {year})</span><input data-mt="footer_copyright" class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink focus:border-blue focus:outline-none w-full"></label>
            <label data-mt-grp="fields" class="grid gap-1 text-xs font-medium text-mute sm:col-span-2"><span>Address</span><input data-mt="address" class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink focus:border-blue focus:outline-none w-full"></label>
            <label data-mt-grp="fields" class="grid gap-1 text-xs font-medium text-mute"><span>Website</span><input data-mt="website_url" class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink focus:border-blue focus:outline-none w-full"></label>
            <label data-mt-grp="fields" class="grid gap-1 text-xs font-medium text-mute"><span>Support email</span><input data-mt="support_email" class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink focus:border-blue focus:outline-none w-full"></label>
            <label data-mt-grp="fields" class="grid gap-1 text-xs font-medium text-mute"><span>Privacy link</span><input data-mt="privacy_url" class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink focus:border-blue focus:outline-none w-full"></label>
            <label data-mt-grp="fields" class="grid gap-1 text-xs font-medium text-mute"><span>Terms link</span><input data-mt="terms_url" class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink focus:border-blue focus:outline-none w-full"></label>
        </div>
    </x-admin-card>
</div>
</div>
                </div>
                </div>{{-- end #mainTab-ambons --}}

                @include('admin.partials.marketing')

                @include('admin.partials.partners')

                @include('admin.partials.plans')
                @include('admin.partials.stores')
                @include('admin.partials.help')
                @include('admin.partials.builder')
                @include('admin.partials.security')

                {{-- POPUP 1: DB Update Check & System Last Git Update --}}
                <dialog id="sysUpdateModal" class="w-[min(640px,94vw)] max-h-[88vh] rounded-[28px] border border-line bg-paper p-0 shadow-2xl overflow-hidden">
                    <div class="px-6 py-4 bg-lav/35 border-b border-line flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5">
                            <div class="w-9 h-9 rounded-xl bg-blue text-blueink grid place-items-center shrink-0">
                                <x-icon name="database-01" size="text-[18px]" />
                            </div>
                            <div>
                                <h3 class="font-display font-semibold text-base text-ink">System &amp; Database Update Check</h3>
                                <p id="sysCheckedAt" class="text-xs text-mute">Checking live DB &amp; Git status…</p>
                            </div>
                        </div>
                        <button type="button" data-close-modal="sysUpdateModal" class="w-9 h-9 rounded-full border border-line bg-paper hover:border-blue grid place-items-center cursor-pointer font-medium text-sm">✕</button>
                    </div>
                    <div class="p-6 overflow-y-auto max-h-[calc(88vh-76px)] space-y-4">
                        {{-- Last Git Update Card --}}
                        <div class="rounded-2xl border border-line bg-lav/25 p-4 space-y-2">
                            <div class="flex items-center justify-between gap-2 flex-wrap">
                                <span class="text-[11px] font-semibold uppercase tracking-wider text-mute">System Last Git Update</span>
                                <span id="sysGitBranch" class="px-2.5 py-0.5 rounded-full bg-paper border border-line font-mono text-[11px] font-semibold text-bluetext">—</span>
                            </div>
                            <p id="sysGitCommitName" class="font-display font-semibold text-sm text-ink leading-snug">Loading latest commit…</p>
                            <div class="flex items-center gap-3 text-[11px] text-mute font-mono flex-wrap">
                                <span>Commit: <b id="sysGitHash" class="text-ink">—</b></span>
                                <span>Updated: <b id="sysGitDate" class="text-ink">—</b></span>
                            </div>
                        </div>

                        {{-- Database Migration Status Card --}}
                        <div class="rounded-2xl border border-line bg-paper p-4 space-y-3">
                            <div class="flex items-center justify-between gap-2 flex-wrap">
                                <div>
                                    <b class="block font-display text-sm font-semibold text-ink">Database &amp; Migrations</b>
                                    <span id="sysDbInfo" class="text-xs text-mute font-mono">—</span>
                                </div>
                                <span id="sysDbBadge" class="px-3 py-1 rounded-full bg-success/15 text-success text-xs font-semibold">Checking…</span>
                            </div>
                            <div id="sysPendingList" class="hidden rounded-xl border border-warn/30 bg-warn/10 p-3 text-xs font-mono text-ink space-y-1"></div>
                            <div class="flex items-center justify-between gap-2 pt-2 border-t border-line flex-wrap">
                                <span id="sysRuntimeInfo" class="text-[11px] text-mute font-mono">PHP — · Laravel —</span>
                                <div class="flex items-center gap-2">
                                    <button type="button" id="sysRefreshStatusBtn" class="min-h-[34px] px-3.5 rounded-full border border-line bg-paper hover:border-blue text-xs font-medium text-ink cursor-pointer">Check Again</button>
                                    <button type="button" id="sysQuickMigrateBtn" class="hidden min-h-[34px] px-4 rounded-full bg-blue text-blueink text-xs font-display font-medium cursor-pointer">Run migrate --force</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </dialog>

                {{-- POPUP 2: Live Admin Terminal Card (Migration, Cache Clear & Custom Commands) --}}
                <dialog id="sysTerminalModal" class="w-[min(820px,95vw)] max-h-[90vh] rounded-[28px] border border-line bg-paper p-0 shadow-2xl overflow-hidden">
                    <div class="px-6 py-4 bg-night text-footerink flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5">
                            <div class="w-9 h-9 rounded-xl bg-blue text-blueink grid place-items-center shrink-0">
                                <x-icon name="command-line" size="text-[18px]" />
                            </div>
                            <div>
                                <h3 class="font-display font-semibold text-base">Live Admin Terminal</h3>
                                <p class="text-xs text-footerink/70">Run migrations, cache clear &amp; custom Laravel Artisan commands live</p>
                            </div>
                        </div>
                        <button type="button" data-close-modal="sysTerminalModal" class="w-9 h-9 rounded-full bg-footerink/10 hover:bg-footerink/20 text-footerink grid place-items-center cursor-pointer font-medium text-sm">✕</button>
                    </div>
                    <div class="p-5 overflow-y-auto max-h-[calc(90vh-76px)] space-y-4">
                        {{-- Major Quick Action Buttons --}}
                        <div class="space-y-2">
                            <span class="block text-[11px] font-semibold uppercase tracking-wider text-mute">Quick Live Commands</span>
                            <div class="flex items-center gap-2 flex-wrap">
                                <button type="button" data-term-preset="migrate_status" class="min-h-[34px] px-3.5 rounded-xl border border-line bg-paper hover:border-blue text-xs font-display font-medium text-ink cursor-pointer">Migration Check</button>
                                <button type="button" data-term-preset="migrate_force" class="min-h-[34px] px-3.5 rounded-xl border border-line bg-paper hover:border-blue text-xs font-display font-medium text-ink cursor-pointer">Migrate --force</button>
                                <button type="button" data-term-preset="optimize_clear" class="min-h-[34px] px-3.5 rounded-xl border border-line bg-paper hover:border-blue text-xs font-display font-medium text-ink cursor-pointer">Optimize Clear</button>
                                <button type="button" data-term-preset="cache_clear" class="min-h-[34px] px-3.5 rounded-xl border border-line bg-paper hover:border-blue text-xs font-display font-medium text-ink cursor-pointer">Cache Clear</button>
                                <button type="button" data-term-preset="config_clear" class="min-h-[34px] px-3.5 rounded-xl border border-line bg-paper hover:border-blue text-xs font-display font-medium text-ink cursor-pointer">Config Clear</button>
                                <button type="button" data-term-preset="view_clear" class="min-h-[34px] px-3.5 rounded-xl border border-line bg-paper hover:border-blue text-xs font-display font-medium text-ink cursor-pointer">View Clear</button>
                                <button type="button" data-term-preset="route_clear" class="min-h-[34px] px-3.5 rounded-xl border border-line bg-paper hover:border-blue text-xs font-display font-medium text-ink cursor-pointer">Route Clear</button>
                                <button type="button" data-term-preset="storage_link" class="min-h-[34px] px-3.5 rounded-xl border border-line bg-paper hover:border-blue text-xs font-display font-medium text-ink cursor-pointer">Storage Link</button>
                                <button type="button" data-term-preset="git_status" class="min-h-[34px] px-3.5 rounded-xl border border-line bg-paper hover:border-blue text-xs font-display font-medium text-ink cursor-pointer">Git Status</button>
                                <button type="button" data-term-preset="git_pull" class="min-h-[34px] px-3.5 rounded-xl border border-line bg-paper hover:border-blue text-xs font-display font-medium text-ink cursor-pointer">Git Pull</button>
                            </div>
                        </div>

                        {{-- Custom Command Runner (Artisan, Git, Composer, NPM, PHP, Shell) --}}
                        <form id="sysTerminalForm" class="flex items-center gap-2">
                            <div class="flex-1 flex items-center rounded-xl border border-line bg-lav/25 px-3 h-[42px] focus-within:border-blue">
                                <span class="font-mono text-xs font-semibold text-bluetext mr-2 select-none shrink-0">$</span>
                                <input id="sysTerminalCmd" autocomplete="off" placeholder="php artisan about, git status, composer dump-autoload, npm run build, php -v…" class="w-full bg-transparent text-xs font-mono text-ink focus:outline-none">
                            </div>
                            <button type="submit" class="h-[42px] px-5 rounded-xl bg-night hover:bg-blue text-blueink text-xs font-display font-medium cursor-pointer shrink-0">Run</button>
                        </form>

                        {{-- Dark Monospace Output Console --}}
                        <div class="rounded-2xl bg-night text-footerink border border-footerink/10 overflow-hidden">
                            <div class="px-4 py-2 bg-footerink/5 border-b border-footerink/10 flex items-center justify-between text-[11px] font-mono text-footerink/70">
                                <span>Console Output</span>
                                <div class="flex items-center gap-2">
                                    <button type="button" id="sysTermCopyBtn" class="px-2.5 py-1 rounded-full bg-footerink/10 hover:bg-blue text-blueink text-[11px] font-sans font-medium cursor-pointer">Copy</button>
                                    <button type="button" id="sysTermClearBtn" class="px-2.5 py-1 rounded-full bg-footerink/10 hover:bg-danger text-blueink text-[11px] font-sans font-medium cursor-pointer">Clear</button>
                                </div>
                            </div>
                            <pre id="sysTerminalOutput" class="p-4 text-xs font-mono leading-relaxed max-h-[300px] overflow-auto whitespace-pre-wrap break-words text-success">Ready. Click any quick command above or type an Artisan command.</pre>
                        </div>
                    </div>
                </dialog>
                {{-- POPUP 3: Admin Profile (Photo, Details & Change Password) --}}
                <dialog id="adminProfileModal" class="w-[min(600px,94vw)] max-h-[90vh] rounded-[28px] border border-line bg-paper p-0 shadow-2xl overflow-hidden">
                    <div class="px-6 py-4 bg-lav/35 border-b border-line flex items-center justify-between gap-3">
                        <div>
                            <h3 class="font-display font-semibold text-base text-ink">Admin Profile &amp; Security</h3>
                            <p class="text-xs text-mute">Update your photo, account details, or change login password</p>
                        </div>
                        <button type="button" data-close-modal="adminProfileModal" class="w-9 h-9 rounded-full border border-line bg-paper hover:border-blue grid place-items-center cursor-pointer font-medium text-sm">✕</button>
                    </div>
                    <div id="admProfileScroll" class="overflow-y-auto max-h-[calc(90vh-76px)]">
                    <form id="formAdminProfile" class="p-6 space-y-4">
                        <div class="flex items-center gap-4 rounded-2xl border border-line bg-lav/20 p-4">
                            <div id="profAvatarPreview" class="w-16 h-16 rounded-full bg-blue text-blueink font-display font-semibold text-xl grid place-items-center overflow-hidden shrink-0">A</div>
                            <div class="space-y-1.5 min-w-0 flex-1">
                                <b class="block font-display text-sm font-semibold text-ink">Profile Photo</b>
                                <p class="text-xs text-mute">PNG, JPG or WebP (max 3 MB)</p>
                                <input type="file" id="profAvatarFile" accept="image/png,image/jpeg,image/webp" hidden>
                                <button type="button" id="profUploadAvatarBtn" class="inline-flex items-center gap-1.5 h-[32px] px-3.5 rounded-full bg-blue text-blueink text-xs font-medium cursor-pointer">
                                    <span>Upload Photo</span>
                                </button>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <label class="grid gap-1 text-xs font-semibold text-mute"><span>Full Name *</span><input id="profName" required class="h-[42px] rounded-xl border border-line bg-lav/30 px-3 text-sm font-semibold text-ink"></label>
                            <label class="grid gap-1 text-xs font-semibold text-mute"><span>Admin Email *</span><input id="profEmail" type="email" required class="h-[42px] rounded-xl border border-line bg-lav/30 px-3 text-sm text-ink"></label>
                            <label class="grid gap-1 text-xs font-semibold text-mute"><span>Phone</span><input id="profPhone" class="h-[42px] rounded-xl border border-line bg-lav/30 px-3 text-sm text-ink"></label>
                            <label class="grid gap-1 text-xs font-semibold text-mute"><span>Role / Title</span><input id="profRole" class="h-[42px] rounded-xl border border-line bg-lav/30 px-3 text-sm text-ink"></label>
                        </div>

                        <label class="grid gap-1 text-xs font-semibold text-mute"><span>Bio / Notes</span><textarea id="profBio" rows="2" class="rounded-xl border border-line bg-lav/30 p-3 text-sm text-ink"></textarea></label>

                        <div class="pt-3 border-t border-line space-y-2.5">
                            <b class="block font-display text-xs font-semibold uppercase tracking-wider text-mute">Change Password (leave blank to keep current)</b>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <label class="grid gap-1 text-xs font-semibold text-mute"><span>Current Password</span><input id="profCurPass" type="password" autocomplete="current-password" class="h-[40px] rounded-xl border border-line bg-lav/30 px-3 text-sm text-ink"></label>
                                <label class="grid gap-1 text-xs font-semibold text-mute"><span>New Password (min 8 chars)</span><input id="profNewPass" type="password" autocomplete="new-password" class="h-[40px] rounded-xl border border-line bg-lav/30 px-3 text-sm text-ink"></label>
                            </div>
                        </div>


                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" data-close-modal="adminProfileModal" class="min-h-[40px] px-4 rounded-full border border-line text-xs font-medium text-ink cursor-pointer">Close</button>
                            <x-admin-button type="submit" variant="primary" icon="tick-02">Save Profile</x-admin-button>
                        </div>
                    </form>
                    <section id="admLoginSection" class="px-6 pb-6 space-y-4">
                        <h4 class="font-display font-semibold text-sm text-ink pt-4 border-t border-line">Admin login</h4>
    <x-admin-card title="Admin sign-in" subtitle="With two-factor on there is no attempt limit for admin. With it off, wrong passwords are limited (set below).">
                        <div id="tfaBox" class="space-y-3">
                            <div class="flex items-center justify-between gap-3">
                                <span class="grid gap-0.5"><b class="font-display text-xs font-semibold uppercase tracking-wider text-mute">Two-factor authentication</b><span id="tfaState" class="text-xs text-mute">Loading...</span></span>
                                <x-toggle id="tfaToggle" label="" />
                            </div>
                            <div id="tfaChoice" class="hidden rounded-2xl bg-lav/40 p-4 grid gap-2">
                                <p class="text-xs text-ink">Use the key already in your authenticator app, or start a new one?</p>
                                <div class="flex flex-wrap gap-2 text-xs"><button type="button" id="tfaKeep" class="min-h-[34px] px-3 rounded-full bg-blue text-blueink font-medium cursor-pointer">Keep old key</button><button type="button" id="tfaFresh" class="min-h-[34px] px-3 rounded-full border border-line text-ink cursor-pointer">Start a new one</button></div>
                            </div>
                            <div id="tfaSetup" class="hidden rounded-2xl bg-lav/40 p-4 grid gap-3">
                                <p class="text-xs text-mute">Scan this code with Google Authenticator, Authy or 1Password, then type the 6-digit code to finish. Nothing is switched on until the code is correct.</p>
                                <div class="flex flex-wrap items-center gap-4">
                                    <div id="tfaQr" class="w-[148px] h-[148px] rounded-xl bg-white p-2 grid place-items-center [&>svg]:w-full [&>svg]:h-full" aria-label="QR code"></div>
                                </div>
                                <div class="flex gap-2"><input id="tfaCode" inputmode="numeric" maxlength="6" placeholder="6-digit code" class="h-[40px] flex-1 rounded-xl bg-lav/40 px-3 text-sm tracking-[0.2em] text-ink"><button type="button" id="tfaConfirm" class="min-h-[40px] px-4 rounded-full bg-blue text-blueink text-xs font-medium cursor-pointer">Confirm</button></div>
                            </div>
                            <div id="tfaCodes" class="hidden rounded-2xl bg-lav/40 p-4 grid gap-2">
                                <p class="text-xs text-ink">Save these backup codes now. Each works once if you lose your phone. They are not shown again.</p>
                                <p class="text-xs text-mute">Setup key, if you ever need to add it by hand: <code id="tfaKey" class="break-all font-mono text-ink select-all"></code></p>
                                <pre id="tfaCodesList" class="font-mono text-sm text-ink select-all whitespace-pre-wrap"></pre>
                            </div>
                            <div id="tfaPassRow" class="hidden"><input id="tfaPass" type="password" autocomplete="current-password" placeholder="Current password, needed to change this" class="h-[40px] w-full rounded-xl bg-lav/40 px-3 text-sm text-ink"></div>
                            <div id="tfaActions" class="hidden flex flex-wrap gap-2 text-xs">
                                <button type="button" id="tfaNewCodes" class="min-h-[34px] px-3 rounded-full border border-line text-ink cursor-pointer">New backup codes</button>
                                <button type="button" id="tfaForget" class="min-h-[34px] px-3 rounded-full border border-line text-ink cursor-pointer">Forget trusted devices</button>
                                <button type="button" id="tfaReset" class="min-h-[34px] px-3 rounded-full border border-danger/40 text-danger cursor-pointer">Reset authenticator</button>
                            </div>
                            <p id="tfaMsg" class="hidden text-xs text-danger"></p>
                        </div>
    </x-admin-card>
    <x-admin-card id="limitCard" title="Login attempt limits" subtitle="Admin: wrong passwords before a 15 minute lock, only while two-factor is off. Store users and partners: wrong codes for one login code.">
        <div class="grid grid-cols-3 gap-3 items-end">
            <label class="grid gap-1 text-xs font-medium text-mute"><span>Admin</span><input id="limitAdmin" type="number" min="1" max="10" class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink focus:border-blue focus:outline-none w-full"></label>
            <label class="grid gap-1 text-xs font-medium text-mute"><span>Store users</span><input id="limitStore" type="number" min="1" max="10" class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink focus:border-blue focus:outline-none w-full"></label>
            <label class="grid gap-1 text-xs font-medium text-mute"><span>Partners</span><input id="limitPartner" type="number" min="1" max="10" class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink focus:border-blue focus:outline-none w-full"></label>
        </div>
        <p id="limitMsg" class="hidden mt-3 text-sm text-danger"></p>
        <div class="flex justify-end mt-4"><x-admin-button id="limitSave" variant="primary">Save limits</x-admin-button></div>
    </x-admin-card>
                    </section>
                    </div>
                </dialog>
            </main>
        </div>

        {{-- Mandatory Mobile Fixed Bottom Navigation Bar (< md) --}}
        <nav aria-label="Mobile admin navigation" class="fixed bottom-0 inset-x-0 z-50 md:hidden bg-paper/95 backdrop-blur-md border-t border-line px-2 pt-1.5 pb-[max(0.5rem,env(safe-area-inset-bottom))]">
            <div class="flex gap-0.5 max-w-lg mx-auto overflow-x-auto no-scrollbar [&>button]:flex-1 [&>button]:min-w-[54px]">
                <button type="button" data-main-tab="ambons" data-sec="brand_hero" class="mob-sec-btn flex flex-col items-center justify-center gap-0.5 min-h-[52px] rounded-2xl text-[11px] font-semibold bg-lav text-bluetext cursor-pointer">
                    <x-icon name="home-01" size="text-[20px]" /><span>Ambons</span>
                </button>
                <button type="button" data-main-tab="ambons" data-sec="colors" class="mob-sec-btn flex flex-col items-center justify-center gap-0.5 min-h-[52px] rounded-2xl text-[11px] font-semibold text-mute cursor-pointer">
                    <x-icon name="paint-board" size="text-[20px]" /><span>Colors</span>
                </button>
                <button type="button" data-main-tab="marketing" data-mk-tab="analytics" class="mob-sec-btn flex flex-col items-center justify-center gap-0.5 min-h-[52px] rounded-2xl text-[11px] font-semibold text-mute cursor-pointer">
                    <x-icon name="sparkles" size="text-[20px]" /><span>Marketing</span>
                </button>
                <button type="button" data-main-tab="marketing" data-mk-tab="blogs" class="mob-sec-btn flex flex-col items-center justify-center gap-0.5 min-h-[52px] rounded-2xl text-[11px] font-semibold text-mute cursor-pointer">
                    <x-icon name="pencil-edit-01" size="text-[20px]" /><span>Blogs</span>
                </button>
                <button type="button" data-main-tab="ambons" data-sec="chat_leads" class="mob-sec-btn relative flex flex-col items-center justify-center gap-0.5 min-h-[52px] rounded-2xl text-[11px] font-semibold text-mute cursor-pointer">
                    <x-icon name="notification-02" size="text-[20px]" /><span>Leads</span>
                </button>
                <button type="button" data-main-tab="partners" class="mob-sec-btn flex flex-col items-center justify-center gap-0.5 min-h-[52px] rounded-2xl text-[11px] font-semibold text-mute cursor-pointer">
                    <span class="relative inline-flex"><x-icon name="user-group" size="text-[20px]" /><i data-pt-newdot-mini hidden class="absolute -top-0.5 -right-1 w-2.5 h-2.5 rounded-full bg-danger"></i></span><span>Partners</span>
                </button>
                <button type="button" data-main-tab="stores" class="mob-sec-btn flex flex-col items-center justify-center gap-0.5 min-h-[52px] rounded-2xl text-[11px] font-semibold text-mute cursor-pointer">
                    <x-icon name="store-01" size="text-[20px]" /><span>Stores</span>
                </button>
                <button type="button" data-main-tab="plans" class="mob-sec-btn flex flex-col items-center justify-center gap-0.5 min-h-[52px] rounded-2xl text-[11px] font-semibold text-mute cursor-pointer">
                    <x-icon name="money-bag-02" size="text-[20px]" /><span>Plans</span>
                </button>
                <button type="button" data-main-tab="help" class="mob-sec-btn flex flex-col items-center justify-center gap-0.5 min-h-[52px] rounded-2xl text-[11px] font-semibold text-mute cursor-pointer">
                    <x-icon name="customer-support" size="text-[20px]" /><span>Help</span>
                </button>
                <button type="button" data-main-tab="builder" class="mob-sec-btn flex flex-col items-center justify-center gap-0.5 min-h-[52px] rounded-2xl text-[11px] font-semibold text-mute cursor-pointer">
                    <x-icon name="layout-01" size="text-[20px]" /><span>Builder</span>
                </button>
                <button type="button" data-main-tab="security" class="mob-sec-btn flex flex-col items-center justify-center gap-0.5 min-h-[52px] rounded-2xl text-[11px] font-semibold text-mute cursor-pointer">
                    <x-icon name="security-check" size="text-[20px]" /><span>Security</span>
                </button>
                <button type="button" data-main-tab="scaling" class="mob-sec-btn flex flex-col items-center justify-center gap-0.5 min-h-[52px] rounded-2xl text-[11px] font-semibold text-mute cursor-pointer">
                    <x-icon name="chart-increase" size="text-[20px]" /><span>Scaling</span>
                </button>
            </div>
        </nav>
    </div>
    @endif

    {{-- Toast --}}
    <div id="admToast" hidden role="status" class="fixed left-1/2 -translate-x-1/2 bottom-24 md:bottom-6 z-50 bg-ink text-paper px-4 py-2.5 rounded-full shadow-xl text-sm font-semibold flex items-center gap-2 max-w-[calc(100vw-32px)]">
        <x-icon name="checkmark-circle-02" size="text-[18px]" class="text-success" />
        <span id="admToastMsg"></span>
    </div>

    <script>
        window.__AMBONS_ADMIN__ = {
            authenticated: @json($authenticated),
            site: @json($authenticated ? $site : null),   // visitors never receive the CMS payload
        };
    </script>
</body>
</html>

