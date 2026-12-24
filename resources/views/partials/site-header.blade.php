{{-- One public header for every page. Order: logo | Medical store pill, Become a partner, Contact us | Login / Sign up. Labels come from the brand settings. --}}
@php
    $simple = $simple ?? false;   // partner pages: no Medical store pill
    $u = fn ($v, $d) => preg_match('/^#/', $v = (string) ($v ?: $d)) ? '/' . $v : $v;   // "#x" -> "/#x"; the home page script keeps the address bar clean
    $hiLabel = $simple ? '' : ($brand['nav_highlight_label'] ?? '');
    $hiUrl = $u($brand['nav_highlight_url'] ?? '', '/#services');
    $conLabel = $brand['nav_contact_label'] ?? 'Contact us';
    $partnerLabel = $brand['nav_partner_label'] ?? 'Become a partner';
    $ctaLabel = 'Login';   // one login for store users; partners log in from Become a partner
    // any signed-in account (store or partner, real or test) gets one Log out and never a Login
    $storeIn = \App\Models\Store::whereKey(session('store_id'))->exists() || \App\Models\Partner::whereKey(session('partner_id'))->exists() || \App\Models\TestUser::where('is_enabled', true)->whereKey(session('test_user_id'))->exists();
    $ctaUrl = '/login';
    // never show a link to the page you are already on (fragment links like /#contact stay)
    $here = fn ($url) => !str_contains($url, '#') && trim(parse_url($url, PHP_URL_PATH) ?: '/', '/') === request()->path() && request()->path() !== '/';
    $showCta = !$storeIn && !$here($ctaUrl) && !request()->is('login');
    $showPartner = !$here('/become-a-partner');
    if ($here($hiUrl)) $hiLabel = '';
    $name = ($brand['wordmark'] ?? 'AMBONS') . ' ' . ($brand['submark'] ?? 'Systems');
@endphp
<header id="hdr" class="hdr sticky top-0 z-40 border-b border-line">
  <div class="max-w-site mx-auto px-4 md:px-8 h-14 md:h-[72px] flex items-center justify-between gap-3 md:gap-6">
    <a href="/" data-home class="shrink-0 text-blue" aria-label="{{ $name }} home">
      <x-brand-logo :brand="$brand" :max-h="44" />
    </a>
    <nav class="hidden md:flex items-center gap-6 text-[15px] font-medium ml-auto" aria-label="Main">
      @if ($hiLabel)
        <a class="inline-flex items-center gap-2 rounded-full bg-lav px-3.5 py-1.5 font-medium text-bluetext hover:bg-blue hover:text-blueink transition-colors" href="{{ $hiUrl }}"><span class="w-2 h-2 rounded-full bg-blue" aria-hidden="true"></span>{{ $hiLabel }}</a>
      @endif
      @if ($showPartner)<a class="hover:text-bluetext" href="/become-a-partner">{{ $partnerLabel }}</a>@endif
      <a class="hover:text-bluetext" href="/#contact">{{ $conLabel }}</a>
    </nav>
    <div class="flex items-center gap-1 md:gap-2">
      @if ($storeIn)<form method="POST" action="{{ route('partner.logout') }}">@csrf<button type="submit" class="btn btn-sm inline-flex items-center justify-center bg-blue text-blueink hover:bg-ink hover:text-paper cursor-pointer">Log out</button></form>@endif
      @if ($showCta)<a href="{{ $ctaUrl }}" class="btn btn-sm relative inline-flex items-center justify-center bg-blue text-blueink hover:bg-ink hover:text-paper before:absolute before:-inset-y-1.5 before:-inset-x-1 md:before:hidden">{{ $ctaLabel }}</a>@endif
      <details class="md:hidden relative">
        <summary class="list-none cursor-pointer w-11 h-11 rounded-full flex items-center justify-center text-ink hover:bg-lav" aria-label="Menu">
          <x-icon name="menu-01" size="text-[24px]" />
        </summary>
        <div class="absolute right-0 mt-3 w-60 rounded-2xl border border-line bg-paper p-2 shadow-xl flex flex-col text-[16px] font-medium">
          @if ($hiLabel)
            <a class="px-4 py-3 rounded-xl hover:bg-lav text-bluetext font-medium" href="{{ $hiUrl }}">{{ $hiLabel }}</a>
          @endif
          @if ($showPartner)<a class="px-4 py-3 rounded-xl hover:bg-lav" href="/become-a-partner">{{ $partnerLabel }}</a>@endif
          <a class="px-4 py-3 rounded-xl hover:bg-lav" href="/#contact">{{ $conLabel }}</a>
          @if ($storeIn)<form method="POST" action="{{ route('partner.logout') }}" class="mt-1">@csrf<button type="submit" class="btn btn-sm !h-11 w-full inline-flex items-center justify-center bg-blue text-blueink cursor-pointer">Log out</button></form>@endif
          @if ($showCta)<a class="btn btn-sm mt-1 !h-11 inline-flex items-center justify-center bg-blue text-blueink" href="{{ $ctaUrl }}">{{ $ctaLabel }}</a>@endif
        </div>
      </details>
    </div>
  </div>
</header>
