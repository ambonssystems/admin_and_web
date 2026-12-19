{{-- One public header for every page. Order: logo | Medical store pill, Become a partner, Contact us | Login / Sign up. Labels come from the brand settings. --}}
@php
    $simple = $simple ?? false;   // partner pages: no Medical store pill
    $u = fn ($v, $d) => preg_match('/^#/', $v = (string) ($v ?: $d)) ? '/' . $v : $v;   // "#x" -> "/#x"; the home page script keeps the address bar clean
    $hiLabel = $simple ? '' : ($brand['nav_highlight_label'] ?? '');
    $hiUrl = $u($brand['nav_highlight_url'] ?? '', '/#services');
    $conLabel = $brand['nav_contact_label'] ?? 'Contact us';
    $partnerLabel = $brand['nav_partner_label'] ?? 'Become a partner';
    $ctaLabel = $brand['login_cta_label'] ?? 'Login';
    $ctaUrl = '/login';
    $name = ($brand['wordmark'] ?? 'AMBONS') . ' ' . ($brand['submark'] ?? 'Systems');
@endphp
<header id="hdr" class="hdr sticky top-0 z-40 border-b border-line">
  <div class="max-w-site mx-auto px-5 md:px-8 h-[72px] flex items-center justify-between gap-6">
    <a href="/" data-home class="shrink-0 text-blue" aria-label="{{ $name }} home">
      <x-brand-logo :brand="$brand" :max-h="44" />
    </a>
    <nav class="hidden md:flex items-center gap-6 text-[15px] font-medium ml-auto" aria-label="Main">
      @if ($hiLabel)
        <a class="inline-flex items-center gap-2 rounded-full bg-lav px-3.5 py-1.5 font-medium text-bluetext hover:bg-blue hover:text-blueink transition-colors" href="{{ $hiUrl }}"><span class="w-2 h-2 rounded-full bg-blue" aria-hidden="true"></span>{{ $hiLabel }}</a>
      @endif
      <a class="hover:text-bluetext" href="/become-a-partner">{{ $partnerLabel }}</a>
      <a class="hover:text-bluetext" href="/#contact">{{ $conLabel }}</a>
    </nav>
    <div class="flex items-center gap-2">
      <a href="{{ $ctaUrl }}" class="btn hidden sm:inline-flex items-center justify-center leading-none font-medium pb-[3px] bg-blue text-blueink hover:bg-ink hover:text-paper">{{ $ctaLabel }}</a>
      <details class="md:hidden relative">
        <summary class="list-none cursor-pointer w-11 h-11 rounded-full border border-line flex items-center justify-center" aria-label="Menu">
          <svg width="20" height="20" viewBox="0 0 20 20" aria-hidden="true"><path class="s" d="M3 6h14M3 14h14"/></svg>
        </summary>
        <div class="absolute right-0 mt-3 w-60 rounded-2xl border border-line bg-paper p-2 shadow-xl flex flex-col text-[16px] font-medium">
          @if ($hiLabel)
            <a class="px-4 py-3 rounded-xl hover:bg-lav text-bluetext font-medium" href="{{ $hiUrl }}">{{ $hiLabel }}</a>
          @endif
          <a class="px-4 py-3 rounded-xl hover:bg-lav" href="/become-a-partner">{{ $partnerLabel }}</a>
          <a class="px-4 py-3 rounded-xl hover:bg-lav" href="/#contact">{{ $conLabel }}</a>
          <a class="btn mt-1 inline-flex items-center justify-center leading-none font-medium pb-[3px] bg-blue text-blueink" href="{{ $ctaUrl }}">{{ $ctaLabel }}</a>
        </div>
      </details>
    </div>
  </div>
</header>
