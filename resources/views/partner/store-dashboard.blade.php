@extends('partner.panel')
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
    $siteOpen = $store && $store->subdomain && !$store->isClosed() && in_array($st, \App\Services\Tenancy::OPEN, true);
    $siteUrl = $siteOpen ? \App\Services\Tenancy::url($store) : null;
    $shown = fn (?string $u) => preg_replace('#^https?://#', '', (string) $u);
    $guideStep = ['none' => 3, 'trial' => 4, 'payment_pending' => 4, 'fsda_review' => 5, 'fsda_rejected' => 5, 'live' => 6, 'paused' => 4][$st] ?? 3;
@endphp
<div class="w-full grid gap-5">
    <div class="flex items-start justify-between gap-3 flex-wrap">
        <div>
            <h1 class="font-display font-semibold text-[28px] leading-tight">{{ $name }}
                @if ($isTest)<span class="ml-2 align-middle px-2.5 py-0.5 rounded-full bg-lav text-bluetext text-xs font-medium">Test store</span>@endif
                @if ($st === 'trial')<span class="ml-2 align-middle px-2.5 py-0.5 rounded-full bg-lav text-bluetext text-xs font-medium">Free trial</span>@endif
            </h1>
            <p class="text-mute text-[15px]">Owner: {{ $owner }}@if ($store) · ID {{ $store->code }}@endif</p>
        </div>
        @if ($store)@include('partials.help-chat')@endif
    </div>

    @if ($store && !$isTest)@include('partials.store-stats')@endif
    @if (!empty($pos))@include('partials.store-pos-stats')@endif

    @if (session('notice'))<div class="rounded-2xl bg-success/10 text-success text-sm px-4 py-3">{{ session('notice') }}</div>@endif
    @if ($store && !$store->password && !$isTest)<a href="{{ route('store.account') }}" class="rounded-2xl border border-blue bg-lav/60 text-ink text-sm px-4 py-3 flex items-center gap-2"><x-icon name="square-lock-02" />Set a password, so you can log in without an email code.</a>@endif
    @if (session('error') || $errors->any())<div class="rounded-2xl bg-danger/10 text-danger text-sm px-4 py-3">{{ session('error') ?? $errors->first() }}</div>@endif

    @if ($store && $store->subdomain)
    <form method="POST" action="{{ route('store.admin-address') }}" class="{{ $card }} grid gap-3">@csrf
        <h2 class="font-display font-semibold text-[20px]">Your admin address</h2>
        <p class="text-mute text-[15px] break-all">Open <a class="text-bluetext hover:underline" href="{{ $store->adminUrl() }}">{{ $shown($store->adminUrl()) }}</a> to log in. Change the last word if you like.</p>
        <div class="flex gap-2 flex-wrap">
            <input name="admin_slug" value="{{ old('admin_slug', $store->admin_slug ?: 'admin') }}" maxlength="30" aria-label="Admin address word" class="{{ $field }} !w-auto flex-1 min-w-[180px]">
            <button type="submit" class="{{ $btn }}">Save</button>
        </div>
    </form>
    @endif

    @if ($store && $store->subdomain)
    <div class="grid lg:grid-cols-2 gap-5 items-stretch">
        <form method="POST" action="{{ route('store.site-extras') }}" class="{{ $card }} grid gap-3 content-start">@csrf
            <h2 class="font-display font-semibold text-[20px]">Stock and inspection chip</h2>
            <p class="text-mute text-[15px]">A moving line beside "Get directions" on your website: last stock update, then last inspection. Shown with the Ambons design.</p>
            <label class="flex items-center gap-2.5 text-sm text-ink cursor-pointer"><input type="checkbox" name="site_chip" value="1" class="w-4 h-4 accent-blue" @checked(old('site_chip', $store->site_chip))>Show it on my website</label>
            <label class="grid gap-1.5 text-sm font-medium text-mute"><span>Last inspection date</span><input type="date" name="inspected_on" max="{{ now()->toDateString() }}" value="{{ old('inspected_on', substr((string) $store->inspected_on, 0, 10)) }}" class="{{ $field }}"></label>
            <label class="grid gap-1.5 text-sm font-medium text-mute"><span>Inspected by</span><input name="inspected_by" maxlength="120" value="{{ old('inspected_by', $store->inspected_by) }}" class="{{ $field }}"></label>
            <button type="submit" class="{{ $btn }} justify-self-start">Save</button>
        </form>
        <div class="{{ $card }} grid gap-2 content-start">
            <h2 class="font-display font-semibold text-[20px]">Who checked your certificates</h2>
            <p class="text-mute text-[15px]">Emails verified on your website to see a certificate or download your QR.</p>
            <div class="max-h-[320px] overflow-y-auto">
                @forelse ($views as $view)
                    <p class="text-sm text-ink border-t border-line py-2 break-all">{{ $view->email }}<span class="block text-xs text-mute">{{ match (true) { $view->what === 'drug' => 'Drug licence', $view->what === 'qr' => 'QR download', $view->what === 'certificate' => 'Certificate', default => 'Pharmacist certificate' } }} · {{ \Illuminate\Support\Carbon::parse($view->created_at)->timezone('Asia/Kolkata')->format('j M Y, g:i A') }}</span></p>
                @empty
                    <p class="text-sm text-mute">Nobody yet.</p>
                @endforelse
            </div>
        </div>
    </div>
    @endif

    @if ($isTest)
        @if ($testPlan)
        @include('partials.my-plan', ['myPlan' => $testPlan])
        @else
        <div class="{{ $card }} grid gap-2">
            <h2 class="font-display font-semibold text-[20px]">Build your website</h2>
            <p class="text-mute">Coming soon. This is a test store account, so plans and payments are not shown.</p>
        </div>
        @endif
    @else
    <div class="grid lg:grid-cols-2 gap-5 items-stretch">
        @include('partials.store-site-card')
        @if ($store->plan)
            @include('partials.my-plan', ['myPlan' => $store->plan, 'until' => $st === 'live' ? $store->plan_ends_at : $store->trial_ends_at])
        @else
            <div class="{{ $card }} grid gap-2 content-start"><h2 class="font-display font-semibold text-[20px]">Plan</h2><p class="text-mute">No plan yet.</p></div>
        @endif
    </div>
    @if ($store->status === 'pending')
        <div class="rounded-2xl bg-lav text-bluetext text-sm px-4 py-3">Your account is pending verification. You can still start your free trial.</div>
    @endif

    @if ($st !== 'live')
    <div class="{{ $card }} grid gap-4">
        <div class="flex items-center justify-between gap-3 flex-wrap">
            <h2 class="font-display font-semibold text-[20px]">Your website</h2>
            <span class="inline-flex px-3 py-1 rounded-full bg-lav text-bluetext text-sm font-medium">{{ $statusText }}</span>
        </div>

        @if ($st === 'none')
            <p class="text-mute">Start a free trial of {{ $trialPlan?->trialLabel() }}. Build your store website and preview it for free. You pay only when you go live.</p>
            @if ($trialPlan)
            <form method="POST" action="{{ route('store.trial') }}" class="grid sm:grid-cols-2 gap-4">@csrf
                <label class="grid gap-1.5 text-sm font-medium text-mute"><span>Drug licence number</span><input name="drug_licence_no" value="{{ old('drug_licence_no', $store->drug_licence_no) }}" maxlength="40" required class="{{ $field }}"><small class="font-normal">One free trial per licence number.</small></label>
                <label class="grid gap-1.5 text-sm font-medium text-mute"><span>Your web address</span>
                    <span class="flex items-center gap-2"><input name="subdomain" value="{{ old('subdomain', $store->subdomain) }}" maxlength="30" required placeholder="mystore" class="{{ $field }}">@if (config('app.store_urls') === 'subdomain')<span class="text-mute whitespace-nowrap">.{{ $domain }}</span>@endif</span>@if (config('app.store_urls') !== 'subdomain')<small class="font-normal break-all">Your site: {{ preg_replace('#^https?://#', '', rtrim(config('app.url'), '/')) }}/s/your-web-address</small>@endif</label>
                <div class="sm:col-span-2"><button type="submit" class="{{ $btn }}">Start free trial</button></div>
            </form>
            @else
            <p class="text-mute">The free trial is not available right now.</p>
            @endif

        @elseif ($st === 'trial')
            @include('partials.trial-card')

        @elseif ($st === 'payment_pending')
            @php $sp = $store->selectedPlan; @endphp
            <p class="text-ink">You selected <span class="font-medium">{{ $sp?->name }}</span>. Pay <span class="font-medium">{{ $money(($sp?->price ?? 0) + ($sp?->setup_fee ?? 0)) }}</span>@if (($sp?->setup_fee ?? 0) > 0) <span class="text-mute">(includes {{ $money($sp->setup_fee) }} setup fee)</span>@endif, then our team will confirm it.</p>
            @if ($errors->any())<div role="alert" class="rounded-2xl bg-danger/10 text-danger text-sm px-4 py-3">{{ $errors->first() }}</div>@endif
            @if ($sp)@include('partials.upi-pay', ['kind' => 'plan', 'itemId' => $sp->id, 'amount' => (float) $sp->price + (float) $sp->setup_fee, 'ref' => $store->payment_ref])@endif

        @elseif ($st === 'fsda_review')
            <p class="text-ink">Payment received. Our team is checking your drug licence with FSDA. We will email you when your website is live.</p>

        @elseif ($st === 'fsda_rejected')
            <div class="rounded-2xl border border-danger/30 bg-danger/10 p-4 text-sm text-danger">We could not verify your drug licence with FSDA.@if ($store->fsda_note)<span class="block whitespace-pre-line mt-1">{{ $store->fsda_note }}</span>@endif Please contact support.</div>

        @elseif ($st === 'paused')
            <div class="rounded-2xl bg-lav text-bluetext text-sm px-4 py-3">Your free trial or plan has ended and your website is closed to the public. Your data is safe. Choose a plan and pay to open it again.</div>
        @endif

        @includeWhen($st !== 'live', 'partials.website-guide', ['current' => $guideStep, 'addr' => $siteUrl ? $shown($siteUrl) : null])
    </div>
    @endif

    @if ($picking)
    <div class="{{ $card }} grid gap-4">
        <div><h2 class="font-display font-semibold text-[20px]">Go live</h2><p class="text-mute text-[15px]">Pick a plan. After payment our team confirms it and checks your drug licence with FSDA, then your site goes live.</p></div>
        @include('partials.plans-grid', ['plans' => $plans->where('is_trial', false), 'cta' => fn ($p) => $p->price <= 0 ? '<button type="button" disabled class="btn w-full bg-lav text-mute cursor-default">Price coming soon</button>' : '<form method="POST" action="' . route('store.plan') . '">' . csrf_field() . '<input type="hidden" name="plan_id" value="' . $p->id . '"><button class="btn w-full ' . ($store->selected_plan_id == $p->id ? 'bg-ink text-paper' : 'bg-blue text-blueink hover:bg-ink hover:text-paper') . '">' . ($store->selected_plan_id == $p->id ? 'Selected' : 'Choose ' . e($p->name)) . '</button></form>'])
    </div>
    @endif
    @endif
</div>
@endsection
