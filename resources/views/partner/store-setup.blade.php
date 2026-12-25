@extends($store->setup_done_at ? 'partner.panel' : 'partner.layout')
@section('title', $store->setup_done_at ? 'Edit profile' : 'First Time Setup')
@section('main_class', 'bg-lav/50 py-6 md:py-10')
@section('content')
@php
    $field = 'h-[46px] rounded-2xl border border-line bg-lav/40 px-4 text-base text-ink focus:border-blue focus:bg-paper focus:outline-none w-full';
    $lbl = 'grid gap-1.5 text-sm font-medium text-mute';
    $v = fn ($k) => old($k, $store->$k);
    $until = $store->licence_valid_upto ? \Illuminate\Support\Carbon::parse($store->licence_valid_upto)->format('d/m/Y') : '';
@endphp
<div class="w-full grid gap-5 {{ $store->setup_done_at ? '' : 'max-w-site mx-auto px-4 md:px-8' }}">
    <div class="flex items-start justify-between gap-3 flex-wrap">
        <div>
            <h1 class="font-display font-semibold text-[28px] leading-tight">{{ $store->setup_done_at ? 'Edit profile' : 'First Time Setup' }}</h1>
            <p class="text-mute mt-1 text-[15px]">These details are checked with FSDA before your website goes live.</p>
        </div>
        <div class="flex items-center gap-3 flex-wrap">
            @if ($store->setup_done_at)
                <button type="button" class="btn bg-blue text-blueink hover:bg-ink hover:text-paper" data-modal-open="addLicenceModal">Add licence</button>
                <button type="button" class="btn bg-blue text-blueink hover:bg-ink hover:text-paper" data-modal-open="addPharmacistModal">Add pharmacist</button>
            @endif
            @include('partials.help-chat')
            @unless ($store->setup_done_at)<a href="{{ route('store.dashboard', ['skip' => 1]) }}" class="btn !min-h-[42px] border border-line bg-paper text-ink">Skip</a>@endunless
        </div>
    </div>
    @if (session('notice'))<div role="status" class="rounded-2xl bg-success/10 text-success text-sm px-4 py-3">{{ session('notice') }}</div>@endif
    @if ($errors->any())<div role="alert" class="rounded-2xl bg-danger/10 text-danger text-sm px-4 py-3">{{ $errors->first() }}</div>@endif
    @if (session('error'))<div role="alert" class="rounded-2xl bg-danger/10 text-danger text-sm px-4 py-3">{{ session('error') }}</div>@endif

    <form id="setupForm" data-err-below class="grid gap-5" enctype="multipart/form-data" novalidate>
        @csrf
        @php $day = fn ($k) => old($k, $store->$k ? \Illuminate\Support\Carbon::parse($store->$k)->format('d/m/Y') : ''); $doc = fn ($k, $kind) => $store->$k ? route('store.licences.picture', $kind) : null; @endphp
        <p class="text-[13px] text-mute">Pictures: JPG, PNG or WebP, up to 2 MB each. Licence pictures are optional; visitors see them only after verifying their email, with your store name printed across.</p>
        @unless ($store->setup_done_at)<p id="stepNow" class="text-sm text-bluetext font-medium" aria-live="polite"></p>@endunless
        <div class="{{ $store->setup_done_at ? 'grid lg:grid-cols-2 2xl:grid-cols-3 gap-5 items-stretch' : 'grid gap-5 w-full' }}" id="setupSteps">
            <div class="rounded-[24px] bg-paper p-5 sm:p-6 shadow-sm grid gap-4 content-start">
                <h2 class="font-display font-medium text-[17px]">Store details</h2>
                <div class="grid sm:grid-cols-3 gap-4">
                    <label class="{{ $lbl }}"><span>Business type</span><select name="store_type" data-cs data-placeholder="Select type" class="{{ $field }}"><option value="">Select type</option>@foreach (['retail' => 'Retail', 'wholesale' => 'Wholesale'] as $k => $t)<option value="{{ $k }}" @selected($v('store_type') === $k)>{{ $t }}</option>@endforeach</select></label>
                    <label class="{{ $lbl }}"><span>Business name</span><input name="store_name" value="{{ $v('store_name') }}" maxlength="120" class="{{ $field }}"></label>
                    <label class="{{ $lbl }}"><span>GSTIN <span class="text-xs">(optional)</span></span><input name="gstin" value="{{ $v('gstin') }}" maxlength="15" autocomplete="off" class="{{ $field }} uppercase"></label>
                    <label class="{{ $lbl }}"><span>State</span><select name="state" data-cs data-search data-placeholder="Select state" class="{{ $field }}"><option value="">Select state</option>@foreach (array_keys(\App\Models\Store::districts()) as $s)<option value="{{ $s }}" @selected($v('state') === $s)>{{ $s }}</option>@endforeach</select></label>
                    <label class="{{ $lbl }}"><span>City</span><select name="city" data-cs data-search data-placeholder="Select city" class="{{ $field }}"><option value="">Select city</option>@foreach (\App\Models\Store::districts()[$v('state')] ?? [] as $c)<option value="{{ $c }}" @selected($v('city') === $c)>{{ $c }}</option>@endforeach</select></label>
                    <label class="{{ $lbl }}"><span>Pincode</span><input name="pincode" value="{{ $v('pincode') }}" inputmode="numeric" maxlength="6" class="{{ $field }}"></label>
                    <label class="{{ $lbl }} sm:col-span-3"><span>Store address</span><input name="store_address" value="{{ $v('store_address') }}" maxlength="300" placeholder="Shop no., street, area, city" autocomplete="street-address" class="{{ $field }}"></label>
                </div>
                <div class="grid sm:grid-cols-3 gap-4">
                    <label class="{{ $lbl }}"><span>Opens at <span class="text-xs">(optional)</span></span><input type="time" name="opens_at" value="{{ $v('opens_at') }}" class="{{ $field }}"></label>
                    <label class="{{ $lbl }}"><span>Closes at <span class="text-xs">(optional)</span></span><input type="time" name="closes_at" value="{{ $v('closes_at') }}" class="{{ $field }}"></label>
                    <label class="{{ $lbl }}"><span>Weekly off</span><select name="closed_day" data-cs data-placeholder="None" class="{{ $field }}"><option value="">None</option>@foreach (['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'] as $n => $t)<option value="{{ $n }}" @selected((string) $v('closed_day') === (string) $n)>{{ $t }}</option>@endforeach</select></label>
                </div>
                <div class="grid grid-cols-[minmax(0,2fr)_minmax(0,1fr)] items-end gap-4 max-w-[380px] w-full justify-self-center">
                    <x-file-field square ratio="aspect-[2/1]" name="logo" label="Store logo (horizontal, optional)" :preview="$store->logo" />
                    <x-file-field square name="favicon" label="Store icon (1:1, optional)" :preview="$store->favicon" />
                </div>
                <div class="w-full max-w-[290px] justify-self-center">
                    <x-file-field square compact ratio="aspect-[3/2]" fit="object-cover" name="store_photo" label="Store photo (optional)" :preview="$store->store_photo" />
                </div>
            </div>
            <div class="rounded-[24px] bg-paper p-5 sm:p-6 shadow-sm grid gap-4 content-start" id="licences">
                <div class="flex items-center justify-between gap-3 flex-wrap min-h-[38px]">
                    <h2 class="font-display font-medium text-[17px]">Drug licence</h2>
                    @if ($store->drug_licence_doc)<button type="button" class="btn btn-sm border border-line bg-paper text-ink" data-modal-open="certModal" data-cert="{{ route('store.licences.picture', 'drug') }}" data-cert-title="Drug licence">Show certificate</button>@endif
                </div>
                <div class="grid sm:grid-cols-[minmax(0,1.45fr)_minmax(0,1fr)] gap-4">
                    <label class="{{ $lbl }}"><span>Drug licence number</span><input name="drug_licence_no" value="{{ $v('drug_licence_no') }}" maxlength="40" class="{{ $field }}"><small id="dlHint" class="font-normal text-xs text-mute"></small></label>
                    <div class="{{ $lbl }} content-start"><label for="licenceUpto">Licence valid until</label>
                <div class="relative">
                    <input id="licenceUpto" name="licence_valid_upto" value="{{ old('licence_valid_upto', $until) }}" placeholder="DD/MM/YYYY" inputmode="numeric" maxlength="10" autocomplete="off" class="{{ $field }} !pr-12">
                    <input type="date" id="licencePick" min="{{ now()->addDay()->toDateString() }}" tabindex="-1" aria-hidden="true" class="absolute right-0 top-0 h-[46px] w-12 opacity-0 pointer-events-none">
                    <button type="button" id="licenceCal" aria-label="Pick the date from a calendar" class="absolute right-0 top-0 h-[46px] w-12 grid place-items-center text-mute hover:text-bluetext cursor-pointer"><x-icon name="calendar-03" /></button>
                </div>
            </div>
                </div>
                <div class="grid sm:grid-cols-[minmax(0,1.45fr)_minmax(0,1fr)] gap-4">
                    <label class="{{ $lbl }}"><span>Form 21 licence number <span class="text-xs">(optional)</span></span><input name="drug_licence_no2" value="{{ $v('drug_licence_no2') }}" maxlength="40" class="{{ $field }}"></label>
                    <label class="{{ $lbl }}"><span>Date of issue <span class="text-xs">(optional)</span></span><input name="licence_issued_on" value="{{ $day('licence_issued_on') }}" data-date placeholder="DD/MM/YYYY" inputmode="numeric" maxlength="10" class="{{ $field }}"></label>
                </div>
                <div class="grid sm:grid-cols-2 gap-4">
                    <label class="{{ $lbl }}"><span>Constitution <span class="text-xs">(optional)</span></span><select name="constitution" data-cs data-placeholder="Select" class="{{ $field }}"><option value="">Select</option>@foreach (\App\Models\Store::CONSTITUTIONS as $c)<option value="{{ $c }}" @selected($v('constitution') === $c)>{{ $c }}</option>@endforeach</select></label>
                    <label class="{{ $lbl }}"><span>Licence holder name</span><input name="licence_holder" value="{{ $v('licence_holder') }}" maxlength="120" class="{{ $field }}"></label>
                </div>
                <label class="{{ $lbl }}"><span>Licence holder address</span><input name="licence_address" value="{{ $v('licence_address') }}" maxlength="300" class="{{ $field }}"></label>
                <x-file-field name="drug_licence_doc" label="Upload drug licence certificate" hint="Optional · JPG, PNG or WebP · max 2 MB">
                    @if ($store->drug_licence_doc)<label class="flex items-center gap-2 text-xs text-mute cursor-pointer"><input type="checkbox" name="remove_drug_licence_doc" value="1" class="w-4 h-4 accent-blue"><span>Remove the uploaded certificate</span></label>@endif
                </x-file-field>
            </div>
            <div class="rounded-[24px] bg-paper p-5 sm:p-6 shadow-sm grid gap-4 content-start" id="pharmacist">
                <div class="flex items-center justify-between gap-3 flex-wrap min-h-[38px]">
                    <h2 class="font-display font-medium text-[17px]">Pharmacist</h2>
                    @if ($store->pharmacy_licence_doc)<button type="button" class="btn btn-sm border border-line bg-paper text-ink" data-modal-open="certModal" data-cert="{{ route('store.licences.picture', 'pharmacy') }}" data-cert-title="Pharmacist certificate">Show certificate</button>@endif
                </div>
                <div class="grid sm:grid-cols-[minmax(0,1fr)_minmax(0,1.45fr)] gap-4">
                    <label class="{{ $lbl }}"><span>Pharmacist name</span><input name="pharmacist_name" value="{{ $v('pharmacist_name') }}" maxlength="120" class="{{ $field }}"></label>
                    <label class="{{ $lbl }}"><span>Pharmacist registration number <span id="regOpt" class="text-xs">(optional)</span></span><input name="pharmacist_reg_no" value="{{ $v('pharmacist_reg_no') }}" maxlength="25" class="{{ $field }}"><small id="regHint" class="font-normal text-xs text-mute"></small></label>
                </div>
                <div class="grid sm:grid-cols-2 gap-4">
                    <label class="{{ $lbl }}"><span>Father's or spouse's name <span class="text-xs">(optional, not shown on website)</span></span><input name="pharmacist_guardian" value="{{ $v('pharmacist_guardian') }}" maxlength="120" class="{{ $field }}"></label>
                    <label class="{{ $lbl }}"><span>Qualification <span class="text-xs">(optional)</span></span><select name="pharmacist_qualification" data-cs data-placeholder="Select" class="{{ $field }}"><option value="">Select</option>@foreach (\App\Models\Store::QUALIFICATIONS as $c)<option value="{{ $c }}" @selected($v('pharmacist_qualification') === $c)>{{ $c }}</option>@endforeach</select></label>
                </div>
                <div class="grid sm:grid-cols-2 gap-4">
                    <label class="{{ $lbl }}"><span>Date of registration <span class="text-xs">(optional)</span></span><input name="pharmacist_reg_date" value="{{ $day('pharmacist_reg_date') }}" data-date placeholder="DD/MM/YYYY" inputmode="numeric" maxlength="10" class="{{ $field }}"></label>
                    <label class="{{ $lbl }}"><span>Registration valid until <span class="text-xs">(optional)</span></span><input name="pharmacist_valid_upto" value="{{ $day('pharmacist_valid_upto') }}" data-date placeholder="DD/MM/YYYY" inputmode="numeric" maxlength="10" class="{{ $field }}"></label>
                </div>
                <div class="w-full max-w-[220px] justify-self-center">
                    <x-file-field square name="pharmacist_photo" label="Pharmacist photo" :preview="$store->pharmacist_photo" />
                </div>
                <x-file-field name="pharmacy_licence_doc" label="Upload pharmacist certificate" hint="Optional · JPG, PNG or WebP · max 2 MB">
                    @if ($store->pharmacy_licence_doc)<label class="flex items-center gap-2 text-xs text-mute cursor-pointer"><input type="checkbox" name="remove_pharmacy_licence_doc" value="1" class="w-4 h-4 accent-blue"><span>Remove the uploaded certificate</span></label>@endif
                </x-file-field>
            </div>
        </div>

        <div class="flex gap-3 flex-wrap justify-end">
            @unless ($store->setup_done_at)
                <button type="button" id="stepBack" data-no-busy hidden class="btn border border-line bg-paper text-ink">Back</button>
                <button type="button" id="stepNext" data-no-busy class="btn bg-blue text-blueink">Next</button>
            @endunless
            <button type="submit" id="setupSave" class="btn bg-blue text-blueink hover:bg-ink hover:text-paper">{{ $store->setup_done_at ? 'Save' : 'Save and continue' }}</button>
        </div>
    </form>
    @if ($store->setup_done_at)
        @include('partner.store-licence-lists')
        @include('partner.store-settings')
    @endif
    <x-modal id="certModal" title="Certificate" :footer="false"><img id="certImg" alt="Certificate" class="w-full h-auto rounded-2xl"></x-modal>
</div>

@include('partials.cs-enhance')
<script>
(function () {
  Array.prototype.forEach.call(document.querySelectorAll('select[data-cs]'), window.csEnhance);
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-cert]'); if (!b) return;
    document.getElementById('certImg').src = b.dataset.cert;
    document.getElementById('certModal-title').textContent = b.dataset.certTitle;
  });
  var F = document.getElementById('setupForm'), csrf = document.querySelector('meta[name="csrf-token"]').content;
  var need = { city: 'Select your city.', store_name: 'Business name is required.', drug_licence_no: 'Drug licence number is required.', licence_valid_upto: 'Licence validity date is required.', licence_holder: 'Licence holder name is required.', licence_address: 'Licence holder address is required.', store_address: 'Store address is required.', pincode: 'Pincode is required.', pharmacist_name: 'Pharmacist name is required.', store_type: 'Select the store type.', state: 'Select your state.' };
  var have = { pharmacist_photo: {{ $store->pharmacist_photo ? 'true' : 'false' }} };
  var needFile = { pharmacist_photo: 'Pharmacist photo is required.' };
  function post(url, body, json) {
    return fetch(url, { method: 'POST', credentials: 'same-origin', headers: Object.assign({ Accept: 'application/json', 'X-CSRF-TOKEN': csrf }, json ? { 'Content-Type': 'application/json' } : {}), body: json ? JSON.stringify(body) : body })
      .then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { return { ok: r.ok, status: r.status, j: j }; }); });
  }
  /* ---- type-as-you-go formatting ---- */
  var E = F.elements, RX = { drug_licence_no: new RegExp(@js(\App\Models\Store::LICENCE_REGEX)), pharmacist_reg_no: new RegExp(@js(\App\Models\Store::PHARMACIST_REG_REGEX)), pincode: new RegExp(@js(\App\Models\Store::PINCODE_REGEX)) };
  /* Placeholders and hints only, never a rule: older certificates look different. */
  function hints() {
    var st = E.state.value, whole = E.store_type.value === 'wholesale', dl = ['As printed on your licence', ''], reg = ['As on the certificate', ''];
    if (st === 'Uttar Pradesh') {
      dl = whole ? ['WLF20B2025UP000000', 'Also WLF21B. Old licences: UP8020 followed by the number, no separators.'] : ['RLF20UP2025000000', 'Also RLF21. Restricted: RL20A2025UP000000. Old: UP8020 and the number, no separators.'];
      reg = ['REG/DDMMYY/0100000', 'Older registrations: 5 or 6 digits.'];
    } else if (st === 'Maharashtra') {
      dl = ['20B-MH-MZ2-300000', 'MZ2 or TZ1 is your zone code. Short form: 21B-400000.'];
      reg = ['R/000000', 'Or 5 to 6 digits. Not the N/ (PPP) number.'];
    }
    E.drug_licence_no.placeholder = dl[0]; document.getElementById('dlHint').textContent = dl[1];
    E.pharmacist_reg_no.placeholder = reg[0]; document.getElementById('regHint').textContent = reg[1];
    document.getElementById('regOpt').textContent = E.store_type.value === 'retail' ? '(required for retail)' : '(optional)';
  }
  var CITIES = @js(\App\Models\Store::districts());
  E.state.addEventListener('change', function () {
    var c = E.city; c.innerHTML = '<option value="">Select city</option>';
    (CITIES[this.value] || []).forEach(function (n) { c.add(new Option(n, n)); });
    c.dispatchEvent(new Event('cs:refresh'));
  });
  E.state.addEventListener('change', hints); E.store_type.addEventListener('change', hints); hints();
  function mask(i, fn) { i.addEventListener('input', function () { var v = fn(this.value); if (v !== this.value) this.value = v; }); }
  function clean(n, fn) { mask(E[n], fn); }
  ['drug_licence_no', 'pharmacist_reg_no'].forEach(function (n) { clean(n, function (v) { return v.toUpperCase().replace(/[^A-Z0-9\/.-]/g, ''); }); });
  clean('pincode', function (v) { return v.replace(/\D/g, '').slice(0, 6); });
  clean('licence_valid_upto', function (v) { var d = v.replace(/\D/g, '').slice(0, 8); return [d.slice(0, 2), d.slice(2, 4), d.slice(4)].filter(Boolean).join('/'); });
  document.querySelectorAll('[data-date]').forEach(function (i) { mask(i, function (v) { var d = v.replace(/\D/g, '').slice(0, 8); return [d.slice(0, 2), d.slice(2, 4), d.slice(4)].filter(Boolean).join('/'); }); });
  var pick = document.getElementById('licencePick');
  document.getElementById('licenceCal').addEventListener('click', function () { if (pick.showPicker) pick.showPicker(); else E.licence_valid_upto.focus(); });
  pick.addEventListener('change', function () { if (!this.value) return; E.licence_valid_upto.value = this.value.split('-').reverse().join('/'); FieldErr.clear(E.licence_valid_upto); });

  /* ---- photos: shrink to WebP (JPEG where the browser cannot write WebP) as soon as they are picked ---- */
  var MAX = 2 * 1024 * 1024, TARGET = 300 * 1024, busy = {};   // TARGET keeps all the photos under a 1 MB request limit
  function toBlob(c, type) { return new Promise(function (ok) { c.toBlob(ok, type, 0.85); }); }
  function shrink(file) {
    return createImageBitmap(file, { imageOrientation: 'from-image' }).then(function (img) {
      function attempt(side) {
        var k = Math.min(1, side / Math.max(img.width, img.height)), c = document.createElement('canvas');
        c.width = Math.max(1, Math.round(img.width * k)); c.height = Math.max(1, Math.round(img.height * k));
        var g = c.getContext('2d'); g.drawImage(img, 0, 0, c.width, c.height);
        return toBlob(c, 'image/webp').then(function (b) {
          if (b && b.type === 'image/webp') return b;
          g.globalCompositeOperation = 'destination-over'; g.fillStyle = '#fff'; g.fillRect(0, 0, c.width, c.height);
          return toBlob(c, 'image/jpeg');
        }).then(function (b) {
          if (b.size > TARGET && side > 500) return attempt(side * 0.7);
          return new File([b], file.name.replace(/\.[^.]*$/, '') + (b.type === 'image/webp' ? '.webp' : '.jpg'), { type: b.type });
        });
      }
      return attempt(1600);
    });
  }
  ['pharmacist_photo', 'logo', 'favicon', 'store_photo', 'drug_licence_doc', 'pharmacy_licence_doc'].forEach(function (n) {
    E[n].addEventListener('change', function () {
      var input = this, f = input.files[0]; if (!f) return;
      var job = busy[n] = (/^image\/(jpeg|png|webp)$/.test(f.type) ? shrink(f) : Promise.reject()).then(function (out) {
        if (busy[n] !== job) return;
        var dt = new DataTransfer(); dt.items.add(out); input.files = dt.files;
      }).catch(function () {
        if (busy[n] !== job) return;
        input.value = ''; FieldErr.set(input, 'This file could not be read. Choose a JPG, PNG or WebP photo.');
      });
    });
  });

  /* ---- first time: one form at a time ---- */
  var steps = document.getElementById('stepNext') ? Array.prototype.slice.call(document.getElementById('setupSteps').children) : [], step = 0, checking = null;
  function go(n) {
    step = Math.max(0, Math.min(steps.length - 1, n));
    steps.forEach(function (s, i) { s.hidden = i !== step; });
    document.getElementById('stepNow').textContent = 'Step ' + (step + 1) + ' of ' + steps.length + ': ' + steps[step].querySelector('h2').textContent;
    document.getElementById('stepBack').hidden = step === 0;
    document.getElementById('stepNext').hidden = step === steps.length - 1;
    document.getElementById('setupSave').hidden = step !== steps.length - 1;
  }
  function next() { checking = steps[step]; save(); checking = null; }
  if (steps.length) {
    go(0);
    document.getElementById('stepBack').addEventListener('click', function () { go(step - 1); window.scrollTo(0, 0); });
    document.getElementById('stepNext').addEventListener('click', function () { Promise.all(Object.values(busy)).then(next); });
  }

  F.addEventListener('submit', function (e) {
    e.preventDefault();
    if (steps.length && step < steps.length - 1) return document.getElementById('stepNext').click();
    var b = document.getElementById('setupSave'); if (b.disabled) return; b.disabled = true;
    Promise.all(Object.values(busy)).then(save);
  });
  function save() {
    var b = document.getElementById('setupSave'); b.disabled = false; FieldErr.begin(F);
    var el = F.elements, bad = function (n, m) { if (!checking || checking.contains(el[n])) FieldErr.set(el[n], m); };   // Next checks only its own step
    Object.keys(need).forEach(function (n) { if (!el[n].value.trim()) bad(n, need[n]); });
    if (el.store_type.value === 'retail' && !el.pharmacist_reg_no.value.trim()) bad('pharmacist_reg_no', 'A retail store needs the pharmacist registration number.');
    var val = function (n) { return el[n].value.trim(); };
    var lic = val('drug_licence_no'), reg = val('pharmacist_reg_no');
    if (lic && (lic.length < 5 || !RX.drug_licence_no.test(lic))) bad('drug_licence_no', 'Enter a valid drug licence number.');
    if (reg && !RX.pharmacist_reg_no.test(reg)) bad('pharmacist_reg_no', 'Enter a valid registration number.');
    if (val('pincode') && !RX.pincode.test(val('pincode'))) bad('pincode', 'Enter a valid 6-digit Indian pincode.');
    if (val('store_address') && val('store_address').length < 20) bad('store_address', 'Enter the full address: shop number, street, area and city.');
    var m = val('licence_valid_upto').match(/^(\d\d)\/(\d\d)\/(\d{4})$/), day = m && new Date(+m[3], m[2] - 1, +m[1]);
    if (val('licence_valid_upto') && (!m || day.getDate() !== +m[1] || day.getMonth() !== m[2] - 1)) bad('licence_valid_upto', 'Enter a real date as DD/MM/YYYY.');
    else if (m && day <= new Date()) bad('licence_valid_upto', 'The licence must be valid beyond today.');
    Object.keys(needFile).forEach(function (n) {
      var f = el[n].files[0];
      if (!f && !have[n]) bad(n, needFile[n]); else if (f && f.size > MAX) bad(n, 'The file must be under 2 MB.');
    });
    ['favicon', 'store_photo', 'drug_licence_doc', 'pharmacy_licence_doc'].forEach(function (n) { if (el[n].files[0] && el[n].files[0].size > MAX) bad(n, 'The file must be under 2 MB.'); });
    if (FieldErr.reveal(F)) return;
    if (checking) { go(step + 1); window.scrollTo(0, 0); return; }
    b.disabled = true;
    post('/store/setup', new FormData(F), false).then(function (x) {
      if (x.ok && x.j.redirect) { window.location = x.j.redirect; return; }
      var sent = x.status === 413 && ['pharmacist_photo', 'logo', 'favicon', 'store_photo'].filter(function (n) { return el[n].files[0]; })[0];
      if (sent) { FieldErr.set(el[sent], 'The photos are too large to send. Choose smaller ones.'); FieldErr.reveal(F); }
      else if (x.j.errors) { var first = F.elements[Object.keys(x.j.errors)[0]]; steps.forEach(function (s, i) { if (first && s.contains(first)) go(i); }); FieldErr.apply(F, x.j.errors); } else FieldErr.notify(x.j.message || 'Could not save. Please try again.');
    }).catch(function () { FieldErr.notify('Network error. Please try again.'); }).then(function () { b.disabled = false; });
  }
})();
</script>
@endsection
