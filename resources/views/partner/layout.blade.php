@php
    $site = \Database\Seeders\AmbonsCmsSeeder::ensureSeeded();
    $brand = $site->brand ?? [];
    $theme = $site->theme ?? [];
    $footer = $site->footer_section ?? [];
    $footerLogo = !empty($brand['footer_logo_url']) ? $brand['footer_logo_url'] : ($brand['logo_url'] ?? '');
    $footerLogoH = (int) ($brand['footer_logo_height'] ?? ($brand['logo_height'] ?? 36));
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="robots" content="@yield('robots', 'noindex, nofollow')">
<title>@yield('title', 'Become a partner') | {{ ucfirst(strtolower($brand['wordmark'] ?? 'AMBONS')) }} {{ $brand['submark'] ?? 'Systems' }}</title>
@if (!empty($brand['favicon_url']))<link rel="icon" href="{{ $brand['favicon_url'] }}">@endif
@include('partials.fonts')
@vite(['resources/css/app.css', 'resources/js/app.js'])
@if (!empty($theme))
<style>
  :root, :root[data-theme='light'], :root[data-theme='dark'] {
    --blue: {{ $theme['blue'] ?? '#2f3fe6' }} !important;
    --blue-ink: {{ $theme['blue_ink'] ?? '#ffffff' }} !important;
    --blue-text: {{ $theme['blue_text'] ?? '#2f3fe6' }} !important;
    --paper: {{ $theme['paper'] ?? '#ffffff' }} !important;
    --ink: {{ $theme['ink'] ?? '#0d0f1a' }} !important;
    --mute: {{ $theme['mute'] ?? '#474c62' }} !important;
    --lav: {{ $theme['lav'] ?? '#eef0fd' }} !important;
    --line: {{ $theme['line'] ?? '#d7daf1' }} !important;
    --grid: {{ $theme['grid'] ?? '#eceefb' }} !important;
    --night: {{ $theme['night'] ?? '#0d0f1a' }} !important;
    --footer-ink: {{ $theme['footer_ink'] ?? '#ffffff' }} !important;
  }
</style>
@endif
@include('partials.marketing-head')
</head>
<body class="bg-paper text-ink font-body text-[16px] leading-[1.6] antialiased">
@include('partials.site-header', ['simple' => !View::hasSection('header_full')])

<main class="@yield('main_class', 'bg-lav/50 py-12 md:py-16 px-5')">
@yield('content')
</main>

<footer class="bg-night text-footerink">
  <div class="max-w-site mx-auto px-5 md:px-8 py-14 grid grid-cols-1 md:grid-cols-[minmax(0,1.2fr)_minmax(0,1fr)] gap-10 items-start">
    <div>
      <a href="/" class="inline-flex flex-col leading-none" aria-label="Ambons Systems home">
        @if (!empty($footerLogo))
          <img src="{{ $footerLogo }}" alt="{{ $brand['wordmark'] ?? 'AMBONS' }}" style="height: {{ $footerLogoH }}px" class="w-auto max-w-[240px] object-contain object-left">
        @else
          <span class="font-logo text-[30px] tracking-[0.02em] text-[#9aa5ff]">{{ $brand['wordmark'] ?? 'AMBONS' }}</span>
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
        <a class="opacity-80 hover:opacity-100 transition-opacity" href="/#services">{{ $brand['nav_services_label'] ?? 'What we build' }}</a>
        @if (!empty($brand['nav_highlight_label']))
          <a class="opacity-80 hover:opacity-100 transition-opacity" href="{{ $brand['nav_highlight_url'] ?? '/#services' }}">{{ $brand['nav_highlight_label'] }}</a>
        @endif
        <a class="opacity-80 hover:opacity-100 transition-opacity" href="/#how">{{ $brand['nav_how_label'] ?? 'How we work' }}</a>
        <a class="opacity-80 hover:opacity-100 transition-opacity" href="/blog">Blog &amp; Guides</a>
        <a class="opacity-80 hover:opacity-100 transition-opacity" href="/#contact">{{ $brand['nav_contact_label'] ?? 'Contact us' }}</a>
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
  <div class="border-t border-white/10">
    <p class="max-w-site mx-auto px-5 md:px-8 py-5 text-[14px] opacity-65">{{ $footer['copyright'] ?? '© 2026 Ambons Systems · Bengaluru, India' }}</p>
  </div>
</footer>
</body>
</html>
