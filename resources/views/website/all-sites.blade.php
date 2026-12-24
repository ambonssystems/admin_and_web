<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>All websites</title>
<style>body{font:16px/1.5 system-ui,sans-serif;max-width:640px;margin:0 auto;padding:24px}h1{font-weight:600;font-size:22px}a{display:block;padding:12px 0;font-weight:400}</style>
</head>
<body>
<h1>All websites ({{ $stores->count() }})</h1>
@foreach ($stores as $s)
<a href="/s/{{ $s->subdomain }}" target="_blank" rel="noopener">{{ $s->store_name }} <small>/s/{{ $s->subdomain }}</small></a>
@endforeach
</body>
</html>
