@php
    $brand = $site->brand ?? [];
    $articleSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'Article',
        'headline' => $blog->meta_title ?: $blog->title,
        'description' => $blog->meta_description ?: $blog->excerpt,
        'image' => $blog->featured_image ? url($blog->featured_image) : null,
        'datePublished' => $blog->published_at?->toIso8601String(),
        'author' => ['@type' => 'Organization', 'name' => 'Ambons Systems'],
    ];
    $faqs = $blog->faq_json ?? [];
    $faqSchema = !empty($faqs) ? [
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => collect($faqs)->map(fn ($f) => [
            '@type' => 'Question',
            'name' => $f['q'] ?? '',
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a'] ?? ''],
        ])->values()->all(),
    ] : null;
    $isHtml = str_contains($blog->content, '<p') || str_contains($blog->content, '<h2') || str_contains($blog->content, '<div') || str_contains($blog->content, '<figure');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $blog->meta_title ?: $blog->title }} | Ambons Systems</title>
<meta name="description" content="{{ $blog->meta_description ?: $blog->excerpt }}">
@if (!empty($brand['favicon_url']))<link rel="icon" href="{{ $brand['favicon_url'] }}">@endif
@include('partials.fonts')
@vite(['resources/css/app.css', 'resources/js/app.js'])
@include('partials.theme-vars')
@include('partials.doodle-flag')
<script type="application/ld+json">{!! json_encode($articleSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@if ($faqSchema)
<script type="application/ld+json">{!! json_encode($faqSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endif
@include('partials.marketing-head')
</head>
<body class="page-col bg-paper text-ink font-body antialiased">
@include('partials.site-header')

<article class="max-w-3xl mx-auto px-5 py-12 space-y-6">
  <div class="flex items-center gap-3 text-xs font-semibold">
    <span class="rounded-full bg-lav text-bluetext px-3 py-1">{{ $blog->category }}</span>
    <span class="text-mute">{{ $blog->published_at?->format('d M Y') }}</span>
  </div>
  <h1 class="font-display font-semibold text-[34px] md:text-[46px] leading-[1.08] tracking-tight">{{ $blog->title }}</h1>
  @if ($blog->excerpt)
    <p class="text-xl text-mute leading-relaxed">{{ $blog->excerpt }}</p>
  @endif

  @if ($blog->featured_image)
    <figure class="my-6">
      <img src="{{ $blog->featured_image }}" alt="{{ $blog->title }}" class="w-full rounded-[24px] border border-line object-cover max-h-[460px]">
    </figure>
  @endif

  <div id="publicBlogBody" class="blog-prose pt-5 border-t border-line">
    @if ($isHtml)
      {!! \App\Services\HtmlSanitizer::clean($blog->content, true) !!}
    @else
      @foreach (preg_split('/\R{2,}/', trim($blog->content)) as $para)
        <p>{{ $para }}</p>
      @endforeach
    @endif
  </div>

  @if (!empty($faqs))
    <section class="rounded-[24px] bg-lav p-6 space-y-4 mt-8">
      <h2 class="font-display font-semibold text-2xl">Frequently Asked Questions</h2>
      @foreach ($faqs as $faq)
        <div class="rounded-2xl bg-paper border border-line p-4">
          <h3 class="font-display font-semibold text-base">{{ $faq['q'] ?? '' }}</h3>
          <p class="text-sm text-mute mt-1">{{ $faq['a'] ?? '' }}</p>
        </div>
      @endforeach
    </section>
  @endif

  <div class="pt-6 border-t border-line flex items-center justify-between flex-wrap gap-3">
    <div class="flex items-center gap-2">
      <span class="text-xs font-semibold text-mute">Share:</span>
      <a href="https://wa.me/?text={{ urlencode($blog->title . ' ' . url('/blog/' . $blog->slug)) }}" target="_blank" rel="noopener" data-track="whatsapp_btn" class="inline-flex items-center gap-1.5 rounded-full border border-line px-3.5 py-1.5 text-xs font-semibold hover:border-blue">
        <i class="hgi-stroke hgi-whatsapp text-[16px]"></i>WhatsApp
      </a>
    </div>
    <a href="/#contact" data-track="demo_btn" class="btn bg-blue text-blueink">Start a project with Ambons</a>
  </div>
</article>

{{-- 1-Click Copy Button Handler for all Command / Code Blocks --}}
<script>
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('#publicBlogBody .cmd-block').forEach((blk) => {
    blk.querySelectorAll('[contenteditable]').forEach((el) => el.removeAttribute('contenteditable'));
    let btn = blk.querySelector('.cmd-copy-btn');
    if (!btn) {
      const head = blk.querySelector('.cmd-head');
      if (head) {
        btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'cmd-copy-btn';
        btn.innerHTML = '<i class="hgi-stroke hgi-copy-01 text-[14px]"></i><span>Copy</span>';
        head.appendChild(btn);
      }
    }
    if (btn) {
      btn.addEventListener('click', async () => {
        const code = blk.querySelector('pre')?.innerText || '';
        try {
          await navigator.clipboard.writeText(code.trim());
          btn.innerHTML = '<i class="hgi-stroke hgi-tick-02 text-[14px]"></i><span>Copied!</span>';
          setTimeout(() => { btn.innerHTML = '<i class="hgi-stroke hgi-copy-01 text-[14px]"></i><span>Copy</span>'; }, 1800);
        } catch {}
      });
    }
  });
});
</script>
</body>
</html>
