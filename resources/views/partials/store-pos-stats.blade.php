{{-- Sales and stock at a glance. $pos comes from StorePosController::summary(). --}}
@php
    $card = 'rounded-[24px] border border-line bg-paper p-6';
    $max = max(1, max(array_column($pos['days'], 'sum')));
@endphp
<div class="grid gap-4 grid-cols-2 xl:grid-cols-4">
    @foreach ([
        ['Sales today', '₹' . number_format($pos['today']), $pos['billsToday'] . ($pos['billsToday'] === 1 ? ' bill' : ' bills'), route('store.bills')],
        ['Stock value at MRP', '₹' . number_format($pos['value']), $pos['medicines'] . ' medicines', route('store.stock')],
        ['Low stock', $pos['low'] + $pos['out'], $pos['out'] . ' out of stock', route('store.alerts', ['tab' => 'low'])],
        ['Expiring in 90 days', $pos['expiring'], $pos['expired'] . ' already expired', route('store.alerts', ['tab' => 'expiry'])],
    ] as [$label, $value, $note, $url])
        <a href="{{ $url }}" class="{{ $card }} block"><p class="text-sm text-mute">{{ $label }}</p><p class="font-display font-semibold text-[28px]">{{ $value }}</p><p class="text-xs text-mute">{{ $note }}</p></a>
    @endforeach
</div>
<div class="grid lg:grid-cols-2 gap-4 items-stretch">
    <div class="{{ $card }} grid gap-4 content-start">
        <div class="flex items-center justify-between gap-3"><h2 class="font-display font-medium text-[17px]">Sales, last 7 days</h2><span class="text-xs text-mute">₹{{ number_format(array_sum(array_column($pos['days'], 'sum'))) }} this week</span></div>
        <div class="grid grid-cols-7 gap-2 h-44 items-end">
            @foreach ($pos['days'] as $d)
                <div class="h-full flex flex-col justify-end items-center gap-1 text-xs text-mute"><span>{{ $d['sum'] ? '₹' . number_format($d['sum']) : '' }}</span><span class="w-full rounded-xl {{ $loop->last ? 'bg-blue' : 'bg-lav' }}" style="height: {{ max(3, round($d['sum'] / $max * 75)) }}%"></span><span>{{ $d['label'] }}</span></div>
            @endforeach
        </div>
    </div>
    <div class="{{ $card }} grid gap-3 content-start">
        <h2 class="font-display font-medium text-[17px]">Latest activity</h2>
        @forelse ($pos['activity'] as $a)
            <div class="flex items-center gap-3 text-sm"><x-icon :name="$a['icon']" class="text-bluetext" /><span class="min-w-0 flex-1 text-ink">{{ $a['text'] }}</span><span class="text-xs text-mute whitespace-nowrap">{{ $a['at']->diffForHumans(short: true) }}</span></div>
        @empty
            <p class="text-sm text-mute">Nothing yet.</p>
        @endforelse
    </div>
    @foreach ([['Running low', $pos['running'], 'low'], ['Expiring soon', $pos['soon'], 'expiry']] as [$title, $rows, $tab])
        <div class="{{ $card }} grid gap-3 content-start">
            <div class="flex items-center justify-between gap-3"><h2 class="font-display font-medium text-[17px]">{{ $title }}</h2><a href="{{ route('store.alerts', ['tab' => $tab]) }}" class="text-sm text-bluetext">See all</a></div>
            @forelse ($rows as $p)
                <div class="flex items-center gap-3 text-sm">
                    <div class="min-w-0 flex-1"><p class="text-ink">{{ $p->name }}</p><p class="text-xs text-mute">{{ $tab === 'low' ? ($p->status === 2 ? 'Out of stock' : $p->qty . ' left') : ($p->isExpired() ? 'Expired ' : 'Expires ') . $p->expiry->format('M Y') . ($p->batch ? ' · Batch ' . $p->batch : '') }}</p></div>
                    @include('partials.stock-action')
                </div>
            @empty
                <p class="text-sm text-mute">Nothing here.</p>
            @endforelse
        </div>
    @endforeach
</div>
<p class="text-sm text-mute">{{ $pos['updated'] ? 'Website stock list: updated ' . $pos['updated']->diffForHumans() . '. FSDA asks for a weekly update.' : 'Website stock list: no medicines added yet.' }}</p>
