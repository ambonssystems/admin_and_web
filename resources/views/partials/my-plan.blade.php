{{-- The logged-in store's own plan and only its features. Needs $myPlan, $features, $card, $money. --}}
@php $tmap = $myPlan->featureMap(); @endphp
<div class="{{ $card }} grid gap-4 content-start">
    <div class="flex items-center justify-between gap-3 flex-wrap">
        <div><h2 class="font-display font-semibold text-[20px]">{{ $myPlan->name }}</h2>
            <p class="text-mute text-[15px]">{{ $myPlan->is_trial ? 'Free for ' . $myPlan->trialLabel() : $myPlan->priceText() }}@if (!empty($until)) · Valid till {{ \Illuminate\Support\Carbon::parse($until)->format('j M Y') }}@endif</p></div>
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
