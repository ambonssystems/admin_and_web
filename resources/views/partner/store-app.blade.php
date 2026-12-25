@extends('partner.panel')
@section('title', 'Store app')
@section('content')
@php $card = 'rounded-[24px] border border-line bg-paper p-6 grid gap-3 content-start'; @endphp
<div class="grid gap-5">
    <div><h1 class="font-display font-semibold text-[28px] leading-tight">Store app</h1><p class="text-mute text-[15px]">Use your phone at the counter and for stock coming in.</p></div>
    <div class="grid lg:grid-cols-2 gap-5 items-stretch">
        <div class="{{ $card }}">
            <h2 class="font-display font-medium text-[17px]">Open on your phone now</h2>
            <p class="text-sm text-mute">Scan this with the phone camera and the scanner opens. Log in first if the phone asks. On an Android phone, it reads the barcode on the box.</p>
            <div data-qr="{{ route('store.billing', ['scan' => 1]) }}" class="w-40 h-40 bg-white rounded-2xl p-2" role="img" aria-label="QR to open the counter on your phone"></div>
            <div class="flex gap-2 flex-wrap">
                <a href="{{ route('store.billing') }}" class="btn bg-blue text-blueink hover:bg-ink hover:text-paper">Open POS</a>
                <a href="{{ route('store.stock') }}" class="btn border border-line bg-paper text-ink hover:border-blue">Open My stock</a>
                <button type="button" data-copy="{{ route('store.billing', ['scan' => 1]) }}" class="btn border border-line bg-paper text-ink hover:border-blue">Copy link</button>
            </div>
        </div>
        <div class="{{ $card }}">
            <h2 class="font-display font-medium text-[17px]">Keep it like an app</h2>
            <ol class="list-decimal pl-5 text-sm text-ink grid gap-1.5">
                <li>Open the link in Chrome on the phone.</li>
                <li>Open the Chrome menu (three dots).</li>
                <li>Choose "Add to Home screen".</li>
                <li>Tap the new icon whenever you bill or add stock.</li>
            </ol>
            <h2 class="font-display font-medium text-[17px] mt-2">Barcode scanner machine</h2>
            <p class="text-sm text-mute">Plug in a USB scanner, or pair a Bluetooth one. Click the search box on POS or My stock and scan: POS adds the medicine to the bill, My stock finds it.</p>
        </div>
        <div class="{{ $card }}">
            <h2 class="font-display font-medium text-[17px]">What you can do</h2>
            @foreach (['shopping-cart-01' => 'Make a bill and print it', 'package' => 'Find a medicine by barcode and change its stock', 'add-circle' => 'Add a new medicine with its barcode', 'notification-03' => 'See low stock, too much stock and expiry'] as $icon => $text)
                <p class="flex items-center gap-3 text-sm text-ink"><x-icon :name="$icon" class="text-bluetext" />{{ $text }}</p>
            @endforeach
        </div>
        <div class="{{ $card }}">
            <h2 class="font-display font-medium text-[17px]">Android app</h2>
            <p class="text-sm text-mute">The Android app is not released yet. Until then the phone browser does the same work, with the same stock and bills.</p>
            <button type="button" disabled class="btn justify-self-start bg-lav text-mute cursor-default">Download store app</button>
        </div>
    </div>
</div>
@endsection
