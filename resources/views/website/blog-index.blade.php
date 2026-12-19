@php $brand = $site->brand ?? []; $theme = $site->theme ?? []; @endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Blog &amp; Engineering Guides | {{ ucfirst(strtolower($brand['wordmark'] ?? 'AMBONS')) }} {{ $brand['submark'] ?? 'Systems' }}</title>
<meta name="description" content="Practical guides on websites, e-commerce, mobile apps and business platforms from Ambons Systems.">
@if (!empty($brand['favicon_url']))<link rel="icon" href="{{ $brand['favicon_url'] }}">@endif
@include('partials.fonts')
@vite(['resources/css/app.css', 'resources/js/app.js'])
@include('partials.theme-vars')
@include('partials.doodle-flag')
@include('partials.marketing-head')
</head>
<body class="page-col bg-paper text-ink font-body antialiased">
@include('partials.site-header')

<main class="max-w-site mx-auto px-5 md:px-8 py-14 space-y-10">
  <div class="max-w-2xl">
    <span class="inline-block rounded-full bg-lav text-bluetext px-3.5 py-1 text-xs font-semibold mb-3">Ambons Journal</span>
    <h1 class="font-display font-semibold text-[36px] md:text-[52px] leading-[1.06] tracking-tight">Guides &amp; Insights</h1>
    <p class="mt-3 text-mute text-lg">Practical guides on building fast websites, mobile apps and custom software for Indian businesses.</p>
  </div>

  <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
    @forelse ($blogs as $post)
      <article class="card rounded-[24px] border border-line bg-paper overflow-hidden flex flex-col">
        @if ($post->featured_image)
          <a href="/blog/{{ $post->slug }}" class="block aspect-[16/9] overflow-hidden border-b border-line">
            <img src="{{ $post->featured_image }}" alt="{{ $post->title }}" loading="lazy" class="w-full h-full object-cover">
          </a>
        @endif
        <div class="p-6 flex flex-col gap-3 flex-1">
        <div class="flex items-center justify-between text-xs font-semibold">
          <span class="rounded-full bg-lav text-bluetext px-3 py-1">{{ $post->category }}</span>
          <span class="text-mute">{{ $post->published_at?->format('d M Y') }}</span>
        </div>
        <h2 class="font-display font-semibold text-xl leading-snug">
          <a href="/blog/{{ $post->slug }}" class="hover:text-bluetext">{{ $post->title }}</a>
        </h2>
        <p class="text-sm text-mute flex-1">{{ $post->excerpt }}</p>
        <a href="/blog/{{ $post->slug }}" class="inline-flex items-center gap-1.5 text-sm font-display font-semibold text-bluetext pt-2">
          <span>Read article</span>
          <i class="hgi-stroke hgi-arrow-right-01 text-[17px]"></i>
        </a>
        </div>
      </article>
    @empty
      <p class="col-span-full text-mute">No published articles yet.</p>
    @endforelse
  </div>
</main>
</body>
</html>

