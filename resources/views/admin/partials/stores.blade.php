{{-- STORES: everyone who signed up, and how far they have got --}}
<div id="mainTab-stores" class="hidden space-y-5">
    <div>
        <h1 class="font-display font-semibold text-[26px] sm:text-[32px] leading-tight text-ink">Stores</h1>
        <p class="text-sm text-mute mt-0.5">Everyone who signed up, newest first, and how far each store has got.</p>
    </div>
    <x-admin-card id="stWaiting" title="Waiting for you" subtitle="Mark payments, then approve after the FSDA check." hidden>
        <div id="plStores" class="overflow-x-auto"></div>
    </x-admin-card>
    <x-admin-card title="Users">
        <x-slot:header>
            <input id="stSearch" type="search" maxlength="80" placeholder="Name, mobile, email or city" aria-label="Search stores" class="h-[38px] rounded-full border border-line bg-paper px-4 text-xs text-ink w-[240px] max-w-full focus:border-blue focus:outline-none">
            <select id="stWho" data-ui-select class="h-[38px] rounded-full border border-line bg-paper px-3 text-xs font-medium text-ink"><option value="real">Real users</option><option value="test">Test users</option><option value="all">All</option></select>
        </x-slot:header>
        <p id="stSum" class="text-xs text-mute mb-2"></p>
        <div id="stRows" class="overflow-x-auto"></div>
    </x-admin-card>
</div>
