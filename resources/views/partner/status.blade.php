@extends('partner.layout')
@section('title', 'Application status')
@section('content')
@php
    [$label, $msg, $cls] = match ($partner->status) {
        'approved' => ['Approved', 'Aapka application approve ho gaya hai. Partner login jald available hoga.', 'bg-green-50 text-green-700'],
        'rejected' => ['Rejected', 'Is baar aapka application approve nahi ho paya.' . ($partner->admin_note ? ' Note: ' . $partner->admin_note : ''), 'bg-red-50 text-red-600'],
        default => ['Processing', 'Aapka application processing mein hai. Hamari team jald review karegi.', 'bg-lav text-bluetext'],
    };
@endphp
<div class="rounded-[28px] border border-line bg-paper p-6 sm:p-8 shadow-sm grid gap-4">
    <h1 class="font-display font-extrabold text-[28px]">Application status</h1>
    <span class="inline-flex w-fit px-4 py-1.5 rounded-full font-display font-bold text-sm {{ $cls }}">{{ $label }}</span>
    <p class="text-ink">{{ $msg }}</p>
    <dl class="grid grid-cols-[auto_1fr] gap-x-6 gap-y-1.5 text-sm border-t border-line pt-4">
        <dt class="text-mute">Name</dt><dd class="font-semibold">{{ $partner->name }}</dd>
        <dt class="text-mute">Mobile</dt><dd class="font-semibold">{{ $partner->mobile }}</dd>
        <dt class="text-mute">Area</dt><dd class="font-semibold">{{ $partner->district }}, {{ $partner->state }}</dd>
        <dt class="text-mute">Range</dt><dd class="font-semibold">{{ $partner->km_range }} km</dd>
    </dl>
    <p class="text-xs text-mute">Is page ka link save kar lijiye — status yahin dikhega.</p>
</div>
@endsection
