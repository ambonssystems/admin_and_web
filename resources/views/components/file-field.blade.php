{{-- File input used by every store and partner form: the name above, what is accepted in small green text below.
     With "square": a 1:1 box that shows the picture (saved or just chosen) and an Upload button under it. --}}
@props(['name', 'label', 'hint' => '', 'accept' => '.jpg,.jpeg,.png,.webp', 'square' => false, 'preview' => null, 'ratio' => 'aspect-square', 'fit' => 'object-contain', 'compact' => false])
@php $id = 'f-' . $name . '-' . \Illuminate\Support\Str::random(4); @endphp
<div {{ $attributes->only('class')->merge(['class' => 'grid gap-1.5 content-start']) }}>
    @if ($square)
        @if ($compact)
            <div class="flex items-center justify-between gap-3"><span class="text-sm font-medium text-mute">{{ $label }}</span><label for="{{ $id }}" class="btn btn-sm border border-line bg-paper text-ink hover:border-blue cursor-pointer">Upload</label></div>
        @else
            <span class="text-sm font-medium text-mute text-center">{{ $label }}</span>
        @endif
        <label for="{{ $id }}" class="{{ $ratio }} w-full rounded-2xl bg-lav/50 grid place-items-center overflow-hidden cursor-pointer hover:bg-lav">
            <img data-preview="{{ $id }}" alt="" @if ($preview) src="{{ $preview }}" @else hidden @endif class="w-full h-full {{ $fit }}">
            <span data-empty="{{ $id }}" @if ($preview) hidden @endif class="text-mute"><x-icon name="image-add-02" size="text-[34px]" /></span>
        </label>
        <input id="{{ $id }}" type="file" name="{{ $name }}" accept="{{ $accept }}" aria-label="{{ $label }}" {{ $attributes->except('class') }} class="sr-only">
        @unless ($compact)<label for="{{ $id }}" class="btn btn-sm justify-self-center border border-line bg-paper text-ink hover:border-blue cursor-pointer">Upload</label>@endunless
        @once
            <script>
            document.addEventListener('change', function (e) {
              var i = e.target; if (i.type !== 'file' || !i.id) return;
              var img = document.querySelector('[data-preview="' + i.id + '"]'); if (!img || !i.files[0]) return;
              img.src = URL.createObjectURL(i.files[0]); img.hidden = false;
              document.querySelector('[data-empty="' + i.id + '"]').hidden = true;
            });
            </script>
        @endonce
    @else
        <label class="grid gap-1.5 text-sm font-medium text-mute"><span>{{ $label }}</span>
            <input type="file" name="{{ $name }}" accept="{{ $accept }}" {{ $attributes->except('class') }} class="h-[46px] rounded-2xl border border-line bg-lav/40 px-4 pt-2.5 text-sm text-ink focus:border-blue focus:outline-none w-full"></label>
    @endif
    @if ($hint)<small class="text-[11px] text-success {{ $square ? 'text-center' : '' }}">{{ $hint }}</small>@endif
    {{ $slot }}
</div>
