{{-- Floating bulk toolbar: slides up when rows with [data-bulk-item] are ticked. Actions: <button data-bulk-action="delete">. Listen to the "bulk:action" event. --}}
<div data-bulk-bar aria-hidden="true" class="bulk-bar fixed inset-x-0 bottom-0 z-[60] flex justify-center px-4 pb-[max(1rem,env(safe-area-inset-bottom))] pointer-events-none">
    <div class="pointer-events-auto flex items-center gap-3 rounded-2xl bg-night text-footerink shadow-2xl px-4 py-3">
        <span data-bulk-stack class="bulk-stack" aria-hidden="true"></span>
        <span class="text-sm"><span data-bulk-count>0</span> selected</span>
        {{ $slot }}
        <button type="button" data-bulk-clear class="min-h-[44px] px-3 rounded-full text-sm hover:bg-footerink/10">Clear</button>
    </div>
</div>
