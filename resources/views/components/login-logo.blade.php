@props(['tag' => null, 'maxH' => 44, 'maxW' => 220, 'brand' => null])
@php
    $brand = $brand ?? (\Database\Seeders\AmbonsCmsSeeder::ensureSeeded()->brand ?? []);
    $img = $brand['login_logo_url'] ?? '';
    $imgDark = $img ? ($brand['footer_logo_url'] ?? '') : '';
    $mob = max(14, min(60, (int) ($brand['login_logo_mobile_height'] ?? 28)));
    $alt = ($brand['wordmark'] ?? 'AMBONS') . ' ' . ($brand['submark'] ?? 'Systems');
    $imgStyle = "--ll-m:{$mob}px;--ll-d:{$maxH}px;max-width:min(100%,{$maxW}px)";
    $imgClass = 'h-[min(var(--ll-m),10vw)] md:h-[var(--ll-d)] w-auto object-contain object-left self-start';
@endphp
{{-- Login logo: only for pages WITHOUT the site navbar (admin login). Pages with the navbar must not use it. Dark theme: light footer logo, else inverted. --}}
<span {{ $attributes->merge(['class' => 'inline-flex flex-col leading-none max-w-full']) }}>
    @if ($img)
        <x-theme-logo :brand="$brand" surface="page" login :height="$mob" :max-w="$maxW" />
        @if ($tag)<span class="font-display font-medium text-[13px] text-mute mt-1.5">{{ $tag }}</span>@endif
    @else
        <span class="font-logo text-[clamp(22px,7vw,30px)] md:text-[30px] tracking-[0.02em] text-ink">{{ $brand['wordmark'] ?? 'AMBONS' }}</span>
        <span class="font-display font-medium text-[13px] text-ink mt-1">{{ $brand['submark'] ?? 'Systems' }}{{ $tag ? ' · ' . $tag : '' }}</span>
    @endif
</span>
