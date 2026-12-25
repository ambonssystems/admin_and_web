@extends('partner.panel')
@section('title', 'Support')
@section('content')
@php $card = 'rounded-[24px] border border-line bg-paper p-6 grid gap-3 content-start'; @endphp
<div class="grid gap-5">
    <div><h1 class="font-display font-semibold text-[28px] leading-tight">Support</h1><p class="text-mute text-[15px]">Let our team into your panel when something needs fixing. Only with your permission.</p></div>
    @if (session('notice'))<div role="status" class="rounded-2xl bg-success/10 text-success text-sm px-4 py-3">{{ session('notice') }}</div>@endif
    @if ($errors->any())<div role="alert" class="rounded-2xl bg-danger/10 text-danger text-sm px-4 py-3">{{ $errors->first() }}</div>@endif
    <div class="grid lg:grid-cols-2 gap-5 items-stretch">
        <div class="{{ $card }}">
            <h2 class="font-display font-medium text-[17px]">Support access</h2>
            @if ($until)
                <p class="text-sm text-ink">On until {{ \Illuminate\Support\Carbon::parse($until)->timezone('Asia/Kolkata')->format('j M, g:i A') }}.</p>
                <p class="text-sm text-mute">{{ \App\Services\Support::CONSENT }}</p>
                @unless (session('support_store'))<form method="post" action="{{ route('store.support.stop') }}">@csrf<button class="btn border border-danger/40 bg-paper text-danger">Turn off now</button></form>@endunless
            @else
                <p class="text-sm text-ink">Off. Our team cannot open your panel.</p>
                <form method="post" action="{{ route('store.support.allow') }}" class="grid gap-3">@csrf
                    <label class="flex items-start gap-2.5 text-sm text-ink"><input type="checkbox" name="agree" value="1" required class="w-4 h-4 mt-1 accent-blue"><span>{{ \App\Services\Support::CONSENT }}</span></label>
                    <button class="btn bg-blue text-blueink justify-self-start">Allow for {{ \App\Services\Support::HOURS }} hours</button>
                </form>
            @endif
        </div>
        <div class="{{ $card }}">
            <h2 class="font-display font-medium text-[17px]">What happened</h2>
            @forelse ($logs as $l)
                <p class="text-sm text-ink border-t border-line pt-2">{{ $l->action }}<span class="block text-xs text-mute">{{ $l->who }} · {{ \Illuminate\Support\Carbon::parse($l->created_at)->timezone('Asia/Kolkata')->format('j M, g:i A') }}</span></p>
            @empty
                <p class="text-sm text-mute">Nothing yet.</p>
            @endforelse
        </div>
    </div>
    @if ($store->terminal_on)
    <div class="{{ $card }}">
        <h2 class="font-display font-medium text-[17px]">Terminal</h2>
        <p class="text-sm text-mute">One click fixes. Ambons has switched these on for your store.</p>
        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
            @foreach (\App\Services\Support::COMMANDS as $key => [$label, $what])
                <form method="post" action="{{ route('store.support.run') }}" class="rounded-2xl border border-line p-3 grid gap-2 content-between">@csrf<input type="hidden" name="command" value="{{ $key }}"><p class="text-xs text-mute">{{ $what }}</p><button class="btn btn-sm border border-line bg-paper text-ink">{{ $label }}</button></form>
            @endforeach
        </div>
        @if (session('output'))<pre class="text-xs whitespace-pre-wrap break-words rounded-xl bg-night text-footerink p-3">{{ session('output') }}</pre>@endif
    </div>
    @endif
</div>
@endsection
