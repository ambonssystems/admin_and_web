@props(['brands' => collect()])

@if ($brands->isNotEmpty())
<section class="border-b border-line bg-paper overflow-hidden py-10 md:py-12" aria-label="Trusted by businesses">
  <div class="max-w-site mx-auto px-5 md:px-8 mb-6 flex items-center justify-between gap-4 flex-wrap">
    <p class="text-xs font-display font-semibold uppercase tracking-[0.12em] text-mute flex items-center gap-2">
      <x-icon name="building-02" size="text-[16px]" class="text-bluetext" />
      <span>Trusted by growing businesses across India</span>
    </p>
  </div>

  <div class="marquee overflow-hidden">
    <div class="marquee-track group hover:[animation-play-state:paused]">
      @for ($dup = 0; $dup < 2; $dup++)
        <ul class="flex items-center gap-8 md:gap-12 pr-8 md:pr-12 shrink-0 {{ $dup === 1 ? 'marquee-dup' : '' }}" @if($dup === 1) aria-hidden="true" @endif>
          @foreach ($brands as $brand)
            <li class="shrink-0">
              @if ($brand->website_url)
                <a href="{{ $brand->website_url }}" target="_blank" rel="noopener" title="{{ $brand->name }}" class="block px-4 py-2.5 rounded-2xl border border-transparent hover:border-line hover:bg-lav/40 transition-all duration-300">
                  <img src="{{ $brand->logo_path }}"{!! \App\Services\Media::srcsetAttr($brand->logo_path, 44) !!} alt="{{ $brand->name }}" loading="lazy" class="h-10 sm:h-11 w-auto max-w-[180px] object-contain grayscale opacity-70 hover:grayscale-0 hover:opacity-100 transition-all duration-300">
                </a>
              @else
                <div class="px-4 py-2.5 rounded-2xl border border-transparent hover:border-line hover:bg-lav/40 transition-all duration-300">
                  <img src="{{ $brand->logo_path }}"{!! \App\Services\Media::srcsetAttr($brand->logo_path, 44) !!} alt="{{ $brand->name }}" loading="lazy" class="h-10 sm:h-11 w-auto max-w-[180px] object-contain grayscale opacity-70 hover:grayscale-0 hover:opacity-100 transition-all duration-300">
                </div>
              @endif
            </li>
          @endforeach
        </ul>
      @endfor
    </div>
  </div>
</section>
@endif

