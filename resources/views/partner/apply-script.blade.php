<script>
(function () {
  var D = @json($districts);
  var DRAFT = 'ambons_partner_draft_v1';
  var form = document.getElementById('partnerForm'), st = document.getElementById('state'), di = document.getElementById('district');
  var $ = function (id) { return document.getElementById(id); };
  var draft = {}, selfieBlob = null, stream = null;
  var TEXT = ['first_name', 'last_name', 'mobile', 'email', 'state', 'district', 'km_range'];
  var LOC = ['latitude', 'longitude', 'loc_accuracy', 'loc_at'], SLOC = ['selfie_lat', 'selfie_lng', 'selfie_accuracy', 'selfie_at'];
  var f = function (n) { return form.elements[n]; };

  var csEnhance = window.csEnhance;
  Array.prototype.forEach.call(form.querySelectorAll('select[data-cs]'), csEnhance);
  function csRefresh(sel) { sel.dispatchEvent(new Event('cs:refresh')); }

  /* ---- draft (localStorage) ---- */
  function save() {
    var d = {};
    TEXT.concat(LOC, SLOC).forEach(function (n) { d[n] = f(n).value; });
    d.selfie = draft.selfie || null;
    try { localStorage.setItem(DRAFT, JSON.stringify(d)); } catch (e) { /* quota: selfie dropped */
      d.selfie = null; try { localStorage.setItem(DRAFT, JSON.stringify(d)); } catch (e2) {} }
  }
  function fillDistricts(sel) {
    di.innerHTML = '<option value="">Select city</option>';
    (D[st.value] || []).forEach(function (n) { di.add(new Option(n, n, false, n === sel)); });
    csRefresh(di);
  }
  st.addEventListener('change', function () { fillDistricts(); save(); });
  form.addEventListener('input', save);
  form.addEventListener('change', save);

  /* ---- location ---- */
  /* Location is optional and silent: the browser shows its own prompt; nothing is displayed on allow, deny or error. */
  function getPos(cb) {
    if (!navigator.geolocation) return;
    navigator.geolocation.getCurrentPosition(function (p) {
      cb({ lat: p.coords.latitude, lng: p.coords.longitude, acc: p.coords.accuracy, at: new Date(p.timestamp).toISOString() });
    }, function () { /* denied or unavailable: continue without location */ }, { enableHighAccuracy: true, timeout: 20000, maximumAge: 0 });
  }
  function setLoc(names, p) { f(names[0]).value = p.lat; f(names[1]).value = p.lng; f(names[2]).value = p.acc; f(names[3]).value = p.at; save(); }
  function askLoc() { getPos(function (p) { setLoc(LOC, p); }); }
  function selfieLoc() { getPos(function (p) { setLoc(SLOC, p); }); }
  // If the user allows location later from the browser settings, pick it up without a refresh.
  if (navigator.permissions && navigator.permissions.query) {
    navigator.permissions.query({ name: 'geolocation' }).then(function (ps) {
      ps.onchange = function () { if (ps.state === 'granted') { if (!f('latitude').value) askLoc(); if (draft.selfie && !f('selfie_lat').value) selfieLoc(); } };
    }).catch(function () {});
  }

  /* ---- selfie ---- */
  function selfieMsg(t, err) { var m = $('selfieMsg'); m.textContent = t; m.className = 'text-xs font-medium ' + (err ? 'text-danger' : 'text-success'); }
  function showSelfie(dataUrl) {
    $('selfiePreview').src = dataUrl; $('selfiePreview').classList.remove('hidden');
    $('camOpen').textContent = 'Retake selfie';
  }
  function stopCam() { if (stream) { stream.getTracks().forEach(function (t) { t.stop(); }); stream = null; } $('selfieVideo').classList.add('hidden'); $('camSnap').hidden = true; }

  $('camOpen').addEventListener('click', function () {
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) { selfieMsg('Your browser does not support the camera.', true); return; }
    navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' }, audio: false }).then(function (s) {
      stream = s; var v = $('selfieVideo'); v.srcObject = s; v.classList.remove('hidden');
      $('selfiePreview').classList.add('hidden'); $('camSnap').hidden = false; selfieMsg('', false);
    }).catch(function () { selfieMsg('Camera permission was denied. Allow the camera in your browser and press "Open camera" again. The rest of the form is safe.', true); });
  });

  $('camSnap').addEventListener('click', function () {
    var v = $('selfieVideo'), c = $('selfieCanvas');
    var w = Math.min(v.videoWidth || 640, 720), h = Math.round(w * (v.videoHeight || 480) / (v.videoWidth || 640));
    c.width = w; c.height = h; c.getContext('2d').drawImage(v, 0, 0, w, h);
    var url = c.toDataURL('image/jpeg', 0.8);
    c.toBlob(function (b) { selfieBlob = b; FieldErr.clear($('selfieBox')); }, 'image/jpeg', 0.8);
    draft.selfie = url; showSelfie(url); stopCam();
    SLOC.forEach(function (n) { f(n).value = ''; });
    save(); selfieLoc();           // location captured at the moment of the selfie
  });

  /* ---- restore draft ---- */
  try {
    var d = JSON.parse(localStorage.getItem(DRAFT) || 'null');
    if (d) {
      if (d.name && !d.first_name) d.first_name = d.name;
      ['first_name', 'last_name', 'mobile', 'email', 'km_range'].forEach(function (n) { if (d[n]) f(n).value = d[n]; });
      if (d.state) { st.value = d.state; fillDistricts(d.district); csRefresh(st); }
      csRefresh(f('km_range'));
      LOC.concat(SLOC).forEach(function (n) { if (d[n]) f(n).value = d[n]; });
      if (d.selfie) {
        draft.selfie = d.selfie; showSelfie(d.selfie);
        var raw = atob(d.selfie.split(',')[1]), bytes = new Uint8Array(raw.length);   // the security policy blocks fetch() of a data: URL
        for (var i = 0; i < raw.length; i++) bytes[i] = raw.charCodeAt(i);
        selfieBlob = new Blob([bytes], { type: 'image/jpeg' });
      }
    }
  } catch (e) {}
  if (!f('latitude').value) askLoc();   // as soon as the page opens

  /* ---- submit (AJAX: the page never reloads, so nothing is lost on errors) ---- */
  function serverErrors(errors) { modal(false); if (errors.name) errors.first_name = errors.name; FieldErr.apply(form, errors); }
  function note(t) { FieldErr.notify(t); }
  form.addEventListener('submit', function (e) {
    e.preventDefault();
    FieldErr.begin(form);
    var bad = function (n, m) { FieldErr.set(f(n), m); };
    f('name').value = (f('first_name').value.trim() + ' ' + f('last_name').value.trim()).trim();
    if (!f('first_name').value.trim()) bad('first_name', 'First name is required.');
    if (!f('mobile').value.trim()) bad('mobile', 'Mobile number is required.');
    else if (!/^[6-9][0-9]{9}$/.test(f('mobile').value)) bad('mobile', 'Enter a valid 10-digit mobile number.');
    if (!f('email').value.trim()) bad('email', 'Email is required.');
    else if (!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(f('email').value.trim())) bad('email', 'Enter a valid email address.');
    if (!f('state').value) bad('state', 'Select your state.');
    if (!f('district').value) bad('district', 'Select your city.');
    if (!f('km_range').value) bad('km_range', 'Select how far you can cover.');
    function big(el) { return el.files[0] && el.files[0].size > 5 * 1024 * 1024; }
    if (!f('aadhaar_file').files[0]) bad('aadhaar_file', 'Aadhaar front is required.');
    else if (big(f('aadhaar_file'))) bad('aadhaar_file', 'File must be under 5 MB.');
    if (!f('aadhaar_back').files[0]) bad('aadhaar_back', 'Aadhaar back is required.');
    else if (big(f('aadhaar_back'))) bad('aadhaar_back', 'File must be under 5 MB.');
    if (big(f('dl_file'))) bad('dl_file', 'File must be under 5 MB.');
    if (big(f('dl_back'))) bad('dl_back', 'File must be under 5 MB.');
    if (!selfieBlob) FieldErr.set($('selfieBox'), 'A live selfie is required.');
    if (!f('accept_terms').checked) bad('accept_terms', 'Please accept the Partner Terms and Conditions.');
    if (FieldErr.reveal(form)) return;

    openOtp();
  });

  /* ---- email OTP popup: the application is saved only after the code is verified ---- */
  var csrf = document.querySelector('meta[name="csrf-token"]').content, otpToken = '', timer = null;
  function otpErr(m) { if (m) FieldErr.set($('ptCode'), m); else FieldErr.clear($('ptCode')); }
  function modal(open) { $('ptModal').classList.toggle('hidden', !open); }
  function cooldown(sec) {
    var b = $('ptResend'); clearInterval(timer); b.disabled = true;
    function tick() { b.textContent = sec > 0 ? 'Resend code in ' + sec + 's' : 'Resend code'; if (sec <= 0) { b.disabled = false; clearInterval(timer); } sec--; }
    tick(); timer = setInterval(tick, 1000);
  }
  function json(url, body) {
    return fetch(url, { method: 'POST', credentials: 'same-origin', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf }, body: JSON.stringify(body) })
      .then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { return { ok: r.ok, status: r.status, j: j }; }); });
  }
  function sendCode(fromResend) {
    var btn = $('submitBtn'); btn.disabled = true;
    var body = {}; ['name', 'mobile', 'email', 'state', 'district', 'km_range'].forEach(function (n) { body[n] = f(n).value; });
    return json('/become-a-partner/code', body).then(function (x) {
      if (x.ok) {
        otpToken = x.j.token; f('email').dataset.sent = f('email').value; $('ptCode').maxLength = x.j.length;
        $('ptMasked').textContent = x.j.test ? 'Enter your verification code.' : 'We have sent a verification code to your email: ' + x.j.email_masked;
        $('ptOtp').classList.remove('hidden'); $('ptDone').classList.add('hidden'); otpErr(''); $('ptCode').value = ''; modal(true); cooldown(x.j.resend_seconds); $('ptCode').focus();
      } else if (x.status === 422 && x.j.errors) { serverErrors(x.j.errors); }
      else if (x.status === 429) { if (fromResend) { otpErr(x.j.message); cooldown(x.j.retry_after || 60); } else if (otpToken && f('email').dataset.sent === f('email').value) { modal(true); cooldown(x.j.retry_after || 60); } else note(x.j.message || 'Too many requests. Try again later.'); }
      else note('Could not send the code. Please try again.');
    }).catch(function () { note('Network error. Your data is safe, please try again.'); }).then(function () { btn.disabled = false; });
  }
  function openOtp() { sendCode(false); }
  $('ptResend').addEventListener('click', function () { sendCode(true); });
  $('ptCancel').addEventListener('click', function () { modal(false); });

  function finalSubmit() {
    var fd = new FormData(form);
    ['dl_file', 'dl_back'].forEach(function (n) { fd.delete(n); if (f(n).files[0]) fd.append(n, f(n).files[0]); });
    fd.append('selfie_file', selfieBlob, 'selfie.jpg'); fd.append('otp_token', otpToken);
    return fetch(form.action, { method: 'POST', body: fd, credentials: 'same-origin', headers: { Accept: 'application/json' } })
      .then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { return { ok: r.ok, status: r.status, j: j }; }); });
  }
  $('ptVerify').addEventListener('click', function () {
    var b = $('ptVerify'); otpErr('');
    if (!$('ptCode').value.trim()) return otpErr('Enter the verification code.');
    b.disabled = true; var label = b.textContent; b.textContent = 'Verifying...';
    json('/become-a-partner/verify', { token: otpToken, code: $('ptCode').value }).then(function (x) {
      if (!x.ok) { otpErr(x.j.message || 'Verification failed.'); return null; }
      b.textContent = 'Submitting...';
      return finalSubmit().then(function (y) {
        if (y.ok && y.j.submitted) { localStorage.removeItem(DRAFT); clearInterval(timer); $('ptOtp').classList.add('hidden'); $('ptDone').classList.remove('hidden'); return; }
        if (y.status === 422 && y.j.errors) { serverErrors(y.j.errors); }
        else otpErr('Submit failed (' + (y.j.message || y.status) + '). Your data is safe, please try again.');
      });
    }).catch(function () { otpErr('Network error. Please try again.'); }).then(function () { b.disabled = false; b.textContent = label; });
  });
  $('ptCode').addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); $('ptVerify').click(); } });
})();
</script>
