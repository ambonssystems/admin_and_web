@extends('partner.panel')
@section('title', 'POS')
@section('content')
@php
    $field = 'h-[46px] rounded-2xl border border-line bg-lav/40 px-4 text-base text-ink focus:border-blue focus:bg-paper focus:outline-none w-full';
    $lbl = 'grid gap-1.5 text-sm font-medium text-mute content-start';
    $card = 'rounded-[24px] border border-line bg-paper p-6';
@endphp
<div class="grid gap-5">
    <div>
        <h1 class="font-display font-semibold text-[28px] leading-tight">POS</h1>
        <p class="text-mute text-[15px]">Search or scan a medicine, then save the bill.</p>
    </div>
    @if (session('notice'))<div role="status" class="rounded-2xl bg-success/10 text-success text-sm px-4 py-3">{{ session('notice') }}</div>@endif
    @if ($errors->any())<div role="alert" class="rounded-2xl bg-danger/10 text-danger text-sm px-4 py-3">{{ $errors->first() }}</div>@endif

    @if (!$canBill)
        <div class="{{ $card }}"><h2 class="font-display font-medium text-[17px]">POS is locked</h2><p class="text-sm text-mute mt-1">{{ $store->isClosed() ? 'Your plan has ended. Your bills and stock are kept.' : 'Your plan does not include billing.' }}</p></div>
    @else
    <div class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_minmax(0,440px)] items-start">
        <div class="{{ $card }} grid gap-3 content-start">
            {{-- a barcode scanner types the code and presses Enter, which adds that medicine --}}
            <div class="flex gap-2"><input id="bq" type="search" maxlength="60" autocomplete="off" autofocus placeholder="Search medicine, salt or barcode" aria-label="Search medicine, salt or barcode" class="{{ $field }} min-w-0">@if ($store->can('stock_qr_scan'))<button type="button" data-scan="#bq" class="btn !min-h-[46px] border border-line bg-paper text-ink hover:border-blue">Scan</button>@endif</div>
            <p id="bMsg" role="status" class="text-sm text-danger empty:hidden"></p>
            <ul id="res" class="grid grid-cols-[repeat(auto-fill,minmax(148px,1fr))] gap-2 max-h-[640px] overflow-y-auto content-start p-1 pb-2"></ul>
        </div>

        <form id="billForm" method="post" action="{{ route('store.billing.save') }}" class="{{ $card }} grid gap-4 content-start" novalidate>
            @csrf
            <h2 class="font-display font-medium text-[17px]">New bill · {{ $next }}</h2>
            <div class="grid grid-cols-2 gap-3">
                <label class="{{ $lbl }}"><span>Customer name</span><input name="customer" value="{{ old('customer') }}" maxlength="80" placeholder="Walk-in" class="{{ $field }}"></label>
                <label class="{{ $lbl }}"><span>Mobile</span><input name="mobile" value="{{ old('mobile') }}" inputmode="numeric" maxlength="10" class="{{ $field }}"></label>
            </div>
            <label class="{{ $lbl }}"><span>Doctor <span class="text-xs">(optional)</span></span><input name="doctor" value="{{ old('doctor') }}" maxlength="80" class="{{ $field }}"></label>
            <ul id="lines" class="grid"></ul>
            <label id="rxBox" class="flex items-start gap-2 text-sm text-ink cursor-pointer" hidden><input type="checkbox" name="rx_ok" value="1" @checked(old('rx_ok')) class="w-4 h-4 mt-1 accent-blue"><span>I have checked the doctor's prescription for the Rx medicines.</span></label>
            <div class="grid grid-cols-2 gap-3">
                <label class="{{ $lbl }}"><span>Paid by</span><select name="pay" data-cs class="{{ $field }}">@foreach (\App\Models\StoreBill::PAY as $p)<option @selected(old('pay') === $p)>{{ $p }}</option>@endforeach</select></label>
                <label class="{{ $lbl }}"><span>Discount %</span><input name="discount" id="disc" value="{{ old('discount') }}" type="number" min="0" max="100" step="0.5" inputmode="decimal" class="{{ $field }}"></label>
            </div>
            <dl id="tot" class="grid grid-cols-[1fr_auto] gap-x-4 gap-y-1 text-sm"></dl>
            <button type="submit" id="saveBill" class="btn bg-blue text-blueink hover:bg-ink hover:text-paper disabled:opacity-50" disabled>Save bill</button>
        </form>
    </div>
    <script id="posData" type="application/json">@json(['items' => $items, 'cart' => (object) old('lines', [])], JSON_HEX_TAG | JSON_HEX_AMP)</script>
    @endif
</div>
@include('partials.scan-dialog')
@include('partials.bill-popup', ['open' => session('bill') ? route('store.bills.show', session('bill')) : null])
@include('partials.cs-enhance')
<script>Array.prototype.forEach.call(document.querySelectorAll('select[data-cs]'), window.csEnhance);</script>
@endsection
