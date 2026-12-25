{{-- The bill on its own page: shown in a popup, printed from there. Thermal roll by default, A5 and A4 by choice. --}}
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Bill {{ $bill->number() }}</title>
@include('partials.fonts')
@vite(['resources/css/app.css', 'resources/js/app.js'])
@include('partials.theme-vars')
<style>
    .rcpt { width: 100%; padding: 12px; }
    body[data-paper="thermal"] .rcpt { max-width: 80mm; font-size: 12px; }
    /* the thermal roll reads like a till printer; A5 and A4 keep the normal fonts */
    body[data-paper="thermal"] #receipt, body[data-paper="thermal"] #receipt p, body[data-paper="thermal"] #receipt table { font-family: ui-monospace, "Cascadia Mono", "Courier New", monospace; }
    .cols { display: grid; grid-template-columns: minmax(0, 1fr) 8ch 8ch 4ch 9ch; column-gap: 1ch; }
    .cols > span { text-align: right; white-space: nowrap; }
    .cols > span:first-child { text-align: left; white-space: normal; overflow-wrap: anywhere; }
    body[data-paper="a5"] .rcpt { max-width: 148mm; }
    body[data-paper="a4"] .rcpt { max-width: 210mm; font-size: 16px; }
    @media print { .tools { display: none !important; } body { background: #fff !important; } .rcpt { padding: 0; color: #000; } }
</style>
<style id="pageSize">@page { size: 80mm auto; margin: 3mm; }</style>
</head>
<body class="bg-paper font-body leading-[1.5]" data-paper="thermal">
@php
    $n = fn ($v) => number_format((float) $v, 2);
    $sum = array_sum(array_column($bill->lines, 'amount'));
    $save = array_sum(array_map(fn ($l) => $l['mrp'] * $l['qty'], $bill->lines)) - $sum;
    $gst = collect($bill->lines)->groupBy('gst');
    $dl = implode(' / ', array_filter([$store->drug_licence_no, $store->drug_licence_no2]));
@endphp
<div class="tools [&[hidden]]:!hidden flex gap-2 flex-wrap justify-center p-3 border-b border-line">
    <label class="flex items-center gap-2 text-sm text-mute">Paper
        <select id="paper" class="h-10 rounded-xl border border-line bg-lav/40 px-3 text-ink"><option value="thermal">Thermal 80 mm</option>@if ($store->can('bill_print_formats'))<option value="a5">A5</option><option value="a4">A4</option>@endif</select></label>
    <button type="button" id="printBill" class="btn !min-h-10 bg-blue text-blueink">Print or save PDF</button>
</div>
    <div id="receipt" class="rcpt bg-paper text-ink mx-auto text-sm">
        <div class="text-center">
            <p class="font-semibold text-[17px]">{{ $store->store_name }}</p>
            <p class="text-mute">{{ implode(', ', array_filter([$store->store_address, $store->city, $store->pincode])) }}</p>
            <p class="text-mute">Ph: +91 {{ $store->mobile }}</p>
            @if ($store->gstin)<p class="text-mute">GSTIN: {{ $store->gstin }}</p>@endif
            @if ($dl)<p class="text-mute">DL: {{ $dl }}</p>@endif
            <p class="font-semibold mt-2">{{ $store->gstin ? 'TAX INVOICE' : 'INVOICE' }}</p>
        </div>
        <div class="border-t border-line mt-3 pt-3 grid gap-0.5">
            <p>Bill no: {{ $bill->number() }}</p>
            <p>Date: {{ $bill->created_at->timezone('Asia/Kolkata')->format('d/m/y g:i a') }} · {{ $bill->pay }}</p>
            <p>Customer: {{ $bill->customer ?: 'Walk-in' }}{{ $bill->mobile ? ' · ' . $bill->mobile : '' }}</p>
            @if ($bill->doctor)<p>Doctor: {{ $bill->doctor }}</p>@endif
        </div>
        <div class="border-t border-line mt-3">
            <div class="cols border-b border-line py-1 text-mute"><span>Item</span><span>MRP</span><span>Rate</span><span>Qty</span><span>Amt</span></div>
            @foreach ($bill->lines as $i => $l)
                <div class="border-b border-line py-2">
                    <p>{{ $i + 1 }}. {{ $l['name'] }}{{ $l['rx'] ? ' (Rx)' : '' }}</p>
                    <div class="cols"><span></span><span>{{ $n($l['mrp']) }}</span><span>{{ $n($l['rate']) }}</span><span>{{ $l['qty'] }}</span><span>{{ $n($l['amount']) }}</span></div>
                    <p class="text-xs text-mute">{{ implode(' · ', array_filter([$l['batch'] ? 'Batch ' . $l['batch'] : '', $l['expiry'] ? 'Exp ' . $l['expiry'] : '', $l['hsn'] ? 'HSN ' . $l['hsn'] : '', $store->gstin ? 'GST ' . $l['gst'] . '%' : ''])) }}</p>
                </div>
            @endforeach
        </div>
        <div class="grid grid-cols-[1fr_auto] gap-x-4 gap-y-1 mt-3">
            <span>Sub total</span><span class="text-right">{{ $n($sum) }}</span>
            <span>Round off</span><span class="text-right">{{ $n($bill->total - $sum) }}</span>
            <span class="font-semibold text-lg">TOTAL ₹</span><span class="text-right font-semibold text-lg">{{ $n($bill->total) }}</span>
            @if ($save > 0.004)<span>You save</span><span class="text-right">{{ $n($save) }}</span>@endif
        </div>
        @if ($store->gstin)
            <p class="border-t border-line mt-3 pt-2">GST details (included)</p>
            <table class="w-full mt-3 text-xs text-right">
                <thead><tr class="text-mute"><th class="text-left font-medium">GST% (included)</th><th class="font-medium">Value</th><th class="font-medium">CGST</th><th class="font-medium">SGST</th></tr></thead>
                <tbody>@foreach ($gst as $rate => $ls)@php $tax = $ls->sum('tax'); @endphp<tr><td class="text-left">{{ $rate }}%</td><td>{{ $n($ls->sum('amount') - $tax) }}</td><td>{{ $n($tax / 2) }}</td><td>{{ $n($tax / 2) }}</td></tr>@endforeach</tbody>
            </table>
        @endif
        <div class="border-t border-line mt-3 pt-3">
            @if ($store->pharmacist_name)<p>Pharmacist: {{ $store->pharmacist_name }}</p>@endif
            @if ($store->pharmacist_reg_no)<p>Reg: {{ $store->pharmacist_reg_no }}</p>@endif
            <p class="text-right mt-8">Signature</p>
            <p class="text-center mt-2">Get well soon. Thank you!</p>
            <p class="text-center text-xs text-mute">Bill made with Ambons Systems</p>
        </div>
    </div>
<script>
(function () {
    var pick = document.getElementById('paper'), size = document.getElementById('pageSize');
    function set(v) {
        document.body.dataset.paper = v; pick.value = v;
        var box = window.frameElement && window.frameElement.closest('dialog');   // the popup is as wide as the paper
        if (box) box.style.maxWidth = { thermal: '420px', a5: '640px', a4: '860px' }[v];
        size.textContent = v === 'thermal' ? '@@page { size: 80mm auto; margin: 3mm; }' : '@@page { size: ' + v.toUpperCase() + '; margin: 10mm; }';
    }
    if (window.frameElement) document.querySelector('.tools').hidden = true;   // the popup header has these
    set('thermal');
    try { var saved = localStorage.getItem('ambons-bill-paper'); if ((saved === 'a5' || saved === 'a4') && pick.querySelector('option[value="' + saved + '"]')) set(saved); } catch (e) {}
    pick.addEventListener('change', function () { set(pick.value); try { localStorage.setItem('ambons-bill-paper', pick.value); } catch (e) {} });
    document.getElementById('printBill').addEventListener('click', function () { window.print(); });
})();
</script>
</body>
</html>
