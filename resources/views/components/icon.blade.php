@props(['name', 'size' => 'text-[20px]'])

<i {{ $attributes->merge(['class' => "hgi-stroke hgi-{$name} {$size} leading-none inline-flex items-center justify-center shrink-0", 'aria-hidden' => 'true']) }}></i>

