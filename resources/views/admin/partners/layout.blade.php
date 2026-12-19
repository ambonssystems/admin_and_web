<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Partners') — Ambons Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Nunito:wght@900&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
</head>
<body class="bg-lav/50 text-ink font-body antialiased min-h-screen">
    <header class="max-w-[1100px] mx-auto px-4 pt-6 flex items-center justify-between gap-3 flex-wrap">
        <a href="{{ route('admin.partners.index') }}" class="flex flex-col leading-none">
            <span class="font-logo text-[25px] text-blue tracking-[0.02em]">AMBONS</span>
            <span class="font-display font-semibold text-[12px] mt-[3px]">Admin · Partners</span>
        </a>
        <a href="/admin" class="inline-flex items-center min-h-[40px] px-4 rounded-full border border-line bg-paper font-display font-bold text-sm hover:border-blue hover:text-bluetext">← Admin Panel</a>
    </header>
    <main class="max-w-[1100px] mx-auto px-4 py-6">
        @if (session('flash'))
            <div class="mb-4 text-sm font-semibold text-green-700 bg-green-50 rounded-xl px-3 py-2">{{ session('flash') }}</div>
        @endif
        @yield('content')
    </main>
</body>
</html>
