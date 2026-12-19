@php
    $brand = $site->brand ?? [];
    $pageTitle = $customPage->title ?? ($doc['title'] ?? 'Policy');
    $metaTitle = $customPage->meta_title ?? $pageTitle;
    $metaDesc = $customPage->meta_description ?? '';
    $updated = isset($customPage) ? $customPage->updated_at->format('d M Y') : ($doc['updated'] ?? 'December 2026');
    $blocks = isset($customPage) ? preg_split('/\R{2,}/', trim($customPage->content)) : [];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $metaTitle }}</title>
@if ($metaDesc)<meta name="description" content="{{ $metaDesc }}">@endif
@if (!empty($brand['favicon_url']))<link rel="icon" href="{{ $brand['favicon_url'] }}">@endif
@include('partials.fonts')
@vite(['resources/css/app.css', 'resources/js/app.js'])
@include('partials.theme-vars')
@include('partials.doodle-flag')
@include('partials.marketing-head')
</head>
<body class="page-col bg-paper text-ink font-body antialiased">
@include('partials.site-header')

<main class="max-w-3xl mx-auto px-5 py-14 space-y-8">
  <div class="border-b border-line pb-6">
    <span class="inline-block rounded-full bg-lav text-bluetext px-3 py-1 text-xs font-semibold mb-3">Last updated: {{ $updated }}</span>
    <h1 class="font-display font-semibold text-[34px] md:text-[44px] leading-tight">{{ $pageTitle }}</h1>
  </div>

  <div class="space-y-5">
    @foreach ($blocks as $block)
      @php
        $lines = preg_split('/\R/', trim($block), 2);
        $hasHeading = count($lines) === 2 && strlen($lines[0]) <= 100;
      @endphp
      <section class="rounded-[22px] border border-line bg-paper p-6 space-y-2">
        @if ($hasHeading)
          <h2 class="font-display font-semibold text-lg text-ink">{{ $lines[0] }}</h2>
          <p class="text-[15px] leading-relaxed text-mute whitespace-pre-line">{{ $lines[1] }}</p>
        @else
          <p class="text-[15px] leading-relaxed text-mute whitespace-pre-line">{{ $block }}</p>
        @endif
      </section>
    @endforeach
  </div>
</main>
</body>
</html>
