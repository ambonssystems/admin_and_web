/** Admin > Plans: plans list + editor, features registry, payment details, store go-live queue. */
export function initAmbonsPlans() {
    const root = document.getElementById('mainTab-plans');
    if (!root) return;
    const $ = (id) => document.getElementById(id);
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const esc = (v) => String(v ?? '').replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
    const money = (v) => '₹' + Number(v || 0).toLocaleString('en-IN');
    const toast = (m) => { const el = $('admToast'), t = $('admToastMsg'); if (!el || !t) return; t.textContent = m; el.hidden = false; clearTimeout(window.__mkToastTimer); window.__mkToastTimer = setTimeout(() => { el.hidden = true; }, 3500); };
    const api = async (url, method = 'GET', body = null) => {
        const isForm = body instanceof FormData;
        const res = await fetch('/api/admin' + url, { method, credentials: 'same-origin', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf, ...(body && !isForm ? { 'Content-Type': 'application/json' } : {}) }, body: body ? (isForm ? body : JSON.stringify(body)) : undefined });
        const d = await res.json().catch(() => ({}));
        if (!res.ok) throw new Error(Object.values(d.errors || {}).flat()[0] || d.message || 'Request failed');
        return d;
    };
    let S = { plans: [], features: [], stores: [], payment: {} }, editing = null, showOld = false;
    const ib = 'w-8 h-8 rounded-full border border-line bg-paper hover:border-blue grid place-items-center cursor-pointer text-ink';
    const set = (d) => { S = { ...S, ...d }; draw(); };

    /* ---------- plans ---------- */
    const isOld = (p) => !p.is_active && /\(old\)$/i.test(p.name);
    const shown = () => S.plans.filter((p) => showOld || !isOld(p));
    const priceLine = (p) => p.contact_only ? 'Contact our team' : p.is_trial ? `Free for ${[[p.trial_weeks, 'week'], [p.trial_days, 'day'], [p.trial_hours, 'hour']].filter(([n]) => n > 0).map(([n, w]) => `${n} ${w}${n === 1 ? '' : 's'}`).join(' ')}` : +p.price > 0 ? `${money(p.price)} / ${p.billing === 'monthly' ? 'month' : 'year'}${p.setup_fee > 0 ? ` + ${money(p.setup_fee)} setup` : ''}` : 'Price not decided';
    const planCard = (p) => `<div class="min-h-[132px] min-w-0 rounded-2xl border border-line p-3 flex flex-col justify-between gap-1 ${p.is_active ? '' : 'opacity-60'}" data-plan="${p.id}">
        <div class="min-w-0"><p class="font-display font-semibold text-base text-ink truncate" title="${esc(p.name)}">${esc(p.name)}</p>
            <p class="text-xs text-ink mt-1">${priceLine(p)}</p>
            <p class="text-xs text-mute">${p.stores} ${p.stores === 1 ? 'store' : 'stores'}</p></div>
        <div class="flex items-center justify-between gap-1 flex-wrap">
            <label class="flex items-center gap-2 text-xs text-mute cursor-pointer"><input type="checkbox" data-a="toggle" ${p.is_active ? 'checked' : ''} class="w-4 h-4 accent-blue" aria-label="${esc(p.name)} on or off"><span>${p.is_active ? 'On' : 'Off'}</span></label>
            <button type="button" data-a="edit" title="Edit ${esc(p.name)}" aria-label="Edit ${esc(p.name)}" class="w-9 h-9 shrink-0 inline-grid place-items-center rounded-full border bg-paper cursor-pointer border-line text-ink hover:border-blue hover:text-bluetext"><i class="hgi-stroke hgi-pencil-edit-02 text-[18px] leading-none pointer-events-none" aria-hidden="true"></i></button>
        </div></div>`;

    // Groups can be closed; the choice is remembered on this browser.
    let closed = [];
    try { closed = JSON.parse(localStorage.getItem('plClosed') || '[]'); } catch (e) { /* storage off */ }
    const drawGrid = () => {
        const plans = shown(), groups = {};
        S.features.forEach((f) => (groups[f.grp || 'Other'] ||= []).push(f));
        $('ftGroups').innerHTML = Object.keys(groups).map((g) => `<option value="${esc(g)}">`).join('');
        const cell = (p, f) => {
            const m = p.features?.[f.key] || { enabled: false, limit: null };
            return `<td class="px-2 py-1.5 text-center" data-plan="${p.id}"><span class="inline-flex items-center gap-1.5">
                <input type="checkbox" data-on ${m.enabled ? 'checked' : ''} class="w-4 h-4 accent-blue" aria-label="${esc(f.name)} in ${esc(p.name)}">
                ${f.type === 'limit' ? `<input type="number" min="0" data-limit value="${m.limit ?? ''}" ${m.enabled ? '' : 'disabled'} placeholder="∞" aria-label="${esc(f.name)} limit in ${esc(p.name)}" class="w-16 h-8 rounded-lg border border-line bg-paper px-2 text-xs text-ink text-center disabled:opacity-30 focus:border-blue focus:outline-none">` : ''}
            </span></td>`;
        };
        $('plGrid').innerHTML = S.features.length ? `<table class="w-full text-sm border-collapse"><thead><tr class="text-xs text-mute"><th class="sticky left-0 bg-paper text-left font-medium py-2 pr-3 min-w-[180px]">Feature</th>${plans.map((p) => `<th class="px-2 font-medium whitespace-nowrap">${esc(p.name)}</th>`).join('')}</tr></thead>
            ${Object.entries(groups).map(([g, list]) => `<tbody><tr><th colspan="${plans.length + 1}" class="text-left pt-3 pb-1"><button type="button" data-grp="${esc(g)}" data-no-busy aria-expanded="${!closed.includes(g)}" class="sticky left-0 inline-flex items-center gap-2 min-h-[36px] font-display font-semibold text-xs uppercase tracking-wider text-bluetext cursor-pointer"><i class="hgi-stroke hgi-arrow-${closed.includes(g) ? 'right' : 'down'}-01 text-base" aria-hidden="true"></i>${esc(g)} <span class="text-mute font-medium normal-case tracking-normal">${list.length}</span></button></th></tr>
                ${(closed.includes(g) ? [] : list).map((f) => `<tr class="border-t border-line" data-ft="${f.id}"><td class="sticky left-0 bg-paper py-1.5 pr-3"><span class="flex items-center justify-between gap-2"><span class="text-ink" title="${esc(f.description || f.key)}">${esc(f.name)}${f.unit ? ` <span class="text-xs text-mute">(${esc(f.unit)})</span>` : ''}</span><button type="button" data-fd title="Delete feature" aria-label="Delete ${esc(f.name)}" class="shrink-0 w-7 h-7 rounded-full grid place-items-center text-mute hover:text-danger cursor-pointer"><i class="hgi-stroke hgi-delete-02"></i></button></span></td>${plans.map((p) => cell(p, f)).join('')}</tr>`).join('')}</tbody>`).join('')}</table>` : '<p class="text-sm text-mute">No features yet.</p>';
    };

    const showFields = () => {
        const f = $('plForm'), trial = f.elements.is_trial.checked;
        f.querySelectorAll('[data-pl-trial]').forEach((el) => { el.hidden = !trial; });
        f.querySelectorAll('[data-pl-paid]').forEach((el) => { el.hidden = trial || f.elements.contact_only.checked; });
    };
    $('plForm').addEventListener('change', showFields);

    const openPlan = (p) => {
        editing = p ? p.id : null;
        const f = $('plForm'); $('plErr').classList.add('hidden');
        $('plTitle').textContent = p ? 'Edit plan' : 'Add plan';
        const d = p || { name: '', product: 'medical-store', price: 0, billing: 'yearly', setup_fee: 0, trial_weeks: 0, trial_days: 0, trial_hours: 0, notice_hours: 168, badge: '', level: '', contact_only: false, sort_order: S.plans.length + 1, is_trial: false, is_active: true };
        for (const k of ['name', 'product', 'price', 'billing', 'setup_fee', 'trial_weeks', 'trial_days', 'trial_hours', 'badge', 'level', 'sort_order']) { f.elements[k].value = d[k] ?? ''; f.elements[k].dispatchEvent(new Event('change')); }
        f.elements.notice_d.value = Math.floor((d.notice_hours || 0) / 24); f.elements.notice_h.value = (d.notice_hours || 0) % 24;
        f.elements.is_trial.checked = !!d.is_trial; f.elements.contact_only.checked = !!d.contact_only; f.elements.is_active.checked = !!d.is_active;
        $('plMore').hidden = !p;
        f.querySelector('details').open = false; showFields();
        $('plModal').showModal();
    };

    const collect = () => {
        const f = $('plForm'); const o = {};
        for (const k of ['name', 'product', 'price', 'billing', 'setup_fee', 'trial_weeks', 'trial_days', 'trial_hours', 'badge', 'sort_order']) o[k] = f.elements[k].value;
        o.level = f.elements.level.value === '' ? null : Number(f.elements.level.value); o.contact_only = f.elements.contact_only.checked;
        o.notice_hours = Number(f.elements.notice_d.value || 0) * 24 + Number(f.elements.notice_h.value || 0);
        o.is_trial = f.elements.is_trial.checked; o.is_active = f.elements.is_active.checked;
        return o;
    };

    const ask = (title, text, { note = false } = {}) => new Promise((resolve) => {
        const m = $('plConfirm'); $('plcTitle').textContent = title; $('plcText').textContent = text; $('plcNote').hidden = !note; $('plcNote').value = '';
        const done = (v) => { m.close(); $('plcYes').onclick = $('plcNo').onclick = null; resolve(v); };
        $('plcYes').onclick = () => done({ ok: true, note: $('plcNote').value }); $('plcNo').onclick = () => done(null); m.showModal();
    });

    const planOf = (el) => S.plans.find((x) => x.id === +el.closest('[data-plan]').dataset.plan);
    $('plList').addEventListener('click', (e) => { const b = e.target.closest('[data-a="edit"]'); if (b) openPlan(planOf(b)); });
    $('plList').addEventListener('change', async (e) => {
        const b = e.target.closest('[data-a="toggle"]'); if (!b) return;
        try { const r = await api(`/plans/${planOf(b).id}/active`, 'PUT', { is_active: b.checked }); set(r); toast(r.message); } catch (x) { b.checked = !b.checked; toast(x.message); }
    });
    $('plOld').addEventListener('click', () => { showOld = !showOld; draw(); });
    $('plGrid').addEventListener('change', async (e) => {
        const td = e.target.closest('td[data-plan]'); if (!td) return;
        const limit = td.querySelector('[data-limit]');
        try { set(await api(`/plans/${td.dataset.plan}/features/${td.closest('[data-ft]').dataset.ft}`, 'PUT', { enabled: td.querySelector('[data-on]').checked, limit: limit && limit.value !== '' ? Number(limit.value) : null })); toast('Saved'); }
        catch (x) { toast(x.message); draw(); }
    });
    $('plGrid').addEventListener('click', async (e) => {
        const g = e.target.closest('[data-grp]');
        if (g) {
            const name = g.dataset.grp;
            closed = closed.includes(name) ? closed.filter((x) => x !== name) : [...closed, name];
            try { localStorage.setItem('plClosed', JSON.stringify(closed)); } catch (x) { /* storage off */ }
            drawGrid(); $('plGrid').querySelector(`[data-grp="${CSS.escape(name)}"]`)?.focus(); return;
        }
        const b = e.target.closest('[data-fd]'); if (!b) return;
        const f = S.features.find((x) => x.id === +b.closest('[data-ft]').dataset.ft);
        if (!(await ask('Delete this feature?', `"${f.name}" will be removed from every plan.`))) return;
        try { const r = await api(`/plan-features/${f.id}`, 'DELETE'); set(r); toast(r.message); } catch (x) { toast(x.message); }
    });
    $('plNew').addEventListener('click', () => openPlan(null));
    const closeModal = () => $('plModal').close();
    $('plCancel').addEventListener('click', closeModal); root.querySelector('[data-pl-close]').addEventListener('click', closeModal);
    $('plSave').addEventListener('click', async () => {
        try { const r = await api(editing ? `/plans/${editing}` : '/plans', editing ? 'PUT' : 'POST', collect()); closeModal(); set(r); toast(r.message); }
        catch (x) { $('plErr').textContent = x.message; $('plErr').classList.remove('hidden'); }
    });
    $('plDup').addEventListener('click', async () => { try { const r = await api(`/plans/${editing}/duplicate`, 'POST'); closeModal(); set(r); toast(r.message); } catch (x) { toast(x.message); } });
    $('plDel').addEventListener('click', async () => {
        const p = S.plans.find((x) => x.id === editing); closeModal();
        if (!(await ask('Delete this plan?', `"${p.name}" will be removed for good. This cannot be undone.`))) return;
        try { const r = await api(`/plans/${p.id}`, 'DELETE'); set(r); toast(r.message); } catch (x) { toast(x.message); }
    });

    /* ---------- add feature ---------- */
    $('ftNew').addEventListener('click', () => { $('ftErr').classList.add('hidden'); $('ftModal').showModal(); });
    root.querySelector('[data-ft-close]').addEventListener('click', () => $('ftModal').close());
    $('ftAdd').addEventListener('click', async (e) => {
        e.preventDefault(); const f = $('ftForm'); $('ftErr').classList.add('hidden');
        try { const r = await api('/plan-features', 'POST', { name: f.elements.name.value, grp: f.elements.grp.value, key: f.elements.key.value || null, type: f.elements.type.value, unit: f.elements.unit.value, description: f.elements.description.value }); f.reset(); $('ftModal').close(); set(r); toast(r.message); }
        catch (x) { $('ftErr').textContent = x.message; $('ftErr').classList.remove('hidden'); }
    });
    $('ftForm').addEventListener('submit', (e) => e.preventDefault());

    /* ---------- payment ---------- */
    const drawPay = () => {
        $('payUpi').value = S.payment.upi || ''; $('payNote').value = S.payment.note || '';
        $('payQrImg').hidden = !S.payment.qr; if (S.payment.qr) $('payQrImg').src = S.payment.qr; $('payQrNone').hidden = !!S.payment.qr; $('payQrRm').hidden = !S.payment.qr;
    };
    const savePay = async (extra = {}, file = null) => {
        const fd = new FormData(); fd.append('upi', $('payUpi').value); fd.append('note', $('payNote').value);
        if (file) fd.append('qr', file); if (extra.remove_qr) fd.append('remove_qr', '1');
        try { const r = await api('/plan-payment', 'POST', fd); set(r); toast(r.message); } catch (x) { toast(x.message); }
    };
    $('paySave').addEventListener('click', () => savePay());
    $('payQrBtn').addEventListener('click', () => $('payQrFile').click());
    $('payQrFile').addEventListener('change', () => { const f = $('payQrFile').files[0]; if (f) savePay({}, f); $('payQrFile').value = ''; });
    $('payQrRm').addEventListener('click', () => savePay({ remove_qr: true }));

    /* ---------- payments to check ---------- */
    const drawPayments = () => {
        const list = S.payments || [];
        $('payList').innerHTML = list.length ? `<table class="w-full text-sm"><thead><tr class="text-left text-xs text-mute"><th class="py-2 pr-3 font-medium">Store</th><th class="pr-3 font-medium">For</th><th class="pr-3 font-medium">Amount</th><th class="pr-3 font-medium">UTR</th><th class="font-medium text-right">Action</th></tr></thead><tbody>
            ${list.map((p) => `<tr class="border-t border-line align-top" data-payment="${p.id}">
                <td class="py-3 pr-3"><p class="text-ink">${esc(p.store?.store_name)}</p><p class="text-xs text-mute">${esc(p.store?.mobile)} · ${esc(p.ref)}</p></td>
                <td class="py-3 pr-3">${esc(p.item || '-')}<p class="text-xs text-mute">${p.kind === 'plan' ? 'Plan' : 'Theme'}</p></td>
                <td class="py-3 pr-3 whitespace-nowrap">${money(+p.amount)}</td>
                <td class="py-3 pr-3"><p class="text-ink">${esc(p.utr)}</p>${p.has_screenshot ? `<a class="text-xs text-bluetext hover:underline" target="_blank" rel="noopener" href="/api/admin/plan-payments/${p.id}/screenshot">Screenshot</a>` : ''}</td>
                <td class="py-3 text-right whitespace-nowrap">${p.status === 'pending'
                    ? '<button type="button" data-pay-act="reject" class="px-3 min-h-[32px] rounded-full border border-line text-xs font-medium cursor-pointer">Reject</button> <button type="button" data-pay-act="approve" class="px-3 min-h-[32px] rounded-full bg-blue text-blueink text-xs font-medium cursor-pointer">Approve</button>'
                    : `<span class="text-xs text-mute">${p.status === 'approved' ? 'Approved' : 'Rejected'}</span>`}</td></tr>`).join('')}</tbody></table>` : '<p class="text-sm text-mute">No payments yet.</p>';
    };
    $('payList').addEventListener('click', async (e) => {
        const b = e.target.closest('[data-pay-act]'); if (!b) return;
        const p = S.payments.find((x) => x.id === +b.closest('[data-payment]').dataset.payment), a = b.dataset.payAct;
        const r = await ask(a === 'approve' ? 'Approve payment?' : 'Reject payment?', a === 'approve' ? `Is ${money(+p.amount)} with UTR ${p.utr} in your bank?` : 'The store sees your note and can send the UTR again.', { note: a === 'reject' });
        if (!r) return;
        try { const d = await api(`/plan-payments/${p.id}/${a}`, 'POST', { note: r.note }); set(d); toast(d.message); } catch (x) { toast(x.message); }
    });

    /* ---------- stores queue ---------- */
    const STATUS = { none: 'Not started', trial: 'Free trial', payment_pending: 'Waiting for payment', fsda_review: 'FSDA check', fsda_rejected: 'Licence not verified', live: 'Live', paused: 'Paused' };
    const drawStores = () => {
        const waiting = S.stores.filter((s) => ['payment_pending', 'fsda_review'].includes(s.site_status)).length + (S.payments || []).filter((p) => p.status === 'pending').length;
        document.querySelectorAll('[data-pl-badge]').forEach((el) => { el.hidden = !waiting; el.textContent = waiting; });
        const rows = S.stores.filter((s) => ['payment_pending', 'fsda_review'].includes(s.site_status));
        $('stWaiting').hidden = !rows.length;
        $('plStores').innerHTML = rows.length ? `<table class="w-full text-sm"><thead><tr class="text-left text-xs text-mute"><th class="py-2 pr-3 font-medium">User</th><th class="pr-3 font-medium">Plan</th><th class="pr-3 font-medium">Status</th><th class="font-medium text-right">Action</th></tr></thead><tbody>
            ${rows.map((s) => `<tr class="border-t border-line align-top" data-store="${s.id}">
                <td class="py-3 pr-3"><p class="text-ink">${esc(s.store_name)}</p><p class="text-xs text-mute">${esc(s.product_name || 'No product chosen')}</p><p class="text-xs text-mute">${esc(s.code)} · ${esc(s.owner_name)} · ${esc(s.mobile)}${s.drug_licence_no ? ' · ' + esc(s.drug_licence_no) : ''}</p></td>
                <td class="pr-3">${esc(s.site_status === 'payment_pending' || s.site_status === 'fsda_review' ? (s.selected_plan?.name || '-') : (s.plan?.name || '-'))}${s.selected_plan && ['payment_pending', 'fsda_review'].includes(s.site_status) ? `<p class="text-xs text-mute">${money(+s.selected_plan.price + +s.selected_plan.setup_fee)}${s.payment_ref ? ' · ' + esc(s.payment_ref) : ''}</p>` : ''}</td>
                <td class="pr-3"><span class="inline-flex px-2.5 py-0.5 rounded-full bg-lav text-bluetext text-xs font-medium">${STATUS[s.site_status] || esc(s.site_status)}</span>${s.weeks_left && s.site_status === 'trial' ? `<p class="text-xs text-mute mt-1">${esc(s.weeks_left)}</p>` : ''}</td>
                <td class="text-right"><div class="card-actions">
                    <button type="button" data-sa="view" aria-label="View user" class="w-8 h-8 rounded-full border border-line grid place-items-center cursor-pointer hover:border-blue"><i class="hgi-stroke hgi-view text-[15px]"></i></button>
                    ${s.site_status === 'payment_pending' ? '<button type="button" data-sa="paid" class="px-3 min-h-[32px] rounded-full bg-blue text-blueink text-xs font-medium cursor-pointer">Mark paid</button>' : ''}
                    ${s.site_status === 'fsda_review' ? '<button type="button" data-sa="reject" class="px-3 min-h-[32px] rounded-full border border-line text-xs font-medium cursor-pointer">Reject</button><button type="button" data-sa="approve" class="px-3 min-h-[32px] rounded-full bg-blue text-blueink text-xs font-medium cursor-pointer">FSDA approved, go live</button>' : ''}
                </div></td></tr>`).join('')}</tbody></table>` : '<p class="text-sm text-mute">No stores yet.</p>';
    };
    $('plUser').addEventListener('click', (e) => { if (e.target.closest('[data-pu-close]') || e.target === $('plUser')) $('plUser').close(); });
    $('plStores').addEventListener('click', async (e) => {
        const b = e.target.closest('[data-sa]'); if (!b) return;
        const s = S.stores.find((x) => x.id === +b.closest('[data-store]').dataset.store), a = b.dataset.sa;
        if (a === 'view') {
            const rows = [['Business name', s.store_name], ['Owner', s.owner_name], ['ID', s.code], ['Mobile', s.mobile], ['Email', s.email], ['City', s.city], ['Product', s.product_name || 'Not chosen'], ['Status', STATUS[s.site_status] || s.site_status], ['Plan', s.plan?.name || s.selected_plan?.name || '-'], ['Drug licence', s.drug_licence_no || '-'], ['Web address', s.subdomain ? s.subdomain + '.ambons.com' : '-']];
            $('plUserBody').innerHTML = rows.map(([k, v]) => `<dt class="text-mute">${esc(k)}</dt><dd class="text-ink break-words">${esc(v)}</dd>`).join('');
            $('plUser').showModal(); return;
        }
        const q = { paid: ['Mark as paid?', `Confirm that the payment for "${s.store_name}" has been received. The store moves to the FSDA check.`], approve: ['Go live?', `FSDA check for "${s.store_name}" is done. The website goes live and the owner is emailed.`], reject: ['Reject after FSDA check?', `"${s.store_name}" will not go live. The owner is emailed.`] }[a];
        const r = await ask(q[0], q[1], { note: a === 'reject' }); if (!r) return;
        try { const d = await api(`/plan-stores/${s.id}/${a}`, 'POST', { note: r.note }); set(d); toast(d.message); } catch (x) { toast(x.message); }
    });

    /* ---------- store QR codes ---------- */
    let QR = [];
    const drawQr = () => {
        $('qrList').innerHTML = QR.length ? QR.map((q) => `<div class="rounded-2xl border border-line p-3 min-w-0" data-qr="${q.id}">
            <div class="flex items-center justify-between gap-2"><p class="text-sm text-ink truncate">${esc(q.store)}</p><label class="flex items-center gap-1.5 text-[11px] text-mute cursor-pointer"><input type="checkbox" data-qa ${q.is_active ? 'checked' : ''} class="w-4 h-4 accent-blue" aria-label="QR of ${esc(q.store)} on or off">On</label></div>
            <a href="${esc(q.link)}" target="_blank" rel="noopener" class="block text-[11px] text-bluetext hover:underline break-all">${esc(q.link)}</a>
            <p class="text-[11px] text-mute">${q.scans} scans · ${q.scans_7d} in 7 days</p></div>`).join('') : '<p class="text-sm text-mute">No QR codes yet. One is made for each store when it goes live.</p>';
    };
    $('qrList').addEventListener('change', async (e) => {
        const b = e.target.closest('[data-qa]'); if (!b) return;
        try { const r = await api(`/store-qrs/${b.closest('[data-qr]').dataset.qr}/active`, 'PUT', { is_active: b.checked }); QR = r.qrs; drawQr(); toast(r.message); } catch (x) { b.checked = !b.checked; toast(x.message); }
    });

    function draw() {
        $('plList').innerHTML = shown().map(planCard).join('') || '<p class="text-sm text-mute">No plans yet.</p>';
        const old = S.plans.filter(isOld).length; $('plOld').hidden = !old; $('plOld').textContent = showOld ? 'Hide old plans' : `Show old plans (${old})`;
        drawGrid(); drawPay(); drawPayments(); drawStores(); drawQr();
    }
    const load = async () => { try { set(await api('/plans')); QR = (await api('/store-qrs')).qrs; drawQr(); } catch (e) { /* not logged in */ } };
    ['plans:open', 'stores:open', 'help:open'].forEach((n) => document.addEventListener(n, load));
    if (window.__AMBONS_ADMIN__?.authenticated) load();
}
