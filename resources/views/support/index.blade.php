@php $field = 'h-[46px] rounded-2xl border border-line bg-lav/40 px-4 text-base text-ink focus:border-blue focus:bg-paper focus:outline-none w-full'; @endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="robots" content="noindex, nofollow">
<title>Support desk</title>
@include('partials.fonts')
@vite(['resources/css/app.css', 'resources/js/app.js'])
@include('partials.theme-vars')
</head>
<body class="bg-lav/50 text-ink font-body text-[16px] leading-[1.6] antialiased min-h-screen p-4 md:p-6">
@if ($staff)
    <header class="flex items-center justify-between gap-3 flex-wrap mb-4">
        <div><h1 class="font-display font-semibold text-[26px] leading-tight">Support desk</h1><p class="text-sm text-mute">{{ $staff->name }} · {{ $staff->type === 'technical' ? 'Technical support' : 'Support' }}</p></div>
        <form method="post" action="/support/logout">@csrf<button class="btn btn-sm border border-line bg-paper text-ink">Log out</button></form>
    </header>
    @include('partials.help-desk', ['base' => '/api/support/help'])
    <div id="admToast" hidden role="status" class="fixed bottom-4 right-4 z-50 rounded-2xl bg-night text-footerink text-sm px-4 py-3"><span id="admToastMsg"></span></div>
@else
    <div class="mx-auto max-w-[420px] mt-16 rounded-[28px] border border-line bg-paper p-6 sm:p-8 grid gap-4">
        <h1 class="font-display font-semibold text-[26px] leading-tight">Support desk</h1>
        <form id="s1" class="grid gap-3"><input type="email" required placeholder="Your work email" aria-label="Your work email" class="{{ $field }}"><button class="btn bg-blue text-blueink">Send code</button></form>
        <form id="s2" class="hidden grid gap-3"><input required inputmode="numeric" autocomplete="one-time-code" maxlength="{{ $otp['length'] }}" placeholder="Code from your email" aria-label="Code from your email" class="{{ $field }}"><button class="btn bg-blue text-blueink">Log in</button></form>
        <p id="sMsg" role="status" class="text-sm text-danger empty:hidden"></p>
    </div>
    <script>
    (function () {
        var token = '', csrf = document.querySelector('meta[name="csrf-token"]').content, a = document.getElementById('s1'), b = document.getElementById('s2'), msg = document.getElementById('sMsg');
        function post(url, body) {
            return fetch(url, { method: 'POST', credentials: 'same-origin', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf }, body: JSON.stringify(body) })
                .then(function (r) { return r.json().then(function (j) { if (!r.ok) throw new Error(j.message || 'Could not do that.'); return j; }); });
        }
        a.addEventListener('submit', function (e) { e.preventDefault(); msg.textContent = ''; post('/support/login/code', { email: a.querySelector('input').value }).then(function (j) { token = j.token; a.classList.add('hidden'); b.classList.remove('hidden'); b.querySelector('input').focus(); }).catch(function (x) { msg.textContent = x.message; }); });
        b.addEventListener('submit', function (e) { e.preventDefault(); msg.textContent = ''; post('/support/login/verify', { token: token, code: b.querySelector('input').value }).then(function (j) { window.location = j.redirect; }).catch(function (x) { msg.textContent = x.message; }); });
    })();
    </script>
@endif
</body>
</html>
