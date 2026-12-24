/** Admin > Ambons Website > OTP & Test setup: OTP settings, test users, shared email template editor with live preview. */
export function initAmbonsPartnerOtp() {
    const save = document.getElementById('otpSaveBtn');
    if (!save) return;
    const $ = (id) => document.getElementById(id);
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const api = async (method, body, url = '/api/admin/partners/otp-settings') => {
        const res = await fetch(url, { method, credentials: 'same-origin', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf }, body: body ? JSON.stringify(body) : undefined });
        const data = await res.json().catch(() => ({}));
        if (!res.ok) throw new Error(Object.values(data.errors || {}).flat()[0] || data.message || 'Request failed');
        return data;
    };
    const toast = (m) => { const el = $('admToast'), t = $('admToastMsg'); if (!el || !t) return; t.textContent = m; el.hidden = false; clearTimeout(window.__mkToastTimer); window.__mkToastTimer = setTimeout(() => { el.hidden = true; }, 3500); };
    const err = (m) => { $('otpErr').textContent = m || ''; $('otpErr').classList.toggle('hidden', !m); };

    const fill = (s) => {
        $('otpLength').value = String(s.length); $('otpLength').dispatchEvent(new Event('change'));
        $('otpExpiry').value = s.expiry_min; $('otpResend').value = s.resend_seconds;
        $('otpNoreply').value = s.noreply_email || ''; $('otpMarketing').value = s.marketing_email || ''; $('otpSender').value = s.sender_email; $('otpSenderName').value = s.sender_name;
        $('otpSmtpHost').value = s.smtp_host || ''; $('otpSmtpPort').value = s.smtp_port || '465'; $('otpSmtpUser').value = s.smtp_username || ''; $('otpSmtpPass').value = ''; $('otpSmtpPass').placeholder = s.smtp_password_set ? '•••••••• saved (type to replace)' : 'Enter the SMTP password';
        $('otpTestTo').value = s.test_recipient || ''; $('otpTestOn').checked = !!s.test_enabled; $('otpTestCode').value = s.test_code || '';
    };
    let loaded = false;
    const load = async () => { try { fill((await api('GET')).settings); loaded = true; } catch (e) { /* not logged in */ } };

    save.addEventListener('click', async () => {
        err('');
        try {
            const r = await api('PUT', {
                length: $('otpLength').value, expiry_min: +$('otpExpiry').value, resend_seconds: +$('otpResend').value,
                noreply_email: $('otpNoreply').value.trim(), marketing_email: $('otpMarketing').value.trim(), sender_email: $('otpSender').value.trim(), sender_name: $('otpSenderName').value.trim(), test_enabled: $('otpTestOn').checked, test_code: $('otpTestCode').value.trim(),
                smtp_host: $('otpSmtpHost').value.trim(), smtp_port: +$('otpSmtpPort').value || null, smtp_username: $('otpSmtpUser').value.trim(), smtp_password: $('otpSmtpPass').value, test_recipient: $('otpTestTo').value.trim(),
            });
            fill(r.settings); toast(r.message);
        } catch (e) { err(e.message); }
    });
    $('otpTestBtn').addEventListener('click', async () => {
        err(''); const b = $('otpTestBtn'); b.disabled = true;
        try { toast((await api('POST', {}, '/api/admin/partners/otp-test-email')).message); } catch (e) { err(e.message); }
        b.disabled = false;
    });
    document.addEventListener('click', (e) => { if (!loaded && e.target.closest('[data-sec="otp"]')) load(); });
    if (window.__AMBONS_ADMIN__?.authenticated) load();
    initMailTemplate(api, toast);
    initTestUsers(api, toast);
}

function initMailTemplate(api, toast) {
    const $ = (id) => document.getElementById(id);
    if (!$('mtFrame')) return;
    const U = '/api/admin/partners/mail-template';
    const KIND = { otp: 'otp', user: 'welcome_user', partner: 'welcome_partner' };
    const PER = ['subject', 'heading', 'body', 'steps'];
    const fields = [...document.querySelectorAll('[data-mt]')];
    let data = {}, defaultHtml = {}, slot = 'otp', view = 'desktop', timer = null, seq = 0;
    const key = (k) => (PER.includes(k) && slot !== 'otp' ? slot + '_' + k : k);
    const mode = () => data[slot + '_mode'] === 'html' ? 'html' : 'fields';
    const err = (m) => { $('mtErr').textContent = m || ''; $('mtErr').classList.toggle('hidden', !m); };
    const fit = () => { const f = $('mtFrame'); f.style.width = view === 'mobile' ? '375px' : '100%'; f.style.height = view === 'mobile' ? '760px' : '640px'; };
    const on = (b, v) => { b.classList.toggle('bg-blue', v); b.classList.toggle('text-blueink', v); b.classList.toggle('border-blue', v); };
    const preview = async () => {
        const n = ++seq;
        try {
            const r = await api('POST', { kind: KIND[slot], template: data, minutes: +$('otpExpiry').value || undefined }, U + '/preview');
            if (n !== seq) return;
            $('mtFrame').srcdoc = r.html; $('mtSubject').textContent = 'Subject: ' + r.subject;
        } catch (e) { /* keep last preview */ }
    };
    const later = () => { clearTimeout(timer); timer = setTimeout(preview, 350); };
    // show the fields of the active template and mode
    const draw = () => {
        const m = mode();
        fields.forEach((f) => { f.value = data[key(f.dataset.mt)] ?? ''; });
        document.querySelectorAll('[data-mt-grp="fields"]').forEach((el) => { el.style.display = m === 'fields' && !(el.dataset.mtOnly === 'welcome' && slot === 'otp') ? '' : 'none'; });
        $('mtHtmlWrap').style.display = m === 'html' ? '' : 'none';
        if (m === 'html') $('mtHtml').value = data[slot + '_html'] || defaultHtml[slot] || '';
        document.querySelectorAll('[data-mt-kind]').forEach((b) => on(b, b.dataset.mtKind === slot));
        document.querySelectorAll('[data-mt-mode]').forEach((b) => on(b, b.dataset.mtMode === m));
        preview();
    };
    const setLogo = (u) => { $('mtLogo').hidden = !u; if (u) $('mtLogo').src = u; $('mtLogoNone').hidden = !!u; $('mtLogoRm').hidden = !u; };
    const fill = (r) => { data = { ...r.template }; defaultHtml = r.default_html || {}; setLogo(r.logo_url); draw(); };
    let loaded = false;
    const load = async () => { try { fill(await api('GET', null, U)); loaded = true; } catch (e) { /* not logged in */ } };
    fields.forEach((f) => f.addEventListener('input', () => { data[key(f.dataset.mt)] = f.value; later(); }));
    $('mtHtml').addEventListener('input', () => { data[slot + '_html'] = $('mtHtml').value; later(); });
    $('otpExpiry').addEventListener('input', later);
    document.querySelectorAll('[data-mt-kind]').forEach((b) => b.addEventListener('click', () => { slot = b.dataset.mtKind; err(''); draw(); }));
    document.querySelectorAll('[data-mt-mode]').forEach((b) => b.addEventListener('click', () => {
        data[slot + '_mode'] = b.dataset.mtMode; err('');
        if (b.dataset.mtMode === 'html' && !data[slot + '_html']) data[slot + '_html'] = defaultHtml[slot] || '';
        draw();
    }));
    document.querySelectorAll('[data-mt-view]').forEach((b) => b.addEventListener('click', () => {
        view = b.dataset.mtView; fit();
        document.querySelectorAll('[data-mt-view]').forEach((x) => { const v = x === b; x.classList.toggle('bg-blue', v); x.classList.toggle('text-blueink', v); x.classList.toggle('text-ink', !v); });
    }));
    $('mtSave').addEventListener('click', async () => { err(''); try { const r = await api('PUT', data, U); fill(r); toast(r.message); } catch (e) { err(e.message); } });
    $('mtReset').addEventListener('click', async () => { err(''); try { const r = await api('POST', {}, U + '/reset'); fill(r); toast(r.message); } catch (e) { err(e.message); } });
    $('mtTest').addEventListener('click', async () => {
        err(''); const b = $('mtTest'); b.disabled = true;
        try { toast((await api('POST', { kind: KIND[slot], template: data, minutes: +$('otpExpiry').value || undefined }, U + '/test')).message); } catch (e) { err(e.message); }
        b.disabled = false;
    });
    $('mtLogoBtn').addEventListener('click', () => $('mtLogoFile').click());
    $('mtLogoFile').addEventListener('change', async () => {
        const f = $('mtLogoFile').files[0]; if (!f) return; err('');
        const fd = new FormData(); fd.append('logo', f);
        try {
            const res = await fetch(U + '/logo', { method: 'POST', credentials: 'same-origin', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' }, body: fd });
            const d = await res.json().catch(() => ({}));
            if (!res.ok) throw new Error(Object.values(d.errors || {}).flat()[0] || d.message || 'Upload failed');
            setLogo(d.logo_url); data.logo = d.template.logo; preview(); toast(d.message);
        } catch (e) { err(e.message); }
        $('mtLogoFile').value = '';
    });
    $('mtLogoRm').addEventListener('click', async () => { err(''); try { const r = await api('POST', { remove: true }, U + '/logo'); setLogo(r.logo_url); data.logo = r.template.logo; preview(); toast(r.message); } catch (e) { err(e.message); } });
    document.addEventListener('click', (e) => { if (!loaded && e.target.closest('[data-sec="otp"]')) load(); });
    if (window.__AMBONS_ADMIN__?.authenticated) load();
}

function initTestUsers(api, toast) {
    const $ = (id) => document.getElementById(id);
    const list = $('tuList'), form = $('tuForm');
    if (!list) return;
    const U = '/api/admin/partners/test-users';
    const esc = (v) => String(v ?? '').replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
    const cap = (v) => v.charAt(0).toUpperCase() + v.slice(1);
    let users = [], editing = null, open = null, confirming = null;
    const ib = 'w-8 h-8 rounded-full border border-line bg-paper hover:border-blue grid place-items-center cursor-pointer text-ink';
    const err = (m) => { $('tuErr').textContent = m || ''; $('tuErr').classList.toggle('hidden', !m); };

    const draw = () => {
        if (!users.length) { list.innerHTML = '<p class="text-sm text-mute">No test users yet.</p>'; return; }
        list.innerHTML = users.map((u) => `
            <div class="rounded-2xl border border-line p-3 ${u.is_enabled ? '' : 'opacity-60'}" data-id="${u.id}">
                <div class="flex items-center gap-3 flex-wrap">
                    <div class="min-w-0 flex-1 basis-40">
                        <p class="text-sm text-ink font-medium truncate">${esc(u.name)} <span class="ml-1 px-2 py-0.5 rounded-full bg-lav text-bluetext text-[11px] font-medium">Test</span></p>
                        <p class="text-xs text-mute truncate">${esc(u.email || u.mobile)} · ${u.plan_name ? esc(u.plan_name) + ' plan' : cap(u.type)} · ${cap(u.status)}</p>
                    </div>
                    <button type="button" data-a="toggle" class="px-3 min-h-[30px] rounded-full border border-line text-xs font-medium cursor-pointer ${u.is_enabled ? 'text-ink' : 'text-mute'}">${u.is_enabled ? 'Enabled' : 'Disabled'}</button>
                    <a href="/partner/test-login/${u.id}" target="_blank" rel="noopener" class="text-xs font-medium text-bluetext underline">Login as test</a>
                    <div class="flex gap-1.5">
                        <button type="button" data-a="view" title="View" class="${ib}"><i class="hgi-stroke hgi-view"></i></button>
                        <button type="button" data-a="edit" title="Edit" class="${ib}"><i class="hgi-stroke hgi-edit-02"></i></button>
                        <button type="button" data-a="del" title="Delete" class="${ib}"><i class="hgi-stroke hgi-delete-02"></i></button>
                    </div>
                </div>
                ${open === u.id ? `<dl class="mt-3 grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 text-xs"><dt class="text-mute">Email</dt><dd>${esc(u.email || '-')}</dd><dt class="text-mute">Mobile</dt><dd>${esc(u.mobile || '-')}</dd><dt class="text-mute">Sign in</dt><dd>Partner login with the email or mobile above, then the fixed test code (Test OTP mode must be on).</dd></dl>` : ''}
                ${confirming === u.id ? `<div class="mt-3 flex items-center gap-2 flex-wrap text-xs"><span class="text-ink">Delete this test user? This cannot be undone.</span><button type="button" data-a="yes" class="px-3 min-h-[30px] rounded-full bg-danger text-blueink font-medium cursor-pointer">Delete</button><button type="button" data-a="no" class="px-3 min-h-[30px] rounded-full border border-line font-medium cursor-pointer">Cancel</button></div>` : ''}
            </div>`).join('');
    };
    const load = async () => { try { users = (await api('GET', null, U)).users; draw(); } catch (e) { /* not logged in */ } };
    const show = (u) => {
        editing = u ? u.id : null; err('');
        for (const k of ['name', 'email', 'mobile', 'type', 'status']) { form.elements[k].value = u ? (u[k] ?? '') : (k === 'type' ? 'partner' : k === 'status' ? 'approved' : ''); form.elements[k].dispatchEvent(new Event('change')); }
        form.hidden = false; form.elements.name.focus();
    };
    $('tuNewBtn').addEventListener('click', () => show(null));
    $('tuCancel').addEventListener('click', (e) => { e.preventDefault(); form.hidden = true; });
    form.addEventListener('submit', (e) => e.preventDefault());
    $('tuSave').addEventListener('click', async (e) => {
        e.preventDefault(); err('');
        const d = Object.fromEntries(['name', 'email', 'mobile', 'type', 'status'].map((k) => [k, form.elements[k].value.trim() || null]));
        try { await api(editing ? 'PUT' : 'POST', d, editing ? `${U}/${editing}` : U); form.hidden = true; toast('Test user saved.'); load(); } catch (x) { err(x.message); }
    });
    list.addEventListener('click', async (e) => {
        const b = e.target.closest('[data-a]'); if (!b) return;
        const id = +b.closest('[data-id]').dataset.id, u = users.find((x) => x.id === id), a = b.dataset.a;
        if (a === 'view') { open = open === id ? null : id; draw(); }
        else if (a === 'edit') show(u);
        else if (a === 'del') { confirming = id; draw(); }
        else if (a === 'no') { confirming = null; draw(); }
        else if (a === 'yes') { try { await api('DELETE', null, `${U}/${id}`); confirming = null; toast('Test user deleted.'); load(); } catch (x) { toast(x.message); } }
        else if (a === 'toggle') { try { await api('PUT', { is_enabled: !u.is_enabled }, `${U}/${id}`); load(); } catch (x) { toast(x.message); } }
    });
    document.addEventListener('click', (e) => { if (e.target.closest('[data-sec="otp"]')) load(); });
    if (window.__AMBONS_ADMIN__?.authenticated) load();
}
