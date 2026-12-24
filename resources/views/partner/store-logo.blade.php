{{-- The store's own logo in its panel; its name until one is uploaded. --}}
@if ($ps?->logo)<img src="{{ $ps->logo }}" alt="{{ $ps->store_name }}" class="max-h-11 max-w-[170px] object-contain">
@else<span class="block font-display font-semibold text-lg leading-tight truncate max-w-[170px]">{{ $ps?->store_name ?? 'My store' }}</span>@endif
