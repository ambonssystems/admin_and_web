@extends('partner.layout')
@section('title', 'Set up your medical store')
@section('content')
@php
    $field = 'h-[46px] rounded-2xl border border-line bg-lav/40 px-4 text-base text-ink focus:border-blue focus:bg-paper focus:outline-none w-full';
    $file = $field . ' pt-2.5 text-sm';
    $lbl = 'grid gap-1.5 text-sm font-medium text-mute';
    $v = fn ($k) => old($k, $store->$k);
    $until = $store->licence_valid_upto ? \Illuminate\Support\Carbon::parse($store->licence_valid_upto)->format('d/m/Y') : '';
@endphp
<div class="mx-auto w-full max-w-[760px] rounded-[28px] border border-line bg-paper p-6 sm:p-8 shadow-sm">
    <div class="flex items-start justify-between gap-3 flex-wrap">
        <div>
            <h1 class="font-display font-semibold text-[28px] leading-tight">Set up your medical store</h1>
            <p class="text-mute mt-1 text-[15px]">These details are checked with FSDA before your website goes live.</p>
        </div>
        <button type="button" id="helpOpen" data-modal-open="helpModal" class="btn !min-h-[42px] border-line bg-paper text-ink hover:border-blue hover:text-bluetext"><i class="hgi-stroke hgi-help-circle"></i>Ask for help</button>
    </div>

    <p id="helpDone" class="{{ $help?->slot ? '' : 'hidden' }} mt-4 rounded-2xl bg-lav text-bluetext text-sm px-4 py-3">@if ($help?->slot)Our team member will visit on {{ $help->slot->label() }}.@endif</p>

    <form id="setupForm" class="grid gap-4 mt-5" enctype="multipart/form-data" novalidate>
        @csrf
        <h2 class="font-display font-medium text-[17px] mt-1">Store and licence</h2>
        <label class="{{ $lbl }}"><span>Store name</span><input name="store_name" value="{{ $v('store_name') }}" maxlength="120" class="{{ $field }}"></label>
        <div class="grid sm:grid-cols-2 gap-4">
            <label class="{{ $lbl }}"><span>Drug licence number</span><input name="drug_licence_no" value="{{ $v('drug_licence_no') }}" maxlength="40" class="{{ $field }}"></label>
            <label class="{{ $lbl }}"><span>Licence valid until</span><input name="licence_valid_upto" value="{{ old('licence_valid_upto', $until) }}" placeholder="DD/MM/YYYY" inputmode="numeric" maxlength="10" class="{{ $field }}"></label>
        </div>
        <label class="{{ $lbl }}"><span>Licence holder name</span><input name="licence_holder" value="{{ $v('licence_holder') }}" maxlength="120" class="{{ $field }}"></label>
        <label class="{{ $lbl }}"><span>Licence holder address</span><input name="licence_address" value="{{ $v('licence_address') }}" maxlength="300" class="{{ $field }}"></label>
        <div class="grid sm:grid-cols-[1fr_160px] gap-4">
            <label class="{{ $lbl }}"><span>Store address</span><input name="store_address" value="{{ $v('store_address') }}" maxlength="300" class="{{ $field }}"></label>
            <label class="{{ $lbl }}"><span>Pincode</span><input name="pincode" value="{{ $v('pincode') }}" inputmode="numeric" maxlength="6" class="{{ $field }}"></label>
        </div>

        <h2 class="font-display font-medium text-[17px] mt-2">Pharmacist</h2>
        <div class="grid sm:grid-cols-2 gap-4">
            <label class="{{ $lbl }}"><span>Pharmacist name</span><input name="pharmacist_name" value="{{ $v('pharmacist_name') }}" maxlength="120" class="{{ $field }}"></label>
            <label class="{{ $lbl }}"><span>Pharmacist registration number</span><input name="pharmacist_reg_no" value="{{ $v('pharmacist_reg_no') }}" maxlength="40" class="{{ $field }}"></label>
        </div>

        <h2 class="font-display font-medium text-[17px] mt-2">Photos</h2>
        <div class="grid sm:grid-cols-2 gap-4">
            <label class="{{ $lbl }}"><span>Pharmacist photo (JPG, PNG, WebP · max 5 MB)</span><input type="file" name="pharmacist_photo" accept=".jpg,.jpeg,.png,.webp" class="{{ $file }}">@if ($store->pharmacist_photo)<small class="font-normal text-mute">A photo is already saved. Choose a file only to replace it.</small>@endif</label>
            <label class="{{ $lbl }}"><span>Store logo (JPG, PNG, WebP · max 5 MB)</span><input type="file" name="logo" accept=".jpg,.jpeg,.png,.webp" class="{{ $file }}">@if ($store->logo)<small class="font-normal text-mute">A logo is already saved. Choose a file only to replace it.</small>@endif</label>
            <label class="{{ $lbl }} sm:col-span-2"><span>Store photo (optional · JPG, PNG, WebP · max 5 MB)</span><input type="file" name="store_photo" accept=".jpg,.jpeg,.png,.webp" class="{{ $file }}"><small class="font-normal text-mute">Shown on your store website. If you skip it, a sample photo is used.@if ($store->store_photo) A photo is already saved. Choose a file only to replace it.@endif</small></label>
        </div>

        <div class="flex gap-3 flex-wrap justify-end mt-2">
            <button type="submit" id="setupSave" class="btn bg-blue text-blueink hover:bg-ink hover:text-paper">Save and continue</button>
        </div>
    </form>
</div>

<x-modal id="helpModal" title="Ask for help">
    <div id="helpPick" class="{{ $help?->slot ? 'hidden' : '' }} grid gap-4">
        <p class="text-mute text-[15px]">Choose a time. A team member will visit you and set up your website.</p>
        <div id="helpDays" class="grid gap-4"></div>
        <p id="helpErr" class="fe-below hidden"></p>
        <div class="flex justify-end"><button type="button" id="helpSend" class="btn bg-blue text-blueink hover:bg-ink hover:text-paper">Request visit</button></div>
    </div>
    <p id="helpOk" class="{{ $help?->slot ? '' : 'hidden' }} rounded-2xl bg-lav text-bluetext px-4 py-3">@if ($help?->slot)Our team member will visit on {{ $help->slot->label() }}.@endif</p>
</x-modal>

<script>
(function () {
  var F = document.getElementById('setupForm'), csrf = document.querySelector('meta[name="csrf-token"]').content;
  var need = { store_name: 'Store name is required.', drug_licence_no: 'Drug licence number is required.', licence_valid_upto: 'Licence validity date is required.', licence_holder: 'Licence holder name is required.', licence_address: 'Licence holder address is required.', store_address: 'Store address is required.', pincode: 'Pincode is required.', pharmacist_name: 'Pharmacist name is required.', pharmacist_reg_no: 'Registration number is required.' };
  var have = { pharmacist_photo: {{ $store->pharmacist_photo ? 'true' : 'false' }}, logo: {{ $store->logo ? 'true' : 'false' }} };
  var needFile = { pharmacist_photo: 'Pharmacist photo is required.', logo: 'Store logo is required.' };
  function post(url, body, json) {
    return fetch(url, { method: 'POST', credentials: 'same-origin', headers: Object.assign({ Accept: 'application/json', 'X-CSRF-TOKEN': csrf }, json ? { 'Content-Type': 'application/json' } : {}), body: json ? JSON.stringify(body) : body })
      .then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { return { ok: r.ok, status: r.status, j: j }; }); });
  }
  F.addEventListener('submit', function (e) {
    e.preventDefault(); FieldErr.begin(F);
    var el = F.elements, bad = function (n, m) { FieldErr.set(el[n], m); };
    Object.keys(need).forEach(function (n) { if (!el[n].value.trim()) bad(n, need[n]); });
    if (el.pincode.value.trim() && !/^[0-9]{6}$/.test(el.pincode.value.trim())) bad('pincode', 'Enter a 6-digit pincode.');
    if (el.licence_valid_upto.value.trim() && !/^[0-9]{2}\/[0-9]{2}\/[0-9]{4}$/.test(el.licence_valid_upto.value.trim())) bad('licence_valid_upto', 'Enter the date as DD/MM/YYYY.');
    Object.keys(needFile).forEach(function (n) {
      var f = el[n].files[0];
      if (!f && !have[n]) bad(n, needFile[n]); else if (f && f.size > 5 * 1024 * 1024) bad(n, 'The file must be under 5 MB.');
    });
    if (el.store_photo.files[0] && el.store_photo.files[0].size > 5 * 1024 * 1024) bad('store_photo', 'The file must be under 5 MB.');
    if (FieldErr.reveal(F)) return;
    var b = document.getElementById('setupSave'); b.disabled = true;
    post('/store/setup', new FormData(F), false).then(function (x) {
      if (x.ok && x.j.redirect) { window.location = x.j.redirect; return; }
      if (x.j.errors) FieldErr.apply(F, x.j.errors); else FieldErr.notify(x.j.message || 'Could not save. Please try again.');
    }).catch(function () { FieldErr.notify('Network error. Please try again.'); }).then(function () { b.disabled = false; });
  });

  /* ---- ask for help: pick a free slot ---- */
  var days = document.getElementById('helpDays'), picked = 0, loaded = false, err = document.getElementById('helpErr');
  function say(m) { err.textContent = m || ''; err.classList.toggle('hidden', !m); }
  function load() {
    fetch('/store/help/slots', { credentials: 'same-origin', headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(function (d) {
      days.innerHTML = '';
      if (!d.days.length) { days.innerHTML = '<p class="text-mute text-[15px]">No time slots are open right now. Please check again later.</p>'; document.getElementById('helpSend').disabled = true; return; }
      d.days.forEach(function (day) {
        var box = document.createElement('div'); box.className = 'grid gap-2';
        box.innerHTML = '<p class="text-sm text-mute"></p><div class="flex gap-2 flex-wrap"></div>'; box.firstChild.textContent = day.label;
        day.slots.forEach(function (s) {
          var b = document.createElement('button'); b.type = 'button'; b.dataset.id = s.id; b.textContent = s.time;
          b.className = 'min-h-[40px] px-4 rounded-full border border-line bg-paper text-ink text-sm font-medium cursor-pointer hover:border-blue';
          box.lastChild.appendChild(b);
        });
        days.appendChild(box);
      });
    });
  }
  document.getElementById('helpOpen').addEventListener('click', function () { if (!loaded && !document.getElementById('helpPick').classList.contains('hidden')) { loaded = true; load(); } });
  days.addEventListener('click', function (e) {
    var b = e.target.closest('button[data-id]'); if (!b) return;
    picked = +b.dataset.id; say('');
    days.querySelectorAll('button').forEach(function (x) { var on = x === b; x.classList.toggle('bg-blue', on); x.classList.toggle('text-blueink', on); x.classList.toggle('border-blue', on); });
  });
  document.getElementById('helpSend').addEventListener('click', function () {
    if (!picked) return say('Choose a time slot.');
    var btn = this; btn.disabled = true;
    post('/store/help', { slot_id: picked }, true).then(function (x) {
      if (x.ok) {
        document.getElementById('helpPick').classList.add('hidden');
        [document.getElementById('helpOk'), document.getElementById('helpDone')].forEach(function (p) { p.textContent = x.j.message; p.classList.remove('hidden'); });
      } else { say((x.j.errors && x.j.errors.slot_id && x.j.errors.slot_id[0]) || x.j.message || 'Could not book. Try again.'); picked = 0; loaded = true; load(); }
    }).then(function () { btn.disabled = false; });
  });
})();
</script>
@endsection
