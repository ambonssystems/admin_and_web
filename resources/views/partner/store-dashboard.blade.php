@extends('partner.layout')
@section('title', 'Store dashboard')
@section('content')
@php
    $st = $store?->site_status ?? 'none';
    $money = fn ($v) => '₹' . number_format((float) $v, $v == floor($v) ? 0 : 2);
    $btn = 'btn bg-blue text-blueink hover:bg-ink hover:text-paper';
    $field = 'h-[46px] rounded-2xl border border-line bg-lav/40 px-4 text-base text-ink focus:border-blue focus:bg-paper focus:outline-none w-full';
    $card = 'rounded-[24px] border border-line bg-paper p-6 sm:p-7';
    $picking = in_array($st, ['none', 'trial', 'paused', 'payment_pending', 'fsda_rejected'], true);
    $statusText = ['none' => 'Not started', 'trial' => 'Free trial', 'payment_pending' => 'Waiting for payment', 'fsda_review' => 'FSDA check', 'fsda_rejected' => 'Licence not verified', 'live' => 'Live', 'paused' => 'Paused'][$st] ?? $st;
@endphp
<div class="max-w-[980px] mx-auto grid gap-5">
    <div class="flex items-start justify-between gap-3 flex-wrap">
        <div>
            <h1 class="font-display font-semibold text-[28px] leading-tight">{{ $name }}
                @if ($isTest)<span class="ml-2 align-middle px-2.5 py-0.5 rounded-full bg-lav text-bluetext text-xs font-medium">Test store</span>@endif
                @if ($st === 'trial')<span class="ml-2 align-middle px-2.5 py-0.5 rounded-full bg-lav text-bluetext text-xs font-medium">Free trial</span>@endif
            </h1>
            <p class="text-mute text-[15px]">Owner: {{ $owner }}@if ($store) · ID {{ $store->code }}@endif</p>
        </div>
        <form method="POST" action="{{ route('partner.logout') }}">@csrf
            <button type="submit" class="btn !min-h-[42px] border-line bg-paper text-ink hover:border-blue hover:text-bluetext">Log out</button></form>
    </div>

    @if (session('notice'))<div class="rounded-2xl bg-success/10 text-success text-sm px-4 py-3">{{ session('notice') }}</div>@endif
    @if (session('error') || $errors->any())<div class="rounded-2xl bg-danger/10 text-danger text-sm px-4 py-3">{{ session('error') ?? $errors->first() }}</div>@endif

    @if ($isTest)
        @if ($testPlan)
        @php $tmap = $testPlan->featureMap(); @endphp
        <div class="{{ $card }} grid gap-4">
            <div class="flex items-center justify-between gap-3 flex-wrap">
                <div><h2 class="font-display font-semibold text-[20px]">{{ $testPlan->name }}</h2>
                    <p class="text-mute text-[15px]">{{ $testPlan->is_trial ? 'Free for ' . $testPlan->trial_weeks . ' ' . \Illuminate\Support\Str::plural('week', $testPlan->trial_weeks) : $money($testPlan->price) . ' / ' . ($testPlan->billing === 'monthly' ? 'month' : 'year') }}</p></div>
                <span class="inline-flex px-3 py-1 rounded-full bg-lav text-bluetext text-sm font-medium">Your plan</span>
            </div>
            <ul class="grid sm:grid-cols-2 gap-x-6 gap-y-2.5" aria-label="Features in your plan">
                @forelse ($features->filter(fn ($f) => $tmap[$f->key]['enabled'] ?? false) as $f)
                    <li class="flex items-start gap-2.5 text-[15px]"><i class="hgi-stroke hgi-tick-02 text-bluetext text-[18px] mt-0.5" aria-hidden="true"></i>
                        <span>{{ $f->name }}@if ($f->type === 'limit')<span class="text-mute"> · {{ ($tmap[$f->key]['limit'] ?? null) === null ? 'Unlimited' : number_format($tmap[$f->key]['limit']) . ' ' . $f->unit }}</span>@endif</span></li>
                @empty
                    <li class="text-mute">No features are switched on for this plan.</li>
                @endforelse
            </ul>
        </div>
        @else
        <div class="{{ $card }} grid gap-2">
            <h2 class="font-display font-semibold text-[20px]">Build your website</h2>
            <p class="text-mute">Coming soon. This is a test store account, so plans and payments are not shown.</p>
        </div>
        @endif
    @else
    @if ($store->status === 'pending')
        <div class="rounded-2xl bg-lav text-bluetext text-sm px-4 py-3">Your account is pending verification. You can still start your free trial.</div>
    @endif

    <div class="{{ $card }} grid gap-4">
        <div class="flex items-center justify-between gap-3 flex-wrap">
            <h2 class="font-display font-semibold text-[20px]">Your website</h2>
            <span class="inline-flex px-3 py-1 rounded-full bg-lav text-bluetext text-sm font-medium">{{ $statusText }}</span>
        </div>

        @if ($st === 'none')
            <p class="text-mute">Start a free trial of {{ $trialPlan?->trial_weeks ?? 3 }} {{ \Illuminate\Support\Str::plural('week', $trialPlan?->trial_weeks ?? 3) }}. Build your store website and preview it for free. You pay only when you go live.</p>
            @if ($trialPlan)
            <form method="POST" action="{{ route('store.trial') }}" class="grid sm:grid-cols-2 gap-4">@csrf
                <label class="grid gap-1.5 text-sm font-medium text-mute"><span>Drug licence number</span><input name="drug_licence_no" value="{{ old('drug_licence_no', $store->drug_licence_no) }}" maxlength="40" required class="{{ $field }}"><small class="font-normal">One free trial per licence number.</small></label>
                <label class="grid gap-1.5 text-sm font-medium text-mute"><span>Your web address</span>
                    <span class="flex items-center gap-2"><input name="subdomain" value="{{ old('subdomain') }}" maxlength="30" required placeholder="mystore" class="{{ $field }}"><span class="text-mute whitespace-nowrap">.{{ $domain }}</span></span></label>
                <div class="sm:col-span-2"><button type="submit" class="{{ $btn }}">Start free trial</button></div>
            </form>
            @else
            <p class="text-mute">The free trial is not available right now.</p>
            @endif

        @elseif ($st === 'trial')
            <p class="text-ink">Address: <span class="font-medium">{{ $store->subdomain }}.{{ $domain }}</span> <span class="text-mute">(preview only)</span></p>
            <p class="text-mute">Free trial: <span class="text-ink">{{ $weeks }}</span>. Choose a plan below to keep your website live after the trial.</p>

        @elseif ($st === 'payment_pending')
            @php $sp = $store->selectedPlan; @endphp
            <p class="text-ink">You selected <span class="font-medium">{{ $sp?->name }}</span>. Pay <span class="font-medium">{{ $money(($sp?->price ?? 0) + ($sp?->setup_fee ?? 0)) }}</span>@if (($sp?->setup_fee ?? 0) > 0) <span class="text-mute">(includes {{ $money($sp->setup_fee) }} setup fee)</span>@endif, then our team will confirm it.</p>
            <div class="rounded-2xl border border-line p-4 grid sm:grid-cols-[auto_1fr] gap-4 items-center">
                @if ($pay['qr'])<img src="{{ $pay['qr'] }}" alt="Payment QR code" class="w-40 h-40 object-contain rounded-xl border border-line bg-paper">
                @else<div class="w-40 h-40 rounded-xl border border-dashed border-line grid place-items-center text-sm text-mute text-center px-3">QR code will appear here</div>@endif
                <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1.5 text-sm">
                    @if ($pay['upi'])<dt class="text-mute">UPI ID</dt><dd class="font-medium break-all">{{ $pay['upi'] }}</dd>@endif
                    <dt class="text-mute">Payment reference</dt><dd class="font-medium">{{ $store->payment_ref }}</dd>
                    <dt class="text-mute">Amount</dt><dd class="font-medium">{{ $money(($sp?->price ?? 0) + ($sp?->setup_fee ?? 0)) }}</dd>
                </dl>
                @if ($pay['note'])<p class="sm:col-span-2 text-sm text-mute whitespace-pre-line">{{ $pay['note'] }}</p>@endif
            </div>
            <p class="text-sm text-mute">Write the payment reference in the payment note. We confirm payments manually, usually within one working day.</p>

        @elseif ($st === 'fsda_review')
            <p class="text-ink">Payment received. Our team is checking your drug licence with FSDA. We will email you when your website is live.</p>

        @elseif ($st === 'fsda_rejected')
            <div class="rounded-2xl border border-danger/30 bg-danger/10 p-4 text-sm text-danger">We could not verify your drug licence with FSDA.@if ($store->fsda_note)<span class="block whitespace-pre-line mt-1">{{ $store->fsda_note }}</span>@endif Please contact support.</div>

        @elseif ($st === 'live')
            <p class="text-ink">Your website is live at <span class="font-medium">{{ $store->subdomain }}.{{ $domain }}</span> on the <span class="font-medium">{{ $store->plan?->name }}</span> plan.</p>

        @elseif ($st === 'paused')
            <div class="rounded-2xl bg-lav text-bluetext text-sm px-4 py-3">Your free trial has ended and your website is paused. @if ($store->data_delete_at && !$store->data_deleted_at)Your data is kept until {{ $store->data_delete_at->format('j M Y') }}.@endif Choose a plan and pay to bring it back live.</div>
        @endif

        @if (in_array($st, ['trial', 'live'], true))
            <div class="border-t border-line pt-4">
                <h3 class="font-display font-medium text-[16px] mb-2">Build your website</h3>
                <p class="text-mute">Coming soon. The website builder will appear here.</p>
            </div>
        @endif
    </div>

    @if ($picking)
    <div class="{{ $card }} grid gap-4">
        <div><h2 class="font-display font-semibold text-[20px]">Go live</h2><p class="text-mute text-[15px]">Pick a plan. After payment our team confirms it and checks your drug licence with FSDA, then your site goes live.</p></div>
        @include('partials.plans-grid', ['plans' => $plans->where('is_trial', false), 'cta' => fn ($p) => '<form method="POST" action="' . route('store.plan') . '">' . csrf_field() . '<input type="hidden" name="plan_id" value="' . $p->id . '"><button class="btn w-full ' . ($store->selected_plan_id == $p->id ? 'bg-ink text-paper' : 'bg-blue text-blueink hover:bg-ink hover:text-paper') . '">' . ($store->selected_plan_id == $p->id ? 'Selected' : 'Choose ' . e($p->name)) . '</button></form>'])
    </div>
    @endif
    @endif
</div>
@endsection
