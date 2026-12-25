@extends('partner.layout')
@section('title', 'Login / Sign up')
@section('art', '1')
@if (isset($store)) @section('bare', '1') @endif
@section('main_class', 'bg-paper py-10 px-5')
@section('content')
@php $field = 'h-[46px] rounded-2xl border border-line bg-lav/40 px-4 text-base text-ink focus:border-blue focus:bg-paper focus:outline-none'; @endphp
<div data-art-card class="mx-auto w-full max-w-[460px] rounded-[28px] border border-line bg-paper p-6 sm:p-8 shadow-sm">
    <h1 class="font-display font-semibold text-[28px] leading-tight">{{ isset($store) ? $store->store_name : 'Login' }}</h1>
    <p class="text-mute mt-1 mb-5 text-[15px]">{{ isset($store) ? 'Store admin. Use the email, mobile number or ID you registered with.' : 'Enter your email, mobile number or ID.' }}</p>

    <form id="lgStep1" class="grid gap-4" novalidate>
        <input id="lgId" autocomplete="username" required placeholder="Email, mobile number or ID" aria-label="Email, mobile number or ID" class="{{ $field }}">
        <button type="submit" class="inline-flex items-center justify-center min-h-[48px] px-6 rounded-full bg-blue text-blueink font-display font-medium text-base cursor-pointer hover:bg-ink hover:text-paper transition-colors">Continue</button>
        @unless (isset($store))<p class="text-sm text-mute">New here? <a class="text-bluetext hover:underline" href="{{ route('signup') }}">Sign up</a></p>@endunless
    </form>

    <form id="lgPw" class="hidden grid gap-4" novalidate>
        <label class="grid gap-1.5 text-sm font-medium text-mute"><span>Password</span>
            <input id="lgPass" type="password" autocomplete="current-password" maxlength="100" class="{{ $field }}"></label>
        <button type="submit" class="inline-flex items-center justify-center min-h-[48px] px-6 rounded-full bg-blue text-blueink font-display font-medium text-base cursor-pointer hover:bg-ink hover:text-paper transition-colors">Log in</button>
        <button type="button" id="lgForgot" class="text-sm text-bluetext hover:underline justify-self-start cursor-pointer">Forgot password</button>
    </form>

    <form id="lgStep2" class="hidden grid gap-4" novalidate>
        <p id="lgSent" class="text-sm text-ink"></p>
        <label class="grid gap-1.5 text-sm font-medium text-mute"><span>Verification code</span>
            <input id="lgCode" inputmode="numeric" autocomplete="one-time-code" maxlength="{{ $otp['length'] }}" class="{{ $field }} tracking-[0.4em] text-center"></label>
        <button type="submit" class="inline-flex items-center justify-center min-h-[48px] px-6 rounded-full bg-blue text-blueink font-display font-medium text-base cursor-pointer hover:bg-ink hover:text-paper transition-colors">Verify and log in</button>
        <button type="button" id="lgResend" class="text-sm text-bluetext hover:underline justify-self-start cursor-pointer disabled:text-mute disabled:no-underline disabled:cursor-default">Resend code</button>
    </form>
</div>
<script>
(function () {
  var csrf = document.querySelector('meta[name="csrf-token"]').content, token = '', timer = null;
  var $ = function (id) { return document.getElementById(id); };
  function err(m, el) { if (!m) return; if (el) FieldErr.set(el, m); else FieldErr.notify(m); }
  function post(url, body) {
    return fetch(url, { method: 'POST', credentials: 'same-origin', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf }, body: JSON.stringify(body) })
      .then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { return { ok: r.ok, status: r.status, j: j }; }); });
  }
  function cooldown(sec) {
    var btn = $('lgResend'); clearInterval(timer); btn.disabled = true;
    (function tick() { btn.textContent = sec > 0 ? 'Resend code in ' + sec + 's' : 'Resend code'; if (sec <= 0) { btn.disabled = false; clearInterval(timer); } sec--; })();
    timer = setInterval(function () { btn.textContent = sec > 0 ? 'Resend code in ' + sec + 's' : 'Resend code'; if (sec <= 0) { btn.disabled = false; clearInterval(timer); } sec--; }, 1000);
  }
  var forgot = false;
  function show(id) { ['lgStep1', 'lgPw', 'lgStep2'].forEach(function (f) { $(f).classList.toggle('hidden', f !== id); }); }
  function codeSent(j) {
    token = j.token; show('lgStep2');
    $('lgSent').textContent = j.test ? 'Enter your verification code.' : 'We have sent a verification code to ' + j.email_masked + '.';
    cooldown(j.resend_seconds); $('lgCode').focus();
  }
  function send() {
    FieldErr.begin($('lgStep1'));
    return post('/login/code', { identifier: $('lgId').value, forgot: forgot }).then(function (x) {
      if (!x.ok) { err(x.j.message || 'Could not send the code.', $('lgId')); if (x.j.retry_after) cooldown(x.j.retry_after); return; }
      if (x.j.password) { show('lgPw'); $('lgPass').focus(); return; }
      codeSent(x.j);
    });
  }
  $('lgForgot').addEventListener('click', function () { forgot = true; send(); });
  $('lgPw').addEventListener('submit', function (e) {
    e.preventDefault(); FieldErr.begin($('lgPw'));
    if (!$('lgPass').value) return FieldErr.set($('lgPass'), 'Enter your password.');
    post('/login/password', { identifier: $('lgId').value, password: $('lgPass').value }).then(function (x) {
      if (x.ok && x.j.redirect) window.location = x.j.redirect;
      else if (x.ok && x.j.token) codeSent(x.j);
      else err(x.j.message || 'Could not log in.', $('lgPass'));
    });
  });
  $('lgStep1').addEventListener('submit', function (e) { e.preventDefault(); FieldErr.begin($('lgStep1')); if (!$('lgId').value.trim()) return FieldErr.set($('lgId'), 'Enter your email, mobile number or ID.'); send(); });
  $('lgResend').addEventListener('click', send);
  $('lgStep2').addEventListener('submit', function (e) {
    e.preventDefault(); FieldErr.begin($('lgStep2'));
    if (!$('lgCode').value.trim()) return FieldErr.set($('lgCode'), 'Enter the verification code.');
    post('/login/verify', { token: token, code: $('lgCode').value }).then(function (x) {
      if (x.ok && x.j.redirect) window.location = x.j.redirect; else err(x.j.message || 'Verification failed.', $('lgCode'));
    });
  });
})();
</script>
@endsection
