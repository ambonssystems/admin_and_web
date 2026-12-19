{{-- Plans from the database. Needs $plans, $features, $maps. Optional $cta = [label, fn(plan)=>html form/link] --}}
@php
    $money = fn ($v) => '₹' . number_format((float) $v, $v == floor($v) ? 0 : 2);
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
                <p class="text-sm text-mute mt-1">{{ $plan->trial_weeks }} {{ \Illuminate\Support\Str::plural('week', $plan->trial_weeks) }}, on an Ambons web address</p>
            @else
                <p class="mt-2 font-display font-semibold text-[30px] text-ink leading-none">{{ $money($plan->price) }}<span class="text-sm font-normal text-mute"> / {{ $plan->billing === 'monthly' ? 'month' : 'year' }}</span></p>
                <p class="text-sm text-mute mt-1">{{ $plan->setup_fee > 0 ? $money($plan->setup_fee) . ' one-time setup fee' : 'No setup fee' }}</p>
            @endif
        </div>
        <ul class="grid gap-2 text-[15px]">
            @foreach ($features as $f)
                @php $on = $m[$f->key]['enabled'] ?? false; $lim = $m[$f->key]['limit'] ?? null; @endphp
                <li class="flex items-start gap-2 {{ $on ? 'text-ink' : 'text-mute line-through decoration-line' }}">
                    <i class="hgi-stroke {{ $on ? 'hgi-tick-02 text-blue' : 'hgi-cancel-01' }} mt-1 text-[16px]"></i>
                    <span>{{ $f->name }}@if ($on && $f->type === 'limit'): {{ $lim === null ? 'unlimited' : number_format($lim) }}@endif</span>
                </li>
            @endforeach
        </ul>
        @isset($cta)<div class="mt-auto pt-2">{!! $cta($plan) !!}</div>@endisset
    </div>
@endforeach
</div>
