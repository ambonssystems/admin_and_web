@extends('partner.panel')
@section('title', 'Terminal')
@section('content')
@php $card = 'rounded-[24px] border border-line bg-paper p-6 grid gap-3 content-start'; @endphp
<div class="grid gap-5">
    <div><h1 class="font-display font-semibold text-[28px] leading-tight">Terminal</h1><p class="text-mute text-[15px]">One click fixes for your store, and what was done on it.</p></div>
    @if (session('notice'))<div role="status" class="rounded-2xl bg-success/10 text-success text-sm px-4 py-3">{{ session('notice') }}</div>@endif
    @if ($errors->any())<div role="alert" class="rounded-2xl bg-danger/10 text-danger text-sm px-4 py-3">{{ $errors->first() }}</div>@endif
    @if ($store->terminal_on)
    <div class="{{ $card }}">
        <h2 class="font-display font-medium text-[17px]">Terminal</h2>
        <p class="text-sm text-mute">One click fixes. Ambons has switched these on for your store.</p>
        <div class="grid lg:grid-cols-2 gap-4 items-start">
            <div class="grid rounded-2xl border border-line overflow-hidden">
                @foreach (\App\Services\Support::COMMANDS as $key => [$label, $what])
                    <form method="post" action="{{ route('store.support.run') }}" class="flex items-center justify-between gap-3 px-4 py-2.5 border-t border-line first:border-t-0">@csrf<input type="hidden" name="command" value="{{ $key }}">
                        <span class="text-sm text-ink">{{ $label }}<span class="block text-xs text-mute">{{ $what }}</span></span>
                        <button class="shrink-0 min-h-[34px] px-4 rounded-full border border-line text-xs text-ink hover:border-blue cursor-pointer">Run</button>
                    </form>
                @endforeach
            </div>
            <pre aria-live="polite" class="text-xs font-mono whitespace-pre-wrap break-words rounded-2xl bg-night text-footerink p-4 min-h-[200px]">{{ session('output') ?: '> Press Run to see the result here.' }}</pre>
        </div>
    </div>
    @endif
    <div class="{{ $card }}">
        <h2 class="font-display font-medium text-[17px]">What happened</h2>
        @forelse ($logs as $l)
            <p class="text-sm text-ink border-t border-line pt-2">{{ $l->action }}<span class="block text-xs text-mute">{{ $l->who }} · {{ \Illuminate\Support\Carbon::parse($l->created_at)->timezone('Asia/Kolkata')->format('j M, g:i A') }}</span></p>
        @empty
            <p class="text-sm text-mute">Nothing yet.</p>
        @endforelse
    </div>
</div>
@endsection
