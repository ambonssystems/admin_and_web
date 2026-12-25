{{-- The store's QR and web address in one card. Needs $store, $siteUrl, $domain, $statusText, $card, $btn. --}}
@php
    $qr = \App\Services\Entitlements::can($store, 'qr_tracking') && $store->subdomain ? (\App\Models\StoreQr::where('store_id', $store->id)->first() ?: \App\Models\StoreQr::make($store)) : null;
    $qr = $qr?->is_active ? $qr : null;
    $ghost = 'btn btn-sm border border-line bg-paper text-ink hover:border-blue';
@endphp
<div class="{{ $card }} grid gap-4 content-start">
    <div class="flex items-center justify-between gap-3 flex-wrap">
        <h2 class="font-display font-semibold text-[20px]">Website and QR</h2>
        <span class="inline-flex px-3 py-1 rounded-full bg-lav text-bluetext text-sm font-medium">{{ $statusText }}</span>
    </div>
    <div class="flex items-center gap-5 flex-wrap">
        @if ($qr)<div data-qr="{{ $qr->link() }}" class="w-[132px] h-[132px] shrink-0 bg-white rounded-xl p-2" role="img" aria-label="Your store QR code"></div>@endif
        <div class="min-w-0 flex-1 basis-[220px] grid gap-2">
            @if ($siteUrl)
                <p class="text-sm text-mute">Your web address</p>
                <p class="text-ink font-medium break-all">{{ preg_replace('#^https?://#', '', \App\Services\Tenancy::url($store)) }}</p>
                <div class="{{ empty($stack) ? 'flex gap-2 flex-wrap' : 'grid gap-2 justify-items-stretch w-[180px]' }}">
                    <a href="{{ $siteUrl }}" target="_blank" rel="noopener" class="btn btn-sm bg-blue text-blueink hover:bg-ink hover:text-paper">Open website</a>
                    <button type="button" data-copy="{{ $siteUrl }}" class="{{ $ghost }}">Copy link</button>
                    @if ($qr)<a data-qr-download download="store-qr.gif" class="{{ $ghost }}" hidden>Download QR</a>@endif
                </div>
            @else
                <p class="text-sm text-mute">Your web address opens here once your website is started.</p>
                @if ($qr)<div><a data-qr-download download="store-qr.gif" class="{{ $ghost }}" hidden>Download QR</a></div>@endif
            @endif
        </div>
    </div>
    @if ($qr)<p class="text-xs text-mute">Customers scan the QR to open your website.</p>@endif
</div>
