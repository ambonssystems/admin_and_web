@extends('partner.panel')
@section('title', 'Alerts')
@section('content')
<div class="grid gap-5">
    <div><h1 class="font-display font-semibold text-[28px] leading-tight">Alerts</h1><p class="text-mute text-[15px]">What needs your attention.</p></div>
    @if (session('notice'))<div role="status" class="rounded-2xl bg-success/10 text-success text-sm px-4 py-3">{{ session('notice') }}</div>@endif
    <nav aria-label="Alert type" class="flex gap-2 flex-wrap">
        @foreach (['all' => 'All', 'out' => 'Out of stock', 'low' => 'Low stock', 'high' => 'Too much stock', 'expiry' => 'Expiry'] as $k => $label)
            <a href="{{ route('store.alerts', ['tab' => $k]) }}" @if ($tab === $k) aria-current="page" @endif class="btn btn-sm border {{ $tab === $k ? 'border-blue bg-blue text-blueink' : 'border-line bg-paper text-ink hover:border-blue' }}">{{ $label }} {{ $counts[$k] }}</a>
        @endforeach
    </nav>
    <div class="rounded-[24px] border border-line bg-paper p-6 grid gap-3">
        @forelse ($items as $p)
            <div class="flex items-center gap-3 flex-wrap border-t border-line pt-3 first:border-0 first:pt-0">
                <div class="min-w-0 flex-1">
                    <p class="text-ink">{{ $p->name }}@if ($p->rx) <span class="text-xs text-danger">Rx</span>@endif</p>
                    <p class="text-xs text-mute">{{ implode(' · ', array_filter([$p->category, $p->salt, $p->pack, $p->batch ? 'Batch ' . $p->batch : ''])) }}</p>
                </div>
                @if ($p->expiry && $p->expiry->lte(today()->addDays(\App\Models\StoreProduct::EXPIRY_DAYS)))
                    <span class="text-xs {{ $p->isExpired() ? 'text-danger' : 'text-mute' }}">{{ $p->isExpired() ? 'Expired' : 'Expires' }} {{ $p->expiry->format('M Y') }}</span>
                @endif
                @if ($p->status)@include('partials.stock-badge')@endif
                @if ($p->high_at !== null && $p->qty > $p->high_at)<span class="inline-flex rounded-full px-3 py-1 text-xs font-medium bg-lav text-bluetext">Too much, over {{ $p->high_at }}</span>@endif
                <span class="text-sm w-12 text-right">{{ $p->qty ?? '' }}</span>
                @if ($canEdit && ($p->status || $p->expiry))@include('partials.stock-action')@endif
            </div>
        @empty
            <p class="text-sm text-mute">Nothing needs your attention here.</p>
        @endforelse
        {{ $items->links() }}
    </div>
</div>
@endsection
