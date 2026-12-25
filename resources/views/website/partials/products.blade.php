{{-- Our products: the demo store shown live, and three ready designs as thumbnails. Admin > Website Builder turns a design off. --}}
@php
    $designs = \App\Models\DemoTheme::where('is_enabled', true)->orderByDesc('is_default')->orderBy('position')->orderBy('id')->get()
        ->filter(fn ($t) => is_file(public_path("theme-thumbs/{$t->folder}.webp")))->take(3);
@endphp
@if ($designs->isNotEmpty())
<section id="products" class="border-t border-line pt-10 pb-4 md:pt-14">
  <div class="max-w-site mx-auto px-5 md:px-8">
    <h2 class="font-display font-semibold text-[34px] md:text-[44px] leading-[1.05] tracking-[-0.02em]">Our products</h2>
    <p class="mt-4 text-[17px] text-mute max-w-[34rem]">Medical store website, live. Scroll inside it, or open a design below.</p>
    {{-- a desktop-width page scaled to half --}}
    <div class="mt-8 rounded-[28px] border-2 border-ink overflow-hidden bg-paper h-[420px] relative">
      <iframe src="{{ url('/demo/medical-store') }}" title="Live demo of the medical store website" loading="lazy" class="absolute top-0 left-0 w-[200%] h-[200%] origin-top-left scale-50 border-0"></iframe>
    </div>
    <ul class="mt-5 grid sm:grid-cols-3 gap-5">
      @foreach ($designs as $t)
        <li><a href="{{ url($t->is_default ? '/demo/medical-store' : "/demo-themes/medical-store/{$t->folder}/") }}" target="_blank" rel="noopener" class="block rounded-[24px] border border-line overflow-hidden bg-paper hover:border-blue">
          <img src="{{ asset("theme-thumbs/{$t->folder}.webp") }}" alt="" loading="lazy" class="w-full aspect-[16/10] object-cover object-top">
          <span class="block px-4 py-3 font-display font-medium text-[15px]">{{ $t->is_default ? 'Ambons demo store' : $t->name }}</span></a></li>
      @endforeach
    </ul>
  </div>
</section>
@endif
