@extends('partner.panel')
@section('title', 'Your stock')
@section('content')
@php
    $field = 'h-[46px] rounded-2xl border border-line bg-lav/40 px-4 text-base text-ink focus:border-blue focus:bg-paper focus:outline-none w-full';
    $lbl = 'grid gap-1.5 text-sm font-medium text-mute content-start';
    $card = 'rounded-[24px] border border-line bg-paper p-6 sm:p-7';
    $v = fn ($k, $d = '') => old($k, $edit->$k ?? $d);
@endphp
<div class="w-full grid gap-5">
    <div class="flex items-start justify-between gap-3 flex-wrap">
        <div>
            <h1 class="font-display font-semibold text-[28px] leading-tight">Your stock</h1>
            <p class="text-mute text-[15px]">{{ $store->store_name }} · {{ $total }}{{ $max ? ' of ' . $max : '' }} {{ $total === 1 && !$max ? 'medicine' : 'medicines' }}. These show on your website.</p>
        </div>
        <div class="flex gap-2 flex-wrap">
            @if ($canAdd)
                <button type="button" data-modal-open="medModal" class="btn btn-sm bg-blue text-blueink hover:bg-ink hover:text-paper">Add medicine</button>
                @if ($excel)
                <button type="button" id="imButton" class="btn btn-sm border border-line bg-paper text-ink hover:border-blue">Import Excel</button>
                <button type="button" id="imTemplate" class="btn btn-sm border border-line bg-paper text-ink hover:border-blue">Sample template</button>
                <input type="file" id="imFile" data-url="{{ route('store.stock.import') }}" accept=".xlsx,.csv" hidden>
                @else<span class="btn btn-sm bg-lav text-mute cursor-default" title="Not in your plan"><x-icon name="square-lock-02" />Excel upload</span>@endif
            @endif
            @if ($excel)<a href="{{ route('store.stock.export') }}" class="btn btn-sm border border-line bg-paper text-ink hover:border-blue">Download Excel</a>@endif
            <a href="{{ route('store.stock.print') }}" target="_blank" rel="noopener" class="btn btn-sm border border-line bg-paper text-ink hover:border-blue">Download PDF</a>
        </div>
    </div>

    <p id="imMsg" role="status" class="text-sm text-danger empty:hidden"></p>
    @if (session('notice'))<div role="status" class="rounded-2xl bg-success/10 text-success text-sm px-4 py-3">{{ session('notice') }}</div>@endif

    @if (!$canAdd)
    <div class="{{ $card }}">
        <h2 class="font-display font-medium text-[17px]">Adding stock is locked</h2>
        <p class="text-sm text-mute mt-1">{{ $store->isClosed() ? 'Your plan has ended. Your stock is kept and comes back when you choose a plan.' : 'Your plan does not include adding stock. Choose a plan that does from your dashboard.' }}</p>
    </div>
    @endif

    @if ($categories->isNotEmpty())
    <nav aria-label="Categories" class="flex gap-2 overflow-x-auto pb-1">
        @foreach (collect(['' => $total])->union($categories) as $name => $n)
            <a href="{{ route('store.stock', array_filter(['cat' => $name, 'q' => $q, 'show' => $show === 'all' ? null : $show, 'sort' => $sort === 'name' ? null : $sort])) }}" @if ($cat === (string) $name) aria-current="true" @endif class="btn btn-sm shrink-0 border {{ $cat === (string) $name ? 'border-blue bg-blue text-blueink' : 'border-line bg-paper text-ink hover:border-blue' }}">{{ $name === '' ? 'All' : $name }} {{ $n }}</a>
        @endforeach
    </nav>
    @endif

    <div class="{{ $card }} grid gap-3">
        <form method="get" class="grid gap-2 xl:grid-cols-[minmax(0,1fr)_200px_200px_auto]">
            @if ($cat !== '')<input type="hidden" name="cat" value="{{ $cat }}">@endif
            <input id="stockSearch" data-scan-submit name="q" type="search" value="{{ $q }}" maxlength="60" placeholder="Search name, salt, batch or scan a barcode" aria-label="Search your stock" class="{{ $field }}">
            <select name="show" data-cs aria-label="Show" class="{{ $field }}">@foreach (['all' => 'All stock', 'low' => 'Low stock', 'out' => 'Out of stock', 'expiry' => 'Expiring in 90 days', 'rx' => 'Prescription only', 'nobarcode' => 'No barcode'] as $k => $t)<option value="{{ $k }}" @selected($show === $k)>{{ $t }}</option>@endforeach</select>
            <select name="sort" data-cs aria-label="Sort by" class="{{ $field }}">@foreach (['name' => 'Name A to Z', 'qty' => 'Lowest stock first', 'expiry' => 'Earliest expiry first', 'mrp' => 'Highest MRP first'] as $k => $t)<option value="{{ $k }}" @selected($sort === $k)>{{ $t }}</option>@endforeach</select>
            <div class="flex gap-2"><button type="submit" class="btn flex-1 border border-line bg-paper text-ink hover:border-blue">Search</button>@if ($store->can('stock_qr_scan'))<button type="button" data-scan="#stockSearch" class="btn border border-line bg-paper text-ink hover:border-blue">Scan</button>@endif</div>
        </form>
        @if ($canAdd && preg_match('/^[A-Za-z0-9-]{6,20}$/', $q) && preg_match('/\d{4}/', $q) && !$items->count())<a href="{{ route('store.stock', ['add' => $q]) }}" class="btn justify-self-start bg-blue text-blueink">Add a medicine with barcode {{ $q }}</a>@endif
        @if ($items->count())
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead><tr class="text-mute">@foreach (['Medicine', 'Category', 'Batch and expiry', 'MRP', 'Stock', 'Status', ''] as $h)<th class="font-medium py-2 pr-4 whitespace-nowrap">{{ $h }}</th>@endforeach</tr></thead>
                <tbody>
                @foreach ($items as $p)
                    <tr class="border-t border-line">
                        <td class="py-3 pr-4 min-w-[220px]"><div class="flex items-center gap-3"><span class="w-10 h-10 shrink-0 rounded-xl bg-lav/60 grid place-items-center overflow-hidden">@if ($p->photo)<img src="{{ $p->photo }}" alt="" loading="lazy" class="w-full h-full object-cover">@else<x-icon name="medicine-02" class="text-bluetext" />@endif</span><div class="min-w-0"><p class="text-ink">{{ $p->name }}@if ($p->rx) <span class="text-xs text-danger">Rx</span>@endif</p><p class="text-xs text-mute">{{ implode(' · ', array_filter([$p->salt, $p->pack])) }}</p></div></div></td>
                        <td class="pr-4 whitespace-nowrap">{{ $p->category }}</td>
                        <td class="pr-4 whitespace-nowrap"><p class="{{ $p->isExpired() ? 'text-danger' : '' }}">{{ $p->expiry?->format('M Y') ?? '—' }}</p><p class="text-xs text-mute">{{ $p->batch ? 'Batch ' . $p->batch : '' }}</p></td>
                        <td class="pr-4 whitespace-nowrap">₹{{ number_format($p->mrp, 2) }}</td>
                        <td class="pr-4">
                            @if ($canAdd)
                            <form method="post" action="{{ route('store.stock.quantity', $p->id) }}" class="flex items-center gap-1">
                                @csrf
                                <button type="submit" tabindex="-1" aria-hidden="true" class="sr-only">Set</button>
                                <button type="submit" name="delta" value="-1" aria-label="One less of {{ $p->name }}" class="w-8 h-8 shrink-0 grid place-items-center rounded-lg border border-line bg-paper text-ink text-lg leading-none hover:border-blue cursor-pointer">−</button>
                                <input name="set" value="{{ $p->qty }}" placeholder="—" inputmode="numeric" maxlength="7" aria-label="Stock of {{ $p->name }}" class="h-8 w-14 rounded-lg border border-line bg-lav/40 text-center focus:border-blue focus:outline-none">
                                <button type="submit" name="delta" value="1" aria-label="One more of {{ $p->name }}" class="w-8 h-8 shrink-0 grid place-items-center rounded-lg border border-line bg-paper text-ink text-lg leading-none hover:border-blue cursor-pointer">+</button>
                            </form>
                            @else
                                {{ $p->qty ?? '—' }}
                            @endif
                        </td>
                        <td class="pr-4">@include('partials.stock-badge')</td>
                        <td>
                            <div class="flex gap-2 justify-end">
                                @if ($canAdd)<a href="{{ route('store.stock', ['edit' => $p->id]) }}" title="Edit {{ $p->name }}" aria-label="Edit {{ $p->name }}" class="w-9 h-9 shrink-0 inline-grid place-items-center rounded-full border bg-paper cursor-pointer border-line text-ink hover:border-blue hover:text-bluetext"><i class="hgi-stroke hgi-pencil-edit-02 text-[18px] leading-none pointer-events-none" aria-hidden="true"></i></a>@endif
                                @if (!$store->isClosed())
                                    <form method="post" action="{{ route('store.stock.delete', $p->id) }}" onsubmit="return confirm('Remove this medicine from your stock?')">@csrf @method('DELETE')<button type="submit" title="Remove {{ $p->name }}" aria-label="Remove {{ $p->name }}" class="w-9 h-9 shrink-0 inline-grid place-items-center rounded-full border bg-paper cursor-pointer border-danger/40 text-danger hover:border-danger"><i class="hgi-stroke hgi-delete-02 text-[18px] leading-none pointer-events-none" aria-hidden="true"></i></button></form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @else
            <p class="text-sm text-mute">{{ $q !== '' || $cat !== '' || $show !== 'all' ? 'Nothing matches your search.' : 'No medicines yet.' }}</p>
        @endif
        {{ $items->links() }}
    </div>
</div>

@if ($canAdd)
<x-modal id="medModal" :title="$edit ? 'Edit medicine' : 'Add a medicine'" :footer="false">
    <form method="post" action="{{ route('store.stock.save', $edit?->id) }}" enctype="multipart/form-data" class="grid gap-4" novalidate>
        @csrf
        <input type="hidden" name="has_website_box" value="1">
        @if ($errors->any())<div role="alert" class="rounded-2xl bg-danger/10 text-danger text-sm px-4 py-3">{{ $errors->first() }}</div>@endif
        <div class="grid sm:grid-cols-[minmax(0,1fr)_220px] gap-4">
            <label class="{{ $lbl }}"><span>Medicine name</span><input name="name" value="{{ $v('name') }}" maxlength="120" required class="{{ $field }}"></label>
            <label class="{{ $lbl }}"><span>Category</span><input name="category" value="{{ $v('category') }}" maxlength="60" list="cats" required class="{{ $field }}"><datalist id="cats">@foreach ($categories->keys()->merge(\App\Models\StoreProduct::CATEGORIES)->unique() as $c)<option value="{{ $c }}">@endforeach</datalist></label>
        </div>
        <div class="grid sm:grid-cols-2 gap-4">
            <label class="{{ $lbl }}"><span>Salt (optional)</span><input name="salt" value="{{ $v('salt') }}" maxlength="160" placeholder="Paracetamol 650 mg" class="{{ $field }}"></label>
            <label class="{{ $lbl }}"><span>Pack (optional)</span><input name="pack" value="{{ $v('pack') }}" maxlength="60" placeholder="Strip of 15 tabs" class="{{ $field }}"></label>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-4">
            <label class="{{ $lbl }}"><span>MRP (₹)</span><input name="mrp" value="{{ $v('mrp') }}" type="number" step="0.01" min="0" inputmode="decimal" required class="{{ $field }}"></label>
            <label class="{{ $lbl }}"><span>Stock</span><input name="qty" value="{{ $v('qty') }}" type="number" min="0" inputmode="numeric" class="{{ $field }}"></label>
            <label class="{{ $lbl }}"><span>Low stock alert at</span><input name="low_at" value="{{ $v('low_at', 10) }}" type="number" min="0" inputmode="numeric" class="{{ $field }}"></label>
            <label class="{{ $lbl }}"><span>Too much stock above <span class="text-xs">(optional)</span></span><input name="high_at" value="{{ $v('high_at') }}" type="number" min="1" inputmode="numeric" class="{{ $field }}"></label>
            <label class="{{ $lbl }}"><span>Batch</span><input name="batch" value="{{ $v('batch') }}" maxlength="30" class="{{ $field }}"></label>
            <label class="{{ $lbl }}"><span>Expiry month</span><input name="expiry" value="{{ old('expiry', $edit?->expiry?->format('Y-m')) }}" type="month" placeholder="YYYY-MM" class="{{ $field }}"></label>
            <label class="{{ $lbl }}"><span>Barcode</span><span class="flex gap-2"><input id="medBarcode" name="barcode" value="{{ old('barcode', $edit->barcode ?? (is_string(request()->query('add')) ? request()->query('add') : '')) }}" maxlength="20" class="{{ $field }} min-w-0">@if ($store->can('stock_qr_scan'))<button type="button" data-scan="#medBarcode" class="btn !min-h-[46px] border border-line bg-paper text-ink hover:border-blue">Scan</button>@endif</span></label>
            <label class="{{ $lbl }}"><span>GST %</span><select name="gst_rate" data-cs class="{{ $field }}">@foreach (\App\Models\StoreProduct::GST as $g)<option value="{{ $g }}" @selected((int) $v('gst_rate', 5) === $g)>{{ $g }}%</option>@endforeach</select></label>
            <label class="{{ $lbl }}"><span>HSN</span><input name="hsn" value="{{ $v('hsn') }}" maxlength="8" inputmode="numeric" class="{{ $field }}"></label>
            <label class="{{ $lbl }}"><span>Availability <span class="text-xs">(if stock is empty)</span></span><select name="status" data-cs class="{{ $field }}">@foreach (\App\Models\StoreProduct::STATUS as $k => $t)<option value="{{ $k }}" @selected((int) $v('status', 0) === $k)>{{ $t }}</option>@endforeach</select></label>
        </div>
        <div class="flex items-center gap-3 flex-wrap">
            @if ($edit?->photo)<img src="{{ $edit->photo }}" alt="" class="w-14 h-14 rounded-xl object-cover border border-line">@endif
            <label class="{{ $lbl }} flex-1 min-w-[220px]"><span>Photo <span class="text-xs">(optional)</span></span><input name="photo" type="file" accept="image/jpeg,image/png,image/webp" class="text-sm text-ink"></label>
            @if ($edit?->photo)<label class="flex items-center gap-2 text-sm text-ink cursor-pointer" title="Remove photo"><input type="checkbox" name="remove_photo" value="1" aria-label="Remove photo" class="w-4 h-4 accent-blue"><x-icon name="delete-02" class="text-danger" /></label>@endif
        </div>
        <label class="flex items-center gap-2 text-sm text-ink cursor-pointer"><input type="checkbox" name="rx" value="1" @checked($v('rx')) class="w-4 h-4 accent-blue"><span>Prescription required</span></label>
        <label class="flex items-center gap-2 text-sm text-ink cursor-pointer"><input type="checkbox" name="on_website" value="1" @checked($errors->any() ? old('on_website') : ($edit?->on_website ?? true)) class="w-4 h-4 accent-blue"><span>Show on my website</span></label>
        <div class="flex gap-3 justify-end flex-wrap">
            @if ($edit)<a href="{{ route('store.stock') }}" class="btn border border-line bg-paper text-ink">Cancel</a>@endif
            <button type="submit" class="btn bg-blue text-blueink hover:bg-ink hover:text-paper">{{ $edit ? 'Save' : 'Add medicine' }}</button>
        </div>
    </form>
</x-modal>
@if ($edit || $errors->any() || request()->query('add'))<script>document.getElementById('medModal').showModal();</script>@endif
@endif
@include('partials.scan-dialog')
@include('partials.cs-enhance')
<script>Array.prototype.forEach.call(document.querySelectorAll('select[data-cs]'), window.csEnhance);</script>
@endsection
