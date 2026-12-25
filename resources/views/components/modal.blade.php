@props(['id', 'title', 'footer' => true, 'full' => false, 'actions' => null])
{{-- Global modal: open with [data-modal-open="id"], close with [data-modal-close]. Header fixed, body scrolls, page behind does not. --}}
<dialog id="{{ $id }}" aria-labelledby="{{ $id }}-title" class="app-modal m-auto {{ $full ? 'w-[calc(100vw-16px)] max-w-none h-[calc(100dvh-16px)] max-h-[calc(100dvh-16px)]' : 'w-[min(720px,calc(100vw-16px))] max-h-[calc(100dvh-16px)] sm:max-h-[85dvh] max-sm:h-[calc(100dvh-16px)]' }} rounded-[24px] border border-line bg-paper p-0 text-ink shadow-2xl overflow-hidden flex-col open:flex">
    <div class="shrink-0 px-5 sm:px-6 py-4 border-b border-line flex items-center justify-between gap-3">
        <h2 id="{{ $id }}-title" class="font-display font-semibold text-lg">{{ $title }}</h2>
        @if ($actions)<div class="ml-auto flex items-center gap-2">{{ $actions }}</div>@endif
        <button type="button" data-modal-close aria-label="Close" class="shrink-0 w-9 h-9 rounded-full border border-line bg-paper hover:border-blue grid place-items-center cursor-pointer"><i class="hgi-stroke hgi-cancel-01"></i></button>
    </div>
    <div class="min-h-0 flex-1 overflow-y-auto overscroll-contain {{ $full ? '' : 'px-5 sm:px-6 py-5' }}">{{ $slot }}</div>
    @if ($footer)
    <div class="shrink-0 px-5 sm:px-6 py-3 border-t border-line flex justify-end">
        <button type="button" data-modal-close class="btn bg-blue text-blueink cursor-pointer">Close</button>
    </div>
    @endif
</dialog>
