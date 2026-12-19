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
    let S = { plans: [], features: [], stores: [], payment: {} }, editing = null, viewOnly = false;
    const ib = 'w-8 h-8 rounded-full border border-line bg-paper hover:border-blue grid place-items-center cursor-pointer text-ink';
    const set = (d) => { S = { ...S, ...d }; draw(); };

    /* ---------- plans ---------- */
    const planLine = (p) => {
        const price = p.is_trial ? `Free for ${p.trial_weeks} ${p.trial_weeks === 1 ? 'week' : 'weeks'}` : `${money(p.price)} / ${p.billing === 'monthly' ? 'month' : 'year'}${p.setup_fee > 0 ? ` + ${money(p.setup_fee)} setup` : ''}`;
        return `<div class="rounded-2xl border border-line p-3 ${p.is_active ? '' : 'opacity-60'}" data-plan="${p.id}">
            <div class="flex items-center gap-3 flex-wrap">
                <div class="min-w-0 flex-1 basis-48">
                    <p class="text-sm text-ink font-medium truncate">${esc(p.name)}
                        ${p.badge ? `<span class="ml-1 px-2 py-0.5 rounded-full bg-lav text-bluetext text-[11px] font-medium">${esc(p.badge)}</span>` : ''}
                        ${p.is_active ? '' : '<span class="ml-1 px-2 py-0.5 rounded-full border border-line text-mute text-[11px] font-medium">Inactive</span>'}</p>
                    <p class="text-xs text-mute">Medical store · ${price} · ${p.stores} ${p.stores === 1 ? 'store' : 'stores'}</p>
                </div>
                <div class="flex gap-1.5">
                    <button type="button" data-a="view" title="View" class="${ib}"><i class="hgi-stroke hgi-view"></i></button>
                    <button type="button" data-a="edit" title="Edit" class="${ib}"><i class="hgi-stroke hgi-edit-02"></i></button>
                    <button type="button" data-a="dup" title="Duplicate" class="${ib}"><i class="hgi-stroke hgi-copy-01"></i></button>
                    <button type="button" data-a="del" title="Delete" class="${ib}"><i class="hgi-stroke hgi-delete-02"></i></button>
                </div>
            </div></div>`;
    };

    const openPlan = (p, ro) => {
        editing = p ? p.id : null; viewOnly = !!ro;
        const f = $('plForm'); $('plErr').classList.add('hidden');
        $('plTitle').textContent = ro ? 'Plan details' : p ? 'Edit plan' : 'Add plan';
        const d = p || { name: '', product: 'medical-store', price: 0, billing: 'yearly', setup_fee: 0, trial_weeks: 0, badge: '', sort_order: S.plans.length + 1, is_trial: false, is_active: true, features: {} };
        for (const k of ['name', 'product', 'price', 'billing', 'setup_fee', 'trial_weeks', 'badge', 'sort_order']) { f.elements[k].value = d[k] ?? ''; f.elements[k].dispatchEvent(new Event('change')); }
        f.elements.is_trial.checked = !!d.is_trial; f.elements.is_active.checked = !!d.is_active;
        $('plFeatures').innerHTML = S.features.map((ft) => {
            const m = d.features?.[ft.key] || { enabled: false, limit: null };
            return `<div class="flex items-center gap-3 rounded-xl border border-line px-3 py-2" data-ft="${ft.key}">
                <label class="flex items-center gap-2 cursor-pointer flex-1 min-w-0 text-sm text-ink"><input type="checkbox" data-ft-on ${m.enabled ? 'checked' : ''} class="w-4 h-4 accent-[#2f3fe6] shrink-0"><span class="truncate" title="${esc(ft.description)}">${esc(ft.name)}</span></label>
                ${ft.type === 'limit' ? `<input type="number" min="0" data-ft-limit value="${m.limit ?? ''}" placeholder="Unlimited" title="Empty = unlimited" class="w-28 h-9 rounded-lg border border-line bg-paper px-2 text-sm text-ink focus:border-blue focus:outline-none"><span class="text-xs text-mute w-12 truncate">${esc(ft.unit || '')}</span>` : ''}
            </div>`;
        }).join('');
        [...f.elements].forEach((el) => { el.disabled = viewOnly; });
        $('plFeatures').querySelectorAll('input').forEach((el) => { el.disabled = viewOnly; });
        $('plSave').hidden = viewOnly;
        $('plModal').showModal();
    };

    const collect = () => {
        const f = $('plForm'); const o = {};
        for (const k of ['name', 'product', 'price', 'billing', 'setup_fee', 'trial_weeks', 'badge', 'sort_order']) o[k] = f.elements[k].value;
        o.is_trial = f.elements.is_trial.checked; o.is_active = f.elements.is_active.checked;
        o.features = {};
        $('plFeatures').querySelectorAll('[data-ft]').forEach((r) => { const l = r.querySelector('[data-ft-limit]'); o.features[r.dataset.ft] = { enabled: r.querySelector('[data-ft-on]').checked, limit: l && l.value !== '' ? Number(l.value) : null }; });
        return o;
    };

    const ask = (title, text, { note = false } = {}) => new Promise((resolve) => {
        const m = $('plConfirm'); $('plcTitle').textContent = title; $('plcText').textContent = text; $('plcNote').hidden = !note; $('plcNote').value = '';
        const done = (v) => { m.close(); $('plcYes').onclick = $('plcNo').onclick = null; resolve(v); };
        $('plcYes').onclick = () => done({ ok: true, note: $('plcNote').value }); $('plcNo').onclick = () => done(null); m.showModal();
    });

    $('plList').addEventListener('click', async (e) => {
        const b = e.target.closest('[data-a]'); if (!b) return;
        const p = S.plans.find((x) => x.id === +b.closest('[data-plan]').dataset.plan), a = b.dataset.a;
        try {
            if (a === 'view') openPlan(p, true);
            else if (a === 'edit') openPlan(p, false);
            else if (a === 'dup') { const r = await api(`/plans/${p.id}/duplicate`, 'POST'); set(r); toast(r.message); }
            else if (a === 'del') { if (await ask('Delete this plan?', `"${p.name}" will be removed for good. This cannot be undone.`)) { const r = await api(`/plans/${p.id}`, 'DELETE'); set(r); toast(r.message); } }
        } catch (x) { toast(x.message); }
    });
    $('plNew').addEventListener('click', () => openPlan(null, false));
    const closeModal = () => $('plModal').close();
    $('plCancel').addEventListener('click', closeModal); root.querySelector('[data-pl-close]').addEventListener('click', closeModal);
    $('plSave').addEventListener('click', async () => {
        try { const r = await api(editing ? `/plans/${editing}` : '/plans', editing ? 'PUT' : 'POST', collect()); closeModal(); set(r); toast(r.message); }
        catch (x) { $('plErr').textContent = x.message; $('plErr').classList.remove('hidden'); }
    });

    /* ---------- features ---------- */
    const drawFeatures = () => {
        $('ftList').innerHTML = S.features.map((f) => `<div class="flex items-center gap-3 rounded-xl border border-line px-3 py-2" data-f="${f.id}">
            <div class="min-w-0 flex-1"><p class="text-sm text-ink truncate">${esc(f.name)} <span class="text-xs text-mute">${esc(f.key)} · ${f.type === 'limit' ? 'limit' + (f.unit ? ' (' + esc(f.unit) + ')' : '') : 'on / off'}</span></p>
            <p class="text-xs text-mute truncate">${esc(f.description || '')}</p></div>
            <button type="button" data-fd title="Delete" class="${ib}"><i class="hgi-stroke hgi-delete-02"></i></button></div>`).join('') || '<p class="text-sm text-mute">No features yet.</p>';
    };
    $('ftList').addEventListener('click', async (e) => {
        const b = e.target.closest('[data-fd]'); if (!b) return;
        const f = S.features.find((x) => x.id === +b.closest('[data-f]').dataset.f);
        if (!(await ask('Delete this feature?', `"${f.name}" will be removed from every plan.`))) return;
        try { const r = await api(`/plan-features/${f.id}`, 'DELETE'); set(r); toast(r.message); } catch (x) { toast(x.message); }
    });
    $('ftAdd').addEventListener('click', async (e) => {
        e.preventDefault(); const f = $('ftForm'); $('ftErr').classList.add('hidden');
        try { const r = await api('/plan-features', 'POST', { name: f.elements.name.value, key: f.elements.key.value || null, type: f.elements.type.value, unit: f.elements.unit.value, description: f.elements.description.value }); f.reset(); set(r); toast(r.message); }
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

    /* ---------- stores queue ---------- */
    const STATUS = { none: 'Not started', trial: 'Free trial', payment_pending: 'Waiting for payment', fsda_review: 'FSDA check', fsda_rejected: 'Licence not verified', live: 'Live', paused: 'Paused' };
    const drawStores = () => {
        const waiting = S.stores.filter((s) => ['payment_pending', 'fsda_review'].includes(s.site_status)).length;
        document.querySelectorAll('[data-pl-badge]').forEach((el) => { el.hidden = !waiting; el.textContent = waiting; });
        $('plStores').innerHTML = S.stores.length ? `<table class="w-full text-sm"><thead><tr class="text-left text-xs text-mute"><th class="py-2 pr-3 font-medium">User</th><th class="pr-3 font-medium">Plan</th><th class="pr-3 font-medium">Status</th><th class="pr-3 font-medium">Commission</th><th class="font-medium text-right">Action</th></tr></thead><tbody>
            ${S.stores.map((s) => `<tr class="border-t border-line align-top" data-store="${s.id}">
                <td class="py-3 pr-3"><p class="text-ink">${esc(s.store_name)}</p><p class="text-xs text-mute">${esc(s.product_name || 'No product chosen')}</p><p class="text-xs text-mute">${esc(s.code)} · ${esc(s.owner_name)} · ${esc(s.mobile)}${s.drug_licence_no ? ' · ' + esc(s.drug_licence_no) : ''}</p></td>
                <td class="pr-3">${esc(s.site_status === 'payment_pending' || s.site_status === 'fsda_review' ? (s.selected_plan?.name || '-') : (s.plan?.name || '-'))}${s.selected_plan && ['payment_pending', 'fsda_review'].includes(s.site_status) ? `<p class="text-xs text-mute">${money(+s.selected_plan.price + +s.selected_plan.setup_fee)}${s.payment_ref ? ' · ' + esc(s.payment_ref) : ''}</p>` : ''}</td>
                <td class="pr-3"><span class="inline-flex px-2.5 py-0.5 rounded-full bg-lav text-bluetext text-xs font-medium">${STATUS[s.site_status] || esc(s.site_status)}</span>${s.weeks_left && s.site_status === 'trial' ? `<p class="text-xs text-mute mt-1">${esc(s.weeks_left)}</p>` : ''}</td>
                <td class="pr-3 text-xs text-mute">${s.commission ? 'Yes, paid plan' : 'No'}</td>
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

    function draw() {
        $('plList').innerHTML = S.plans.map(planLine).join('') || '<p class="text-sm text-mute">No plans yet.</p>';
        drawFeatures(); drawPay(); drawStores();
    }
    const load = async () => { try { set(await api('/plans')); } catch (e) { /* not logged in */ } };
    document.addEventListener('plans:open', load);
    if (window.__AMBONS_ADMIN__?.authenticated) load();
}
