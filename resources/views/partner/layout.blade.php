<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Become a Partner') — Ambons Systems</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Nunito:wght@900&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
</head>
<body class="bg-lav/50 text-ink font-body antialiased min-h-screen">
    <header class="max-w-[720px] mx-auto px-4 pt-8 pb-2">
        <a href="/" class="inline-flex flex-col leading-none">
            <span class="font-logo text-[28px] tracking-[0.02em] text-blue">AMBONS</span>
            <span class="font-display font-semibold text-[12px] text-ink tracking-[0.04em] mt-1">Systems · Partners</span>
        </a>
    </header>
    <main class="max-w-[720px] mx-auto px-4 py-6">
        @yield('content')
    </main>
</body>
</html>
