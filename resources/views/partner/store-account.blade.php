@extends('partner.panel')
@section('title', 'Login and security')
@section('content')
@php
    $card = 'rounded-[24px] border border-line bg-paper p-6 grid gap-3 content-start';
    $field = 'h-[46px] rounded-2xl border border-line bg-lav/40 px-4 text-base text-ink focus:border-blue focus:bg-paper focus:outline-none w-full';
    $lbl = 'grid gap-1.5 text-sm font-medium text-mute';
@endphp
<div class="grid gap-5">
    <div><h1 class="font-display font-semibold text-[28px] leading-tight">Login and security</h1><p class="text-mute text-[15px]">Log in every day with your password. No email code needed.</p></div>
    @if (session('notice'))<div role="status" class="rounded-2xl bg-success/10 text-success text-sm px-4 py-3">{{ session('notice') }}</div>@endif
    @if ($errors->any())<div role="alert" class="rounded-2xl bg-danger/10 text-danger text-sm px-4 py-3">{{ $errors->first() }}</div>@endif
    <div class="grid lg:grid-cols-2 gap-5 items-start">
        <form method="post" action="{{ route('store.account.password') }}" class="{{ $card }}" novalidate>@csrf
            <h2 class="font-display font-medium text-[17px]">{{ $store->password ? 'Change password' : 'Set your password' }}</h2>
            @if ($askCurrent)<label class="{{ $lbl }}"><span>Current password</span><input type="password" name="current" autocomplete="current-password" maxlength="100" class="{{ $field }}"><small class="font-normal">Forgot it? Log out and press "Forgot password".</small></label>@endif
            <label class="{{ $lbl }}"><span>New password</span><input type="password" name="password" autocomplete="new-password" maxlength="100" class="{{ $field }}"><small class="font-normal">8 or more, with letters and numbers.</small></label>
            <label class="{{ $lbl }}"><span>New password again</span><input type="password" name="password_confirmation" autocomplete="new-password" maxlength="100" class="{{ $field }}"></label>
            <button type="submit" class="btn bg-blue text-blueink hover:bg-ink hover:text-paper justify-self-start">Save password</button>
        </form>
        <div class="grid gap-5">
            <div class="{{ $card }}">
                <h2 class="font-display font-medium text-[17px]">Two step login</h2>
                <p class="text-sm text-mute">After your password, an email code is asked too. It is {{ $store->two_factor ? 'on' : 'off' }}.</p>
                @if ($store->password)
                <form method="post" action="{{ route('store.account.two-factor') }}">@csrf<input type="hidden" name="on" value="{{ $store->two_factor ? 0 : 1 }}">
                    <button type="submit" class="btn border border-line bg-paper text-ink hover:border-blue">{{ $store->two_factor ? 'Turn off' : 'Turn on' }}</button></form>
                @else
                <p class="text-sm text-mute">Set a password first.</p>
                @endif
            </div>
            <div class="{{ $card }}">
                <h2 class="font-display font-medium text-[17px]">Mobile number</h2>
                <p class="text-ink text-sm flex items-center gap-2 flex-wrap">{{ $store->mobile }}
                    <span class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $store->mobile_verified_at ? 'bg-success/10 text-success' : 'bg-danger/10 text-danger' }}">{{ $store->mobile_verified_at ? 'Verified' : 'Unverified' }}</span></p>
                <p class="text-sm text-mute">Mobile code verification is coming. Nothing is blocked without it.</p>
            </div>
        </div>
    </div>
</div>
@endsection
