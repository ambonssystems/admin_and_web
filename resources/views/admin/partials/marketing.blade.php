{{-- MARKETING MODULE (7 Nested Sub-Tabs, Zero-Reload AJAX, Tailwind + Hugeicons ONLY) --}}
<div id="mainTab-marketing" class="hidden space-y-5">
    <div class="flex items-center justify-between gap-3 flex-wrap">
        <div>
            <h1 class="font-display font-semibold text-[26px] sm:text-[32px] leading-tight text-ink">Marketing &amp; Growth</h1>
            <p class="text-sm text-mute mt-0.5">Live zero-click-miss tracking, SEO/GEO, Search Console, Ads &amp; Pixels, Blogs, WhatsApp &amp; Email campaigns.</p>
        </div>
        <div class="flex items-center gap-2">
            <x-admin-button href="/blog" target="_blank" rel="noopener" icon="file-01">Public Blog</x-admin-button>
            <x-admin-button href="/sitemap.xml" target="_blank" rel="noopener" icon="globe-02">Sitemap XML</x-admin-button>
        </div>
    </div>

    {{-- 7 Horizontally Scrollable Nested Sub-Tabs --}}
    <div id="mkSubTabs" role="tablist" class="flex gap-2 overflow-x-auto md:flex-wrap no-scrollbar pb-1">
        <button type="button" role="tab" data-mk-tab="analytics" aria-selected="true" class="mk-pill shrink-0 inline-flex items-center gap-2 min-h-[42px] px-4 rounded-full text-sm font-display font-medium cursor-pointer bg-blue text-blueink">
            <x-icon name="dashboard-square-01" size="text-[17px]" /><span>Live Analytics</span>
        </button>
        <button type="button" role="tab" data-mk-tab="seo_geo" aria-selected="false" class="mk-pill shrink-0 inline-flex items-center gap-2 min-h-[42px] px-4 rounded-full text-sm font-display font-medium cursor-pointer border border-line bg-paper text-ink">
            <x-icon name="search-01" size="text-[17px]" /><span>SEO &amp; GEO</span>
        </button>
        <button type="button" role="tab" data-mk-tab="search_console" aria-selected="false" class="mk-pill shrink-0 inline-flex items-center gap-2 min-h-[42px] px-4 rounded-full text-sm font-display font-medium cursor-pointer border border-line bg-paper text-ink">
            <x-icon name="shield-01" size="text-[17px]" /><span>Search Console</span>
        </button>
        <button type="button" role="tab" data-mk-tab="ads_pixels" aria-selected="false" class="mk-pill shrink-0 inline-flex items-center gap-2 min-h-[42px] px-4 rounded-full text-sm font-display font-medium cursor-pointer border border-line bg-paper text-ink">
            <x-icon name="sparkles" size="text-[17px]" /><span>Ads &amp; Pixels</span>
        </button>
        <button type="button" role="tab" data-mk-tab="blogs" aria-selected="false" class="mk-pill shrink-0 inline-flex items-center gap-2 min-h-[42px] px-4 rounded-full text-sm font-display font-medium cursor-pointer border border-line bg-paper text-ink">
            <x-icon name="pencil-edit-01" size="text-[17px]" /><span>Blogs &amp; CMS</span>
        </button>
        <button type="button" role="tab" data-mk-tab="whatsapp" aria-selected="false" class="mk-pill shrink-0 inline-flex items-center gap-2 min-h-[42px] px-4 rounded-full text-sm font-display font-medium cursor-pointer border border-line bg-paper text-ink">
            <x-icon name="whatsapp" size="text-[17px]" /><span>WhatsApp</span>
        </button>
        <button type="button" role="tab" data-mk-tab="email" aria-selected="false" class="mk-pill shrink-0 inline-flex items-center gap-2 min-h-[42px] px-4 rounded-full text-sm font-display font-medium cursor-pointer border border-line bg-paper text-ink">
            <x-icon name="notification-01" size="text-[17px]" /><span>Email Marketing</span>
        </button>
        <button type="button" role="tab" data-mk-tab="brands" aria-selected="false" class="mk-pill shrink-0 inline-flex items-center gap-2 min-h-[42px] px-4 rounded-full text-sm font-display font-medium cursor-pointer border border-line bg-paper text-ink">
            <x-icon name="building-02" size="text-[17px]" /><span>Brand Logos</span>
        </button>
        <button type="button" role="tab" data-mk-tab="reviews" aria-selected="false" class="mk-pill shrink-0 inline-flex items-center gap-2 min-h-[42px] px-4 rounded-full text-sm font-display font-medium cursor-pointer border border-line bg-paper text-ink">
            <x-icon name="star" size="text-[17px]" /><span>Client Reviews</span>
        </button>
    </div>

    {{-- A. LIVE ANALYTICS --}}
    <div id="mk-panel-analytics" class="space-y-5">
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="rounded-[22px] border border-line bg-paper p-5">
                <div class="flex items-center gap-2.5 text-mute text-xs font-semibold"><span class="w-9 h-9 rounded-xl bg-lav text-bluetext grid place-items-center"><x-icon name="user" size="text-[19px]" /></span><span>Today's Visitors</span></div>
                <b id="mkKpiVisitors" class="block font-display font-semibold text-[30px] text-ink mt-3 tabular-nums">0</b>
            </div>
            <div class="rounded-[22px] border border-line bg-paper p-5">
                <div class="flex items-center gap-2.5 text-mute text-xs font-semibold"><span class="w-9 h-9 rounded-xl bg-lav text-bluetext grid place-items-center"><x-icon name="navigation-03" size="text-[19px]" /></span><span>Total CTA Clicks</span></div>
                <b id="mkKpiClicks" class="block font-display font-semibold text-[30px] text-ink mt-3 tabular-nums">0</b>
            </div>
            <div class="rounded-[22px] border border-line bg-paper p-5">
                <div class="flex items-center gap-2.5 text-mute text-xs font-semibold"><span class="w-9 h-9 rounded-xl bg-lav text-bluetext grid place-items-center"><x-icon name="whatsapp" size="text-[19px]" /></span><span>WhatsApp / Call Clicks</span></div>
                <b id="mkKpiWaCall" class="block font-display font-semibold text-[30px] text-ink mt-3 tabular-nums">0</b>
            </div>
            <div id="mkTopCard" role="button" tabindex="0" title="View all traffic sources" class="rounded-[22px] border border-line bg-paper p-5 cursor-pointer hover:border-blue transition-colors">
                <div class="flex items-center gap-2.5 text-mute text-xs font-semibold"><span class="w-9 h-9 rounded-xl bg-lav text-bluetext grid place-items-center"><x-icon name="globe-02" size="text-[19px]" /></span><span>Top Traffic Source</span></div>
                <div class="mt-3 flex flex-wrap items-baseline gap-x-2 min-w-0"><b id="mkKpiTopSrc" class="font-display font-semibold text-[24px] leading-tight text-ink break-words">-</b><span id="mkKpiTopPct" class="text-sm font-medium text-mute tabular-nums shrink-0"></span></div>
                <div class="mt-1.5 flex items-center justify-between gap-2"><p id="mkKpiTopList" class="text-xs text-mute truncate min-w-0">&nbsp;</p><select id="mkTopPeriod" aria-label="Period" class="h-[28px] rounded-full border border-line bg-paper px-2 text-[11px] font-medium text-ink cursor-pointer"><option value="1">Today</option><option value="7" selected>7 days</option><option value="30">30 days</option></select></div>
            </div>
        </div>

        {{-- Visitor tracking (consented visitors; anonymous visits are counted separately) --}}
        <x-admin-card id="vtList" title="Visitors" subtitle="First-party visitor tracking, set only after cookie consent">
            <x-slot:header>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-2 rounded-full bg-lav px-3.5 py-1.5 text-xs font-semibold text-bluetext"><span class="w-2 h-2 rounded-full bg-success"></span><span id="vtLive">0</span> live now</span>
                    <select id="vtWho" data-ui-select class="h-[38px] rounded-full border border-line bg-paper px-3 text-xs font-medium text-ink"><option value="all">Everyone</option><option value="real">Real visitors</option><option value="own">Ours and tests</option></select>
                    <x-admin-button id="vtClean" class="!min-h-[36px] !px-3 text-xs">Clean data</x-admin-button>
                    <select id="vtDays" data-ui-select class="h-[38px] rounded-full border border-line bg-paper px-3 text-xs font-medium text-ink"><option value="1">Last 24h</option><option value="7" selected>Last 7 days</option><option value="30">Last 30 days</option><option value="90">Last 90 days</option></select>
                    <select id="vtCity" data-ui-select class="h-[38px] rounded-full border border-line bg-paper px-3 text-xs font-medium text-ink"><option value="all">All cities</option></select>
                    <select id="vtSource" data-ui-select class="h-[38px] rounded-full border border-line bg-paper px-3 text-xs font-medium text-ink"><option value="all">All sources</option></select>
                    <select id="vtDevice" data-ui-select class="h-[38px] rounded-full border border-line bg-paper px-3 text-xs font-medium text-ink"><option value="all">All devices</option><option>Desktop</option><option>Mobile</option><option>Tablet</option></select>
                    <select id="vtLead" data-ui-select class="h-[38px] rounded-full border border-line bg-paper px-3 text-xs font-medium text-ink"><option value="all">With or without lead</option><option value="yes">Has lead</option><option value="no">No lead</option></select>
                </div>
            </x-slot:header>
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-sm">
                    <thead><tr class="border-b border-line text-left text-xs font-semibold text-mute">
                        <th class="py-2.5 px-2">Visitor</th><th class="py-2.5 px-2">Location</th><th class="py-2.5 px-2">Source</th><th class="py-2.5 px-2">Device</th><th class="py-2.5 px-2">Activity</th><th class="py-2.5 px-2">Last seen</th><th></th>
                    </tr></thead>
                    <tbody id="vtRows" class="divide-y divide-line/60"></tbody>
                </table>
            </div>
            <p id="vtAnon" class="mt-3 text-xs text-mute"></p>
            <dialog id="vtCleanBox" class="w-[min(440px,94vw)] rounded-[24px] border border-line bg-paper p-6 shadow-2xl">
                <h3 class="font-display font-semibold text-lg text-ink">Clean visitor data</h3>
                <p class="text-sm text-mute mt-1">Deleted visits and their activity cannot be brought back.</p>
                <div class="grid gap-2 mt-4">
                    <x-admin-button data-clean="own" variant="primary" class="!min-h-[40px] text-sm">Delete our own and test visits</x-admin-button>
                    <x-admin-button data-clean="all" variant="danger" class="!min-h-[40px] text-sm">Delete all visitor data</x-admin-button>
                    <x-admin-button data-clean="" class="!min-h-[40px] text-sm">Cancel</x-admin-button>
                </div>
            </dialog>
        </x-admin-card>


        {{-- Traffic quality: humans vs bots vs VPN; waste leads are kept out of visitors and leads --}}
        <x-admin-card id="tqCard" title="Traffic quality" subtitle="Bots, crawlers, VPN and spam traffic are kept in Waste leads and never counted as visitors or leads.">
            <x-slot:header>
                <select id="tqDays" data-ui-select aria-label="Period" class="h-[38px] rounded-full border border-line bg-paper px-3 text-xs font-medium text-ink"><option value="1">Today</option><option value="7" selected>Last 7 days</option><option value="30">Last 30 days</option><option value="90">Last 90 days</option></select>
            </x-slot:header>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="rounded-2xl border border-line bg-lav/25 p-4"><div class="flex items-center gap-2 text-xs text-mute"><x-icon name="user-check-01" size="text-[18px]" class="text-success" />Human</div><span id="tqHuman" class="block mt-2 font-display font-medium text-[28px] text-ink tabular-nums">0</span></div>
                <div class="rounded-2xl border border-line bg-lav/25 p-4"><div class="flex items-center gap-2 text-xs text-mute"><x-icon name="robot-01" size="text-[18px]" class="text-danger" />Bot</div><span id="tqBot" class="block mt-2 font-display font-medium text-[28px] text-ink tabular-nums">0</span></div>
                <div class="rounded-2xl border border-line bg-lav/25 p-4"><div class="flex items-center gap-2 text-xs text-mute"><x-icon name="shield-user" size="text-[18px]" class="text-warn" />VPN or mismatch</div><span id="tqVpn" class="block mt-2 font-display font-medium text-[28px] text-ink tabular-nums">0</span></div>
            </div>
            <h3 class="mt-6 mb-2 font-display font-medium text-sm text-ink">Waste leads</h3>
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-sm">
                    <thead><tr class="border-b border-line text-left text-xs font-medium text-mute"><th class="py-2.5 px-2">When</th><th class="py-2.5 px-2">Type</th><th class="py-2.5 px-2">Why</th><th class="py-2.5 px-2">Page</th><th class="py-2.5 px-2">IP</th><th class="py-2.5 px-2">Browser</th></tr></thead>
                    <tbody id="tqRows" class="divide-y divide-line/60"></tbody>
                </table>
            </div>
        </x-admin-card>

        <x-admin-card title="Live Click &amp; Pageview Log" subtitle="IP geolocation by DB-IP.com (IP to City Lite, CC BY 4.0). Lookups run locally on this server.">
            <x-slot:header>
                <div class="flex flex-wrap items-center gap-2">
                    <select id="mkAnDays" data-ui-select class="h-[38px] rounded-full border border-line bg-paper px-3 text-xs font-medium text-ink">
                        <option value="1">Last 24h</option>
                        <option value="7" selected>Last 7 days</option>
                        <option value="30">Last 30 days</option>
                    </select>
                    <select id="mkAnSource" data-ui-select class="h-[38px] rounded-full border border-line bg-paper px-3 text-xs font-medium text-ink">
                        <option value="all">All sources</option>
                    </select>
                    <select id="mkAnType" data-ui-select class="h-[38px] rounded-full border border-line bg-paper px-3 text-xs font-medium text-ink">
                        <option value="main" selected>Main events</option>
                        <option value="pageview">Pageviews only</option>
                        <option value="click">Clicks only</option>
                        <option value="form">Forms only</option>
                        <option value="section_view">Sections viewed</option>
                        <option value="all">All events</option>
                    </select>
                    <x-admin-button id="mkAnRefreshBtn" icon="refresh" class="!min-h-[38px] !px-3.5 text-xs">Refresh</x-admin-button>
                </div>
            </x-slot:header>
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-sm">
                    <thead>
                        <tr class="border-b border-line text-left text-xs font-semibold text-mute">
                            <th class="py-2.5 px-2">Time</th>
                            <th class="py-2.5 px-2">Page</th>
                            <th class="py-2.5 px-2">Event</th>
                            <th class="py-2.5 px-2">Source</th>
                            <th class="py-2.5 px-2">Device / City</th>
                            <th class="py-2.5 px-2">Visitor</th>
                        </tr>
                    </thead>
                    <tbody id="mkAnRows" class="divide-y divide-line/60"></tbody>
                </table>
            </div>
        </x-admin-card>
    </div>

    {{-- B. SEO & GEO MANAGER --}}
    <div id="mk-panel-seo_geo" class="hidden space-y-5">
        <div class="grid grid-cols-1 xl:grid-cols-2 gap-5">
            <x-admin-card title="Page Meta &amp; Canonical SEO" subtitle="Manage dynamic Meta Title, Description &amp; Canonical URL per page">
                <form id="mkSeoPageForm" class="grid gap-3 mb-4 pb-4 border-b border-line">
                    <div class="grid grid-cols-2 gap-3">
                        <label class="grid gap-1 text-xs font-semibold text-mute"><span>Page Key</span><input id="spKey" placeholder="home / blog" required class="h-[42px] rounded-xl border border-line bg-lav/30 px-3 text-sm text-ink"></label>
                        <label class="grid gap-1 text-xs font-semibold text-mute"><span>Page Path</span><input id="spPath" placeholder="/ or /blog" required class="h-[42px] rounded-xl border border-line bg-lav/30 px-3 text-sm text-ink"></label>
                    </div>
                    <label class="grid gap-1 text-xs font-semibold text-mute"><span>Meta Title</span><input id="spTitle" required class="h-[42px] rounded-xl border border-line bg-lav/30 px-3 text-sm text-ink"></label>
                    <label class="grid gap-1 text-xs font-semibold text-mute"><span>Meta Description</span><textarea id="spDesc" rows="2" class="rounded-xl border border-line bg-lav/30 p-3 text-sm text-ink"></textarea></label>
                    <label class="grid gap-1 text-xs font-semibold text-mute"><span>Canonical URL</span><input id="spCanon" placeholder="https://ambons.com/" class="h-[42px] rounded-xl border border-line bg-lav/30 px-3 text-sm text-ink"></label>
                    <div class="flex justify-end"><x-admin-button type="submit" variant="primary" icon="tick-02">Save SEO Page</x-admin-button></div>
                </form>
                <div id="mkSeoPagesList" class="divide-y divide-line"></div>
            </x-admin-card>

            <x-admin-card title="robots.txt, /llms.txt (GEO) &amp; XML Sitemap" subtitle="Control Google crawlers and AI Search engines (ChatGPT, Perplexity, Gemini)">
                <x-slot:header>
                    <x-admin-button id="mkGenSitemapBtn" variant="primary" icon="globe-02" class="!min-h-[38px] text-xs">Generate XML Sitemap</x-admin-button>
                </x-slot:header>
                <div class="grid gap-4">
                    <label class="grid gap-1 text-xs font-semibold text-mute">
                        <span>robots.txt (<a href="/robots.txt" target="_blank" class="text-bluetext underline">/robots.txt</a>)</span>
                        <textarea id="mkRobotsTxt" rows="4" class="rounded-xl border border-line bg-lav/30 p-3 font-mono text-xs text-ink"></textarea>
                    </label>
                    <label class="grid gap-1 text-xs font-semibold text-mute">
                        <span>llms.txt for AI / GEO (<a href="/llms.txt" target="_blank" class="text-bluetext underline">/llms.txt</a>)</span>
                        <textarea id="mkLlmsTxt" rows="6" class="rounded-xl border border-line bg-lav/30 p-3 font-mono text-xs text-ink"></textarea>
                    </label>
                    <div class="flex justify-end">
                        <x-admin-button id="mkSaveSeoFilesBtn" variant="primary" icon="tick-02">Save robots.txt &amp; llms.txt</x-admin-button>
                    </div>
                </div>
            </x-admin-card>
        </div>

        <x-admin-card title="Programmatic SEO (pSEO) Landing Page Builder" subtitle="Create City + Industry landing pages (e.g., /up-fsda-medical-store-website-lucknow) using one reusable template">
            <form id="mkPseoForm" class="grid grid-cols-1 md:grid-cols-3 gap-3 pb-5 mb-4 border-b border-line">
                <label class="grid gap-1 text-xs font-semibold text-mute"><span>City *</span><input id="psCity" placeholder="Lucknow" required class="h-[42px] rounded-xl border border-line bg-lav/30 px-3 text-sm text-ink"></label>
                <label class="grid gap-1 text-xs font-semibold text-mute"><span>Industry *</span><input id="psIndustry" placeholder="Medical Store Website" required class="h-[42px] rounded-xl border border-line bg-lav/30 px-3 text-sm text-ink"></label>
                <label class="grid gap-1 text-xs font-semibold text-mute"><span>Custom Slug (optional)</span><input id="psSlug" placeholder="up-fsda-medical-store-website-kanpur" class="h-[42px] rounded-xl border border-line bg-lav/30 px-3 text-sm text-ink"></label>
                <label class="md:col-span-2 grid gap-1 text-xs font-semibold text-mute"><span>Page Headline *</span><input id="psHeadline" placeholder="FSDA Medical Store Website in Kanpur" required class="h-[42px] rounded-xl border border-line bg-lav/30 px-3 text-sm text-ink"></label>
                <label class="grid gap-1 text-xs font-semibold text-mute"><span>Highlights (comma separated)</span><input id="psHighlights" placeholder="Weekly FSDA Sync, GST Billing, Mobile App" class="h-[42px] rounded-xl border border-line bg-lav/30 px-3 text-sm text-ink"></label>
                <label class="md:col-span-3 grid gap-1 text-xs font-semibold text-mute"><span>Subheadline</span><input id="psSub" placeholder="Fast pharmacy website and inventory software..." class="h-[42px] rounded-xl border border-line bg-lav/30 px-3 text-sm text-ink"></label>
                <div class="md:col-span-3 flex justify-end"><x-admin-button type="submit" variant="primary" icon="add-01">Create pSEO Landing Page</x-admin-button></div>
            </form>
            <div id="mkPseoList" class="divide-y divide-line"></div>
        </x-admin-card>
    </div>

    {{-- C. SEARCH CONSOLE & WEBMASTER --}}
    <div id="mk-panel-search_console" class="hidden space-y-5">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            <x-admin-card title="Google Search Console &amp; Bing Webmaster" subtitle="Paste meta tags or verification tokens — auto-injected into public &lt;head&gt;">
                <form id="mkWebmasterForm" class="grid gap-4">
                    <label class="grid gap-1 text-xs font-semibold text-mute">
                        <span>Google Search Console Verification Tag / Token</span>
                        <input id="wmGoogle" placeholder='<meta name="google-site-verification" content="..." />' class="h-[44px] rounded-xl border border-line bg-lav/30 px-3.5 font-mono text-xs text-ink">
                    </label>
                    <label class="grid gap-1 text-xs font-semibold text-mute">
                        <span>Bing Webmaster Verification Tag / Token</span>
                        <input id="wmBing" placeholder='<meta name="msvalidate.01" content="..." />' class="h-[44px] rounded-xl border border-line bg-lav/30 px-3.5 font-mono text-xs text-ink">
                    </label>
                    <div class="flex justify-end"><x-admin-button type="submit" variant="primary" icon="tick-02">Save Verification Tags</x-admin-button></div>
                </form>
            </x-admin-card>

            <x-admin-card title="Sitemap Submission &amp; HTML Verification File" subtitle="Quick sitemap copy + optional root HTML file upload">
                <div class="space-y-4">
                    <div class="rounded-2xl border border-line bg-lav/30 p-4 flex items-center justify-between gap-3 flex-wrap">
                        <div class="min-w-0">
                            <span class="block text-xs font-semibold text-mute">Live Sitemap URL</span>
                            <code id="mkSitemapUrlText" class="text-sm font-semibold text-bluetext break-all">{{ url('/sitemap.xml') }}</code>
                        </div>
                        <x-admin-button id="mkCopySitemapBtn" icon="copy-01" class="!min-h-[38px] text-xs">Copy Sitemap URL</x-admin-button>
                    </div>

                    <div class="rounded-2xl border border-dashed border-line p-4 space-y-2.5">
                        <b class="block text-xs font-semibold text-ink">Optional HTML Verification File (e.g. googleXXXX.html)</b>
                        <p id="wmFileStatus" class="text-xs text-mute">No verification file uploaded yet.</p>
                        <input type="file" id="wmFileInput" accept=".html,.htm,.txt,.xml" hidden>
                        <x-admin-button id="wmFileUploadBtn" icon="upload-01" class="!min-h-[38px] text-xs">Upload Verification File</x-admin-button>
                    </div>
                </div>
            </x-admin-card>
        </div>
    </div>

    {{-- D. ADS & PIXELS (META + GOOGLE + CLARITY) --}}
    <div id="mk-panel-ads_pixels" class="hidden">
        <x-admin-card title="Ads, Analytics &amp; Heatmap Pixels" subtitle="Toggle each integration Active/Inactive — active scripts auto-inject into the public website">
            <form id="mkAdsForm" class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                <div class="rounded-2xl border border-line bg-lav/25 p-4 space-y-3">
                    <div class="flex items-center justify-between"><b class="font-display text-sm font-semibold">Meta Pixel &amp; Conversions API (CAPI)</b><label class="inline-flex items-center gap-2 text-xs font-medium cursor-pointer"><input type="checkbox" id="adMetaOn" class="w-4 h-4 accent-blue">Active</label></div>
                    <label class="grid gap-1 text-xs font-semibold text-mute"><span>Meta Pixel ID</span><input id="adMetaPixel" placeholder="123456789012345" class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink"></label>
                    <label class="grid gap-1 text-xs font-semibold text-mute"><span>Conversions API (CAPI) Access Token (fires server-side Lead/Contact)</span><input id="adMetaCapi" placeholder="EAA..." class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink"></label>
                </div>

                <div class="rounded-2xl border border-line bg-lav/25 p-4 space-y-3">
                    <div class="flex items-center justify-between"><b class="font-display text-sm font-semibold">Google Analytics 4 (GA4) &amp; GTM</b><label class="inline-flex items-center gap-2 text-xs font-medium cursor-pointer"><input type="checkbox" id="adGoogleOn" class="w-4 h-4 accent-blue">Active</label></div>
                    <label class="grid gap-1 text-xs font-semibold text-mute"><span>GA4 Measurement ID</span><input id="adGa4" placeholder="G-XXXXXXXXXX" class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink"></label>
                    <label class="grid gap-1 text-xs font-semibold text-mute"><span>Google Tag Manager ID</span><input id="adGtm" placeholder="GTM-XXXXXXX" class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink"></label>
                </div>

                <div class="rounded-2xl border border-line bg-lav/25 p-4 space-y-3">
                    <div class="flex items-center justify-between"><b class="font-display text-sm font-semibold">Google Ads Conversion Tracking</b><label class="inline-flex items-center gap-2 text-xs font-medium cursor-pointer"><input type="checkbox" id="adGadsOn" class="w-4 h-4 accent-blue">Active</label></div>
                    <label class="grid gap-1 text-xs font-semibold text-mute"><span>Conversion ID</span><input id="adGadsId" placeholder="AW-XXXXXXXXX" class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink"></label>
                    <label class="grid gap-1 text-xs font-semibold text-mute"><span>Conversion Label</span><input id="adGadsLabel" placeholder="AbCdEfGhIjK" class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink"></label>
                </div>

                <div class="rounded-2xl border border-line bg-lav/25 p-4 space-y-3">
                    <div class="flex items-center justify-between"><b class="font-display text-sm font-semibold">Microsoft Clarity (Heatmaps &amp; Recordings)</b><label class="inline-flex items-center gap-2 text-xs font-medium cursor-pointer"><input type="checkbox" id="adClarityOn" class="w-4 h-4 accent-blue">Active</label></div>
                    <label class="grid gap-1 text-xs font-semibold text-mute"><span>Clarity Project ID</span><input id="adClarityId" placeholder="abc123xyz" class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink"></label>
                </div>

                <div class="lg:col-span-2 flex justify-end"><x-admin-button type="submit" variant="primary" icon="tick-02">Save Ads &amp; Pixels</x-admin-button></div>
            </form>
        </x-admin-card>
    </div>

    {{-- E. BLOGS & CONTENT CMS (Medium-Style Professional Rich-Text Editor) --}}
    <div id="mk-panel-blogs" class="hidden space-y-5">
        <div class="grid grid-cols-1 xl:grid-cols-[minmax(0,1fr)_340px] gap-5 items-start">
            <x-admin-card padding="p-0" class="overflow-hidden">
                <form id="mkBlogForm" class="divide-y divide-line">
                    <input type="hidden" id="blId">
                    <input type="hidden" id="blFeaturedUrl">

                    {{-- Top Action Bar --}}
                    <div class="px-5 py-3.5 bg-lav/25 flex items-center justify-between gap-3 flex-wrap">
                        <div class="flex items-center gap-2.5 flex-wrap">
                            <span class="font-display font-semibold text-sm text-ink">Story Editor</span>
                            <select id="blStatus" class="h-[34px] rounded-full border border-line bg-paper px-3 text-xs font-medium text-ink">
                                <option value="published">Published</option>
                                <option value="draft">Draft</option>
                            </select>
                            <input id="blCat" value="Engineering" placeholder="Category" class="h-[34px] w-36 rounded-full border border-line bg-paper px-3 text-xs font-semibold text-ink">
                        </div>
                        <div class="flex items-center gap-2">
                            <x-admin-button id="blClearBtn" class="!min-h-[36px] !px-3.5 text-xs">New Story</x-admin-button>
                            <x-admin-button type="submit" variant="primary" icon="tick-02" class="!min-h-[36px] !px-4 text-xs">Publish / Save</x-admin-button>
                        </div>
                    </div>

                    {{-- Featured Cover Image --}}
                    <div class="px-6 pt-5 pb-3">
                        <input type="file" id="blCoverFile" accept="image/png,image/jpeg,image/webp,image/gif" hidden>
                        <div id="blCoverPreview" class="hidden relative mb-3 rounded-2xl overflow-hidden border border-line">
                            <img id="blCoverImg" src="" alt="Cover" class="w-full max-h-[260px] object-cover">
                            <button type="button" id="blCoverRemove" class="absolute top-3 right-3 rounded-full bg-night/80 text-blueink px-3 py-1 text-xs font-medium cursor-pointer hover:bg-danger">Remove Cover</button>
                        </div>
                        <button type="button" id="blCoverBtn" class="inline-flex items-center gap-2 text-xs font-medium text-mute hover:text-bluetext cursor-pointer">
                            <span>Add / Change Cover Image</span>
                        </button>
                    </div>

                    {{-- Medium-Style Borderless Title & Excerpt --}}
                    <div class="px-6 py-4 space-y-2 border-t-0">
                        <input id="blTitle" required placeholder="Title of your story…" class="w-full bg-transparent border-0 font-display font-medium text-[28px] sm:text-[34px] leading-tight text-ink placeholder:text-mute/50 focus:outline-none">
                        <input id="blExcerpt" placeholder="Write a short subtitle or excerpt (shown in blog cards & Google)…" class="w-full bg-transparent border-0 text-base text-mute placeholder:text-mute/50 focus:outline-none">
                    </div>

                    {{-- Sticky Rich-Text + Image + Copyable Command Toolbar (Hugeicons ONLY) --}}
                    <div class="sticky top-0 z-20 px-4 py-2.5 bg-paper/95 backdrop-blur-md flex items-center gap-1 flex-wrap">
                        <button type="button" data-ed-cmd="formatBlock" data-ed-val="H2" title="Heading 2" class="ed-btn min-w-[34px] h-[34px] px-2 rounded-lg hover:bg-lav font-display font-medium text-xs text-ink cursor-pointer">H2</button>
                        <button type="button" data-ed-cmd="formatBlock" data-ed-val="H3" title="Heading 3" class="ed-btn min-w-[34px] h-[34px] px-2 rounded-lg hover:bg-lav font-display font-medium text-xs text-ink cursor-pointer">H3</button>
                        <button type="button" data-ed-cmd="formatBlock" data-ed-val="P" title="Paragraph" class="ed-btn min-w-[34px] h-[34px] px-2 rounded-lg hover:bg-lav font-semibold text-xs text-mute cursor-pointer">¶</button>
                        <span class="w-px h-5 bg-line mx-1"></span>
                        <button type="button" data-ed-cmd="bold" title="Bold" class="ed-btn w-[34px] h-[34px] rounded-lg hover:bg-lav font-medium text-sm text-ink cursor-pointer">B</button>
                        <button type="button" data-ed-cmd="italic" title="Italic" class="ed-btn w-[34px] h-[34px] rounded-lg hover:bg-lav italic font-serif text-sm text-ink cursor-pointer">I</button>
                        <button type="button" data-ed-cmd="underline" title="Underline" class="ed-btn w-[34px] h-[34px] rounded-lg hover:bg-lav underline text-sm text-ink cursor-pointer">U</button>
                        <span class="w-px h-5 bg-line mx-1"></span>
                        <button type="button" data-ed-cmd="insertUnorderedList" title="Bullet list" class="ed-btn w-[34px] h-[34px] rounded-lg hover:bg-lav grid place-items-center text-ink cursor-pointer"><x-icon name="menu-01" size="text-[16px]" /></button>
                        <button type="button" data-ed-cmd="insertOrderedList" title="Numbered list" class="ed-btn min-w-[34px] h-[34px] px-1.5 rounded-lg hover:bg-lav font-mono text-xs font-medium text-ink cursor-pointer">1.</button>
                        <button type="button" data-ed-cmd="formatBlock" data-ed-val="BLOCKQUOTE" title="Quote" class="ed-btn w-[34px] h-[34px] rounded-lg hover:bg-lav grid place-items-center text-ink cursor-pointer"><x-icon name="quote-up" size="text-[16px]" /></button>
                        <button type="button" id="edLinkBtn" title="Insert Link" class="ed-btn w-[34px] h-[34px] rounded-lg hover:bg-lav grid place-items-center text-ink cursor-pointer"><x-icon name="globe-02" size="text-[16px]" /></button>
                        <button type="button" data-ed-cmd="insertHorizontalRule" title="Divider" class="ed-btn w-[34px] h-[34px] rounded-lg hover:bg-lav font-medium text-xs text-ink cursor-pointer">—</button>
                        <span class="w-px h-5 bg-line mx-1"></span>

                        {{-- Insert Inline Image (with Alignment controls!) --}}
                        <input type="file" id="edInlineImgFile" accept="image/png,image/jpeg,image/webp,image/gif" hidden>
                        <button type="button" id="edInsertImgBtn" class="inline-flex items-center gap-1.5 h-[34px] px-3 rounded-full border border-line bg-lav/40 hover:border-blue text-xs font-medium text-ink cursor-pointer">
                            <span>Insert Image</span>
                        </button>

                        {{-- Insert Copyable Command / Code Block --}}
                        <button type="button" id="edInsertCmdBtn" class="inline-flex items-center gap-1.5 h-[34px] px-3 rounded-full bg-night text-blueink hover:bg-blue text-xs font-medium cursor-pointer">
                            <span>+ Command Block</span>
                        </button>
                    </div>

                    {{-- Sticky Image Alignment & Resize Bar (opens automatically on insert or image click) --}}
                    <div id="edImgAlignBar" class="hidden sticky top-[54px] z-20 px-5 py-2.5 bg-lav/95 backdrop-blur-md border-b border-blue/25 flex items-center justify-between gap-3 flex-wrap">
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <span class="text-xs font-semibold text-bluetext mr-1">Align:</span>
                            <button type="button" data-img-align="left" class="min-h-[30px] px-3 rounded-full bg-paper border border-line text-xs font-medium hover:border-blue cursor-pointer">Left</button>
                            <button type="button" data-img-align="center" class="min-h-[30px] px-3 rounded-full bg-paper border border-line text-xs font-medium hover:border-blue cursor-pointer">Center</button>
                            <button type="button" data-img-align="right" class="min-h-[30px] px-3 rounded-full bg-paper border border-line text-xs font-medium hover:border-blue cursor-pointer">Right</button>
                            <button type="button" data-img-align="full" class="min-h-[30px] px-3 rounded-full bg-paper border border-line text-xs font-medium hover:border-blue cursor-pointer">Full</button>
                        </div>

                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="text-xs font-semibold text-bluetext">Size:</span>
                            <input type="range" id="edImgWidthRange" min="20" max="100" step="5" value="60" class="w-28 sm:w-36 accent-blue cursor-pointer">
                            <span id="edImgWidthVal" class="font-mono text-xs font-semibold text-ink min-w-[36px]">60%</span>
                            <div class="hidden sm:flex items-center gap-1">
                                <button type="button" data-img-width="30" class="min-h-[26px] px-2 rounded-full bg-paper border border-line text-[11px] font-medium hover:border-blue cursor-pointer">30%</button>
                                <button type="button" data-img-width="50" class="min-h-[26px] px-2 rounded-full bg-paper border border-line text-[11px] font-medium hover:border-blue cursor-pointer">50%</button>
                                <button type="button" data-img-width="75" class="min-h-[26px] px-2 rounded-full bg-paper border border-line text-[11px] font-medium hover:border-blue cursor-pointer">75%</button>
                                <button type="button" data-img-width="100" class="min-h-[26px] px-2 rounded-full bg-paper border border-line text-[11px] font-medium hover:border-blue cursor-pointer">100%</button>
                            </div>
                            <button type="button" id="edImgDeleteBtn" class="min-h-[30px] px-3 rounded-full bg-danger text-blueink text-xs font-medium cursor-pointer">Remove</button>
                        </div>
                    </div>

                    {{-- Medium-Style Visual Writing Canvas (780px live blog width = exact WYSIWYG preview) --}}
                    <div class="px-6 py-6 bg-paper">
                        <div class="max-w-[780px] mx-auto">
                            <div
                                id="blEditor"
                                contenteditable="true"
                                data-placeholder="Tell your story… Click 'Insert Image' to add, resize & align photos exactly as they appear on your live blog, or '+ Command Block' to add copyable terminal commands."
                                class="blog-prose min-h-[360px] focus:outline-none"
                            ></div>
                        </div>
                    </div>

                    {{-- FAQ & SEO Settings (Collapsible for clean Medium look) --}}
                    <details class="px-6 py-4 bg-lav/20">
                        <summary class="cursor-pointer font-display font-medium text-sm text-ink flex items-center justify-between">
                            <span>SEO Slug, Meta Tags &amp; FAQ Schema (optional)</span>
                            <x-icon name="arrow-down-01" size="text-[17px]" class="text-mute" />
                        </summary>
                        <div class="grid gap-3 pt-4">
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <label class="grid gap-1 text-xs font-semibold text-mute"><span>URL Slug</span><input id="blSlug" placeholder="auto-generated-from-title" class="h-[40px] rounded-xl border border-line bg-paper px-3 text-xs font-mono text-ink"></label>
                                <label class="grid gap-1 text-xs font-semibold text-mute"><span>Meta Title</span><input id="blMetaTitle" class="h-[40px] rounded-xl border border-line bg-paper px-3 text-xs text-ink"></label>
                                <label class="grid gap-1 text-xs font-semibold text-mute"><span>Meta Description</span><input id="blMetaDesc" class="h-[40px] rounded-xl border border-line bg-paper px-3 text-xs text-ink"></label>
                            </div>
                            <div class="pt-2 space-y-2">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-semibold text-mute">FAQ Q&amp;A (Auto Google FAQPage Schema)</span>
                                    <button type="button" id="blAddFaqBtn" class="text-xs font-medium text-bluetext hover:underline cursor-pointer">+ Add FAQ</button>
                                </div>
                                <div id="blFaqList" class="grid gap-2"></div>
                            </div>
                        </div>
                    </details>
                </form>
            </x-admin-card>

            {{-- Right Sidebar: Published & Draft Stories --}}
            <x-admin-card title="Your Stories" subtitle="Click edit to open in Medium editor">
                <div id="mkBlogsList" class="divide-y divide-line"></div>
            </x-admin-card>
        </div>
    </div>

    {{-- F. WHATSAPP MARKETING & 24/7 LIVE MESSAGING (Clean Workspace + Settings Popup) --}}
    <div id="mk-panel-whatsapp" class="hidden space-y-5">
        {{-- Top Action Bar --}}
        <div class="flex items-center justify-between gap-3 flex-wrap">
            <div class="flex items-center gap-2.5 flex-wrap">
                <span id="waBotStatusPill" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-success/15 text-success text-xs font-semibold">
                    <span class="w-2 h-2 rounded-full bg-success animate-pulse"></span>24/7 Active
                </span>
                <span id="waCloudBadge" class="text-xs font-semibold px-3 py-1.5 rounded-full bg-paper border border-line text-mute">Local Sandbox</span>
            </div>
            <div class="flex items-center gap-2 flex-wrap">
                <button type="button" data-open-modal="waSettingsModal" class="inline-flex items-center gap-2 min-h-[38px] px-4 rounded-full border border-line bg-paper hover:border-blue text-xs font-display font-medium text-ink cursor-pointer">
                    <span>WhatsApp API &amp; 24/7 Rules</span>
                </button>
            </div>
        </div>

        {{-- Main 3-Column Full-Width WhatsApp Workspace: Inbox (Left) + Wide & Tall Chat Screen (Center) + Templates (Right) --}}
        <div class="grid grid-cols-1 lg:grid-cols-[270px_minmax(0,1fr)] xl:grid-cols-[270px_minmax(0,1fr)_340px] gap-4 items-stretch">
            {{-- 1. Left: Conversations Inbox List --}}
            <div class="rounded-[24px] border border-line bg-paper overflow-hidden flex flex-col h-[540px] xl:h-[660px]">
                <div class="px-4 py-3 bg-lav/35 border-b border-line flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <x-icon name="whatsapp" size="text-[18px]" class="text-success" />
                        <h3 class="font-display font-semibold text-sm text-ink">WhatsApp Inbox</h3>
                        <span id="waUnreadBadge" class="hidden px-2 py-0.5 rounded-full bg-success text-blueink text-[11px] font-semibold">0</span>
                    </div>
                    <button type="button" id="waNewChatToggle" title="New Chat" class="w-8 h-8 rounded-full border border-line bg-paper hover:border-blue grid place-items-center cursor-pointer">
                        <x-icon name="add-01" size="text-[15px]" />
                    </button>
                </div>

                {{-- Quick New Chat Mini Form --}}
                <form id="waNewChatForm" class="hidden p-3 bg-lav/20 border-b border-line grid gap-2">
                    <input id="waNewPhone" required placeholder="+91 98765 43210" class="h-[36px] rounded-xl border border-line bg-paper px-3 text-xs text-ink">
                    <input id="waNewName" placeholder="Customer name (optional)" class="h-[36px] rounded-xl border border-line bg-paper px-3 text-xs text-ink">
                    <button type="submit" class="h-[34px] rounded-full bg-blue text-blueink text-xs font-medium cursor-pointer">Start Chat</button>
                </form>

                <div id="waConvList" class="flex-1 overflow-y-auto divide-y divide-line/70"></div>
            </div>

            {{-- 2. Center: Wide & Tall WhatsApp Chat Screen --}}
            <div class="min-w-0 rounded-[28px] border-2 border-line bg-paper shadow-sm overflow-hidden flex flex-col h-[580px] xl:h-[660px]">
                <div class="px-5 py-3.5 bg-night text-footerink flex items-center justify-between gap-2">
                    <div class="flex items-center gap-3 min-w-0">
                        <div id="waChatAvatar" class="w-10 h-10 rounded-full bg-success text-blueink font-display font-semibold text-sm grid place-items-center shrink-0">W</div>
                        <div class="min-w-0">
                            <b id="waChatName" class="block text-sm font-display font-semibold truncate">Select a chat</b>
                            <span id="waChatPhone" class="block text-[11px] text-footerink/70 font-mono truncate">Live 24/7 WhatsApp</span>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-success/20 text-success text-[11px] font-semibold">
                            <span class="w-2 h-2 rounded-full bg-success animate-pulse"></span>24/7
                        </span>
                        <a id="waChatOpenExt" href="#" target="_blank" rel="noopener" title="Open in WhatsApp" class="hidden w-8 h-8 rounded-full bg-footerink/10 hover:bg-footerink/20 grid place-items-center">
                            <x-icon name="whatsapp" size="text-[16px]" />
                        </a>
                    </div>
                </div>

                <div id="waMessagesBox" class="flex-1 overflow-y-auto p-4 sm:p-5 space-y-3 bg-lav/25">
                    <p class="text-center text-xs text-mute py-20">Select a conversation on the left to view messages &amp; reply.</p>
                </div>

                <form id="waReplyForm" class="p-3 bg-paper border-t border-line space-y-2">
                    <div class="flex items-center gap-2">
                        <select id="waQuickTplSelect" class="flex-1 h-[34px] rounded-full border border-line bg-lav/30 px-3 text-xs font-semibold text-mute">
                            <option value="">Insert saved template…</option>
                        </select>
                        <button type="button" id="waRefreshChatBtn" title="Refresh messages" class="w-8 h-8 rounded-full border border-line hover:border-blue grid place-items-center cursor-pointer">
                            <x-icon name="refresh" size="text-[14px]" />
                        </button>
                    </div>
                    <div class="flex items-center gap-2">
                        <input id="waReplyInput" autocomplete="off" placeholder="Type a reply…" class="flex-1 h-[42px] rounded-full border border-line bg-lav/25 px-4 text-sm text-ink focus:outline-none focus:border-blue">
                        <button type="submit" class="w-11 h-11 rounded-full bg-success hover:bg-success text-blueink grid place-items-center shrink-0 cursor-pointer" title="Send Reply">
                            <x-icon name="navigation-03" size="text-[18px]" />
                        </button>
                    </div>
                </form>
            </div>

            {{-- 3. Right: WhatsApp Templates — 1-Click Direct Launch --}}
            <div class="lg:col-span-2 xl:col-span-1 rounded-[24px] border border-line bg-paper overflow-hidden flex flex-col h-[540px] xl:h-[660px]">
                <div class="px-4 py-3 bg-lav/35 border-b border-line flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <h3 class="font-display font-semibold text-sm text-ink truncate">WhatsApp Templates</h3>
                        <p class="text-[11px] text-mute truncate">1-click wa.me launch &amp; quick pitch</p>
                    </div>
                    <button type="button" data-open-modal="waSettingsModal" class="shrink-0 min-h-[30px] px-3 rounded-full border border-line bg-paper hover:border-blue text-[11px] font-medium text-ink cursor-pointer">+ Add</button>
                </div>
                <div id="mkWaTemplatesList" class="flex-1 overflow-y-auto p-3.5 flex flex-col gap-3"></div>
            </div>
        </div>

        {{-- POPUP MODAL: WhatsApp Cloud API, 24/7 Webhook, Auto-Reply Rules & Add Template --}}
        <dialog id="waSettingsModal" class="w-[min(920px,94vw)] max-h-[88vh] rounded-[28px] border border-line bg-paper p-0 shadow-2xl overflow-hidden">
            <div class="px-6 py-4 bg-lav/35 border-b border-line flex items-center justify-between gap-3 sticky top-0 z-10">
                <div>
                    <h3 class="font-display font-semibold text-base text-ink">WhatsApp API, 24/7 Auto-Reply Rules &amp; Templates</h3>
                    <p class="text-xs text-mute">Configure Meta Cloud API, Webhook URL, 24/7 auto-replies &amp; templates</p>
                </div>
                <button type="button" data-close-modal="waSettingsModal" class="w-9 h-9 rounded-full border border-line bg-paper hover:border-blue grid place-items-center cursor-pointer font-medium text-sm">✕</button>
            </div>
            <div class="p-6 overflow-y-auto max-h-[calc(88vh-76px)] space-y-5">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div class="rounded-2xl border border-line p-4 space-y-3">
                        <div class="flex items-center justify-between">
                            <b class="font-display text-sm font-semibold text-ink">24/7 Auto-Reply Bot &amp; Webhook</b>
                            <label class="inline-flex items-center gap-2 text-xs font-medium text-success cursor-pointer">
                                <input type="checkbox" id="waBot247Toggle" checked class="w-4 h-4 accent-success cursor-pointer">Active 24/7
                            </label>
                        </div>
                        <div class="flex items-center gap-2">
                            <input id="waWebhookUrl" readonly class="flex-1 h-[36px] rounded-xl border border-line bg-lav/25 px-3 font-mono text-[11px] text-ink">
                            <button type="button" id="waCopyWebhookBtn" class="h-[36px] px-3 rounded-xl bg-night text-footerink text-xs font-medium cursor-pointer">Copy</button>
                        </div>
                        <p class="text-[11px] text-mute">Verify Token: <code id="waVerifyTokenTxt" class="font-mono font-semibold text-ink">ambons_wa_247_verify</code></p>
                        <div id="waAutoRulesList" class="divide-y divide-line max-h-[160px] overflow-y-auto"></div>
                        <form id="waAutoRuleForm" class="pt-2 grid gap-2">
                            <input id="waRuleKeyword" required placeholder="Keywords (e.g. price,demo or *)" class="h-[36px] rounded-xl border border-line bg-lav/25 px-3 text-xs text-ink">
                            <div class="flex gap-2">
                                <input id="waRuleReply" required placeholder="Auto-reply message…" class="flex-1 h-[36px] rounded-xl border border-line bg-lav/25 px-3 text-xs text-ink">
                                <button type="submit" class="h-[36px] px-3.5 rounded-full bg-blue text-blueink text-xs font-medium cursor-pointer shrink-0">+ Add</button>
                            </div>
                        </form>
                    </div>

                    <div class="rounded-2xl border border-line p-4 space-y-3">
                        <b class="block font-display text-sm font-semibold text-ink">Meta WhatsApp Cloud API Credentials</b>
                        <form id="mkWaSettingsForm" class="grid gap-2.5">
                            <label class="grid gap-1 text-xs font-semibold text-mute"><span>Business WhatsApp Number</span><input id="waDefaultPhone" placeholder="+918884560800" class="h-[40px] rounded-xl border border-line bg-lav/30 px-3 text-sm text-ink"></label>
                            <label class="grid gap-1 text-xs font-semibold text-mute"><span>Cloud API Phone Number ID</span><input id="waPhoneId" placeholder="109876543210" class="h-[40px] rounded-xl border border-line bg-lav/30 px-3 text-sm text-ink"></label>
                            <label class="grid gap-1 text-xs font-semibold text-mute"><span>Cloud API Access Token</span><input id="waToken" placeholder="EAA..." class="h-[40px] rounded-xl border border-line bg-lav/30 px-3 text-sm text-ink"></label>
                            <div class="flex justify-end"><x-admin-button type="submit" variant="primary" icon="tick-02">Save API Config</x-admin-button></div>
                        </form>
                    </div>
                </div>

                <div class="rounded-2xl border border-line p-4 space-y-3">
                    <b class="block font-display text-sm font-semibold text-ink">Add WhatsApp Message Template</b>
                    <form id="mkWaTplForm" class="grid gap-3">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <label class="grid gap-1 text-xs font-semibold text-mute"><span>Template Name *</span><input id="waTplName" required placeholder="UP FSDA Pitch" class="h-[40px] rounded-xl border border-line bg-lav/30 px-3 text-sm text-ink"></label>
                            <label class="grid gap-1 text-xs font-semibold text-mute"><span>Category</span><input id="waTplCat" value="Outreach" class="h-[40px] rounded-xl border border-line bg-lav/30 px-3 text-sm text-ink"></label>
                        </div>
                        <label class="grid gap-1 text-xs font-semibold text-mute"><span>Message Body *</span><textarea id="waTplBody" rows="2" required class="rounded-xl border border-line bg-lav/30 p-3 text-sm text-ink"></textarea></label>
                        <div class="flex justify-end"><x-admin-button type="submit" variant="primary" icon="add-01">Save Template</x-admin-button></div>
                    </form>
                </div>
            </div>
        </dialog>
    </div>

    {{-- G. EMAIL MARKETING (Email Inbox + Direct Reply + HTML Builder + Live Preview + Settings Popup) --}}
    <div id="mk-panel-email" class="hidden space-y-5">
        {{-- Top Action Bar --}}
        <div class="flex items-center justify-between gap-3 flex-wrap">
            <div class="flex items-center gap-2 flex-wrap">
                <button type="button" data-em-folder="all" class="em-folder-btn min-h-[34px] px-3.5 rounded-full bg-blue text-blueink text-xs font-display font-medium cursor-pointer">All Mail</button>
                <button type="button" data-em-folder="inbox" class="em-folder-btn min-h-[34px] px-3.5 rounded-full bg-paper border border-line text-xs font-display font-medium text-ink hover:border-blue cursor-pointer">
                    Inbox <span id="emUnreadBadge" class="hidden ml-1 px-1.5 py-0.5 rounded-full bg-success text-blueink text-[10px]">0</span>
                </button>
                <button type="button" data-em-folder="sent" class="em-folder-btn min-h-[34px] px-3.5 rounded-full bg-paper border border-line text-xs font-display font-medium text-ink hover:border-blue cursor-pointer">Sent</button>
            </div>
            <div class="flex items-center gap-2 flex-wrap">
                <button type="button" id="emSyncImapBtn" class="inline-flex items-center gap-1.5 min-h-[36px] px-3.5 rounded-full border border-line bg-paper hover:border-blue text-xs font-medium text-ink cursor-pointer">
                    <span>Sync Inbox</span>
                </button>
                <button type="button" data-open-modal="emComposeModal" class="inline-flex items-center gap-1.5 min-h-[36px] px-4 rounded-full bg-blue text-blueink text-xs font-display font-medium cursor-pointer">
                    <span>Compose Email</span>
                </button>
                <button type="button" data-open-modal="emSettingsModal" class="inline-flex items-center gap-2 min-h-[36px] px-4 rounded-full border border-line bg-paper hover:border-blue text-xs font-display font-medium text-ink cursor-pointer">
                    <span>SMTP, IMAP &amp; Branding</span>
                </button>
            </div>
        </div>

        {{-- 0. EMAIL INBOX & READER / DIRECT REPLY --}}
        <div class="grid grid-cols-1 xl:grid-cols-[360px_minmax(0,1fr)] gap-4 items-stretch">
            {{-- Left: Paginated Inbox List (10 per page) --}}
            <div class="rounded-[24px] border border-line bg-paper overflow-hidden flex flex-col min-h-[460px]">
                <div class="px-4 py-3 bg-lav/35 border-b border-line flex items-center justify-between gap-2">
                    <b class="font-display text-sm font-semibold text-ink">Email Inbox</b>
                    <span id="emInboxCount" class="text-[11px] font-mono text-mute">0 emails</span>
                </div>
                <div id="emInboxList" class="flex-1 divide-y divide-line/70 overflow-y-auto max-h-[460px]"></div>
                <div id="emInboxPager" class="px-3 py-2 border-t border-line bg-lav/20"></div>
            </div>

            {{-- Right: Email Reader + Direct Reply Box --}}
            <div class="rounded-[24px] border border-line bg-paper overflow-hidden flex flex-col min-h-[460px]">
                <div class="px-5 py-3.5 bg-lav/25 border-b border-line flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h3 id="emReadSubject" class="font-display font-semibold text-base text-ink truncate">Select an email to read</h3>
                        <p id="emReadMeta" class="text-xs text-mute truncate mt-0.5">Incoming emails via IMAP or 24/7 Inbound Webhook appear here</p>
                    </div>
                    <button type="button" id="emDeleteCurrentBtn" class="hidden w-8 h-8 rounded-full border border-line bg-paper text-danger grid place-items-center shrink-0 cursor-pointer" title="Delete email">
                        <x-icon name="delete-02" size="text-[15px]" />
                    </button>
                </div>
                <div class="flex-1 p-4 bg-lav/15">
                    <iframe id="emReadFrame" title="Email Viewer" class="w-full h-[250px] rounded-2xl border border-line bg-paper"></iframe>
                </div>
                <form id="emDirectReplyForm" class="p-4 border-t border-line bg-paper space-y-2.5">
                    <input type="hidden" id="emReplyTo">
                    <input type="hidden" id="emReplySubject">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-semibold text-ink">Quick Reply (uses your branded Header, Signature &amp; Footer)</span>
                        <span id="emReplyToLabel" class="text-[11px] font-mono text-mute"></span>
                    </div>
                    <div class="flex gap-2 items-end">
                        <textarea id="emReplyBody" rows="2" placeholder="Write your reply here…" class="flex-1 rounded-xl border border-line bg-lav/25 p-2.5 text-sm text-ink focus:outline-none focus:border-blue"></textarea>
                        <button type="submit" class="h-[42px] px-5 rounded-full bg-blue text-blueink text-xs font-display font-medium cursor-pointer shrink-0">Send Reply</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- 1. HTML Email Template Builder + Live Preview --}}
        <div class="grid grid-cols-1 xl:grid-cols-[1.05fr_0.95fr] gap-5 items-start">
            <x-admin-card title="HTML Email Template Builder" subtitle="Create categorized HTML emails with toggleable Header, Signature & Footer">
                <form id="mkEmailTplForm" class="grid gap-3.5">
                    <input type="hidden" id="etId">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <label class="grid gap-1 text-xs font-semibold text-mute">
                            <span>Template Name *</span>
                            <input id="etName" required placeholder="e.g. UP Medical Store Pitch" class="h-[42px] rounded-xl border border-line bg-lav/30 px-3 text-sm font-semibold text-ink">
                        </label>
                        <label class="grid gap-1 text-xs font-semibold text-mute">
                            <span>Category / Group *</span>
                            <select id="etCategory" class="h-[42px] rounded-xl border border-line bg-lav/30 px-3 text-sm font-semibold text-ink"></select>
                        </label>
                    </div>

                    <label class="grid gap-1 text-xs font-semibold text-mute">
                        <span>Email Subject *</span>
                        <input id="etSubject" required placeholder="Upgrade your business website with Ambons Systems" class="h-[42px] rounded-xl border border-line bg-lav/30 px-3 text-sm text-ink">
                    </label>

                    <div class="rounded-2xl border border-line bg-lav/25 px-4 py-3 flex items-center justify-between gap-3 flex-wrap">
                        <span class="text-xs font-semibold text-ink">Include in this Email:</span>
                        <div class="flex items-center gap-4 flex-wrap">
                            <label class="inline-flex items-center gap-1.5 text-xs font-medium text-ink cursor-pointer">
                                <input id="etIncHeader" type="checkbox" checked class="w-4 h-4 accent-blue cursor-pointer">Header
                            </label>
                            <label class="inline-flex items-center gap-1.5 text-xs font-medium text-ink cursor-pointer">
                                <input id="etIncSig" type="checkbox" checked class="w-4 h-4 accent-blue cursor-pointer">Signature
                            </label>
                            <label class="inline-flex items-center gap-1.5 text-xs font-medium text-ink cursor-pointer">
                                <input id="etIncFooter" type="checkbox" checked class="w-4 h-4 accent-blue cursor-pointer">Footer
                            </label>
                        </div>
                    </div>

                    <div class="grid gap-1.5">
                        <div class="flex items-center justify-between gap-2 flex-wrap">
                            <span class="text-xs font-semibold text-mute">HTML Email Body * (supports <code class="font-mono text-bluetext">@{{name}}</code>)</span>
                            <div class="flex items-center gap-1 flex-wrap">
                                <button type="button" data-et-snip="h2" class="px-2.5 py-1 rounded-full border border-line bg-paper hover:border-blue text-[11px] font-medium cursor-pointer">+ Heading</button>
                                <button type="button" data-et-snip="p" class="px-2.5 py-1 rounded-full border border-line bg-paper hover:border-blue text-[11px] font-medium cursor-pointer">+ Para</button>
                                <button type="button" data-et-snip="btn" class="px-2.5 py-1 rounded-full border border-line bg-paper hover:border-blue text-[11px] font-medium cursor-pointer">+ CTA Button</button>
                                <button type="button" data-et-snip="name" class="px-2.5 py-1 rounded-full border border-line bg-lav/50 hover:border-blue text-[11px] font-mono font-medium text-bluetext cursor-pointer">@{{name}}</button>
                            </div>
                        </div>
                        <textarea id="etBody" rows="7" required placeholder="<h2 style='margin:0 0 12px;'>Hello @{{name}},</h2>&#10;<p>We build fast, custom websites and apps for your business.</p>" class="rounded-xl border border-line bg-lav/30 p-3 font-mono text-xs text-ink leading-relaxed"></textarea>
                    </div>

                    <div class="flex justify-end gap-2">
                        <x-admin-button id="etClearBtn">New Template</x-admin-button>
                        <x-admin-button type="submit" variant="primary" icon="tick-02">Save HTML Template</x-admin-button>
                    </div>
                </form>
            </x-admin-card>

            <x-admin-card title="Live Email Preview" subtitle="Exact rendered view with active Header, HTML Body, Signature & Footer" padding="p-0" class="overflow-hidden">
                <div class="px-4 py-2.5 bg-lav/30 border-b border-line flex items-center justify-between gap-2 text-xs">
                    <span class="font-semibold text-mute truncate">Subject: <b id="etPrevSubject" class="text-ink">(No subject yet)</b></span>
                    <span id="etPrevCat" class="px-2.5 py-0.5 rounded-full bg-paper border border-line font-semibold text-[11px] text-bluetext shrink-0">General</span>
                </div>
                <div class="p-4 bg-lav/20">
                    <iframe id="etLivePreview" title="Live Email Preview" class="w-full h-[460px] rounded-2xl border border-line bg-paper"></iframe>
                </div>
            </x-admin-card>
        </div>

        {{-- 2. Saved Templates by Niche Group --}}
        <x-admin-card title="Saved HTML Templates by Group" subtitle="Filter by Scrolling Niche Strip group, edit any template, or dispatch queued campaigns">
            <x-slot:header>
                <div id="etCatFilterBar" class="flex items-center gap-1.5 flex-wrap"></div>
            </x-slot:header>
            <div id="mkEmailTemplatesList" class="divide-y divide-line"></div>
        </x-admin-card>

        {{-- 3. Subscribers & Leads (Bottom) --}}
        <x-admin-card title="Subscribers & Leads" subtitle="Add contacts and dispatch queued email campaigns">
            <form id="mkSubForm" class="flex flex-wrap gap-2 mb-4">
                <input id="subName" placeholder="Name" class="flex-1 min-w-[140px] h-[42px] rounded-xl border border-line bg-lav/30 px-3 text-sm text-ink">
                <input id="subEmail" type="email" required placeholder="email@domain.com" class="flex-1 min-w-[180px] h-[42px] rounded-xl border border-line bg-lav/30 px-3 text-sm text-ink">
                <x-admin-button type="submit" variant="primary" icon="add-01">Add Subscriber</x-admin-button>
            </form>
            <div id="mkSubscribersList" class="divide-y divide-line max-h-[240px] overflow-y-auto"></div>
        </x-admin-card>

        {{-- POPUP MODAL: Pre-Made Editable Email Header, Signature, Footer & SMTP Settings --}}
        <dialog id="emSettingsModal" class="w-[min(980px,94vw)] max-h-[88vh] rounded-[28px] border border-line bg-paper p-0 shadow-2xl overflow-hidden">
            <div class="px-6 py-4 bg-lav/35 border-b border-line flex items-center justify-between gap-3 sticky top-0 z-10">
                <div>
                    <h3 class="font-display font-semibold text-base text-ink">Email Branding (Header, Signature, Footer) &amp; SMTP</h3>
                    <p class="text-xs text-mute">Pre-made editable HTML blocks with global Enable/Disable toggles + SMTP mail server</p>
                </div>
                <button type="button" data-close-modal="emSettingsModal" class="w-9 h-9 rounded-full border border-line bg-paper hover:border-blue grid place-items-center cursor-pointer font-medium text-sm">✕</button>
            </div>
            <div class="p-6 overflow-y-auto max-h-[calc(88vh-76px)] space-y-6">
                <form id="mkEmailBrandingForm" class="space-y-4">
                    <input type="hidden" id="emLogoUrl">
                    {{-- Email Brand Logo Uploader & Height Controls --}}
                    <div class="rounded-2xl border border-line bg-lav/25 p-4 flex items-center justify-between gap-4 flex-wrap">
                        <div class="flex items-center gap-3.5 min-w-0">
                            <div id="emLogoPreviewBox" class="h-12 min-w-[110px] px-3 rounded-xl bg-night border border-line flex items-center justify-center shrink-0">
                                <span class="font-logo text-sm text-footerink">AMBONS</span>
                            </div>
                            <div class="min-w-0">
                                <b class="block font-display text-sm font-semibold text-ink">Email Header &amp; Footer Logo</b>
                                <p class="text-[11px] text-mute">Use <code class="font-mono text-bluetext">@{{email_logo}}</code> in Header or <code class="font-mono text-bluetext">@{{email_logo_center}}</code> in Footer</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <input type="file" id="emLogoFile" accept="image/png,image/jpeg,image/webp" hidden>
                            <button type="button" id="emUploadLogoBtn" class="inline-flex items-center gap-1.5 h-[34px] px-3.5 rounded-full bg-blue text-blueink text-xs font-medium cursor-pointer">
                                <span>Upload Logo</span>
                            </button>
                            <button type="button" id="emUseSiteLogoBtn" class="h-[34px] px-3 rounded-full border border-line bg-paper hover:border-blue text-xs font-medium text-ink cursor-pointer">Use Website Logo</button>
                            <label class="inline-flex items-center gap-1.5 text-xs font-semibold text-mute ml-1">
                                <span>Size:</span>
                                <input type="range" id="emLogoHeight" min="18" max="72" step="2" value="34" class="w-20 accent-blue cursor-pointer">
                                <span id="emLogoHeightVal" class="font-mono text-[11px] font-semibold text-ink">34px</span>
                            </label>
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-2 flex-wrap">
                        <b class="font-display text-sm font-semibold text-ink">Pre-Made Email Header, Signature &amp; Footer (Editable)</b>
                        <div class="flex items-center gap-2 flex-wrap">
                            <button type="button" id="emInsertLogoHeaderBtn" class="min-h-[30px] px-3 rounded-full border border-line bg-paper hover:border-blue text-[11px] font-medium text-bluetext cursor-pointer">+ Logo in Header</button>
                            <button type="button" id="emInsertLogoFooterBtn" class="min-h-[30px] px-3 rounded-full border border-line bg-paper hover:border-blue text-[11px] font-medium text-bluetext cursor-pointer">+ Logo in Footer</button>
                            <button type="button" id="emResetBrandingBtn" class="min-h-[30px] px-3 rounded-full border border-line bg-paper hover:border-blue text-[11px] font-medium text-ink cursor-pointer">Reset Defaults</button>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
                        <div class="rounded-2xl border border-line bg-lav/20 p-3.5 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <b class="font-display text-xs font-semibold text-ink">Email Header HTML</b>
                                <label class="inline-flex items-center gap-1.5 text-xs font-medium text-success cursor-pointer"><input type="checkbox" id="emHeaderOn" checked class="w-4 h-4 accent-success cursor-pointer">Enabled</label>
                            </div>
                            <textarea id="emHeaderHtml" rows="6" class="w-full rounded-xl border border-line bg-paper p-2.5 font-mono text-[11px] text-ink"></textarea>
                        </div>

                        <div class="rounded-2xl border border-line bg-lav/20 p-3.5 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <b class="font-display text-xs font-semibold text-ink">Email Signature HTML</b>
                                <label class="inline-flex items-center gap-1.5 text-xs font-medium text-success cursor-pointer"><input type="checkbox" id="emSigOn" checked class="w-4 h-4 accent-success cursor-pointer">Enabled</label>
                            </div>
                            <textarea id="emSigHtml" rows="6" class="w-full rounded-xl border border-line bg-paper p-2.5 font-mono text-[11px] text-ink"></textarea>
                        </div>

                        <div class="rounded-2xl border border-line bg-lav/20 p-3.5 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <b class="font-display text-xs font-semibold text-ink">Email Footer HTML</b>
                                <label class="inline-flex items-center gap-1.5 text-xs font-medium text-success cursor-pointer"><input type="checkbox" id="emFooterOn" checked class="w-4 h-4 accent-success cursor-pointer">Enabled</label>
                            </div>
                            <textarea id="emFooterHtml" rows="6" class="w-full rounded-xl border border-line bg-paper p-2.5 font-mono text-[11px] text-ink"></textarea>
                        </div>
                    </div>
                    <div class="flex justify-end">
                        <x-admin-button type="submit" variant="primary" icon="tick-02">Save Header, Signature & Footer</x-admin-button>
                    </div>
                </form>

                <div class="pt-5 border-t border-line">
                    <b class="block font-display text-sm font-semibold text-ink mb-3">SMTP Mail Server &amp; IMAP Inbox Sync</b>
                    <form id="mkSmtpForm" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <label class="grid gap-1 text-xs font-semibold text-mute"><span>SMTP Host</span><input id="emHost" class="h-[40px] rounded-xl border border-line bg-lav/30 px-3 text-sm text-ink"></label>
                        <label class="grid gap-1 text-xs font-semibold text-mute"><span>SMTP Port</span><input id="emPort" value="587" class="h-[40px] rounded-xl border border-line bg-lav/30 px-3 text-sm text-ink"></label>
                        <label class="grid gap-1 text-xs font-semibold text-mute"><span>SMTP Username</span><input id="emUser" class="h-[40px] rounded-xl border border-line bg-lav/30 px-3 text-sm text-ink"></label>
                        <label class="grid gap-1 text-xs font-semibold text-mute"><span>SMTP Password</span><input id="emPass" type="password" class="h-[40px] rounded-xl border border-line bg-lav/30 px-3 text-sm text-ink"></label>
                        <label class="grid gap-1 text-xs font-semibold text-mute"><span>From Name</span><input id="emFromName" class="h-[40px] rounded-xl border border-line bg-lav/30 px-3 text-sm text-ink"></label>
                        <label class="grid gap-1 text-xs font-semibold text-mute"><span>From Email</span><input id="emFromEmail" class="h-[40px] rounded-xl border border-line bg-lav/30 px-3 text-sm text-ink"></label>
                        <label class="grid gap-1 text-xs font-semibold text-mute"><span>IMAP Host (for Inbox Sync)</span><input id="emImapHost" placeholder="imap.gmail.com" class="h-[40px] rounded-xl border border-line bg-lav/30 px-3 text-sm text-ink"></label>
                        <label class="grid gap-1 text-xs font-semibold text-mute"><span>IMAP Port</span><input id="emImapPort" value="993" class="h-[40px] rounded-xl border border-line bg-lav/30 px-3 text-sm text-ink"></label>
                        <label class="grid gap-1 text-xs font-semibold text-mute"><span>IMAP Username</span><input id="emImapUser" placeholder="info@ambons.com" class="h-[40px] rounded-xl border border-line bg-lav/30 px-3 text-sm text-ink"></label>
                        <label class="grid gap-1 text-xs font-semibold text-mute"><span>IMAP Password / App Password</span><input id="emImapPass" type="password" class="h-[40px] rounded-xl border border-line bg-lav/30 px-3 text-sm text-ink"></label>
                        <div class="sm:col-span-2 grid gap-1 text-xs font-semibold text-mute">
                            <span>24/7 Inbound Email Webhook URL (Mailgun / Postmark / Resend / Cloudflare)</span>
                            <input id="emInboundWebhookUrl" readonly class="h-[40px] rounded-xl border border-line bg-paper px-3 font-mono text-[11px] text-ink">
                        </div>
                        <div class="sm:col-span-3 flex justify-end"><x-admin-button type="submit" variant="primary" icon="tick-02">Save SMTP &amp; IMAP</x-admin-button></div>
                    </form>
                </div>
            </div>
        </dialog>

        {{-- POPUP MODAL: Compose New Direct Email --}}
        <dialog id="emComposeModal" class="w-[min(640px,94vw)] max-h-[88vh] rounded-[28px] border border-line bg-paper p-0 shadow-2xl overflow-hidden">
            <div class="px-6 py-4 bg-lav/35 border-b border-line flex items-center justify-between gap-3">
                <h3 class="font-display font-semibold text-base text-ink">Compose Direct Email</h3>
                <button type="button" data-close-modal="emComposeModal" class="w-9 h-9 rounded-full border border-line bg-paper hover:border-blue grid place-items-center cursor-pointer font-medium text-sm">✕</button>
            </div>
            <form id="emComposeForm" class="p-6 space-y-3.5 overflow-y-auto max-h-[calc(88vh-76px)]">
                <label class="grid gap-1 text-xs font-semibold text-mute"><span>To Email *</span><input id="emCompTo" type="email" required placeholder="client@company.com" class="h-[42px] rounded-xl border border-line bg-lav/30 px-3 text-sm text-ink"></label>
                <label class="grid gap-1 text-xs font-semibold text-mute"><span>Subject *</span><input id="emCompSubject" required placeholder="Hello from Ambons Systems" class="h-[42px] rounded-xl border border-line bg-lav/30 px-3 text-sm text-ink"></label>
                <div class="flex items-center gap-4 text-xs font-semibold text-ink">
                    <label class="inline-flex items-center gap-1.5 cursor-pointer"><input id="emCompH" type="checkbox" checked class="w-4 h-4 accent-blue">Header</label>
                    <label class="inline-flex items-center gap-1.5 cursor-pointer"><input id="emCompS" type="checkbox" checked class="w-4 h-4 accent-blue">Signature</label>
                    <label class="inline-flex items-center gap-1.5 cursor-pointer"><input id="emCompF" type="checkbox" checked class="w-4 h-4 accent-blue">Footer</label>
                </div>
                <label class="grid gap-1 text-xs font-semibold text-mute"><span>Message (HTML or plain text) *</span><textarea id="emCompBody" rows="6" required class="rounded-xl border border-line bg-lav/30 p-3 text-sm text-ink"></textarea></label>
                <div class="flex justify-end gap-2">
                    <button type="button" data-close-modal="emComposeModal" class="min-h-[40px] px-4 rounded-full border border-line text-xs font-medium text-ink cursor-pointer">Cancel</button>
                    <x-admin-button type="submit" variant="primary" icon="navigation-03">Send Email</x-admin-button>
                </div>
            </form>
        </dialog>
    </div>

    {{-- H. BRAND / CLIENT LOGO MARQUEE CRUD --}}
    <div id="mk-panel-brands" class="hidden space-y-5">
        <div class="grid grid-cols-1 xl:grid-cols-[0.9fr_1.1fr] gap-5 items-start">
            <x-admin-card title="Add / Upload Client Brand Logo" subtitle="Logos automatically scroll in the homepage marquee with grayscale-to-color hover">
                <form id="mkBrandForm" class="grid gap-3.5">
                    <label class="grid gap-1 text-xs font-semibold text-mute"><span>Brand / Client Name *</span><input id="brName" required placeholder="e.g. Sharma Medicos" class="h-[42px] rounded-xl border border-line bg-lav/30 px-3 text-sm font-semibold text-ink"></label>
                    <label class="grid gap-1 text-xs font-semibold text-mute"><span>Website URL (optional)</span><input id="brUrl" placeholder="https://example.com" class="h-[42px] rounded-xl border border-line bg-lav/30 px-3 text-sm text-ink"></label>
                    <div class="grid grid-cols-2 gap-3">
                        <label class="grid gap-1 text-xs font-semibold text-mute"><span>Sort Order</span><input id="brOrder" type="number" value="0" class="h-[42px] rounded-xl border border-line bg-lav/30 px-3 text-sm text-ink"></label>
                        <label class="flex items-center gap-2 text-xs font-medium text-ink pt-5 cursor-pointer"><input id="brActive" type="checkbox" checked class="w-4 h-4 accent-blue">Active on website</label>
                    </div>
                    <label class="grid gap-1 text-xs font-semibold text-mute">
                        <span>Logo Image (PNG, SVG, WebP — auto badge if empty)</span>
                        <input id="brFile" type="file" accept="image/png,image/jpeg,image/webp" class="rounded-xl border border-dashed border-line bg-lav/20 p-2.5 text-xs text-ink">
                    </label>
                    <div class="flex justify-end"><x-admin-button type="submit" variant="primary" icon="upload-01">Save Brand Logo</x-admin-button></div>
                </form>
            </x-admin-card>

            <x-admin-card title="Managed Brand Logos" subtitle="Toggle active, reorder with ↑ / ↓, or delete">
                <x-slot:header>
                    <x-toggle data-sec-toggle="brands" label="Show marquee on website" />
                </x-slot:header>
                <div id="mkBrandsList" class="divide-y divide-line"></div>
            </x-admin-card>
        </div>
    </div>

    {{-- I. CLIENT REVIEWS MARQUEE CRUD --}}
    <div id="mk-panel-reviews" class="hidden space-y-5">
        <div class="grid grid-cols-1 xl:grid-cols-[0.95fr_1.05fr] gap-5 items-start">
            <x-admin-card title="Add / Edit Client Review" subtitle="Active reviews power both the dual-row marquee and Google AggregateRating JSON-LD">
                <form id="mkReviewForm" class="grid gap-3.5">
                    <input type="hidden" id="rvId">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <label class="grid gap-1 text-xs font-semibold text-mute"><span>Client Name *</span><input id="rvName" required placeholder="Rajesh Sharma" class="h-[42px] rounded-xl border border-line bg-lav/30 px-3 text-sm font-semibold text-ink"></label>
                        <label class="grid gap-1 text-xs font-semibold text-mute"><span>Business &amp; City *</span><input id="rvBiz" required placeholder="Sharma Medical Store, Lucknow" class="h-[42px] rounded-xl border border-line bg-lav/30 px-3 text-sm text-ink"></label>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <label class="grid gap-1 text-xs font-semibold text-mute">
                            <span>Industry *</span>
                            <select id="rvInd" class="h-[42px] rounded-xl border border-line bg-lav/30 px-3 text-sm text-ink">
                                <option value="Medical">Medical</option>
                                <option value="Hospital Pharmacy">Hospital Pharmacy</option>
                                <option value="E-commerce">E-commerce</option>
                                <option value="Salon">Salon</option>
                                <option value="Education">Education</option>
                                <option value="Retail & POS">Retail &amp; POS</option>
                            </select>
                        </label>
                        <label class="grid gap-1 text-xs font-semibold text-mute">
                            <span>Rating (1–5 Stars)</span>
                            <select id="rvRating" class="h-[42px] rounded-xl border border-line bg-lav/30 px-3 text-sm font-medium text-ink">
                                <option value="5">5 Stars</option>
                                <option value="4">4 Stars</option>
                                <option value="3">3 Stars</option>
                                <option value="2">2 Stars</option>
                                <option value="1">1 Star</option>
                            </select>
                        </label>
                    </div>
                    <label class="grid gap-1 text-xs font-semibold text-mute"><span>Review Quote *</span><textarea id="rvText" rows="3" required placeholder="How did Ambons Systems help this business?" class="rounded-xl border border-line bg-lav/30 p-3 text-sm text-ink"></textarea></label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-center">
                        <label class="grid gap-1 text-xs font-semibold text-mute"><span>Avatar (optional)</span><input id="rvAvatar" type="file" accept="image/png,image/jpeg,image/webp" class="rounded-xl border border-dashed border-line bg-lav/20 p-2 text-xs text-ink"></label>
                        <label class="flex items-center gap-2 text-xs font-medium text-ink pt-4 cursor-pointer"><input id="rvActive" type="checkbox" checked class="w-4 h-4 accent-blue">Approved &amp; visible on website</label>
                    </div>
                    <div class="flex justify-end gap-2">
                        <x-admin-button id="rvClearBtn">Reset</x-admin-button>
                        <x-admin-button type="submit" variant="primary" icon="tick-02">Save Review</x-admin-button>
                    </div>
                </form>
            </x-admin-card>

            <x-admin-card title="Client Reviews" subtitle="Approve/hide, edit, or delete reviews">
                <x-slot:header>
                    <x-toggle data-sec-toggle="reviews" label="Show marquee on website" />
                </x-slot:header>
                <div id="mkReviewsList" class="divide-y divide-line"></div>
            </x-admin-card>
        </div>
    </div>
</div>

