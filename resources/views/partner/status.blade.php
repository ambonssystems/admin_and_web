@extends('partner.layout')
@section('title', 'Application status')
@section('content')
@php
    $locked = (bool) $partner->is_locked;
    [$label, $msg, $cls] = $locked
        ? ['Locked', 'An action has been taken against your account by our team. Your access is blocked until it is reviewed.', 'bg-danger/10 text-danger']
        : match ($partner->status) {
            'approved' => ['Approved', 'Your application has been approved. Welcome aboard!', 'bg-success/10 text-success'],
            'rejected' => ['Rejected', 'Your application could not be approved this time.', 'bg-danger/10 text-danger'],
            default => ['Processing', 'Your application is under review. We will notify you once it is approved.', 'bg-lav text-bluetext'],
        };
@endphp
<div class="mx-auto w-full max-w-[640px] rounded-[28px] border border-line bg-paper p-6 sm:p-8 shadow-sm grid gap-4">
    <h1 class="font-display font-semibold text-[28px]">Application status {{-- --}}@if (!empty($isTest)) <span class="ml-2 align-middle px-2.5 py-0.5 rounded-full bg-lav text-bluetext text-xs font-medium">Test {{ $testType }}</span>@endif</h1>
    <span class="inline-flex w-fit px-4 py-1.5 rounded-full font-display font-medium text-sm {{ $cls }}">{{ $label }}</span>
    <p class="text-ink">{{ $msg }}</p>
    @if (!$locked && $partner->status === 'rejected' && $partner->admin_note)
        <div class="rounded-2xl border border-danger/30 bg-danger/10 p-4 text-sm text-danger"><span class="font-medium">Reason:</span><span class="block whitespace-pre-line mt-1">{{ $partner->admin_note }}</span></div>
    @endif
    @if ($locked && $partner->lock_note)
        <div class="rounded-2xl border border-danger/30 bg-danger/10 p-4 text-sm text-danger"><span class="font-medium">Note from admin:</span> {{ $partner->lock_note }}</div>
    @endif
    <dl class="grid grid-cols-[auto_1fr] gap-x-6 gap-y-1.5 text-sm border-t border-line pt-4">
        <dt class="text-mute">Name</dt><dd class="font-medium">{{ $partner->name }}</dd>
        <dt class="text-mute">Mobile</dt><dd class="font-medium">{{ $partner->mobile }}</dd>
        @if ($partner->email)<dt class="text-mute">Email</dt><dd class="font-medium">{{ $partner->email }}</dd>@endif
        @if (empty($isTest))
        <dt class="text-mute">Area</dt><dd class="font-medium">{{ $partner->district }}, {{ $partner->state }}</dd>
        <dt class="text-mute">Range</dt><dd class="font-medium">{{ $partner->km_range }} km</dd>
        @endif
    </dl>
    @if (!empty($loggedIn) && !$locked && $partner->status === 'approved' && isset($plans))
        <div class="border-t border-line pt-4 grid gap-3">
            <h2 class="font-display font-semibold text-[20px]">Plans you can offer</h2>
            <p class="text-sm text-mute">Medical stores can start with a free trial. Partner commission is paid only when a store goes live on a paid plan.</p>
            @include('partials.plans-grid')
        </div>
    @endif
    @if (!empty($loggedIn))
        <form method="POST" action="{{ route('partner.logout') }}">@csrf
            <button type="submit" class="inline-flex items-center justify-center min-h-[42px] px-5 rounded-full border border-line bg-paper text-ink hover:border-blue hover:text-bluetext font-display font-medium text-sm cursor-pointer">Log out</button>
        </form>
    @else
        <p class="text-xs text-mute">Bookmark this page, or use <a class="text-bluetext hover:underline" href="{{ route('partner.login') }}">Partner login</a> to check your status any time.</p>
    @endif
</div>
@endsection
