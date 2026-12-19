@php
    $seo = $site->seo ?? [];
    $brand = $site->brand ?? [];
    $vis = array_merge([
        'hero' => true,
        'marquee' => true,
        'brands' => true,
        'services' => true,
        'how' => true,
        'reviews' => true,
        'contact' => true,
        'chat' => true,
    ], $brand['sections'] ?? []);
    $theme = $site->theme ?? [];
    $hero = $site->hero ?? [];
    $marquee = $site->marquee_fields ?? [];
    $services = $site->services_section ?? [];
    $how = $site->how_section ?? [];
    $contact = $site->contact_section ?? [];
    $footer = $site->footer_section ?? [];
    $chat = $site->chat_section ?? [];

    $marqueeSvgs = [
        'ecommerce' => '<rect class="s s-thin f-lav" x="2" y="2" width="40" height="40" rx="12"/><path class="s" d="M10 13h4l3 13h13l3-9H16"/><circle class="f-blue" cx="19" cy="31" r="2.4"/><circle class="f-blue" cx="28" cy="31" r="2.4"/>',
        'medical' => '<rect class="s s-thin f-lav" x="2" y="2" width="40" height="40" rx="12"/><rect class="s s-thin f-paper" x="16" y="9" width="12" height="6" rx="2"/><rect class="s f-paper" x="14" y="15" width="16" height="20" rx="3"/><path class="s st-blue" d="M22 21v8M18 25h8"/>',
        'restaurants' => '<rect class="s s-thin f-lav" x="2" y="2" width="40" height="40" rx="12"/><path class="s" d="M12 28a10 10 0 0 1 20 0M10 31h24"/><circle class="f-blue" cx="22" cy="15.5" r="2.4"/>',
        'realestate' => '<rect class="s s-thin f-lav" x="2" y="2" width="40" height="40" rx="12"/><path class="s" d="M11 21l11-9 11 9M14 19v13h16V19"/><rect class="f-blue" x="19.5" y="25" width="5" height="7" rx="1"/>',
        'classifieds' => '<rect class="s s-thin f-lav" x="2" y="2" width="40" height="40" rx="12"/><path class="s f-paper" d="M12 12h11l10 10-11 11-10-10z"/><circle class="f-blue" cx="17.5" cy="17.5" r="2.4"/>',
        'schools' => '<rect class="s s-thin f-lav" x="2" y="2" width="40" height="40" rx="12"/><path class="s" d="M14 21v6c0 2 4 4 8 4s8-2 8-4v-6"/><path class="s f-paper" d="M8 18l14-6 14 6-14 6z"/><path class="s s-thin st-blue" d="M33 19v7"/><circle class="f-blue" cx="33" cy="28" r="2"/>',
        'billing' => '<rect class="s s-thin f-lav" x="2" y="2" width="40" height="40" rx="12"/><path class="s f-paper" d="M14 9h16v26l-3-2-2.6 2-2.4-2-2.4 2-2.6-2-3 2z"/><path class="s s-thin" d="M18 16h8M18 20h8"/><path class="s st-blue" d="M18 26h8"/>',
        'mobile' => '<rect class="s s-thin f-lav" x="2" y="2" width="40" height="40" rx="12"/><rect class="s f-paper" x="15" y="8" width="14" height="28" rx="3.5"/><path class="s s-thin" d="M20 11.5h4M18 30h8"/><rect class="f-blue" x="18" y="16" width="8" height="9" rx="2"/>',
    ];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ $seo['title'] ?? 'Ambons Systems | Digital products that grow your business' }}</title>
<meta name="description" content="{{ $seo['description'] ?? '' }}">
<meta name="keywords" content="{{ $seo['keywords'] ?? '' }}">
<meta property="og:title" content="{{ $seo['title'] ?? 'Ambons Systems' }}">
<meta property="og:description" content="{{ $seo['description'] ?? '' }}">
<meta property="og:type" content="website">
<meta property="og:url" content="{{ $seo['canonical_url'] ?? url('/') }}">
<link rel="canonical" href="{{ $seo['canonical_url'] ?? url('/') }}">
@if (!empty($brand['favicon_url']))
<link rel="icon" href="{{ $brand['favicon_url'] }}">
@endif
@include('partials.fonts')
@vite(['resources/css/app.css', 'resources/js/app.js'])
@include('partials.theme-vars')
@include('partials.doodle-flag')
@include('partials.marketing-head')
</head>
<body class="page-col bg-paper text-ink font-body text-[16px] leading-[1.6] antialiased">

<!-- Header -->
@include('partials.site-header')

<main id="top">

<!-- Hero -->
@if (!empty($vis['hero']))
<section id="hero" class="relative border-b border-line overflow-hidden">
  <div class="sheet sheet-fade absolute inset-0" aria-hidden="true"></div>
  <div class="relative max-w-site mx-auto px-5 md:px-8 pt-[56px] pb-14 md:pt-[84px] md:pb-20 lg:pb-24 grid lg:grid-cols-[minmax(0,6fr)_minmax(0,6fr)] gap-10 lg:gap-10 items-start">
    <div>
      <h1 class="hero-h font-display font-semibold" data-lines="{{ json_encode($hero['headline_alt'] ?? ['Web apps that grow your business.', 'Digital tools that grow your shop.']) }}">{{ $hero['headline'] ?? 'Digital products that grow your business.' }}</h1>
      <p class="mt-6 text-[18px] leading-[1.6] text-mute max-w-[33rem]">{{ $hero['subtitle'] ?? '' }}</p>
      <div class="mt-8 flex flex-wrap gap-3">
        <a href="{{ $hero['primary_cta_url'] ?? '#contact' }}" data-track="demo_btn" class="btn bg-blue text-blueink hover:bg-ink hover:text-paper">{{ $hero['primary_cta_label'] ?? 'Start a project' }}</a>
        <a href="{{ $hero['secondary_cta_url'] ?? '#services' }}" class="btn border-ink bg-paper hover:bg-ink hover:text-paper">
          {{ $hero['secondary_cta_label'] ?? 'See what we build' }}
          
        </a>
      </div>
      <ul class="mt-10 pt-6 border-t border-line grid grid-cols-1 {{ count($hero['highlights'] ?? []) > 3 ? 'sm:grid-cols-2' : 'sm:grid-cols-3' }} gap-4 text-[14px] leading-snug">
        @foreach ($hero['highlights'] ?? [] as $hl)
          <li class="flex items-center gap-3">
            <span class="ico" aria-hidden="true">
              @if (($hl['icon'] ?? '') === 'pin')
                <svg width="18" height="18" viewBox="0 0 18 18"><path class="s" d="M9 16s5-4.6 5-8.5A5 5 0 0 0 4 7.5C4 11.4 9 16 9 16z"/><circle class="s" cx="9" cy="7.5" r="1.8"/></svg>
              @elseif (($hl['icon'] ?? '') === 'chat')
                <svg width="18" height="18" viewBox="0 0 18 18"><path class="s" d="M2.5 4.5A2 2 0 0 1 4.5 2.5h9a2 2 0 0 1 2 2v5.5a2 2 0 0 1-2 2H8l-3.5 3v-3a2 2 0 0 1-2-2z"/></svg>
              @elseif (($hl['icon'] ?? '') === 'clock')
                <svg width="18" height="18" viewBox="0 0 18 18"><circle class="s" cx="9" cy="9" r="6.5"/><path class="s" d="M9 5.5V9l2.5 1.5"/></svg>
              @elseif (($hl['icon'] ?? '') === 'support')
                <svg width="18" height="18" viewBox="0 0 18 18"><path class="s" d="M3 10V9a6 6 0 0 1 12 0v1M3 10h2.5v4H4a1 1 0 0 1-1-1zM15 10h-2.5v4H14a1 1 0 0 0 1-1z"/></svg>
              @elseif (($hl['icon'] ?? '') === 'user')
                <svg width="18" height="18" viewBox="0 0 18 18"><circle class="s" cx="9" cy="6" r="3"/><path class="s" d="M3.5 15.5c.6-3 2.8-4.5 5.5-4.5s4.9 1.5 5.5 4.5"/></svg>
              @elseif (($hl['icon'] ?? '') === 'tag')
                <svg width="18" height="18" viewBox="0 0 18 18"><path class="s" d="M2.5 9.4V3.5h5.9l7 7a1.4 1.4 0 0 1 0 2l-3.9 3.9a1.4 1.4 0 0 1-2 0z"/><circle class="s" cx="6" cy="6.5" r="1"/></svg>
              @else
                <svg width="18" height="18" viewBox="0 0 18 18"><path class="s" d="m4 9.5 3 3 7-7"/></svg>
              @endif
            </span>
            {{ $hl['text'] ?? '' }}
          </li>
        @endforeach
      </ul>
    </div>

    <figure class="m-0 tiltbox lg:mt-2">
      <canvas id="heroDoodle" role="img" aria-label="Stick figures pushing around the pieces of a small website" class="hidden w-full h-auto" style="aspect-ratio:640/320"></canvas>
      <svg id="rig" viewBox="0 0 640 540" class="w-full h-auto text-ink" role="img" aria-label="Line drawing of a web dashboard, a shopping app on a phone, a property listing and desktop software, connected as one system">
        <path class="axis" d="M24 528 620 28"/>
        <path class="flow" d="M228 440H278M420 314V362"/>
        <g class="part p5 text-bluetext" style="color:var(--blue-text)">
          <path class="s s-thin" d="M170 10v18M590 10v18M178 19h404"/>
          <path class="s s-thin" d="m186 14-8 5 8 5M574 14l8 5-8 5"/>
          <rect class="f-paper" x="318" y="8" width="124" height="22" rx="4"/>
          <text class="tiny" x="380" y="23" text-anchor="middle" style="fill:currentColor">{{ $hero['drawing_label'] ?? 'Your brand' }}</text>
        </g>

        <!-- Web platform: a live dashboard -->
        <g class="part p1">
          <rect class="s f-paper" x="170" y="34" width="420" height="280" rx="16"/>
          <path class="s" d="M170 74H590M226 74V314"/>
          <circle class="s s-thin" cx="194" cy="54" r="5"/><circle class="s s-thin" cx="213" cy="54" r="5"/><circle class="s s-thin" cx="232" cy="54" r="5"/>
          <rect class="s s-thin f-lav" x="268" y="44" width="200" height="20" rx="10"/>
          <text class="tiny" x="282" y="58">{{ $hero['drawing_url'] ?? 'shop.greenleaf.in' }}</text>
          <rect class="s f-blue" x="188" y="90" width="20" height="20" rx="6"/>
          <rect class="s s-thin f-paper" x="188" y="124" width="20" height="20" rx="6"/>
          <rect class="s s-thin f-paper" x="188" y="158" width="20" height="20" rx="6"/>
          <rect class="s s-thin f-paper" x="188" y="192" width="20" height="20" rx="6"/>
          <circle class="s s-thin f-lav" cx="198" cy="288" r="10"/>
          <rect class="s f-blue" x="240" y="88" width="104" height="48" rx="10"/>
          <path class="s st-white s-thin" d="M252 104h36"/><path class="s st-white" d="M252 122h60"/>
          <rect class="s f-paper" x="356" y="88" width="104" height="48" rx="10"/>
          <path class="s s-thin" d="M368 104h40M368 122h46"/>
          <path class="s s-thin" d="m430 124 8-8 8 8" style="stroke:var(--blue)"/>
          <rect class="s f-paper" x="472" y="88" width="104" height="48" rx="10"/>
          <path class="s s-thin" d="M484 104h30M484 122h52"/>
          <rect class="s f-lav" x="240" y="150" width="220" height="148" rx="12"/>
          <path class="s s-thin" d="M254 168h60M254 284h192"/>
          <rect class="s s-thin f-paper grow" x="260" y="240" width="16" height="44" rx="3"/>
          <rect class="s s-thin f-paper grow g2" x="286" y="220" width="16" height="64" rx="3"/>
          <rect class="s s-thin f-paper grow g3" x="312" y="232" width="16" height="52" rx="3"/>
          <rect class="s s-thin f-paper grow g4" x="338" y="204" width="16" height="80" rx="3"/>
          <rect class="s s-thin f-paper grow g5" x="364" y="214" width="16" height="70" rx="3"/>
          <rect class="s s-thin f-blue grow g6" x="390" y="188" width="16" height="96" rx="3"/>
          <rect class="s s-thin f-blue grow g7" x="416" y="198" width="16" height="86" rx="3"/>
          <path class="s trace" pathLength="1" d="M268 226 294 206 320 218 346 190 372 200 398 172 424 184"/>
          <circle class="s f-blue" cx="424" cy="184" r="5"/>
          <rect class="s f-paper" x="472" y="150" width="104" height="148" rx="12"/>
          <circle cx="524" cy="208" r="28" fill="none" stroke="var(--lav)" stroke-width="10"/>
          <circle class="ring" cx="524" cy="208" r="28" fill="none" stroke="var(--blue)" stroke-width="10" pathLength="100" stroke-dasharray="68 100" transform="rotate(-90 524 208)"/>
          <circle class="s s-thin" cx="524" cy="208" r="33"/><circle class="s s-thin" cx="524" cy="208" r="23"/>
          <path class="s s-thin" d="M490 262h68M490 278h44"/>
        </g>

        <!-- Mobile app: an online store -->
        <g class="part p2"><g class="float f2">
          <rect class="s f-paper" x="52" y="196" width="176" height="320" rx="28"/>
          <rect class="s s-thin" x="64" y="210" width="152" height="292" rx="18"/>
          <path class="s s-thin" d="m86 232-6 6 6 6M98 238h44"/>
          <path class="s s-thin" d="M172 230h5l4 14h15l3-10h-20"/>
          <circle class="s s-thin" cx="183" cy="249" r="1.8"/><circle class="s s-thin" cx="194" cy="249" r="1.8"/>
          <g class="badge"><circle class="f-blue" cx="202" cy="228" r="7"/><text x="202" y="231.5" text-anchor="middle" style="font:600 10px Inter,sans-serif;fill:var(--blue-ink)">1</text></g>
          <rect class="s f-lav" x="76" y="258" width="128" height="96" rx="12"/>
          <rect class="s f-paper" x="128" y="266" width="24" height="80" rx="6"/>
          <circle class="s f-paper" cx="140" cy="306" r="22"/>
          <circle class="s f-blue" cx="140" cy="306" r="15"/>
          <path class="s st-white s-thin" d="M140 297v9l6 4"/>
          <path class="s" d="M80 372h86"/><path class="s s-thin" d="M80 386h56"/>
          <text class="tag" x="80" y="414">{{ $hero['mock_price'] ?? '₹2,499' }}</text>
          <rect class="s s-thin f-lav" x="158" y="400" width="46" height="18" rx="9"/>
          <path class="f-blue" d="m171 403 1.8 3.6 4 .6-2.9 2.8.7 4-3.6-1.9-3.6 1.9.7-4-2.9-2.8 4-.6z"/>
          <path class="s s-thin" d="M183 409h12"/>
          <rect class="s s-thin f-paper" x="80" y="426" width="30" height="18" rx="9"/>
          <rect class="s s-thin f-blue" x="116" y="426" width="30" height="18" rx="9"/>
          <rect class="s s-thin f-paper" x="152" y="426" width="30" height="18" rx="9"/>
          <g class="ok"><rect class="s f-blue" x="76" y="454" width="128" height="34" rx="17"/>
          <text x="140" y="475.5" text-anchor="middle" style="font:600 13px 'Plus Jakarta Sans',Inter,sans-serif;fill:var(--blue-ink)">Add to cart</text></g>
        </g></g>

        <!-- Listing: property and classifieds -->
        <g class="part p3"><g class="float f3">
          <rect class="s f-paper" x="462" y="232" width="140" height="228" rx="14"/>
          <rect class="s f-lav" x="474" y="244" width="116" height="86" rx="9"/>
          <path class="s s-thin" d="M482 318h100"/>
          <path class="s f-paper" d="M504 318v-30l28-22 28 22v30z"/>
          <path class="s f-blue" d="M525 318v-18h14v18"/>
          <rect class="s s-thin f-paper" x="510" y="294" width="10" height="10" rx="1"/>
          <rect class="s s-thin f-paper" x="544" y="294" width="10" height="10" rx="1"/>
          <rect class="f-blue" x="480" y="250" width="54" height="16" rx="4"/>
          <text x="507" y="261.5" text-anchor="middle" style="font:500 9.5px 'IBM Plex Mono',monospace;fill:var(--blue-ink)">FOR SALE</text>
          <text class="tag" x="476" y="356">{{ $hero['mock_property_price'] ?? '₹72 L' }}</text>
          <path class="s s-thin" d="M480 370c0-4 2.7-7 6-7s6 3 6 7c0 5-6 10-6 10s-6-5-6-10z"/>
          <path class="s s-thin" d="M500 372h60"/>
          <rect class="s s-thin f-lav" x="476" y="390" width="34" height="18" rx="5"/>
          <rect class="s s-thin f-lav" x="515" y="390" width="34" height="18" rx="5"/>
          <rect class="s s-thin f-lav" x="554" y="390" width="34" height="18" rx="5"/>
          <rect class="s s-thin f-paper" x="476" y="420" width="112" height="28" rx="14"/>
          <path class="s s-thin" d="M510 434h44"/>
        </g></g>

        <!-- Desktop software -->
        <g class="part p4">
          <rect class="s f-paper" x="278" y="362" width="180" height="116" rx="10"/>
          <path class="s s-thin" d="M278 380h180M318 380v98M290 371h36M422 371h6M436 368h6v6h-6zM448 368l6 6M454 368l-6 6"/>
          <path class="s s-thin" d="M288 394h20M288 408h20M288 422h14"/>
          <rect class="rowsel" x="324" y="391" width="128" height="18" rx="4" fill="var(--lav)"/>
          <path class="s s-thin" d="M332 400h40M384 400h24M420 400h22M332 416h32M384 416h28M420 416h22M332 432h44M384 432h20M420 432h22M332 448h36M384 448h26M420 448h22M332 464h28M384 464h22M420 464h22"/>
          <path class="s f-paper" d="M360 478l-6 22h28l-6-22"/>
          <path class="s" d="M338 502h60"/>
        </g>

        <!-- Labels -->
        <g class="part p5">
          <path class="s s-thin dash" d="M148 94 190 118"/><circle class="f-blue" cx="190" cy="118" r="4"/>
          <rect class="s s-thin f-paper" x="16" y="74" width="132" height="34" rx="17"/>
          <text class="tag" x="82" y="96" text-anchor="middle">Web platform</text>

          <path class="s s-thin dash" d="M84 176 108 212"/><circle class="f-blue" cx="108" cy="212" r="4"/>
          <rect class="s s-thin f-paper" x="22" y="142" width="116" height="34" rx="17"/>
          <text class="tag" x="80" y="164" text-anchor="middle">Mobile app</text>

          <path class="s s-thin dash" d="M534 494 534 462"/>
          <rect class="s s-thin f-paper" x="486" y="494" width="96" height="34" rx="17"/>
          <text class="tag" x="534" y="516" text-anchor="middle">Listings</text>

          <path class="s s-thin dash" d="M300 356 300 362"/><circle class="f-blue" cx="300" cy="364" r="4"/>
          <rect class="s s-thin f-paper" x="240" y="322" width="136" height="34" rx="17"/>
          <text class="tag" x="308" y="344" text-anchor="middle">Desktop apps</text>

          <path class="f-blue" d="M614 120l4 10 10 4-10 4-4 10-4-10-10-4 10-4z"/>
          <path class="f-blue" d="M38 230l3 7 7 3-7 3-3 7-3-7-7-3 7-3z"/>
        </g>
      </svg>
    </figure>
  </div>
</section>
@endif

<!-- Fields we build for: icon strip -->
@if (!empty($vis['marquee']))
<section class="border-b border-line" aria-label="Fields we build for">
  <div class="marquee py-7">
    <div class="marquee-track">
      @for ($dup = 0; $dup < 2; $dup++)
        <ul class="marquee-list {{ $dup === 1 ? 'marquee-dup' : '' }}" @if($dup === 1) aria-hidden="true" @endif>
          @foreach ($marquee as $field)
            @php $svgInner = $marqueeSvgs[$field['icon'] ?? 'ecommerce'] ?? $marqueeSvgs['ecommerce']; @endphp
            <li class="flex items-center gap-3 shrink-0">
              <svg viewBox="0 0 44 44" class="w-11 h-11 text-ink" aria-hidden="true">{!! $svgInner !!}</svg>
              <span class="font-display font-semibold text-[18px] tracking-[-0.01em]">{{ $field['label'] ?? '' }}</span>
            </li>
          @endforeach
        </ul>
      @endfor
    </div>
  </div>
</section>
@endif

<!-- Brand Logos Marquee -->
@if (!empty($vis['brands']))
<x-brand-marquee :brands="$brandLogos ?? collect()" />
@endif

<!-- What we build -->
@if (!empty($vis['services']))
<section id="services" class="pt-10 pb-16 md:pt-14 md:pb-24 lg:pt-16 lg:pb-28">
  <div class="max-w-site mx-auto px-5 md:px-8">
    <h2 class="font-display font-semibold text-[34px] md:text-[44px] leading-[1.05] tracking-[-0.02em]">{{ $services['heading'] ?? 'What we build' }}</h2>

    <div class="mt-10 grid md:grid-cols-2 gap-5">
      @foreach ($services['items'] ?? [] as $srv)
        @php $key = $srv['key'] ?? 'websites'; @endphp
        <article class="card rounded-[28px] bg-lav p-7 md:p-9 flex flex-col" data-reveal>
          <h3 class="font-display font-semibold text-[26px] leading-tight">{{ $srv['title'] ?? '' }}</h3>
          <p class="mt-3 text-mute max-w-[25rem]">{{ $srv['description'] ?? '' }}</p>
          <div class="mt-5 flex flex-col sm:flex-row sm:items-end gap-5">
            <ul class="flex flex-col items-start gap-2 text-[13px] font-medium shrink-0">
              @foreach ($srv['chips'] ?? [] as $chip)
                <li class="chip chip-sm">{{ $chip }}</li>
              @endforeach
            </ul>

            @if ($key === 'apps')
              <svg viewBox="0 0 300 200" class="w-full max-w-[320px] h-auto sm:ml-auto text-ink overflow-visible" aria-hidden="true">
                <g class="drop"><rect class="s f-paper" x="18" y="56" width="118" height="44" rx="12"/><circle class="s f-blue" cx="40" cy="78" r="11"/><path class="s st-white s-thin" d="M34 73h12v8h-7l-3 3v-3h-2z"/><path class="s s-thin" d="M60 71h60M60 85h38"/></g>
                <path class="ping s s-thin" d="M26 48c6-8 14-8 20 0M16 40c12-16 28-16 40 0" style="stroke:var(--blue)"/>
                <rect class="s f-lav" x="18" y="116" width="118" height="64" rx="12"/>
                <circle class="s f-paper" cx="42" cy="140" r="11"/>
                <path class="s s-thin" d="M62 134h56M62 146h36"/>
                <path class="f-blue" d="m34 160 2 4 4.4.6-3.2 3.1.8 4.4-4-2.1-4 2.1.8-4.4-3.2-3.1 4.4-.6zM50 160l2 4 4.4.6-3.2 3.1.8 4.4-4-2.1-4 2.1.8-4.4-3.2-3.1 4.4-.6zM66 160l2 4 4.4.6-3.2 3.1.8 4.4-4-2.1-4 2.1.8-4.4-3.2-3.1 4.4-.6z"/>
                <path class="s s-thin dash" d="M136 96 150 108"/>
                <rect class="s f-paper" x="150" y="12" width="104" height="182" rx="20"/>
                <rect class="s s-thin" x="160" y="24" width="84" height="158" rx="12"/>
                <path class="s f-blue" d="M160 54V36a12 12 0 0 1 12-12h60a12 12 0 0 1 12 12v18z"/>
                <path class="s st-white s-thin" d="M170 40h34"/>
                <g class="slidein"><rect class="s s-thin f-lav" x="168" y="62" width="68" height="22" rx="7"/><circle class="f-blue" cx="179" cy="73" r="5"/><path class="s s-thin" d="M190 73h38"/></g>
                <rect class="s s-thin f-paper" x="168" y="88" width="68" height="22" rx="7"/><circle class="s s-thin" cx="179" cy="99" r="5"/><path class="s s-thin" d="M190 99h30"/>
                <rect class="s s-thin f-paper" x="168" y="114" width="68" height="22" rx="7"/><circle class="s s-thin" cx="179" cy="125" r="5"/><path class="s s-thin" d="M190 125h34"/>
                <g class="ok"><rect class="s f-blue" x="172" y="144" width="60" height="28" rx="14"/><path class="s st-white" d="m192 158 6 6 12-12"/></g>
              </svg>
            @elseif ($key === 'systems')
              <svg viewBox="0 0 300 200" class="w-full max-w-[320px] h-auto sm:ml-auto text-ink overflow-visible" aria-hidden="true">
                <rect class="s f-paper" x="20" y="130" width="70" height="56" rx="4"/>
                <rect class="s f-paper" x="90" y="130" width="70" height="56" rx="4"/>
                <path class="s" d="M45 130v14M115 130v14"/>
                <rect class="f-blue" x="38" y="160" width="34" height="6" rx="2"/><rect class="f-blue" x="108" y="160" width="34" height="6" rx="2"/>
                <g class="drop"><rect class="s f-lav" x="52" y="78" width="74" height="52" rx="4"/><path class="s" d="M79 78v12"/></g>
                <rect class="s f-paper" x="176" y="20" width="106" height="166" rx="10"/>
                <rect class="s f-blue" x="207" y="12" width="44" height="18" rx="6"/>
                <rect class="s s-thin f-paper" x="190" y="50" width="16" height="16" rx="4"/><g class="tick k1"><rect class="s s-thin f-blue" x="190" y="50" width="16" height="16" rx="4"/><path class="s st-white s-thin" d="m194 58 3 3 6-6"/></g><path class="s s-thin" d="M216 58h50"/>
                <rect class="s s-thin f-paper" x="190" y="78" width="16" height="16" rx="4"/><g class="tick k2"><rect class="s s-thin f-blue" x="190" y="78" width="16" height="16" rx="4"/><path class="s st-white s-thin" d="m194 86 3 3 6-6"/></g><path class="s s-thin" d="M216 86h44"/>
                <rect class="s s-thin f-paper" x="190" y="106" width="16" height="16" rx="4"/><g class="tick k3"><rect class="s s-thin f-blue" x="190" y="106" width="16" height="16" rx="4"/><path class="s st-white s-thin" d="m194 114 3 3 6-6"/></g><path class="s s-thin" d="M216 114h52"/>
                <rect class="s s-thin f-paper" x="190" y="134" width="16" height="16" rx="4"/><g class="tick k4"><rect class="s s-thin f-blue" x="190" y="134" width="16" height="16" rx="4"/><path class="s st-white s-thin" d="m194 142 3 3 6-6"/></g><path class="s s-thin" d="M216 142h36"/>
                <path class="s s-thin" d="M190 168h76" style="opacity:.25"/>
                <path class="s prog" pathLength="1" d="M190 168h76" style="stroke:var(--blue)"/>
              </svg>
            @elseif ($key === 'care')
              <svg viewBox="0 0 300 200" class="w-full max-w-[320px] h-auto sm:ml-auto text-ink overflow-visible" aria-hidden="true">
                <rect class="s f-paper" x="22" y="40" width="130" height="44" rx="8"/>
                <rect class="s f-paper" x="22" y="90" width="130" height="44" rx="8"/>
                <rect class="s f-paper" x="22" y="140" width="130" height="44" rx="8"/>
                <circle class="f-blue blink" cx="42" cy="62" r="5"/><circle class="f-blue blink b2" cx="42" cy="112" r="5"/><circle class="f-blue blink b3" cx="42" cy="162" r="5"/>
                <path class="s s-thin" d="M62 62h40M62 112h52M62 162h32M124 56v12M132 56v12M124 106v12M132 106v12M124 156v12M132 156v12"/>
                <g class="spin"><path class="s" d="M183.8 105A58 58 0 0 1 284.2 105"/><path class="s" d="m286.5 92-2.3 13-12.6-3.6"/></g>
                <g class="beat"><path class="s f-blue" d="M234 100l32 11v22c0 20-14 32-32 40-18-8-32-20-32-40v-22z"/><path class="s st-white" d="m221 136 9 9 18-18"/></g>
              </svg>
            @else
              <svg viewBox="0 0 300 200" class="w-full max-w-[320px] h-auto sm:ml-auto text-ink overflow-visible" aria-hidden="true">
                <rect class="s f-paper" x="18" y="18" width="250" height="164" rx="14"/>
                <path class="s" d="M18 48h250"/>
                <circle class="s s-thin" cx="36" cy="33" r="4"/><circle class="s s-thin" cx="51" cy="33" r="4"/><circle class="s s-thin" cx="66" cy="33" r="4"/>
                <rect class="s s-thin f-lav" x="88" y="26" width="110" height="14" rx="7"/>
                <rect class="loadbar f-blue" x="18" y="47" width="250" height="3"/>
                <rect class="s f-blue" x="36" y="64" width="124" height="62" rx="10"/>
                <path class="s st-white type" pathLength="1" d="M50 80h80"/>
                <path class="s st-white type type2" pathLength="1" d="M50 93h52"/>
                <rect class="press f-paper" x="50" y="104" width="44" height="12" rx="6"/>
                <rect class="s f-lav" x="172" y="64" width="78" height="62" rx="10"/>
                <circle class="s sun" cx="192" cy="82" r="6"/>
                <path class="s" d="m180 118 20-20 14 14 10-10 20 16"/>
                <path class="s s-thin" d="M36 146h90M36 162h60M172 146h78M172 162h50"/>
                <circle class="ripple" cx="72" cy="110" r="10" fill="none" stroke="var(--blue)" stroke-width="2"/>
                <g class="cursor"><path class="s f-blue" d="M0 0l38 15-16.5 5-6.5 16.5z"/></g>
                <path class="f-blue" d="M282 82l3 7 7 3-7 3-3 7-3-7-7-3 7-3z"/>
              </svg>
            @endif
          </div>
        </article>
      @endforeach
    </div>
  </div>
</section>
@endif

<!-- How we work -->
@if (!empty($vis['how']))
<section id="how" class="py-16 md:py-24 lg:py-28">
  <div class="max-w-site mx-auto px-5 md:px-8 grid lg:grid-cols-[minmax(0,7fr)_minmax(0,5fr)] gap-14 lg:gap-16">
    <div>
      <h2 class="font-display font-semibold text-[34px] md:text-[44px] leading-[1.05] tracking-[-0.02em]">{{ $how['heading'] ?? 'How a project goes' }}</h2>
      <p class="mt-4 text-[17px] text-mute max-w-[34rem]">{{ $how['intro'] ?? '' }}</p>
      <ol class="mt-10 relative" data-reveal>
        @foreach ($how['steps'] ?? [] as $idx => $step)
          @php $isLast = $idx === count($how['steps']) - 1; @endphp
          <li class="relative pl-14 {{ $isLast ? '' : 'pb-9' }}">
            @if (!$isLast)
              <span class="absolute left-[19px] top-10 bottom-0 w-[2px] bg-line" aria-hidden="true"></span>
            @endif
            <span class="absolute left-0 top-0 w-10 h-10 rounded-full border-2 border-ink {{ $isLast ? 'bg-blue text-blueink' : 'bg-lav' }} flex items-center justify-center" aria-hidden="true">
              @if (($step['icon'] ?? '') === 'listen')
                <svg width="20" height="20" viewBox="0 0 20 20"><path class="s" d="M3 5.5A2.5 2.5 0 0 1 5.5 3h9A2.5 2.5 0 0 1 17 5.5v6A2.5 2.5 0 0 1 14.5 14H9l-4 3v-3h0A2 2 0 0 1 3 12z"/></svg>
              @elseif (($step['icon'] ?? '') === 'draw')
                <svg width="20" height="20" viewBox="0 0 20 20"><path class="s" d="M4 16l1-4L13 4l3 3-8 8zM11.5 5.5l3 3"/></svg>
              @elseif (($step['icon'] ?? '') === 'build')
                <svg width="20" height="20" viewBox="0 0 20 20"><path class="s" d="M7 6 3 10l4 4M13 6l4 4-4 4"/></svg>
              @else
                <svg width="20" height="20" viewBox="0 0 20 20"><path class="s" d="m5 10.5 3.5 3.5L15 7"/></svg>
              @endif
            </span>
            <h3 class="font-display font-semibold text-[24px] leading-tight pt-1.5">{{ $step['title'] ?? '' }}</h3>
            <p class="mt-2 text-[17px] text-mute max-w-[36rem]">{{ $step['description'] ?? '' }}</p>
          </li>
        @endforeach
      </ol>
    </div>

    <div class="flex flex-col gap-5" data-reveal>
      @php
        $mediaUrl = $how['media_url'] ?? '';
        $isVideo = preg_match('/\.(mp4|webm|ogg)(\?.*)?$/i', $mediaUrl);
      @endphp
      <figure class="m-0 rounded-[28px] border-2 border-ink overflow-hidden bg-paper">
        <div class="flex items-center gap-1.5 px-4 py-2.5 border-b border-line bg-lav" aria-hidden="true">
          <span class="w-2.5 h-2.5 rounded-full bg-ink/20"></span><span class="w-2.5 h-2.5 rounded-full bg-ink/20"></span><span class="w-2.5 h-2.5 rounded-full bg-ink/20"></span>
          <span class="ml-3 text-[12px] text-mute truncate">{{ $how['media_label'] ?? 'Your dashboard, live' }}</span>
        </div>
        <div class="aspect-[16/10] bg-paper relative">
          @if ($mediaUrl && $isVideo)
            <video class="absolute inset-0 w-full h-full object-cover" src="{{ $mediaUrl }}" autoplay muted loop playsinline aria-label="{{ $how['side_title'] ?? 'Product preview' }}"></video>
          @elseif ($mediaUrl)
            <img class="absolute inset-0 w-full h-full object-cover" src="{{ $mediaUrl }}" alt="{{ $how['side_title'] ?? 'Product preview' }}" loading="lazy">
          @else
            <div class="absolute inset-0 grid grid-cols-[22%_1fr] text-[11px]" aria-hidden="true">
              <div class="bg-lav border-r border-line p-3 grid content-start gap-2">
                <span class="h-2.5 w-12 rounded bg-blue"></span>
                <span class="h-2 rounded bg-ink/15"></span><span class="h-2 rounded bg-ink/15"></span><span class="h-2 w-3/4 rounded bg-ink/15"></span><span class="h-2 w-2/3 rounded bg-ink/15"></span>
              </div>
              <div class="p-3 grid gap-3 content-start">
                <div class="grid grid-cols-3 gap-2">
                  @foreach ([['Orders', '1,248'], ['Revenue', '₹8.4 L'], ['Customers', '3,902']] as $k)
                    <div class="rounded-lg border border-line p-2"><span class="block text-mute">{{ $k[0] }}</span><b class="font-display font-semibold text-[15px] text-ink">{{ $k[1] }}</b></div>
                  @endforeach
                </div>
                <div class="rounded-lg border border-line p-3 flex items-end gap-1.5 h-[88px]">
                  @foreach ([30, 48, 36, 62, 54, 78, 66, 90, 72, 100] as $h)
                    <span class="flex-1 rounded-t bg-blue/80" style="height: {{ $h }}%"></span>
                  @endforeach
                </div>
                <div class="grid gap-1.5"><span class="h-2 rounded bg-ink/10"></span><span class="h-2 w-5/6 rounded bg-ink/10"></span></div>
              </div>
            </div>
          @endif
        </div>
        <figcaption class="px-5 py-4 border-t border-line">
          <h3 class="font-display font-semibold text-[20px] leading-tight">{{ $how['side_title'] ?? 'See it before it ships' }}</h3>
          <p class="mt-1.5 text-[15px] text-mute">{{ $how['side_body'] ?? '' }}</p>
        </figcaption>
      </figure>
      @foreach ($how['cards'] ?? [] as $card)
        <div class="rounded-[24px] border border-line bg-lav/50 p-6">
          <h3 class="font-display font-semibold text-[19px] leading-tight">{{ $card['title'] ?? '' }}</h3>
          <ul class="mt-3 grid gap-2 text-[15px] text-mute">
            @foreach ($card['items'] ?? [] as $it)
              <li class="flex gap-2.5"><svg class="shrink-0 mt-[3px] text-bluetext" width="16" height="16" viewBox="0 0 18 18" aria-hidden="true"><path class="s" d="m4 9.5 3 3 7-7"/></svg><span>{{ $it }}</span></li>
            @endforeach
          </ul>
        </div>
      @endforeach
    </div>
    {{-- Commitments: one full-width row under the timeline and the cards, plain items (no card, border or shadow) --}}
    @php
      $commit = $how['commitments'] ?? [
        ['icon' => 'calendar-check-01', 'title' => 'The date we agree', 'text' => 'We plan around it and tell you early if anything may move.'],
        ['icon' => 'shield-user', 'title' => 'Your data stays private', 'text' => 'Used only to build and run your project.'],
        ['icon' => 'key-01', 'title' => 'You own it', 'text' => 'Your website, content and domain belong to you.'],
        ['icon' => 'message-01', 'title' => 'Straight answers', 'text' => 'We say what is possible, what is not, and why.'],
      ];
    @endphp
    <ul class="lg:col-span-2 grid grid-cols-2 lg:grid-cols-4 gap-x-6 gap-y-8 lg:gap-x-10 pt-2" data-reveal>
      @foreach ($commit as $u)
        <li class="flex flex-col gap-2.5 min-w-0">
          <x-icon :name="$u['icon']" size="text-[26px]" class="text-bluetext" />
          <h3 class="font-display font-medium text-[17px] md:text-[18px] leading-tight text-ink">{{ $u['title'] }}</h3>
          <p class="text-[14px] md:text-[15px] leading-snug text-mute">{{ $u['text'] }}</p>
        </li>
      @endforeach
    </ul>
  </div>
</section>
@endif

<!-- Client Reviews Marquee -->
@if (!empty($vis['reviews']))
<x-reviews-marquee :reviews="$reviews ?? collect()" />
@endif

<!-- Contact -->
@if (!empty($vis['contact']))
<section id="contact" class="bg-lav border-t border-line">
  <div class="max-w-site mx-auto px-5 md:px-8 py-16 md:py-24 lg:py-28 grid lg:grid-cols-[minmax(0,6fr)_minmax(0,6fr)] gap-12 lg:gap-16 items-center">
    <div>
      <svg viewBox="0 0 120 80" class="w-[120px] h-auto mb-6 text-ink" aria-hidden="true">
        <rect class="s f-paper" x="6" y="14" width="78" height="54" rx="8"/>
        <path class="s" d="m8 18 37 28 37-28"/>
        <circle class="s f-blue" cx="84" cy="22" r="14"/>
        <path class="s st-white" d="m78 22 4 4 8-8"/>
        <path class="f-blue" d="m108 50 2.5 6 6 2.5-6 2.5-2.5 6-2.5-6-6-2.5 6-2.5z"/>
      </svg>
      <h2 class="font-display font-semibold text-[34px] md:text-[48px] leading-[1.05] tracking-[-0.02em]">{{ $contact['heading'] ?? 'Tell us what your business needs.' }}</h2>
      <p class="mt-5 text-[18px] text-mute max-w-[30rem]">{{ $contact['subtitle'] ?? '' }}</p>
      @if (!empty($contact['hindi_line']))
        <p class="mt-3 text-[18px] font-medium" lang="hi">{{ $contact['hindi_line'] }}</p>
      @endif
    </div>
    <div>
      <button type="button" data-chat-open data-track="chat_open" class="inline-flex items-center gap-3 rounded-full bg-blue text-blueink pl-2 pr-6 py-2 font-display font-medium text-[18px] hover:bg-ink hover:text-paper transition-colors cursor-pointer"><span class="w-10 h-10 rounded-full bg-footerink/15 flex items-center justify-center shrink-0"><svg width="24" height="24" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6.5A2.5 2.5 0 0 1 6.5 4h11A2.5 2.5 0 0 1 20 6.5v8a2.5 2.5 0 0 1-2.5 2.5H11l-4.5 3.5V17h0A2.5 2.5 0 0 1 4 14.5z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><path d="M8.5 10.5h.01M12 10.5h.01M15.5 10.5h.01" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"/></svg></span>{{ $contact['chat_cta_label'] ?? 'Ask us anything' }}</button>
      <ul class="mt-6 border-t border-line">
        <li class="py-4 border-b border-line flex items-center gap-4"><span class="ico" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 18 18"><rect class="s" x="2" y="3.5" width="14" height="11" rx="2"/><path class="s" d="m2.5 5 6.5 5 6.5-5"/></svg></span><span><span class="block text-[13px] text-mute">{{ $contact['email_label'] ?? 'Email' }}</span><a class="font-display font-medium text-[18px] hover:text-bluetext" href="mailto:{{ $contact['email'] ?? 'info@ambons.com' }}">{{ $contact['email'] ?? 'info@ambons.com' }}</a></span></li>
        <li class="py-4 border-b border-line flex items-center gap-4"><span class="ico" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 18 18"><path class="s" d="M4 2.5h3l1.5 3.5-2 1.2a8 8 0 0 0 4.3 4.3l1.2-2 3.5 1.5v3a1.5 1.5 0 0 1-1.6 1.5A13 13 0 0 1 2.5 4.1 1.5 1.5 0 0 1 4 2.5z"/></svg></span><span><span class="block text-[13px] text-mute">{{ $contact['phone_label'] ?? 'Phone' }}</span><a data-track="call_btn" class="font-display font-medium text-[18px] hover:text-bluetext" href="tel:{{ preg_replace('/\s+/', '', $contact['phone'] ?? '+918884560800') }}">{{ $contact['phone'] ?? '+91 88845 60800' }}</a></span></li>
        <li class="py-4 border-b border-line flex items-center gap-4"><span class="ico" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 18 18"><path class="s" d="M3 10V9a6 6 0 0 1 12 0v1M3 10h2.5v4H4a1 1 0 0 1-1-1zM15 10h-2.5v4H14a1 1 0 0 0 1-1z"/></svg></span><span><span class="block text-[13px] text-mute">{{ $contact['support_label'] ?? 'Already a client' }}</span><a class="font-display font-medium text-[18px] hover:text-bluetext" href="mailto:{{ $contact['support_email'] ?? 'support@ambons.com' }}">{{ $contact['support_email'] ?? 'support@ambons.com' }}</a></span></li>
      </ul>
    </div>
  </div>
</section>
@endif

</main>

@php
  $footerLogo = !empty($brand['footer_logo_url']) ? $brand['footer_logo_url'] : ($brand['logo_url'] ?? '');
  $footerLogoH = (int) ($brand['footer_logo_height'] ?? ($brand['logo_height'] ?? 36));
@endphp
<footer class="bg-footerbg text-footerfg">
  <div class="max-w-site mx-auto px-5 md:px-8 py-14 grid grid-cols-1 md:grid-cols-[minmax(0,1.2fr)_minmax(0,1fr)] gap-10 items-start">
    <div>
      <a href="/" class="inline-flex flex-col leading-none" aria-label="Ambons Systems home">
        @if (!empty($brand['logo_url']) || !empty($brand['footer_logo_url']))
          <x-theme-logo :brand="$brand" surface="footer" :height="$footerLogoH" :max-w="240" />
        @else
          <span class="font-logo text-[30px] tracking-[0.02em] text-footerfg">{{ $brand['wordmark'] ?? 'AMBONS' }}</span>
          <span class="font-display font-semibold text-[13px] tracking-[0.04em] mt-[3px] ml-[2px]">{{ $brand['submark'] ?? 'Systems' }}</span>
        @endif
      </a>
      <p class="mt-4 opacity-75 max-w-[24rem]">{{ $footer['tagline'] ?? 'Websites, mobile apps and business systems. Bengaluru, India.' }}</p>
    </div>

    @php
      $fp = $footerPages ?? \App\Models\CustomPage::where('is_active', true)->where('show_in_footer', true)->orderBy('sort_order')->get();
      $companyPages = $fp->where('footer_column', 'company');
      $legalPages = $fp->where('footer_column', 'legal');
    @endphp
    <div class="grid grid-cols-2 gap-8 sm:gap-12 md:justify-self-end">
      <nav class="flex flex-col gap-2.5 text-[15px]" aria-label="Company links">
        <span class="text-xs font-display font-semibold uppercase tracking-[0.12em] opacity-50 mb-1">Company</span>
        <a class="opacity-80 hover:opacity-100 transition-opacity" href="#services">{{ $brand['nav_services_label'] ?? 'What we build' }}</a>
        @if (!empty($brand['nav_highlight_label']))
          <a class="opacity-80 hover:opacity-100 transition-opacity" href="{{ $brand['nav_highlight_url'] ?? '#services' }}">{{ $brand['nav_highlight_label'] }}</a>
        @endif
        <a class="opacity-80 hover:opacity-100 transition-opacity" href="#how">{{ $brand['nav_how_label'] ?? 'How we work' }}</a>
        <a class="opacity-80 hover:opacity-100 transition-opacity" href="/blog">Blog &amp; Guides</a>
        <a class="opacity-80 hover:opacity-100 transition-opacity" href="#contact">{{ $brand['nav_contact_label'] ?? 'Contact us' }}</a>
        @foreach ($companyPages as $cp)
          <a class="opacity-80 hover:opacity-100 transition-opacity" href="/{{ $cp->slug }}">{{ $cp->title }}</a>
        @endforeach
      </nav>

      <nav class="flex flex-col gap-2.5 text-[15px]" aria-label="Legal and policies">
        <span class="text-xs font-display font-semibold uppercase tracking-[0.12em] opacity-50 mb-1">Legal &amp; Play</span>
        @foreach ($legalPages as $lp)
          <a class="opacity-80 hover:opacity-100 transition-opacity" href="/{{ $lp->slug }}">{{ $lp->title }}</a>
        @endforeach
      </nav>
    </div>
  </div>
  <div class="max-w-site mx-auto px-5 md:px-8 overflow-hidden" aria-hidden="true">
    <p class="giant font-logo text-center leading-[0.9] pb-[0.04em] select-none">{{ $footer['giant_wordmark'] ?? 'AMBONS' }}</p>
  </div>
  <div class="border-t border-footerfg/10">
    <p class="max-w-site mx-auto px-5 md:px-8 py-5 text-[14px] opacity-65">{{ $footer['copyright'] ?? '© 2026 Ambons Systems · Bengaluru, India' }}</p>
  </div>
</footer>

<!-- Chat Widget (saves leads via AJAX to Admin Panel) -->
@if (!empty($vis['chat']))
<button type="button" class="chat-fab" data-chat-open aria-label="Open chat" aria-controls="chat" aria-expanded="false"><svg width="24" height="24" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6.5A2.5 2.5 0 0 1 6.5 4h11A2.5 2.5 0 0 1 20 6.5v8a2.5 2.5 0 0 1-2.5 2.5H11l-4.5 3.5V17h0A2.5 2.5 0 0 1 4 14.5z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><path d="M8.5 10.5h.01M12 10.5h.01M15.5 10.5h.01" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"/></svg></button>
<div id="chat" class="chat" role="dialog" aria-label="Chat with Ambons Systems" hidden>
  <div class="chat-head">
    <span class="flex items-center gap-3"><span class="w-9 h-9 rounded-full bg-blue text-blueink flex items-center justify-center" aria-hidden="true"><svg width="24" height="24" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6.5A2.5 2.5 0 0 1 6.5 4h11A2.5 2.5 0 0 1 20 6.5v8a2.5 2.5 0 0 1-2.5 2.5H11l-4.5 3.5V17h0A2.5 2.5 0 0 1 4 14.5z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><path d="M8.5 10.5h.01M12 10.5h.01M15.5 10.5h.01" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"/></svg></span><span><span class="block font-display font-semibold text-[16px] leading-tight">{{ $chat['title'] ?? 'Chat with Ambons' }}</span><span class="block text-[13px] text-mute">{{ $chat['subtitle'] ?? 'Hindi or English' }}</span></span></span>
    <button type="button" class="w-10 h-10 rounded-full hover:bg-lav flex items-center justify-center cursor-pointer" data-chat-close aria-label="Close chat"><svg width="18" height="18" viewBox="0 0 18 18" aria-hidden="true"><path class="s" d="m4.5 4.5 9 9M13.5 4.5l-9 9"/></svg></button>
  </div>
  <div class="chat-body" id="chat-log" aria-live="polite">
    <p class="bub bot">{{ $chat['greeting'] ?? 'Hi! What would you like to build?' }}</p>
    <div class="chat-quick">
      @foreach ($chat['quick_replies'] ?? [] as $qr)
        <button type="button">{{ $qr }}</button>
      @endforeach
    </div>
  </div>
  <form class="chat-input" id="chat-form">
    <input name="msg" autocomplete="off" placeholder="Type a message" aria-label="Message">
    <button type="submit" aria-label="Send"><svg width="22" height="22" viewBox="0 0 18 18" aria-hidden="true"><path class="s" d="M3 9h11M10 4.5 14.5 9 10 13.5"/></svg></button>
  </form>
</div>
@endif

<script>
  window.__AMBONS_SITE__ = {
    autoReply: @json($chat['auto_reply'] ?? 'Thanks! We received your message.'),
  };
</script>
</body>
</html>

