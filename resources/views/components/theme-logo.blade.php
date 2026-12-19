@props(['brand' => [], 'surface' => 'page', 'height' => 36, 'maxW' => 220, 'login' => false, 'mobile' => null])
@php
    // Picks the logo by the background it sits on. Colored logo on light surfaces, white logo on dark ones;
    // the footer surface is dark in the light theme and light in the dark theme. CSS switches it at once with the theme.
    $colored = $login ? ($brand['login_logo_url'] ?? '') : ($brand['logo_url'] ?? '');
    $white = $brand['footer_logo_url'] ?? '';
    $alt = ($brand['wordmark'] ?? 'AMBONS') . ' ' . ($brand['submark'] ?? 'Systems');
    $f = $surface === 'footer';
    $style = "--lg-d:{$height}px;max-width:min(100%,{$maxW}px)" . ($mobile ? ";--lg-m:{$mobile}px" : '');
    $size = $mobile ? 'h-[min(var(--lg-m),10vw)] md:h-[var(--lg-d)]' : 'h-[var(--lg-d)]';
    $base = "$size w-auto object-contain object-left self-start";
@endphp
@if ($colored && $white)
    <img src="{{ $colored }}" alt="{{ $alt }}" style="{{ $style }}" class="{{ $f ? 'lg-fc' : 'lg-pc' }} {{ $base }}">
    <img src="{{ $white }}" alt="{{ $alt }}" style="{{ $style }}" class="{{ $f ? 'lg-fw' : 'lg-pw' }} {{ $base }}">
@elseif ($colored)
    <img src="{{ $colored }}" alt="{{ $alt }}" style="{{ $style }}" class="{{ $f ? 'lg-one-f' : 'lg-one-p' }} {{ $base }}">
@elseif ($white)
    <img src="{{ $white }}" alt="{{ $alt }}" style="{{ $style }}" class="{{ $base }}">
@endif
