@props(['title' => null, 'subtitle' => null])

<div {{ $attributes->merge(['class' => 'rounded-[24px] border border-line bg-paper p-5 sm:p-6 shadow-xs']) }}>
    @if ($title || isset($header))
        <header class="flex items-center justify-between gap-3 flex-wrap mb-4">
            @if ($title)
                <div>
                    <h2 class="font-display font-bold text-[19px] text-ink leading-tight">{{ $title }}</h2>
                    @if ($subtitle)
                        <p class="text-[13px] text-mute mt-0.5">{{ $subtitle }}</p>
                    @endif
                </div>
            @endif
            {{ $header ?? '' }}
        </header>
    @endif
    {{ $slot }}
</div>

