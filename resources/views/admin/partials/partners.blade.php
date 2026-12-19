{{-- PARTNERS (applications review, zero-reload AJAX) --}}
<div id="mainTab-partners" class="hidden space-y-5">
    <div>
        <h1 class="font-display font-semibold text-[26px] sm:text-[32px] leading-tight text-ink">Partners</h1>
        <p class="text-sm text-mute mt-0.5">Review partner applications, check the private documents, approve, reject or lock.</p>
    </div>

    <div id="ptList" class="space-y-4">
        <div id="ptFilters" role="tablist" class="flex gap-2 overflow-x-auto md:flex-wrap no-scrollbar pb-1">
            @foreach (['new' => 'New requests', 'pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'all' => 'All'] as $k => $label)
                <button type="button" role="tab" data-pt-filter="{{ $k }}" aria-selected="{{ $k === 'new' ? 'true' : 'false' }}" class="pt-pill shrink-0 inline-flex items-center gap-2 min-h-[42px] px-4 rounded-full text-sm font-display font-medium cursor-pointer {{ $k === '' ? 'bg-blue text-blueink' : 'border border-line bg-paper text-ink' }}">
                    <span>{{ $label }}</span><span data-pt-count="{{ $k }}" class="opacity-70"></span>
                </button>
            @endforeach
        </div>
        <x-admin-card title="Applications" subtitle="Newest first">
            <div id="ptRows" class="overflow-x-auto"></div>
        </x-admin-card>
    </div>
</div>
