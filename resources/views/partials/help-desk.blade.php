{{-- Chats on the left, the picked chat in the middle, its store on the right. --}}
<div class="grid lg:grid-cols-[minmax(0,1fr)_300px] gap-4 items-start">
    <x-admin-card id="helpCard" title="Help chats" subtitle="Oldest waiting first. Your reply shows in their chat." :data-base="$base ?? null">
        <x-slot:header><button type="button" data-help-tab="open" data-no-busy>Open</button><button type="button" data-help-tab="closed" data-no-busy>Closed</button></x-slot:header>
        <div class="grid md:grid-cols-[230px_minmax(0,1fr)] gap-4 items-start">
            <div id="helpReqs" class="grid gap-2 content-start max-h-[640px] overflow-y-auto"></div>
            <div id="helpChat" class="rounded-2xl border border-line p-4 flex flex-col gap-3 min-w-0 min-h-[560px]"></div>
        </div>
    </x-admin-card>
    <x-admin-card title="Store QR and details">
        <div id="helpSide" class="grid gap-3"></div>
    </x-admin-card>
</div>
