<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="robots" content="noindex, nofollow">
<title>{{ $store->store_name }} stock</title>
<style>body{font:13px/1.5 system-ui,sans-serif;margin:24px;color:#111}h1{font-size:18px;font-weight:600;margin:0}table{width:100%;border-collapse:collapse;margin-top:14px}th,td{text-align:left;padding:5px 8px;border-bottom:1px solid #ddd}th{font-weight:600}</style>
</head>
<body>
<h1>{{ $store->store_name }}</h1>
<p>Stock list · {{ now()->format('j M Y') }} · {{ $items->count() }} medicines</p>
<table>
<tr><th>Medicine</th><th>Category</th><th>Salt</th><th>Pack</th><th>MRP</th><th>Availability</th></tr>
@foreach ($items as $p)<tr><td>{{ $p->name }}{{ $p->rx ? ' (Rx)' : '' }}</td><td>{{ $p->category }}</td><td>{{ $p->salt }}</td><td>{{ $p->pack }}</td><td>{{ number_format($p->mrp, 2) }}</td><td>{{ \App\Models\StoreProduct::STATUS[$p->status] ?? '' }}</td></tr>@endforeach
</table>
<script>window.print();</script>
</body>
</html>
