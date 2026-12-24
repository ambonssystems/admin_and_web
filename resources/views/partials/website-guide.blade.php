{{-- Step-by-step guide: how the store's website gets built and where to click. Needs $current (1-6), $addr (web address or null). --}}
@php
    $steps = [
        ['hgi-store-01', 'Set up your store', 'Your licence, address and pharmacist details are saved. You can change them any time from Store setup.'],
        ['hgi-view', 'See your website', $addr ? 'It already opens at ' . $addr . ' with your name and details. Add your medicines under My stock and they show there.' : 'Your website address will appear here.'],
        ['hgi-license', 'Start your free trial', 'Enter your drug licence number and your web address in the box above, then press Start free trial.'],
        ['hgi-credit-card', 'Choose a plan and pay', 'Pick a plan under Go live, pay with the UPI details shown and write the reference in the payment note.'],
        ['hgi-shield-01', 'We check your licence', 'Our team verifies your drug licence with FSDA. This usually takes one working day.'],
        ['hgi-globe-02', 'Your website goes live', 'You get an email and your website opens for everyone. Update your stock every week.'],
    ];
@endphp
<div class="border-t border-line pt-5">
    <h3 class="font-display font-medium text-[16px]">How your website gets built</h3>
    <p class="text-mute text-sm mt-0.5 mb-4">Six steps. The highlighted one is where you are now.</p>
    <ol class="grid sm:grid-cols-2 lg:grid-cols-3 gap-3">
        @foreach ($steps as $i => [$icon, $title, $text])
            @php $n = $i + 1; $state = $n < $current ? 'done' : ($n === $current ? 'now' : 'next'); @endphp
            <li class="relative rounded-2xl p-4 grid gap-1.5 content-start shadow-[0_6px_18px_rgba(20,30,60,0.07)] {{ $state === 'now' ? 'bg-lav text-ink ring-2 ring-blue' : 'bg-paper' }} {{ $state === 'next' ? 'opacity-70' : '' }}" @if ($state === 'now') aria-current="step" @endif>
                <div class="flex items-center gap-3">
                    <span class="w-8 h-8 rounded-full grid place-items-center text-sm font-medium {{ $state === 'done' ? 'bg-success/15 text-success' : ($state === 'now' ? 'bg-blue text-blueink' : 'bg-lav text-bluetext') }}">
                        @if ($state === 'done')<i class="hgi-stroke hgi-tick-02 text-[16px]" aria-hidden="true"></i><span class="sr-only">Done</span>@else{{ $n }}@endif
                    </span>
                    <i class="hgi-stroke {{ $icon }} text-[20px] text-bluetext" aria-hidden="true"></i>
                    @if ($state === 'now')<span class="ml-auto text-xs font-medium text-bluetext">You are here</span>@endif
                </div>
                <h4 class="font-display font-medium text-[15px] text-ink">{{ $title }}</h4>
                <p class="text-sm text-mute">{{ $text }}</p>
            </li>
        @endforeach
    </ol>
</div>
