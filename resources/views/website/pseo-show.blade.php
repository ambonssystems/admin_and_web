@php $brand = $site->brand ?? []; $contact = $site->contact_section ?? []; @endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $page->meta_title ?: $page->headline }}</title>
<meta name="description" content="{{ $page->meta_description ?: $page->subheadline }}">
@if (!empty($brand['favicon_url']))<link rel="icon" href="{{ $brand['favicon_url'] }}">@endif
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Nunito:wght@900&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://use.hugeicons.com/font/icons.css">
@vite(['resources/css/app.css', 'resources/js/app.js'])
@include('partials.marketing-head')
</head>
<body class="bg-paper text-ink font-body antialiased">
<header class="hdr sticky top-0 z-40 border-b border-line">
  <div class="max-w-site mx-auto px-5 md:px-8 h-[72px] flex items-center justify-between">
    <a href="/" class="flex flex-col leading-none text-blue">
      <span class="font-logo text-[26px]">{{ $brand['wordmark'] ?? 'AMBONS' }}</span>
      <span class="font-display font-semibold text-[12px] text-ink mt-[2px]">{{ $brand['submark'] ?? 'Systems' }}</span>
    </a>
    <a href="/#contact" data-track="demo_btn" class="btn bg-blue text-blueink !min-h-[42px] !px-5 text-sm">Book Free Demo</a>
  </div>
</header>

<section class="sheet border-b border-line">
  <div class="max-w-site mx-auto px-5 md:px-8 py-16 md:py-24 max-w-4xl">
    <div class="inline-flex items-center gap-2 rounded-full bg-lav text-bluetext px-3.5 py-1 text-xs font-bold mb-4">
      <i class="hgi-stroke hgi-location-01 text-[15px]"></i>
      <span>{{ $page->city }} · {{ $page->industry }}</span>
    </div>
    <h1 class="font-display font-extrabold text-[36px] md:text-[54px] leading-[1.04] tracking-tight">{{ $page->headline }}</h1>
    <p class="mt-5 text-lg text-mute max-w-2xl">{{ $page->subheadline }}</p>
    <div class="mt-8 flex flex-wrap gap-3">
      <a href="https://wa.me/{{ preg_replace('/\D/', '', $contact['phone'] ?? '918884560800') }}?text={{ urlencode('Hi Ambons! Interested in ' . $page->industry . ' in ' . $page->city) }}" target="_blank" rel="noopener" data-track="whatsapp_btn" class="btn bg-blue text-blueink">
        <i class="hgi-stroke hgi-whatsapp text-[20px]"></i><span>WhatsApp Us</span>
      </a>
      <a href="tel:{{ preg_replace('/\s+/', '', $contact['phone'] ?? '+918884560800') }}" data-track="call_btn" class="btn border-2 border-ink bg-paper">
        <i class="hgi-stroke hgi-call text-[18px]"></i><span>Call {{ $contact['phone'] ?? '+91 88845 60800' }}</span>
      </a>
    </div>
  </div>
</section>

@if (!empty($page->highlights))
<section class="max-w-site mx-auto px-5 md:px-8 py-14">
  <h2 class="font-display font-extrabold text-2xl mb-6">Included for {{ $page->city }} businesses</h2>
  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
    @foreach ($page->highlights as $hl)
      <div class="rounded-[22px] bg-lav p-5 flex items-start gap-3">
        <span class="w-9 h-9 rounded-full bg-blue text-blueink grid place-items-center shrink-0"><i class="hgi-stroke hgi-tick-02 text-[18px]"></i></span>
        <p class="font-display font-bold text-sm pt-1.5">{{ $hl }}</p>
      </div>
    @endforeach
  </div>
</section>
@endif
</body>
</html>

