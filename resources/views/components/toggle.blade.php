@props(['label' => 'Show on website', 'checked' => true])

<label class="inline-flex items-center gap-2.5 cursor-pointer select-none">
    <span class="text-xs font-semibold text-mute">{{ $label }}</span>
    <span class="relative inline-flex items-center">
        <input type="checkbox" @checked($checked) {{ $attributes->merge(['class' => 'peer sr-only']) }}>
        <span class="w-11 h-6 rounded-full bg-line peer-checked:bg-blue transition-colors duration-200 block"></span>
        <span class="absolute left-0.5 top-0.5 w-5 h-5 rounded-full bg-white shadow-sm transition-transform duration-200 peer-checked:translate-x-5"></span>
    </span>
</label>

