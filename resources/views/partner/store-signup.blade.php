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
        <label class="grid gap-1.5 text-sm font-medium text-mute"><span>Which product are you interested in?</span>
            <select name="product" required data-cs data-placeholder="Select a product" class="{{ $field }}">
                <option value="">Select a product</option>
                @foreach ($products as $p)<option value="{{ $p->slug }}">{{ $p->name }}</option>@endforeach
            </select></label>
        <label class="grid gap-1.5 text-sm font-medium text-mute"><span>Business name</span><input name="store_name" maxlength="150" required class="{{ $field }}"></label>
        <input type="hidden" name="owner_name">
        <div class="grid grid-cols-2 gap-3">
            <label class="grid gap-1.5 text-sm font-medium text-mute content-start"><span>First name</span><input name="first_name" maxlength="60" autocomplete="given-name" required class="{{ $field }}"></label>
            <label class="grid gap-1.5 text-sm font-medium text-mute content-start"><span>Last name <span class="text-xs">(optional)</span></span><input name="last_name" maxlength="59" autocomplete="family-name" class="{{ $field }}"></label>
        </div>
        <div class="grid sm:grid-cols-2 gap-4">
            <label class="grid gap-1.5 text-sm font-medium text-mute content-start"><span>State</span>
                <select name="state" required data-cs data-search data-placeholder="Select state" class="{{ $field }}"><option value="">Select state</option>@foreach (array_keys(\App\Models\Store::districts()) as $s)<option value="{{ $s }}">{{ $s }}</option>@endforeach</select></label>
            <label class="grid gap-1.5 text-sm font-medium text-mute content-start"><span>City</span>
                <select name="city" required data-cs data-search data-placeholder="Select city" class="{{ $field }}"><option value="">Select city</option></select></label>
        </div>
        <label class="grid gap-1.5 text-sm font-medium text-mute"><span>Mobile number</span><input name="mobile" inputmode="numeric" maxlength="10" placeholder="10-digit mobile" required class="{{ $field }}"></label>
        <label class="grid gap-1.5 text-sm font-medium text-mute"><span>Email</span><input name="email" type="email" maxlength="190" autocomplete="email" placeholder="you@example.com" required class="{{ $field }}"></label>
        <button type="submit" class="btn bg-blue text-blueink hover:bg-ink hover:text-paper">Send verification code</button>
    </form>
</div>
<div id="ssModal" class="hidden fixed inset-0 z-[300] bg-ink/50 p-4 flex items-center justify-center" role="dialog" aria-modal="true" aria-labelledby="ssTitle">
    <form id="ssStep2" class="w-full max-w-[420px] rounded-3xl bg-paper p-6 sm:p-7 shadow-xl grid gap-4" novalidate>
        <h2 id="ssTitle" class="font-display font-semibold text-[22px]">Verify your email</h2>
        <p id="ssSent" class="text-sm text-ink break-words"></p>
        <label class="grid gap-1.5 text-sm font-medium text-mute"><span>Verification code</span>
            <input id="ssCode" inputmode="numeric" autocomplete="one-time-code" maxlength="{{ $otp['length'] }}" class="{{ $field }} tracking-[0.4em] text-center"></label>
        <button type="submit" class="btn bg-blue text-blueink hover:bg-ink hover:text-paper">Verify and create account</button>
        <div class="flex items-center justify-between gap-3 text-sm">
            <button type="button" id="ssResend" class="text-bluetext hover:underline cursor-pointer disabled:text-mute disabled:no-underline disabled:cursor-default">Resend code</button>
            <button type="button" id="ssChange" class="text-bluetext hover:underline cursor-pointer">Change email</button>
        </div>
    </form>
</div>
@include('partials.cs-enhance')
<script>
(function () {
  Array.prototype.forEach.call(document.querySelectorAll('select[data-cs]'), window.csEnhance);
  var CITIES = @js(\App\Models\Store::districts());
  var csrf = document.querySelector('meta[name="csrf-token"]').content, token = '', sentTo = '', timer = null, F = document.getElementById('ssStep1');
  var $ = function (id) { return document.getElementById(id); };
  function err(m) { if (m) FieldErr.notify(m); }
  function modal(open) { $('ssModal').classList.toggle('hidden', !open); }
  function fieldErr(j, form) { if (j.errors) { if (j.errors.owner_name) j.errors.first_name = j.errors.owner_name; FieldErr.apply(form, j.errors); return true; } return false; }
  function post(url, body) {
    return fetch(url, { method: 'POST', credentials: 'same-origin', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf }, body: JSON.stringify(body) })
      .then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { return { ok: r.ok, j: j }; }); });
  }
  function msg(j) { var e = j.errors ? Object.keys(j.errors).map(function (k) { return j.errors[k][0]; })[0] : ''; return e || j.message || 'Something went wrong.'; }
  function fields() { F.elements.owner_name.value = (F.elements.first_name.value.trim() + ' ' + F.elements.last_name.value.trim()).trim(); var d = {}; ['store_name', 'owner_name', 'mobile', 'state', 'city', 'product', 'email'].forEach(function (n) { d[n] = F.elements[n].value.trim(); }); return d; }
  function cooldown(sec) {
    var b = $('ssResend'); clearInterval(timer); b.disabled = true;
    function tick() { b.textContent = sec > 0 ? 'Resend code in ' + sec + 's' : 'Resend code'; if (sec <= 0) { b.disabled = false; clearInterval(timer); } sec--; }
    tick(); timer = setInterval(tick, 1000);
  }
  function send() {
    FieldErr.begin(F);
    return post('/signup/store/code', fields()).then(function (x) {
      if (!x.ok) {
        if (x.j.retry_after) { cooldown(x.j.retry_after); if (token && sentTo === F.elements.email.value.trim()) return modal(true); }
        if (!fieldErr(x.j, F)) err(msg(x.j)); return;
      }
      token = x.j.token; sentTo = F.elements.email.value.trim(); FieldErr.clear($('ssCode')); $('ssCode').value = ''; modal(true);
      $('ssSent').textContent = x.j.test ? 'Enter your verification code.' : 'We have sent a verification code to your email: ' + x.j.email_masked;
      cooldown(x.j.resend_seconds); $('ssCode').focus();
    });
  }
  F.addEventListener('submit', function (e) {
    e.preventDefault(); FieldErr.begin(F);
    var e2 = F.elements, bad = function (n, m) { FieldErr.set(e2[n], m); };
    if (!e2.store_name.value.trim()) bad('store_name', 'Business name is required.');
    if (!e2.first_name.value.trim()) bad('first_name', 'First name is required.');
    if (!e2.state.value) bad('state', 'Select your state.');
    if (!e2.mobile.value.trim()) bad('mobile', 'Mobile number is required.'); else if (!/^[6-9][0-9]{9}$/.test(e2.mobile.value.trim())) bad('mobile', 'Enter a valid 10-digit mobile number.');
    if (!e2.city.value) bad('city', 'Select your city.');
    if (!e2.product.value) bad('product', 'Select a product.');
    if (!e2.email.value.trim()) bad('email', 'Email is required.'); else if (!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(e2.email.value.trim())) bad('email', 'Enter a valid email address.');
    if (FieldErr.reveal(F)) return;
    send();
  });
  $('ssResend').addEventListener('click', send);
  $('ssChange').addEventListener('click', function () { modal(false); F.elements.email.focus(); F.elements.email.select(); });
  F.elements.state.addEventListener('change', function () {
    var c = F.elements.city; c.innerHTML = '<option value="">Select city</option>';
    (CITIES[this.value] || []).forEach(function (n) { c.add(new Option(n, n)); });
    c.dispatchEvent(new Event('cs:refresh'));
  });
  $('ssStep2').addEventListener('submit', function (e) {
    e.preventDefault(); FieldErr.begin($('ssStep2'));
    if (!$('ssCode').value.trim()) { FieldErr.set($('ssCode'), 'Enter the verification code.'); return; }
    post('/signup/store/verify', { token: token, code: $('ssCode').value }).then(function (x) {
      if (!x.ok) return FieldErr.set($('ssCode'), msg(x.j));
      var d = fields(); d.otp_token = token;
      post('/signup/store', d).then(function (y) { if (y.ok && y.j.redirect) window.location = y.j.redirect; else { modal(false); if (!fieldErr(y.j, F)) err(msg(y.j)); } });
    });
  });
})();
</script>
@endsection
