{{-- Plans from the database, shown only after login (store dashboard, partner account). Needs $plans, $features, $maps. Optional $cta = fn(plan) => html --}}
@php
    $money = fn ($v) => '₹' . number_format((float) $v, $v == floor($v) ? 0 : 2);
    $contactUrl = 'mailto:' . config('mail.from.address');
@endphp
<div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
@foreach ($plans as $plan)
    @php $m = $maps[$plan->id] ?? []; @endphp
    <div class="relative rounded-[24px] border {{ $plan->badge && !$plan->is_trial ? 'border-blue' : 'border-line' }} bg-paper p-6 flex flex-col gap-4">
        @if ($plan->badge)<span class="absolute -top-3 left-6 px-3 py-0.5 rounded-full bg-blue text-blueink text-xs font-medium">{{ $plan->badge }}</span>@endif
        <div>
            <h3 class="font-display font-semibold text-[20px] text-ink">{{ $plan->name }}</h3>
            @if ($plan->is_trial)
                <p class="mt-2 font-display font-semibold text-[30px] text-ink leading-none">Free</p>
                <p class="text-sm text-mute mt-1">{{ $plan->trialLabel() }}, on an Ambons web address</p>
            @elseif ($plan->contact_only || $plan->price <= 0)
                <p class="mt-2 font-display font-semibold text-[22px] text-ink leading-none">{{ $plan->priceText() }}</p>
            @else
                <p class="mt-2 font-display font-semibold text-[30px] text-ink leading-none">{{ $money($plan->price) }}<span class="text-sm font-normal text-mute"> / {{ $plan->billing === 'monthly' ? 'month' : 'year' }}</span></p>
                <p class="text-sm text-mute mt-1">{{ $plan->setup_fee > 0 ? $money($plan->setup_fee) . ' one-time setup fee' : 'No setup fee' }}</p>
            @endif
        </div>
        <ul class="grid gap-2 text-[15px]">
            @foreach ($features->filter(fn ($f) => $m[$f->key]['enabled'] ?? false) as $f)
                @php $lim = $m[$f->key]['limit'] ?? null; @endphp
                <li class="flex items-start gap-2 text-ink">
                    <i class="hgi-stroke hgi-tick-02 text-blue mt-1 text-[16px]"></i>
                    <span>{{ $f->name }}@if ($f->type === 'limit'): {{ $lim === null ? 'unlimited' : number_format($lim) }}@endif</span>
                </li>
            @endforeach
        </ul>
        @if ($plan->contact_only)
            <div class="mt-auto pt-2"><a class="btn w-full bg-blue text-blueink hover:bg-ink hover:text-paper" href="{{ $contactUrl }}">Contact our team</a></div>
        @elseif (isset($cta))
            <div class="mt-auto pt-2">{!! $cta($plan) !!}</div>
        @endif
    </div>
@endforeach
</div>
