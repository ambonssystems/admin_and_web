@extends('partner.layout')
@section('title', 'Sign up')
@section('content')
<div class="max-w-[820px] mx-auto">
    <div class="text-center mb-8">
        <h1 class="font-display font-semibold text-[32px] leading-tight">Create your account</h1>
        <p class="text-mute mt-2">Choose how you want to work with Ambons. Already have an account? <a class="text-bluetext hover:underline" href="{{ route('partner.login') }}">Login</a></p>
    </div>
    <div class="grid sm:grid-cols-2 gap-5">
        <a href="{{ route('partner.create') }}" class="group rounded-[24px] border border-line bg-paper p-6 hover:border-blue transition-colors flex flex-col gap-3">
            <span class="w-12 h-12 rounded-2xl bg-lav text-bluetext grid place-items-center"><i class="hgi-stroke hgi-user-group text-[24px]"></i></span>
            <h2 class="font-display font-semibold text-[22px]">Partner</h2>
            <p class="text-mute text-[15px]">Visit medical stores near you, help them get online and earn commission on paid plans.</p>
            <span class="mt-auto inline-flex items-center gap-1.5 text-bluetext font-display font-medium">Become a partner <i class="hgi-stroke hgi-arrow-right-02"></i></span>
        </a>
        <a href="{{ route('store.signup') }}" class="group rounded-[24px] border border-line bg-paper p-6 hover:border-blue transition-colors flex flex-col gap-3">
            <span class="w-12 h-12 rounded-2xl bg-lav text-bluetext grid place-items-center"><i class="hgi-stroke hgi-store-02 text-[24px]"></i></span>
            <h2 class="font-display font-semibold text-[22px]">User</h2>
            <p class="text-mute text-[15px]">Get your own business website or product. Start with a free trial, build it, and go live when you are ready.</p>
            <span class="mt-auto inline-flex items-center gap-1.5 text-bluetext font-display font-medium">Sign up as a user <i class="hgi-stroke hgi-arrow-right-02"></i></span>
        </a>
    </div>
</div>
@endsection
