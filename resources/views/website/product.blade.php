@php $brand = $site->brand ?? []; $theme = $site->theme ?? []; @endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $product['name'] }} | Ambons Systems</title>
<meta name="description" content="{{ $product['text'] }}">
<link rel="canonical" href="{{ route('products.show', $product['slug']) }}">
@if (!empty($brand['favicon_url']))<link rel="icon" href="{{ $brand['favicon_url'] }}">@endif
@include('partials.fonts')
@vite(['resources/css/app.css', 'resources/js/app.js'])
@include('partials.theme-vars')
@include('partials.doodle-flag')
@include('partials.marketing-head')
</head>
<body class="page-col bg-paper text-ink font-body antialiased">
@include('partials.site-header')

<main class="max-w-site mx-auto px-5 md:px-8 py-14 md:py-20">
  <a href="/#products" class="text-sm text-bluetext hover:underline">All products</a>
  <div class="mt-6 grid lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)] gap-10 items-start">
    <div>
      <h1 class="font-display font-semibold text-[34px] md:text-[44px] leading-[1.06] tracking-[-0.02em]">{{ $product['name'] }}</h1>
      <p class="mt-4 text-[17px] text-mute">{{ $product['text'] }}</p>
      <h2 class="mt-8 font-display font-semibold text-[20px]">What your website has</h2>
      <ul class="mt-3 grid gap-2 text-[15px] text-mute list-disc pl-5">
        <li>Drug licence and registered pharmacist details</li>
        <li>Medicine stock and prices that customers can search</li>
        <li>Your store QR code, phone number and directions</li>
        <li>English and Hindi</li>
      </ul>
      <div class="mt-8 flex flex-wrap gap-3">
        <a href="{{ $product['demo'] }}" target="_blank" rel="noopener" class="btn bg-blue text-blueink hover:bg-ink hover:text-paper">Open live demo</a>
        <a href="/#contact" class="btn border border-ink bg-paper hover:bg-ink hover:text-paper">Contact us</a>
      </div>
    </div>
    <div class="rounded-[28px] border border-line bg-lav p-4">
      <img src="{{ $product['image'] }}" alt="{{ $product['name'] }}" class="w-full rounded-[18px] border border-line">
    </div>
  </div>
</main>
</body>
</html>
