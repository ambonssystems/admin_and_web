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
            <x-slot:header><x-admin-button id="ptTestClean" class="!min-h-[34px] !px-3 text-xs">Remove test applications</x-admin-button></x-slot:header>
            <div id="ptRows" class="overflow-x-auto"></div>
        </x-admin-card>
        <dialog id="ptTestBox" class="w-[min(520px,94vw)] rounded-[24px] border border-line bg-paper p-6 shadow-2xl">
            <h3 class="font-display font-semibold text-lg text-ink">Remove test applications</h3>
            <p class="text-sm text-mute mt-1">These look like test or sample entries. Untick any you want to keep. Removed applications and their files cannot be brought back.</p>
            <div id="ptTestRows" class="grid gap-1 mt-3 max-h-[50vh] overflow-y-auto"></div>
            <div class="card-actions mt-5">
                <x-admin-button id="ptTestNo" class="!min-h-[38px] !px-4 text-sm">Cancel</x-admin-button>
                <x-admin-button id="ptTestYes" variant="danger" class="!min-h-[38px] !px-4 text-sm">Delete ticked</x-admin-button>
            </div>
        </dialog>
    </div>
</div>
