@extends('partner.layout')
@section('title', 'Partner Terms and Conditions')
@section('content')
<div class="mx-auto w-full max-w-[760px] rounded-[28px] border border-line bg-paper p-6 sm:p-10 shadow-sm">
    <h1 class="font-display font-semibold text-[30px] leading-tight">Partner Terms and Conditions</h1>
    <p class="text-mute text-sm mt-1 mb-6">Version {{ $version }}</p>
    <div class="text-[15px] text-ink [&_h2]:font-display [&_h2]:font-semibold [&_h2]:text-[20px] [&_h2]:mt-6 [&_h2]:mb-2 [&_h3]:font-display [&_h3]:font-medium [&_h3]:text-[17px] [&_h3]:mt-4 [&_h3]:mb-1 [&_p]:mb-3 [&_ul]:list-disc [&_ul]:pl-6 [&_ul]:mb-3 [&_ol]:list-decimal [&_ol]:pl-6 [&_ol]:mb-3 [&_a]:text-bluetext [&_a]:underline [&_strong]:font-normal">{!! $html !!}</div>
</div>
@endsection
