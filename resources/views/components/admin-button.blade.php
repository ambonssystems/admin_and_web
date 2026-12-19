@props(['variant' => 'secondary', 'type' => 'button', 'icon' => null, 'href' => null])

@php
    $base = 'inline-flex items-center justify-center gap-2 min-h-[44px] px-4 rounded-full font-display font-medium text-sm transition-colors cursor-pointer whitespace-nowrap disabled:opacity-45';
    $styles = match ($variant) {
        'primary' => 'bg-blue text-white hover:bg-ink hover:text-paper',
        'danger' => 'border border-red-300 bg-paper text-red-600 hover:bg-red-50',
        default => 'border border-line bg-paper text-ink hover:border-blue hover:text-bluetext',
    };
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => "{$base} {$styles}"]) }}>
        @if ($icon)<x-icon :name="$icon" size="text-[18px]" />@endif
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => "{$base} {$styles}"]) }}>
        @if ($icon)<x-icon :name="$icon" size="text-[18px]" />@endif
        {{ $slot }}
    </button>
@endif

