@props(['reviews' => collect()])

@if ($reviews->isNotEmpty())
@php
    $avgRating = round($reviews->avg('rating'), 1);
    $row1 = $reviews->values();
    $row2 = $reviews->reverse()->values();
@endphp
<section id="reviews" class="border-t border-line bg-paper py-16 md:py-24 overflow-hidden" aria-label="Client reviews">
  <div class="max-w-site mx-auto px-5 md:px-8 mb-10 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
    <div>
      <span class="inline-flex items-center gap-1.5 rounded-full bg-lav text-bluetext px-3.5 py-1 text-xs font-display font-semibold mb-3">
        <x-icon name="star" size="text-[15px]" />
        <span>{{ $avgRating }} / 5 from {{ $reviews->count() }} clients</span>
      </span>
      <h2 class="font-display font-semibold text-[32px] md:text-[44px] leading-[1.06] tracking-[-0.02em]">What our clients say</h2>
    </div>
    <p class="text-mute text-sm sm:text-base max-w-md">Hover over any card to pause and read. Built for medical stores, hospitals, salons, coaching centres and e-commerce brands.</p>
  </div>

  {{-- Row 1: Forward Infinite Marquee --}}
  <div class="marquee overflow-hidden py-2">
    <div class="marquee-track hover:[animation-play-state:paused]">
      @for ($dup = 0; $dup < 2; $dup++)
        <div class="flex items-stretch gap-5 pr-5 shrink-0 {{ $dup === 1 ? 'marquee-dup' : '' }}" @if($dup === 1) aria-hidden="true" @endif>
          @foreach ($row1 as $rev)
            <article class="w-[310px] sm:w-[370px] shrink-0 rounded-[24px] border border-line bg-lav/45 hover:bg-paper hover:border-blue transition-all duration-300 p-6 flex flex-col justify-between gap-4">
              <div class="space-y-3">
                <div class="flex items-center justify-between gap-2">
                  <div class="flex items-center gap-0.5 text-amber-500" aria-label="{{ $rev->rating }} out of 5 stars">
                    @for ($s = 1; $s <= 5; $s++)
                      <x-icon name="star" size="text-[17px]" class="{{ $s <= $rev->rating ? 'text-amber-500' : 'text-line' }}" />
                    @endfor
                  </div>
                  <span class="rounded-full bg-paper border border-line px-2.5 py-0.5 text-[11px] font-display font-semibold text-bluetext">{{ $rev->industry }}</span>
                </div>
                <p class="text-[15px] leading-relaxed text-ink">“{{ $rev->review_text }}”</p>
              </div>
              <div class="flex items-center gap-3 pt-3 border-t border-line/70">
                @if ($rev->avatar_path)
                  <img src="{{ $rev->avatar_path }}" alt="{{ $rev->client_name }}" class="w-10 h-10 rounded-full object-cover border border-line shrink-0">
                @else
                  <span class="w-10 h-10 rounded-full bg-blue text-blueink font-display font-semibold text-sm grid place-items-center shrink-0">
                    {{ strtoupper(substr($rev->client_name, 0, 2)) }}
                  </span>
                @endif
                <div class="min-w-0">
                  <b class="block font-display text-sm font-semibold text-ink truncate">{{ $rev->client_name }}</b>
                  <span class="block text-xs text-mute truncate">{{ $rev->business_name }}</span>
                </div>
              </div>
            </article>
          @endforeach
        </div>
      @endfor
    </div>
  </div>

  {{-- Row 2: Reverse Infinite Marquee (Desktop md+) --}}
  <div class="hidden md:block marquee overflow-hidden py-2 mt-3">
    <div class="marquee-track-rev hover:[animation-play-state:paused]">
      @for ($dup = 0; $dup < 2; $dup++)
        <div class="flex items-stretch gap-5 pr-5 shrink-0 {{ $dup === 1 ? 'marquee-dup' : '' }}" @if($dup === 1) aria-hidden="true" @endif>
          @foreach ($row2 as $rev)
            <article class="w-[370px] shrink-0 rounded-[24px] border border-line bg-lav/45 hover:bg-paper hover:border-blue transition-all duration-300 p-6 flex flex-col justify-between gap-4">
              <div class="space-y-3">
                <div class="flex items-center justify-between gap-2">
                  <div class="flex items-center gap-0.5 text-amber-500">
                    @for ($s = 1; $s <= 5; $s++)
                      <x-icon name="star" size="text-[17px]" class="{{ $s <= $rev->rating ? 'text-amber-500' : 'text-line' }}" />
                    @endfor
                  </div>
                  <span class="rounded-full bg-paper border border-line px-2.5 py-0.5 text-[11px] font-display font-semibold text-bluetext">{{ $rev->industry }}</span>
                </div>
                <p class="text-[15px] leading-relaxed text-ink">“{{ $rev->review_text }}”</p>
              </div>
              <div class="flex items-center gap-3 pt-3 border-t border-line/70">
                @if ($rev->avatar_path)
                  <img src="{{ $rev->avatar_path }}" alt="{{ $rev->client_name }}" class="w-10 h-10 rounded-full object-cover border border-line shrink-0">
                @else
                  <span class="w-10 h-10 rounded-full bg-blue text-blueink font-display font-semibold text-sm grid place-items-center shrink-0">
                    {{ strtoupper(substr($rev->client_name, 0, 2)) }}
                  </span>
                @endif
                <div class="min-w-0">
                  <b class="block font-display text-sm font-semibold text-ink truncate">{{ $rev->client_name }}</b>
                  <span class="block text-xs text-mute truncate">{{ $rev->business_name }}</span>
                </div>
              </div>
            </article>
          @endforeach
        </div>
      @endfor
    </div>
  </div>
</section>
@endif

