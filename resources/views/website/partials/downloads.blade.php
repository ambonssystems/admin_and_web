{{-- Our projects offered as Zip files (not the store designs), uploaded in Admin > Website Builder. Only the real download count is shown. --}}
@php $files = \App\Models\Download::latest('id')->get(); @endphp
@if ($files->isNotEmpty())
<section id="downloads" class="border-t border-line py-14 md:py-20 mt-10">
  <div class="max-w-site mx-auto px-5 md:px-8">
    <h2 class="font-display font-semibold text-[34px] md:text-[44px] leading-[1.05] tracking-[-0.02em]">Digital store</h2>
    <ul class="mt-8 grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
      @foreach ($files as $file)
        <li class="rounded-[24px] border border-line bg-paper p-6 flex flex-col gap-3">
          <div class="flex items-start justify-between gap-3"><h3 class="font-display font-semibold text-[19px] leading-tight">{{ $file->title }}</h3><span class="shrink-0 rounded-full bg-lav text-bluetext px-3 py-1 text-xs font-medium">{{ $file->price > 0 ? '₹' . number_format($file->price) : 'Free' }}</span></div>
          @if ($file->description)<p class="text-[15px] text-mute">{{ $file->description }}</p>@endif
          <div class="mt-auto flex items-center justify-between gap-3 pt-2">
            <span class="text-xs text-mute">{{ number_format($file->downloads) }} {{ $file->downloads === 1 ? 'download' : 'downloads' }}</span>
            @if (!$file->is_enabled)<button type="button" disabled class="btn btn-sm bg-lav text-mute cursor-default">Download</button>
            @elseif ($file->price > 0)<a href="#contact" class="btn btn-sm border border-line bg-paper text-ink hover:border-blue">Ask to buy</a>
            @else<a href="{{ route('downloads.get', $file) }}" class="btn btn-sm bg-blue text-blueink hover:bg-ink hover:text-paper">Download</a>@endif
          </div>
        </li>
      @endforeach
    </ul>
  </div>
</section>
@endif
