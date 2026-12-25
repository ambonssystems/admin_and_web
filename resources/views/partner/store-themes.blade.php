@extends('partner.panel')
@section('title', 'Website design')
@section('content')
@php $card = 'rounded-[24px] border border-line bg-paper p-5 grid gap-3 content-start'; @endphp
<div class="w-full grid gap-5">
    <div class="flex items-start justify-between gap-3 flex-wrap">
        <div>
            <h1 class="font-display font-semibold text-[28px] leading-tight">Website design</h1>
            <p class="text-mute text-[15px]">See any design with your own details, then apply it.</p>
        </div>
    </div>
    @if (session('notice'))<div role="status" class="rounded-2xl bg-success/10 text-success text-sm px-4 py-3">{{ session('notice') }}</div>@endif
    @if (session('error') || $errors->any())<div role="alert" class="rounded-2xl bg-danger/10 text-danger text-sm px-4 py-3">{{ session('error') ?: $errors->first() }}</div>@endif
    <div class="grid grid-cols-[repeat(auto-fill,minmax(min(100%,340px),1fr))] gap-4 items-stretch">
        @foreach (collect([null])->concat($themes) as $t)
            @php
                $current = (int) $store->theme_id === (int) $t?->id; $price = (float) ($t?->price ?? 0);
                $locked = $t && !$t->is_free && !$allOpen && !in_array($t->id, $owned, true); $name = $t?->name ?? 'Ambons design';
            @endphp
            <div class="{{ $card }}">
                {{-- the design itself with this store's details, drawn large and shown at a quarter --}}
                <div class="w-full aspect-[4/3] overflow-hidden rounded-2xl bg-lav/40">
                    <iframe src="{{ route('store.themes.preview', $t?->id) }}" title="{{ $name }} preview" sandbox="allow-scripts allow-popups" loading="lazy" tabindex="-1" class="w-[400%] h-[400%] origin-top-left scale-25 border-0 pointer-events-none"></iframe>
                </div>
                <div>
                    <h2 class="font-display font-medium text-[17px]">{{ $name }}</h2>
                    <p class="text-sm text-mute flex items-center gap-2">@if ($locked)<x-icon name="square-lock-02" size="text-[24px]" class="text-danger" title="Locked" /><span class="sr-only">Locked</span>{{ $price > 0 ? '₹' . number_format($price, 2) : 'Price to be announced' }}@else{{ $t && !$t->is_free ? 'Unlocked' : 'Free' }}@endif</p>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" class="btn border border-line bg-paper text-ink hover:border-blue !min-h-[40px] !px-3.5 text-sm whitespace-nowrap" data-modal-open="previewModal" data-preview-url="{{ route('store.themes.preview', $t?->id) }}" data-preview-name="{{ $name }}">Open full preview</button>
                    @if ($current)
                        <span class="ml-auto flex items-center gap-1 text-[11px] font-medium text-success !whitespace-nowrap"><x-icon name="checkmark-circle-02" />This theme is applied</span>
                    @elseif (!$locked)
                        <form method="post" action="{{ route('store.themes.apply') }}" class="ml-auto">@csrf<input type="hidden" name="theme_id" value="{{ $t?->id }}"><button type="submit" class="btn bg-blue text-blueink hover:bg-ink hover:text-paper !min-h-[40px] text-sm">Apply</button></form>
                    @elseif ($price > 0)
                        @php $pending = \App\Models\StorePayment::latestFor($store, 'theme', $t->id)?->status === 'pending'; @endphp
                        <button type="button" data-modal-open="pay{{ $t->id }}" class="ml-auto btn !min-h-[40px] !px-3.5 text-sm whitespace-nowrap {{ $pending ? 'bg-lav text-bluetext' : 'bg-blue text-blueink hover:bg-ink hover:text-paper' }}">{{ $pending ? 'Verification pending' : 'Buy and unlock' }}</button>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
    <x-modal id="previewModal" title="Preview" :footer="false" full>
        {{-- sandboxed: theme code never gets the session --}}
        <iframe id="previewFrame" title="Full preview" sandbox="allow-scripts allow-popups" class="block w-full h-full border-0"></iframe>
    </x-modal>
    @foreach ($themes->filter(fn ($t) => $t->price > 0 && !$t->is_free && !$allOpen && !in_array($t->id, $owned, true)) as $t)
        <x-modal id="pay{{ $t->id }}" title="Unlock {{ $t->name }}" :footer="false">
            <div class="grid gap-4">@include('partials.upi-pay', ['kind' => 'theme', 'itemId' => $t->id, 'amount' => (float) $t->price, 'ref' => 'AMBT' . $store->id . '-' . $t->id])</div>
        </x-modal>
    @endforeach
    <script>
    document.addEventListener('click', function (e) {
      var p = e.target.closest('[data-preview-url]'); if (p) { document.getElementById('previewModal-title').textContent = p.dataset.previewName; document.getElementById('previewFrame').src = p.dataset.previewUrl; }
    });
    document.getElementById('previewModal').addEventListener('close', function () { document.getElementById('previewFrame').removeAttribute('src'); });
    </script>
</div>
@endsection
