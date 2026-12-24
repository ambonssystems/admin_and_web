{{-- "Return" empties an expiring batch; otherwise "+10" restocks. --}}
<form method="post" action="{{ route('store.stock.quantity', $p->id) }}">
    @csrf
    @if ($p->expiry && $p->expiry->lte(today()->addDays(\App\Models\StoreProduct::EXPIRY_DAYS)) && $p->qty !== 0)
        <button type="submit" name="set" value="0" onclick="return confirm('Mark this stock as returned? The quantity becomes 0.')" class="btn !min-h-[38px] text-sm border border-line bg-paper text-ink hover:border-blue">Return</button>
    @else
        <button type="submit" name="delta" value="10" class="btn !min-h-[38px] text-sm border border-line bg-paper text-ink hover:border-blue">+10</button>
    @endif
</form>
