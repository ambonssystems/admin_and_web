{{-- STORES: everyone who signed up, and how far they have got --}}
<div id="mainTab-stores" class="hidden space-y-5">
    <div>
        <h1 class="font-display font-semibold text-[26px] sm:text-[32px] leading-tight text-ink">Stores</h1>
        <p class="text-sm text-mute mt-0.5">Everyone who signed up, newest first, and how far each store has got.</p>
    </div>
    <x-admin-card id="stWaiting" title="Waiting for you" subtitle="Mark payments, then approve after the FSDA check." hidden>
        <div id="plStores" class="overflow-x-auto"></div>
    </x-admin-card>
    <x-admin-card title="Stores">
        <x-slot:header>
            <button type="button" id="stAdd" data-no-busy class="btn btn-sm bg-blue text-blueink">Add store</button>
            <input id="stSearch" type="search" maxlength="80" placeholder="Store ID, name, mobile, email or city" aria-label="Search stores" class="h-[38px] rounded-full border border-line bg-paper px-4 text-xs text-ink w-[240px] max-w-full focus:border-blue focus:outline-none">
            <select id="stWho" data-ui-select class="h-[38px] rounded-full border border-line bg-paper px-3 text-xs font-medium text-ink"><option value="real">Real users</option><option value="test">Test users</option><option value="all">All</option></select>
        </x-slot:header>
        <p id="stSum" class="text-xs text-mute mb-2"></p>
        <form id="stForm" hidden class="grid sm:grid-cols-3 gap-2 mb-3 rounded-2xl border border-line p-3">
            <input name="store_name" required maxlength="120" placeholder="Store name" aria-label="Store name" class="h-[38px] rounded-xl border border-line bg-paper px-3 text-sm text-ink">
            <input name="owner_name" maxlength="120" placeholder="Owner name" aria-label="Owner name" class="h-[38px] rounded-xl border border-line bg-paper px-3 text-sm text-ink">
            <input name="mobile" required maxlength="10" inputmode="numeric" placeholder="Mobile (10 digits)" aria-label="Mobile" class="h-[38px] rounded-xl border border-line bg-paper px-3 text-sm text-ink">
            <input name="email" type="email" required maxlength="190" placeholder="Email" aria-label="Email" class="h-[38px] rounded-xl border border-line bg-paper px-3 text-sm text-ink">
            <input name="city" maxlength="80" placeholder="City" aria-label="City" class="h-[38px] rounded-xl border border-line bg-paper px-3 text-sm text-ink">
            <select name="plan_id" aria-label="Plan" class="h-[38px] rounded-xl border border-line bg-paper px-3 text-sm text-ink"></select>
            <div class="flex gap-2 sm:col-span-3"><button class="btn btn-sm bg-blue text-blueink">Save store</button><button type="button" id="stCancel" data-no-busy class="btn btn-sm border border-line bg-paper text-ink">Cancel</button></div>
        </form>
        <div id="stRows" class="overflow-x-auto"></div>
    </x-admin-card>
    <x-admin-card title="Users" subtitle="People with an account and the product they use. Partners are on the Partners page.">
        <input id="usSearch" type="search" maxlength="80" placeholder="ID, name, mobile, email or product" aria-label="Search users" class="h-[38px] rounded-full border border-line bg-paper px-4 text-xs text-ink w-[280px] max-w-full mb-3 focus:border-blue focus:outline-none">
        <div id="usRows" class="overflow-x-auto max-h-[480px]"></div>
    </x-admin-card>
</div>
