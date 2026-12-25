@extends('partner.panel')
@section('title', 'POS')
@section('content')
@php
    $field = 'h-[46px] rounded-2xl border border-line bg-lav/40 px-4 text-base text-ink focus:border-blue focus:bg-paper focus:outline-none w-full';
    $lbl = 'grid gap-1.5 text-sm font-medium text-mute content-start';
    $card = 'rounded-[24px] border border-line bg-paper p-6';
@endphp
<div class="grid gap-5">
    <div class="flex items-end justify-between gap-3 flex-wrap">
        <div>
            <h1 class="font-display font-semibold text-[28px] leading-tight">POS</h1>
            <p class="text-mute text-[15px]">Search or scan a medicine, then save the bill.</p>
        </div>
        {{-- a web page cannot read device names: the scanner shows once it sends a code, the printer is picked in the print box --}}
        <div class="flex gap-2 flex-wrap text-xs">
            <span id="scanState" class="rounded-full border border-line bg-paper px-3 py-1.5 text-mute">Scanner: scan a barcode to test</span>
            <span class="rounded-full border border-line bg-paper px-3 py-1.5 text-mute">Printer: chosen when you print</span>
        </div>
    </div>
    {{-- messages show top right, with a close button --}}
    <div id="toast" role="status" aria-live="polite" class="fixed top-4 right-4 z-50 flex items-start gap-3 max-w-[min(360px,calc(100vw-32px))] rounded-2xl border border-line bg-paper px-4 py-3 text-sm shadow-lg {{ $errors->any() ? 'text-danger' : 'text-ink' }}" @unless ($errors->any() || session('notice')) hidden @endunless>
        <span id="toastText">{{ $errors->first() ?: session('notice') }}</span>
        <button type="button" id="toastClose" aria-label="Close message" class="shrink-0 text-mute hover:text-ink cursor-pointer text-lg leading-none">&times;</button>
    </div>

    @if (!$canBill)
        <div class="{{ $card }}"><h2 class="font-display font-medium text-[17px]">POS is locked</h2><p class="text-sm text-mute mt-1">{{ $store->isClosed() ? 'Your plan has ended. Your bills and stock are kept.' : 'Your plan does not include billing.' }}</p></div>
    @else
    <div class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_minmax(0,440px)] items-start">
        <div class="{{ $card }} grid gap-3 content-start">
            {{-- a barcode scanner types the code and presses Enter, which adds that medicine --}}
            <div class="flex gap-2"><input id="bq" type="search" maxlength="60" autocomplete="off" autofocus placeholder="Search medicine, salt or barcode" aria-label="Search medicine, salt or barcode" class="{{ $field }} min-w-0">@if ($store->can('stock_qr_scan'))<button type="button" data-scan="#bq" @if (request()->boolean('scan')) data-autoscan @endif class="btn !min-h-[46px] border border-line bg-paper text-ink hover:border-blue">Scan</button>@endif<button type="button" id="draftOpen" data-modal-open="draftModal" class="btn !min-h-[46px] whitespace-nowrap border border-line bg-paper text-ink hover:border-blue">Drafts (0)</button></div>
            <p id="resT" class="text-xs text-mute"></p>
            <ul id="res" class="grid grid-cols-[repeat(auto-fill,minmax(140px,1fr))] gap-2 max-h-[640px] overflow-y-auto content-start p-1 pb-2"></ul>
        </div>

        <form id="billForm" method="post" action="{{ route('store.billing.save') }}" class="{{ $card }} grid gap-4 content-start" novalidate>
            @csrf
            <div class="flex items-center justify-between gap-3"><h2 class="font-display font-medium text-[17px]">New bill · {{ $next }}</h2><button type="button" id="clearBill" class="btn btn-sm border border-line bg-paper text-ink hover:border-blue">Clear</button></div>
            <div class="grid grid-cols-2 gap-3">
                <label class="{{ $lbl }}"><span>Customer name</span><input name="customer" value="{{ old('customer') }}" maxlength="80" placeholder="Walk-in" class="{{ $field }}"></label>
                <label class="{{ $lbl }}"><span>Mobile</span><input name="mobile" value="{{ old('mobile') }}" inputmode="numeric" maxlength="10" class="{{ $field }}"></label>
            </div>
            <label class="{{ $lbl }}"><span>Doctor <span id="docNeed" class="text-xs">(optional)</span></span><input name="doctor" id="doc" value="{{ old('doctor') }}" maxlength="80" list="doctorList" autocomplete="off" placeholder="Pick, or type a new name" class="{{ $field }}"><datalist id="doctorList">@foreach ($doctors as $d)<option value="{{ $d['name'] }}">{{ $d['degree'] }}</option>@endforeach</datalist></label>
            <ul id="lines" class="grid"></ul>
            <dl id="tot" class="grid grid-cols-[1fr_auto] gap-x-4 gap-y-1 text-sm"></dl>
            <div class="flex items-center justify-between gap-2">
                <fieldset class="flex gap-1.5"><legend class="sr-only">Paid by</legend>@foreach (\App\Models\StoreBill::PAY as $p)<label class="cursor-pointer"><input type="radio" name="pay" value="{{ $p }}" class="sr-only peer" @checked(old('pay') === $p)><span class="inline-flex items-center h-9 px-4 rounded-xl border border-line text-sm text-ink peer-checked:border-blue peer-checked:bg-blue peer-checked:text-blueink peer-focus-visible:outline-2 peer-focus-visible:outline-blue">{{ $p }}</span></label>@endforeach</fieldset>
                <input name="discount" id="disc" value="{{ old('discount') }}" type="number" min="0" max="100" step="0.5" inputmode="decimal" placeholder="Discount %" aria-label="Discount %" class="h-9 w-28 min-w-0 ml-auto rounded-xl border border-line bg-lav/40 px-3 text-ink focus:border-blue focus:outline-none">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <button type="button" id="saveDraft" class="btn border border-line bg-paper text-ink hover:border-blue disabled:opacity-50" disabled>Save draft</button>
                <button type="submit" id="saveBill" class="btn bg-blue text-blueink hover:bg-ink hover:text-paper disabled:opacity-50" disabled>Paid, save bill</button>
            </div>
        </form>
    </div>
    <script id="posData" type="application/json">{!! json_encode(['store' => $store->id, 'items' => $items, 'cart' => (object) old('lines', [])], JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    @endif
</div>
@include('partials.scan-dialog')
<x-modal id="draftModal" title="Drafts" :footer="false">
    <p class="text-sm text-mute mb-2">Bills not paid yet. Kept in this browser until you open or remove them.</p>
    <ul id="draftList" class="grid"></ul>
</x-modal>
@include('partials.bill-popup', ['open' => session('bill') ? route('store.bills.show', session('bill')) : null])
@endsection
