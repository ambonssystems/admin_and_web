@props(['brand' => [], 'maxH' => 46, 'maxW' => 220, 'wordSize' => 27, 'fallbackSlogan' => null, 'objectLeft' => false])
@php
    $sg = \App\Services\BrandSlogan::config($brand);
    $img = $brand['logo_url'] ?? '';
    $text = $img ? $sg['text'] : ($fallbackSlogan ?? $sg['text']);
    $show = $sg['show'] && $text !== '';
    $h = min($maxH, (int) ($brand['logo_height'] ?? 36));
    $slogan = $show ? '<span style="display:block;width:0;min-width:100%;text-align:' . $sg['align'] . ';font-size:' . $sg['size'] . 'px;line-height:1.2;font-weight:500;letter-spacing:' . $sg['spacing'] . ';color:' . $sg['color'] . ';white-space:nowrap;overflow:hidden;text-overflow:ellipsis" class="font-display">' . e($text) . '</span>' : '';
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex flex-col leading-none max-w-full']) }} style="gap:3px">
    @if ($show && $sg['position'] === 'above'){!! $slogan !!}@endif
    @if ($img || !empty($brand['footer_logo_url']))
        <x-theme-logo :brand="$brand" surface="page" :height="$h" :max-w="$maxW" />
    @else
        <span class="font-logo tracking-[0.02em] text-blue self-start" style="font-size: {{ $wordSize }}px">{{ $brand['wordmark'] ?? 'AMBONS' }}</span>
    @endif
    @if ($show && $sg['position'] === 'below'){!! $slogan !!}@endif
</span>
