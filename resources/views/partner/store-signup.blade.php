@extends('partner.layout')
@section('title', 'User sign up')
@section('art', '1')
@section('main_class', 'bg-paper py-10 px-5')
@section('content')
@php $field = 'h-[46px] rounded-2xl border border-line bg-lav/40 px-4 text-base text-ink focus:border-blue focus:bg-paper focus:outline-none w-full'; @endphp
<div data-art-card class="mx-auto w-full max-w-[560px] rounded-[28px] border border-line bg-paper p-6 sm:p-8 shadow-sm">
    <h1 class="font-display font-semibold text-[28px] leading-tight">User sign up</h1>
    <p class="text-mute mt-1 mb-5 text-[15px]">Tell us about your business. We will verify your email, then you can start a free trial. Already registered? <a class="text-bluetext hover:underline" href="{{ route('partner.login') }}">Login</a></p>
    <form id="ssStep1" class="grid gap-4" novalidate>
        <label class="grid gap-1.5 text-sm font-medium text-mute"><span>Business name</span><input name="store_name" maxlength="150" required class="{{ $field }}"></label>
        <label class="grid gap-1.5 text-sm font-medium text-mute"><span>Owner name</span><input name="owner_name" maxlength="120" required class="{{ $field }}"></label>
        <div class="grid sm:grid-cols-2 gap-4">
            <label class="grid gap-1.5 text-sm font-medium text-mute"><span>Mobile number</span><input name="mobile" inputmode="numeric" maxlength="10" placeholder="10-digit mobile" required class="{{ $field }}"></label>
            <label class="grid gap-1.5 text-sm font-medium text-mute"><span>City</span><input name="city" maxlength="100" required class="{{ $field }}"></label>
        </div>
        <label class="grid gap-1.5 text-sm font-medium text-mute"><span>Which product are you interested in?</span>
            <select name="product" required data-cs data-placeholder="Select a product" class="{{ $field }}">
                <option value="">Select a product</option>
                @foreach ($products as $p)<option value="{{ $p->slug }}">{{ $p->name }}</option>@endforeach
            </select></label>
        <label class="grid gap-1.5 text-sm font-medium text-mute"><span>Email</span><input name="email" type="email" maxlength="190" autocomplete="email" placeholder="you@example.com" required class="{{ $field }}"></label>
        <button type="submit" class="btn bg-blue text-blueink hover:bg-ink hover:text-paper">Send verification code</button>
    </form>
    <form id="ssStep2" class="hidden grid gap-4" novalidate>
        <p id="ssSent" class="text-sm text-ink"></p>
        <label class="grid gap-1.5 text-sm font-medium text-mute"><span>Verification code</span>
            <input id="ssCode" inputmode="numeric" autocomplete="one-time-code" maxlength="{{ $otp['length'] }}" class="{{ $field }} tracking-[0.4em] text-center"></label>
        <button type="submit" class="btn bg-blue text-blueink hover:bg-ink hover:text-paper">Verify and create account</button>
        <button type="button" id="ssResend" class="text-sm text-bluetext hover:underline justify-self-start cursor-pointer disabled:text-mute disabled:no-underline disabled:cursor-default">Resend code</button>
    </form>
</div>
@include('partials.cs-enhance')
<script>
(function () {
  Array.prototype.forEach.call(document.querySelectorAll('select[data-cs]'), window.csEnhance);
  var csrf = document.querySelector('meta[name="csrf-token"]').content, token = '', timer = null, F = document.getElementById('ssStep1');
  var $ = function (id) { return document.getElementById(id); };
  function err(m) { if (m) FieldErr.notify(m); }
  function fieldErr(j, form) { if (j.errors) { FieldErr.apply(form, j.errors); return true; } return false; }
  function post(url, body) {
    return fetch(url, { method: 'POST', credentials: 'same-origin', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf }, body: JSON.stringify(body) })
      .then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { return { ok: r.ok, j: j }; }); });
  }
  function msg(j) { var e = j.errors ? Object.keys(j.errors).map(function (k) { return j.errors[k][0]; })[0] : ''; return e || j.message || 'Something went wrong.'; }
  function fields() { var d = {}; ['store_name', 'owner_name', 'mobile', 'city', 'product', 'email'].forEach(function (n) { d[n] = F.elements[n].value.trim(); }); return d; }
  function cooldown(sec) {
    var b = $('ssResend'); clearInterval(timer); b.disabled = true;
    function tick() { b.textContent = sec > 0 ? 'Resend code in ' + sec + 's' : 'Resend code'; if (sec <= 0) { b.disabled = false; clearInterval(timer); } sec--; }
    tick(); timer = setInterval(tick, 1000);
  }
  function send() {
    FieldErr.begin(F);
    return post('/signup/store/code', fields()).then(function (x) {
      if (!x.ok) { if (!fieldErr(x.j, F)) err(msg(x.j)); if (x.j.retry_after) cooldown(x.j.retry_after); return; }
      token = x.j.token; F.classList.add('hidden'); $('ssStep2').classList.remove('hidden');
      $('ssSent').textContent = x.j.test ? 'Enter your verification code.' : 'We have sent a verification code to your email: ' + x.j.email_masked;
      cooldown(x.j.resend_seconds); $('ssCode').focus();
    });
  }
  F.addEventListener('submit', function (e) {
    e.preventDefault(); FieldErr.begin(F);
    var e2 = F.elements, bad = function (n, m) { FieldErr.set(e2[n], m); };
    if (!e2.store_name.value.trim()) bad('store_name', 'Business name is required.');
    if (!e2.owner_name.value.trim()) bad('owner_name', 'Owner name is required.');
    if (!e2.mobile.value.trim()) bad('mobile', 'Mobile number is required.'); else if (!/^[6-9][0-9]{9}$/.test(e2.mobile.value.trim())) bad('mobile', 'Enter a valid 10-digit mobile number.');
    if (!e2.city.value.trim()) bad('city', 'City is required.');
    if (!e2.product.value) bad('product', 'Select a product.');
    if (!e2.email.value.trim()) bad('email', 'Email is required.'); else if (!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(e2.email.value.trim())) bad('email', 'Enter a valid email address.');
    if (FieldErr.reveal(F)) return;
    send();
  });
  $('ssResend').addEventListener('click', send);
  $('ssStep2').addEventListener('submit', function (e) {
    e.preventDefault(); FieldErr.begin($('ssStep2'));
    if (!$('ssCode').value.trim()) { FieldErr.set($('ssCode'), 'Enter the verification code.'); return; }
    post('/signup/store/verify', { token: token, code: $('ssCode').value }).then(function (x) {
      if (!x.ok) return FieldErr.set($('ssCode'), msg(x.j));
      var d = fields(); d.otp_token = token;
      post('/signup/store', d).then(function (y) { if (y.ok && y.j.redirect) window.location = y.j.redirect; else { $('ssStep2').classList.add('hidden'); F.classList.remove('hidden'); if (!fieldErr(y.j, F)) err(msg(y.j)); } });
    });
  });
})();
</script>
@endsection
