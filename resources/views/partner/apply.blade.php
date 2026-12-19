@extends('partner.layout')
@section('title', 'Become a partner')
@section('art', '1')
@section('main_class', 'bg-paper py-10 px-5')
@section('content')
@php
    $districts = json_decode(file_get_contents(resource_path('data/districts.json')), true);
    $states = ['Andhra Pradesh','Arunachal Pradesh','Assam','Bihar','Chhattisgarh','Goa','Gujarat','Haryana','Himachal Pradesh','Jharkhand','Karnataka','Kerala','Madhya Pradesh','Maharashtra','Manipur','Meghalaya','Mizoram','Nagaland','Odisha','Punjab','Rajasthan','Sikkim','Tamil Nadu','Telangana','Tripura','Uttar Pradesh','Uttarakhand','West Bengal','Andaman and Nicobar Islands','Chandigarh','Dadra and Nagar Haveli and Daman and Diu','Delhi','Jammu and Kashmir','Ladakh','Lakshadweep','Puducherry'];
    $field = 'h-[46px] rounded-2xl border border-line bg-lav/40 px-4 text-base text-ink focus:border-blue focus:bg-paper focus:outline-none';
@endphp
<div data-art-card class="mx-auto w-full max-w-[640px] rounded-[28px] border border-line bg-paper p-6 sm:p-10 shadow-sm">
    <h1 class="font-display font-semibold text-[30px] leading-tight">Become a partner</h1>
    <p class="text-mute mt-1 mb-6 text-[15px]">Fill in your details. Our team will check your ID and approve your application. Already applied? <a class="text-bluetext hover:underline" href="{{ route('partner.login') }}">Login</a></p>


    <form id="partnerForm" method="POST" action="{{ route('partner.store') }}" enctype="multipart/form-data" class="grid gap-4" novalidate>
        @csrf
        <input type="hidden" name="latitude"><input type="hidden" name="longitude"><input type="hidden" name="loc_accuracy"><input type="hidden" name="loc_at">
        <input type="hidden" name="selfie_lat"><input type="hidden" name="selfie_lng"><input type="hidden" name="selfie_accuracy"><input type="hidden" name="selfie_at">

        <label class="grid gap-1.5 text-sm font-medium text-mute"><span>Full name</span>
            <input name="name" value="" required maxlength="120" class="{{ $field }}"></label>
        <label class="grid gap-1.5 text-sm font-medium text-mute"><span>Mobile number</span>
            <input name="mobile" value="" required inputmode="numeric" pattern="[6-9][0-9]{9}" maxlength="10" placeholder="10-digit mobile" class="{{ $field }}"></label>
        <label class="grid gap-1.5 text-sm font-medium text-mute"><span>Email</span>
            <input name="email" type="email" value="" required maxlength="190" autocomplete="email" placeholder="you@example.com" class="{{ $field }}"></label>
        <div class="grid sm:grid-cols-2 gap-4">
            <label class="grid gap-1.5 text-sm font-medium text-mute"><span>State</span>
                <select name="state" id="state" required data-cs data-search data-placeholder="Select state" class="{{ $field }}">
                    <option value="">Select state</option>
                    @foreach ($states as $s)<option value="{{ $s }}">{{ $s }}</option>@endforeach
                </select></label>
            <label class="grid gap-1.5 text-sm font-medium text-mute"><span>District</span>
                <select name="district" id="district" required data-cs data-search data-placeholder="Select district" class="{{ $field }}"><option value="">Select district</option></select></label>
        </div>
        <label class="grid gap-1.5 text-sm font-medium text-mute"><span>How many km can you cover?</span>
            <select name="km_range" id="km_range" required data-cs data-placeholder="Select range" class="{{ $field }}">
                <option value="">Select range</option>
                @foreach ([5, 10, 15, 20, 25, 30, 40, 50, 75, 100, 150, 200, 300, 500] as $km)<option value="{{ $km }}">{{ $km }} km</option>@endforeach
            </select></label>
        <div class="grid sm:grid-cols-2 gap-4">
            <label class="grid gap-1.5 text-sm font-medium text-mute"><span>Aadhaar front (required · JPG, PNG, PDF · max 5 MB)</span>
                <input type="file" name="aadhaar_file" required accept=".jpg,.jpeg,.png,.pdf" class="{{ $field }} pt-2.5 text-sm"></label>
            <label class="grid gap-1.5 text-sm font-medium text-mute"><span>Aadhaar back (required · JPG, PNG, PDF · max 5 MB)</span>
                <input type="file" name="aadhaar_back" required accept=".jpg,.jpeg,.png,.pdf" class="{{ $field }} pt-2.5 text-sm"></label>
            <label class="grid gap-1.5 text-sm font-medium text-mute"><span>Driving Licence front (optional · max 5 MB)</span>
                <input type="file" name="dl_file" accept=".jpg,.jpeg,.png,.pdf" class="{{ $field }} pt-2.5 text-sm"></label>
            <label class="grid gap-1.5 text-sm font-medium text-mute"><span>Driving Licence back (optional · max 5 MB)</span>
                <input type="file" name="dl_back" accept=".jpg,.jpeg,.png,.pdf" class="{{ $field }} pt-2.5 text-sm"></label>
        </div>
        <div class="grid gap-2 text-sm font-medium text-mute">
            <span>Live selfie (required · camera se lein)</span>
            <div id="selfieBox" data-err-key="selfie_file" data-err-slot="#selfieMsg" class="rounded-2xl border border-line bg-lav/40 p-3 grid gap-3">
                <video id="selfieVideo" class="hidden w-full max-h-[320px] rounded-xl bg-night object-cover" autoplay playsinline muted></video>
                <img id="selfiePreview" alt="Selfie preview" class="hidden w-full max-h-[320px] rounded-xl object-cover">
                <canvas id="selfieCanvas" class="hidden"></canvas>
                <div class="flex gap-2 flex-wrap">
                    <button type="button" id="camOpen" class="inline-flex items-center justify-center min-h-[42px] px-4 rounded-full border border-line bg-paper text-ink hover:border-blue hover:text-bluetext font-display font-medium text-sm cursor-pointer">Open camera</button>
                    <button type="button" id="camSnap" hidden class="inline-flex items-center justify-center min-h-[42px] px-4 rounded-full bg-blue text-blueink font-display font-medium text-sm cursor-pointer">Take selfie</button>
                </div>
                <div id="selfieMsg" class="text-xs font-medium"></div>
            </div>
        </div>
        <p id="draftNote" class="text-xs text-mute">Your details are saved as a draft on this device. Aadhaar/DL files must be selected again after a refresh.</p>
        <p class="text-xs text-mute">Your documents are stored privately; only the Ambons admin can view them.</p>
        <label class="flex items-start gap-2.5 text-sm text-ink cursor-pointer">
            <input type="checkbox" name="accept_terms" value="1" id="acceptTerms" class="mt-1 h-4 w-4 shrink-0 accent-blue cursor-pointer">
            <span>I have read and agree to the <button type="button" data-modal-open="termsModal" class="text-bluetext hover:underline cursor-pointer">Partner Terms and Conditions</button>.</span>
        </label>
        <button type="submit" id="submitBtn" class="inline-flex items-center justify-center min-h-[48px] px-6 rounded-full bg-blue text-blueink font-display font-medium text-base cursor-pointer hover:bg-ink hover:text-paper transition-colors">Submit application</button>
    </form>
</div>
<div id="ptModal" class="hidden fixed inset-0 z-[300] bg-ink/50 p-4 flex items-center justify-center" role="dialog" aria-modal="true">
    <div class="w-full max-w-[420px] rounded-3xl bg-paper p-6 sm:p-7 shadow-xl">
        <div id="ptOtp" class="grid gap-4">
            <h2 class="font-display font-semibold text-[22px]">Verify your email</h2>
            <p class="text-sm text-ink"><span id="ptMasked">We have sent a verification code to your email.</span></p>
            <input id="ptCode" inputmode="numeric" autocomplete="one-time-code" aria-label="Verification code" class="h-[50px] rounded-2xl border border-line bg-lav/40 px-4 text-xl text-ink text-center tracking-[0.4em] focus:border-blue focus:bg-paper focus:outline-none">
            <button type="button" id="ptVerify" class="inline-flex items-center justify-center min-h-[48px] px-6 rounded-full bg-blue text-blueink font-display font-medium text-base cursor-pointer hover:bg-ink hover:text-paper transition-colors">Verify and submit</button>
            <div class="flex items-center justify-between text-sm">
                <button type="button" id="ptResend" class="text-bluetext hover:underline cursor-pointer disabled:text-mute disabled:no-underline disabled:cursor-default">Resend code</button>
                <button type="button" id="ptCancel" class="text-mute hover:text-ink cursor-pointer">Cancel</button>
            </div>
        </div>
        <div id="ptDone" class="hidden grid gap-4 text-center justify-items-center">
            <span class="w-14 h-14 rounded-full bg-success/10 text-success inline-flex items-center justify-center text-[26px]"><i class="hgi-stroke hgi-tick-02"></i></span>
            <h2 class="font-display font-semibold text-[22px]">Application submitted</h2>
            <p class="text-sm text-ink">Your application has been submitted. It is under review, we'll notify you once it's approved.</p>
            <a href="{{ route('partner.login') }}" class="inline-flex items-center justify-center min-h-[46px] px-6 rounded-full bg-blue text-blueink font-display font-medium text-base hover:bg-ink hover:text-paper transition-colors">Check status</a>
        </div>
    </div>
</div>
@include('partials.cs-enhance')
@include('partner.apply-script')
<x-modal id="termsModal" title="Partner Terms and Conditions">
    <p class="text-mute text-sm mb-4">Version {{ $termsVersion }}</p>
    <div class="text-[15px] text-ink [&_h2]:font-display [&_h2]:font-semibold [&_h2]:text-[20px] [&_h2]:mt-6 [&_h2]:mb-2 [&_h3]:font-display [&_h3]:font-medium [&_h3]:text-[17px] [&_h3]:mt-4 [&_h3]:mb-1 [&_p]:mb-3 [&_ul]:list-disc [&_ul]:pl-6 [&_ul]:mb-3 [&_ol]:list-decimal [&_ol]:pl-6 [&_ol]:mb-3 [&_a]:text-bluetext [&_a]:underline [&_strong]:font-normal">{!! $termsHtml !!}</div>
</x-modal>
@endsection
