@extends('partner.layout')
@section('title', 'Pricing')
@section('header_full', '1')
@section('content')
<div class="max-w-site mx-auto">
    <div class="text-center max-w-[640px] mx-auto mb-10">
        <h1 class="font-display font-semibold text-[34px] md:text-[44px] leading-tight">Plans for your medical store website</h1>
        <p class="text-mute mt-3 text-[17px]">Start with a free trial, build your website and preview it. Pay only when you are ready to go live.</p>
    </div>
    @include('partials.plans-grid', ['cta' => fn ($p) => '<a class="btn w-full bg-blue text-blueink hover:bg-ink hover:text-paper" href="' . route('store.signup') . '">' . ($p->is_trial ? 'Start free trial' : 'Get started') . '</a>'])
</div>
@endsection
