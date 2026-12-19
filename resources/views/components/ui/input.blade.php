@props(['type' => 'text'])
{{-- Global input. Password inputs get the show/hide eye automatically (resources/js/ui.js). --}}
<input type="{{ $type }}" {{ $attributes->merge(['class' => 'h-[46px] w-full rounded-2xl border border-line bg-lav/40 px-4 text-base text-ink font-normal focus:border-blue focus:bg-paper focus:outline-none']) }}>
