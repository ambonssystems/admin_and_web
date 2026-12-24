{{-- CUSTOMER HELP: store chats (who, from which site) and store QR codes --}}
<div id="mainTab-help" class="hidden space-y-5">
    <div>
        <h1 class="font-display font-semibold text-[26px] sm:text-[32px] leading-tight text-ink">Customer Help</h1>
        <p class="text-sm text-mute mt-0.5">Stores asking for help, the site each one belongs to, and their QR codes.</p>
    </div>
    {{-- chat is the main thing; QR codes stay small beside it --}}
    <div class="grid lg:grid-cols-[minmax(0,1fr)_300px] gap-4 items-start">
        <x-admin-card id="helpCard" title="Help chats" subtitle="Oldest waiting first. Your reply shows in their chat.">
            <x-slot:header><span class="text-xs text-mute">Waiting for a reply <span data-help-badge hidden class="ml-1 px-2 py-0.5 rounded-full bg-blue text-blueink text-[11px] font-medium"></span></span></x-slot:header>
            <div class="grid md:grid-cols-[230px_minmax(0,1fr)] gap-4 items-start">
                <div id="helpReqs" class="grid gap-2 content-start max-h-[640px] overflow-y-auto"></div>
                <div id="helpChat" class="rounded-2xl border border-line p-4 flex flex-col gap-3 min-w-0 min-h-[560px]"></div>
            </div>
        </x-admin-card>
        <x-admin-card title="Store QR codes" subtitle="Switch one off and its scans stop opening the store.">
            <div id="qrList" class="grid gap-2 max-h-[640px] overflow-y-auto"></div>
        </x-admin-card>
    </div>
</div>
