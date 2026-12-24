{{-- The store's own numbers. Each tile exists only if the plan includes it. Needs $store. --}}
@php
    $tile = 'flex-1 basis-[150px] rounded-[18px] bg-paper px-4 py-3 shadow-sm flex flex-col justify-center';
    $visits = fn ($from) => (int) \Illuminate\Support\Facades\DB::table('store_visits')->where('store_id', $store->id)->where('day', '>=', $from->toDateString())->sum('views');
    $count = \App\Models\StoreProduct::where('store_id', $store->id)->count();
    $max = \App\Services\Entitlements::limit($store, 'max_products');
    $qr = \App\Services\Entitlements::can($store, 'qr_tracking') && $store->subdomain ? (\App\Models\StoreQr::where('store_id', $store->id)->first() ?: \App\Models\StoreQr::make($store)) : null;
    $end = $store->site_status === 'live' ? $store->plan_ends_at : $store->trial_ends_at;
@endphp
<div class="flex flex-wrap items-stretch gap-4">
    <a href="{{ route('store.stock') }}" class="{{ $tile }}"><span class="text-xs text-mute">Medicines listed</span><span class="font-display font-semibold text-[20px]">{{ $count }}</span><span class="text-xs text-mute">{{ $max === null ? 'No limit on your plan' : 'of ' . number_format($max) . ' in your plan' }}</span></a>
    @if (\App\Services\Entitlements::can($store, 'analytics'))
        <div class="{{ $tile }}"><span class="text-xs text-mute">Website visits, 30 days</span><span class="font-display font-semibold text-[20px]">{{ $visits(now()->subDays(29)) }}</span><span class="text-xs text-mute">{{ $visits(now()) }} today</span></div>
    @endif
    @if ($qr)
        <div class="{{ $tile }}"><span class="text-xs text-mute">QR scans</span><span class="font-display font-semibold text-[20px]">{{ $qr->scans }}</span><span class="text-xs text-mute">{{ $qr->is_active ? 'Your QR is on' : 'Your QR is switched off' }}</span></div>
    @endif
    <div class="{{ $tile }}"><span class="text-xs text-mute">Plan</span><span class="font-display font-semibold text-[20px]">{{ $store->plan?->name ?? 'None yet' }}</span><span class="text-xs text-mute">{{ $end ? 'Valid till ' . \Illuminate\Support\Carbon::parse($end)->format('j M Y') : 'No end date' }}</span></div>
</div>
