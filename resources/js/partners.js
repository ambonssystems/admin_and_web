import { pageName } from './format';

export function initAmbonsPartners() {
    if (!window.__AMBONS_ADMIN__) return;

    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const $ = (id) => document.getElementById(id);
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const pill = { approved: 'bg-success/10 text-success', rejected: 'bg-danger/10 text-danger', pending: 'bg-lav text-bluetext' };
    const LS = 'ambons_pt_prefs';
    const saved = (() => { try { return JSON.parse(localStorage.getItem(LS) || '{}'); } catch (e) { return {}; } })();
    const st = { sort: saved.sort || 'applied', dir: saved.dir || 'desc', filter: saved.filter || 'new', partners: [], reasons: [], gallery: [], modal: null, pushed: false };
    const icon = (n, size = 18) => `<i class="hgi-stroke hgi-${n} text-[${size}px] leading-none" aria-hidden="true"></i>`;
    const iconBtn = (attr, id, name, label, cls = 'text-ink hover:border-blue hover:text-bluetext') =>
        `<button type="button" ${attr}="${id}" title="${label}" aria-label="${label}" class="w-9 h-9 grid place-items-center rounded-full border border-line bg-paper cursor-pointer transition-colors ${cls}">${icon(name)}</button>`;
    const btnBase = 'inline-flex items-center justify-center gap-1.5 min-h-[42px] px-4 rounded-full font-display font-medium text-sm cursor-pointer transition-colors disabled:opacity-60';

    function toast(msg) {
        const el = $('admToast'), txt = $('admToastMsg');
        if (!el || !txt) return;
        txt.textContent = msg;
        el.hidden = false;
        clearTimeout(window.__mkToastTimer);
        window.__mkToastTimer = setTimeout(() => { el.hidden = true; }, 3500);
    }

    async function api(url, opts = {}) {
        const isForm = opts.body instanceof FormData;
        const res = await fetch(url, {
            credentials: 'same-origin',
            headers: { Accept: 'application/json', ...(isForm ? {} : { 'Content-Type': 'application/json' }), 'X-CSRF-TOKEN': csrf },
            ...opts,
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok) throw new Error(data.message || Object.values(data.errors || {})[0]?.[0] || 'Request failed');
        return data;
    }

    const keys = {
        applied: (p) => p.created_at || '', name: (p) => (p.name || '').toLowerCase(),
        area: (p) => `${p.state || ''} ${p.district || ''}`.toLowerCase(), status: (p) => (p.is_locked ? 'z' : '') + (p.status || ''),
    };
    const sorted = (list) => { const k = keys[st.sort] || keys.applied, m = st.dir === 'asc' ? 1 : -1; return [...list].sort((a, b) => (k(a) > k(b) ? 1 : k(a) < k(b) ? -1 : 0) * m); };
    const th = (key, label, cls = '') => {
        const on = st.sort === key;
        return `<th class="py-2 pr-3 ${cls}"><button type="button" data-pt-sort="${key}" class="inline-flex items-center gap-1 cursor-pointer font-medium ${on ? 'text-ink' : 'text-mute hover:text-ink'}" aria-label="Sort by ${label}">${label}<i class="hgi-stroke ${on ? (st.dir === 'asc' ? 'hgi-sort-by-up-01' : 'hgi-sort-by-down-01') : 'hgi-arrow-up-down opacity-50'} text-[14px]"></i></button></th>`;
    };
    // Remember tab + sort per admin user (DB), with localStorage as a fallback.
    function persist() {
        const p = { filter: st.filter, sort: st.sort, dir: st.dir };
        try { localStorage.setItem(LS, JSON.stringify(p)); } catch (e) { /* private mode */ }
        api('/api/admin/partners/prefs', { method: 'PUT', body: JSON.stringify(p) }).catch(() => {});
    }
    let prefsLoaded = false;

    function showCounts(c) {
        document.querySelectorAll('[data-pt-count]').forEach((el) => { el.textContent = c[el.dataset.ptCount] ?? 0; });
        const n = c.new || 0;
        document.querySelectorAll('[data-pt-newdot]').forEach((el) => { el.hidden = !n; el.textContent = n > 99 ? '99+' : n; });
        document.querySelectorAll('[data-pt-newdot-mini]').forEach((el) => { el.hidden = !n; });
    }

    async function load() {
        try {
            const res = await api(`/api/admin/partners?status=${st.filter}`);
            if (!prefsLoaded && typeof res.prefs?.filter === 'string') {
                prefsLoaded = true;
                const changed = res.prefs.filter !== st.filter;
                Object.assign(st, { filter: res.prefs.filter, sort: res.prefs.sort || st.sort, dir: res.prefs.dir || st.dir });
                if (changed) { load(); return; }
            }
            prefsLoaded = true;
            st.partners = sorted(res.partners);
            st.reasons = res.reasons || [];
            showCounts(res.counts || {});
            document.querySelectorAll('.pt-pill').forEach((b) => {
                const on = b.dataset.ptFilter === st.filter;
                b.setAttribute('aria-selected', on ? 'true' : 'false');
                ['bg-blue', 'text-blueink'].forEach((k) => b.classList.toggle(k, on));
                ['border', 'border-line', 'bg-paper', 'text-ink'].forEach((k) => b.classList.toggle(k, !on));
            });
            $('ptRows').innerHTML = st.partners.length ? `
                <table class="w-full text-sm text-left">
                    <thead class="text-mute text-xs"><tr>
                        ${th('name', 'Name')}<th class="pr-3">Mobile</th>${th('area', 'Area / Range')}${th('applied', 'Applied')}${th('status', 'Status')}<th class="text-right">Actions</th>
                    </tr></thead>
                    <tbody class="divide-y divide-line">${st.partners.map((p) => `
                        <tr>
                            <td class="py-3 pr-3 font-medium text-ink">${esc(p.name)}</td>
                            <td class="pr-3">${esc(p.mobile)}</td>
                            <td class="pr-3">${esc(p.district)}, ${esc(p.state)}<span class="block text-xs text-mute">${esc(p.km_range)} km</span></td>
                            <td class="pr-3 text-mute whitespace-nowrap">${esc(p.applied)}</td>
                            <td class="pr-3"><span class="px-2.5 py-0.5 rounded-full text-xs font-medium ${pill[p.status] || pill.pending}">${esc(p.status)}</span>${p.is_locked ? '<span class="ml-1 px-2.5 py-0.5 rounded-full text-xs font-medium bg-danger/10 text-danger">locked</span>' : ''}</td>
                            <td><div class="flex justify-end gap-1.5">
                                ${iconBtn('data-pt-view', p.id, 'view', 'View')}
                                ${iconBtn('data-pt-edit', p.id, 'pencil-edit-02', 'Edit')}
                                ${iconBtn('data-pt-lockrow', p.id, p.is_locked ? 'square-unlock-01' : 'square-lock-02', p.is_locked ? 'Unlock' : 'Lock', p.is_locked ? 'text-danger hover:border-danger/40' : 'text-ink hover:border-blue hover:text-bluetext')}
                                ${iconBtn('data-pt-delete', p.id, 'delete-02', 'Delete', 'text-danger hover:border-danger/40')}
                            </div></td>
                        </tr>`).join('')}
                    </tbody>
                </table>` : '<p class="py-8 text-center text-mute text-sm">No applications found.</p>';
        } catch (err) { toast(err.message); }
    }

    /* ---- modal shell ---- */
    function openModal(html, wide = true) {
        if (!st.modal) {
            st.modal = document.createElement('div');
            st.modal.className = 'fixed inset-0 z-[60] bg-night/60 grid place-items-center p-4';
            st.modal.addEventListener('mousedown', (e) => { if (e.target === st.modal) closeModal(); });
            document.body.appendChild(st.modal);
        }
        st.modal.innerHTML = `<div class="w-full ${wide ? 'max-w-[960px]' : 'max-w-[440px]'} max-h-[90vh] overflow-y-auto rounded-[22px] bg-paper border border-line p-6 shadow-xl">${html}</div>`;
        st.modal.hidden = false;
    }
    function closeModal(fromPop = false) {
        if (st.modal) st.modal.hidden = true;
        if (fromPop) st.pushed = false;
        if (!fromPop && st.pushed) { st.pushed = false; history.back(); }
    }
    const closeBtn = `<button type="button" data-pt-close aria-label="Close" class="w-10 h-10 grid place-items-center rounded-full border border-line text-ink hover:border-blue hover:text-bluetext cursor-pointer shrink-0">${icon('cancel-01', 20)}</button>`;
    const find = (id) => st.partners.find((x) => x.id === Number(id));

    /* ---- view ---- */
    const docUrl = (p, key) => `/admin/partners/${p.id}/id-file/${key}`;
    function thumb(p, label, key, d, idx) {
        const box = 'w-full aspect-[3/2] rounded-xl border border-line overflow-hidden grid place-items-center';
        const inner = !d
            ? `<div class="${box} border-dashed bg-lav/35 text-mute text-xs">Not uploaded</div>`
            : `<button type="button" data-pt-zoom="${idx}" class="${box} bg-lav/35 cursor-pointer hover:border-blue transition-colors" aria-label="Open ${label}">${d.is_pdf
                ? `<i class="hgi-stroke hgi-pdf-01 text-[34px] text-bluetext leading-none" aria-hidden="true"></i>`
                : `<img src="${docUrl(p, key)}" alt="${label}" class="w-full h-full object-cover" loading="lazy">`}</button>`;
        return `<figure class="grid gap-1.5 justify-items-center w-full">${inner}<figcaption class="text-xs font-medium text-mute">${label}</figcaption></figure>`;
    }

    function logLine(l) {
        const names = { created: 'Applied', approved: 'Approved', rejected: 'Rejected', locked: 'Locked', unlocked: 'Unlocked', edited: 'Edited', deleted: 'Deleted' };
        return `<li class="flex gap-3 py-1.5 text-xs border-b border-line/60"><span class="w-[120px] shrink-0 text-mute">${esc(l.at)}</span><span class="w-[70px] shrink-0 font-medium text-ink">${esc(names[l.action] || l.action)}</span><span class="min-w-0 text-mute">${esc(l.admin || '')}${l.note ? ' · ' + esc(l.note) : ''}</span></li>`;
    }

    function viewHtml(p) {
        const sections = [
            ['Aadhaar', [['Front', 'aadhaar', p.docs.aadhaar], ['Back', 'aadhaar_back', p.docs.aadhaar_back]]],
            ['Driving Licence', [['Front', 'dl', p.docs.dl], ['Back', 'dl_back', p.docs.dl_back]]],
        ];
        st.gallery = [];
        if (p.selfie) st.gallery.push({ label: 'Selfie', url: docUrl(p, 'selfie'), pdf: p.selfie.is_pdf });
        sections.forEach(([t, items]) => items.forEach(([side, key, d]) => { if (d) st.gallery.push({ label: `${t} ${side.toLowerCase()}`, url: docUrl(p, key), pdf: d.is_pdf }); }));
        const idxOf = (key) => st.gallery.findIndex((g) => g.url === docUrl(p, key));
        const loc = (l) => l ? `<a href="${esc(l.map)}" target="_blank" rel="noopener" class="text-bluetext hover:underline">${l.lat.toFixed(5)}, ${l.lng.toFixed(5)}</a> <span class="text-mute font-normal">±${esc(l.accuracy)} m</span>` : '<span class="text-mute font-normal">Not shared</span>';
        const row = (k, v) => `<dt class="text-mute">${k}</dt><dd class="font-medium text-ink">${v}</dd>`;
        return `
            <header class="flex items-start justify-between gap-3 mb-4">
                <div><h2 class="font-display font-semibold text-[19px] text-ink leading-tight">${esc(p.name)}</h2>
                <p class="text-[13px] text-mute mt-0.5 flex items-center gap-2 flex-wrap">Application #${p.id}
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-medium ${pill[p.status] || pill.pending}">${esc(p.status)}</span>
                    ${p.is_locked ? '<span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-danger/10 text-danger">locked</span>' : ''}</p></div>
                ${closeBtn}
            </header>
            ${p.is_locked ? `<div class="mb-4 rounded-2xl border border-danger/30 bg-danger/10 p-3 text-sm text-danger"><span class="font-medium">Locked ${esc(p.locked_at || '')}.</span> ${esc(p.lock_note || '')}</div>` : ''}
            <div class="rounded-2xl border border-line p-4 flex gap-4 items-start">
                ${p.selfie ? `<button type="button" data-pt-zoom="${idxOf('selfie')}" class="shrink-0 w-[112px] aspect-[35/45] rounded-lg border border-line overflow-hidden bg-lav/35 cursor-pointer hover:border-blue" aria-label="Open selfie"><img src="${docUrl(p, 'selfie')}" alt="Selfie" class="w-full h-full object-cover"></button>`
                    : '<div class="shrink-0 w-[112px] aspect-[35/45] rounded-lg border border-dashed border-line grid place-items-center text-xs text-mute text-center">No selfie</div>'}
                <dl class="grid grid-cols-[auto_1fr] gap-x-6 gap-y-1.5 text-sm min-w-0">
                    ${row('Mobile', esc(p.mobile))}${row('Area', `${esc(p.district)}, ${esc(p.state)}`)}${row('Range', esc(p.km_range) + ' km')}${row('Applied', esc(p.applied))}
                    ${p.reviewed ? row('Reviewed', esc(p.reviewed)) : ''}${row('Consent', p.terms ? (p.terms.auto ? `Added automatically<span class="block text-xs text-mute">v${esc(p.terms.version)} · ${esc(p.terms.at)}</span>` : `v${esc(p.terms.version)} · ${esc(p.terms.at)}<span class="block text-xs text-mute break-all">IP ${esc(p.terms.ip || '-')} · ${esc(p.terms.ua || '-')}</span>`) : 'Not accepted yet')}${row('Form location', loc(p.location))}${row('Selfie location', loc(p.selfie_location))}
                </dl>
            </div>
            <h3 class="font-display font-semibold text-sm text-ink mt-5 mb-2">Documents</h3>
            <div class="grid sm:grid-cols-2 gap-4">
                ${sections.map(([t, items]) => `<div class="rounded-2xl border border-line p-4"><b class="block font-display font-medium text-sm text-ink mb-3">${t}</b><div class="grid grid-cols-2 gap-3">${items.map(([side, key, d]) => thumb(p, side, key, d, idxOf(key))).join('')}</div></div>`).join('')}
            </div>
            <div class="mt-5 grid gap-3">
                <label class="grid gap-1 text-xs font-medium text-mute"><span>Admin note (optional for approve / reject)</span>
                    <textarea id="ptNote" rows="2" maxlength="1000" class="rounded-xl border border-line bg-lav/35 p-3 text-sm text-ink font-normal focus:border-blue focus:bg-paper focus:outline-none">${esc(p.admin_note || '')}</textarea></label>
                ${st.reasons.length ? `<div class="grid gap-1.5"><span class="text-xs font-medium text-mute">Rejection reasons (tap to add to the note)</span>
                    <div id="ptReasons" class="flex flex-wrap gap-1.5">${st.reasons.map((r, i) => `<button type="button" data-pt-reason="${i}" aria-pressed="false" class="px-3 py-1.5 rounded-full border border-line bg-paper text-xs text-ink text-left cursor-pointer hover:border-blue transition-colors">${esc(r)}</button>`).join('')}</div></div>` : ''}
                <div id="ptLockBox" hidden class="grid gap-2 rounded-2xl border border-danger/30 bg-danger/50 p-3">
                    <label class="grid gap-1 text-xs font-medium text-danger"><span>Lock note (required, shown to the partner)</span>
                        <textarea id="ptLockNote" rows="2" maxlength="1000" class="rounded-xl border border-danger/30 bg-paper p-3 text-sm text-ink font-normal focus:outline-none"></textarea></label>
                    <div class="flex gap-2"><button type="button" data-pt-lock-confirm="${p.id}" class="${btnBase} bg-danger text-blueink hover:bg-ink">Confirm lock</button><button type="button" data-pt-lock-cancel class="${btnBase} border border-line bg-paper text-ink hover:border-blue">Cancel</button></div>
                </div>
                <div class="flex gap-2 flex-wrap">
                    <button type="button" data-pt-decide="approve" data-id="${p.id}" class="${btnBase} bg-blue text-blueink hover:bg-ink">${icon('checkmark-circle-02')}Approve</button>
                    <button type="button" data-pt-decide="reject" data-id="${p.id}" class="${btnBase} border border-danger/40 bg-paper text-danger hover:bg-danger/10">${icon('cancel-circle')}Reject</button>
                    ${p.is_locked
                        ? `<button type="button" data-pt-unlock="${p.id}" class="${btnBase} border border-line bg-paper text-ink hover:border-blue hover:text-bluetext">${icon('square-unlock-01')}Unlock</button>`
                        : `<button type="button" data-pt-lockopen class="${btnBase} border border-line bg-paper text-ink hover:border-danger/40 hover:text-danger">${icon('square-lock-02')}Lock</button>`}
                </div>
            </div>
            ${p.logs.length ? `<h3 class="font-display font-semibold text-sm text-ink mt-5 mb-1">History</h3><ul>${p.logs.map(logLine).join('')}</ul>` : ''}`;
    }

    function showView(id, push = true) {
        const p = find(id);
        if (!p) return;
        openModal(viewHtml(p));
        if (!p.seen_at) {
            p.seen_at = new Date().toISOString();
            api(`/api/admin/partners/${p.id}/seen`, { method: 'POST' }).then(() => load()).catch(() => {});
        }
        if (push && !st.pushed && location.pathname !== `/admin/partners/${p.id}`) { history.pushState({ tab: 'partners', id: p.id }, '', `/admin/partners/${p.id}`); st.pushed = true; }
    }

    /* ---- edit ---- */
    function showEdit(id) {
        const p = find(id);
        if (!p) return;
        const inp = 'h-[42px] rounded-xl border border-line bg-lav/35 px-3 text-sm text-ink font-normal focus:border-blue focus:bg-paper focus:outline-none';
        const fld = (label, name, val, type = 'text', extra = '') => `<label class="grid gap-1 text-xs font-medium text-mute"><span>${label}</span><input name="${name}" type="${type}" value="${esc(val)}" required ${extra} class="${inp}"></label>`;
        const file = (label, name, has) => `<label class="grid gap-1 text-xs font-medium text-mute"><span>${label} ${has ? '(replace)' : '(not uploaded)'}</span><input name="${name}" type="file" accept=".jpg,.jpeg,.png${name === 'selfie_file' ? '' : ',.pdf'}" class="${inp} pt-2 text-xs"></label>`;
        openModal(`
            <header class="flex items-start justify-between gap-3 mb-4"><h2 class="font-display font-semibold text-[19px] text-ink">Edit ${esc(p.name)}</h2>${closeBtn}</header>
            <form id="ptEditForm" data-id="${p.id}" class="grid gap-4">
                <div class="grid sm:grid-cols-2 gap-3">
                    ${fld('Name', 'name', p.name)}${fld('Mobile', 'mobile', p.mobile, 'tel', 'maxlength="10" pattern="[6-9][0-9]{9}"')}
                    ${fld('State', 'state', p.state)}${fld('District', 'district', p.district)}
                    ${fld('Range (km)', 'km_range', p.km_range, 'number', 'min="1" max="1000"')}
                    <label class="grid gap-1 text-xs font-medium text-mute"><span>Status</span>
                        <select name="status" data-ui-select>${['pending', 'approved', 'rejected'].map((s) => `<option value="${s}" ${p.status === s ? 'selected' : ''}>${s.charAt(0).toUpperCase() + s.slice(1)}</option>`).join('')}</select></label>
                </div>
                <div class="grid sm:grid-cols-2 gap-3">
                    ${file('Aadhaar front', 'aadhaar_file', p.docs.aadhaar)}${file('Aadhaar back', 'aadhaar_back', p.docs.aadhaar_back)}
                    ${file('Driving Licence front', 'dl_file', p.docs.dl)}${file('Driving Licence back', 'dl_back', p.docs.dl_back)}
                    ${file('Selfie', 'selfie_file', p.selfie)}
                </div>
                <div class="flex gap-2"><button type="submit" class="${btnBase} bg-blue text-blueink hover:bg-ink">Save changes</button><button type="button" data-pt-close class="${btnBase} border border-line bg-paper text-ink hover:border-blue">Cancel</button></div>
            </form>`);
    }

    /* ---- delete ---- */
    function showDelete(id) {
        const p = find(id);
        if (!p) return;
        openModal(`
            <h2 class="font-display font-semibold text-[19px] text-ink">Delete ${esc(p.name)}?</h2>
            <p class="text-sm text-mute mt-2">This permanently removes the application and all private files (Aadhaar, Driving Licence, selfie). This cannot be undone.</p>
            <div class="flex gap-2 mt-5"><button type="button" data-pt-delete-confirm="${p.id}" data-hold-confirm title="Press and hold to delete" class="${btnBase} bg-danger text-blueink hover:bg-ink">${icon('delete-02')}Delete</button><button type="button" data-pt-close class="${btnBase} border border-line bg-paper text-ink hover:border-blue">Cancel</button></div>`, false);
    }

    /* ---- quick lock from the list ---- */
    function showLock(id) {
        const p = find(id);
        if (!p) return;
        if (p.is_locked) { lockCall(p.id, false, ''); return; }
        openModal(`
            <h2 class="font-display font-semibold text-[19px] text-ink">Lock ${esc(p.name)}</h2>
            <p class="text-sm text-mute mt-1">The partner will see a warning with this note.</p>
            <textarea id="ptLockNote" rows="3" maxlength="1000" placeholder="Reason (required)" class="mt-3 w-full rounded-xl border border-line bg-lav/35 p-3 text-sm text-ink font-normal focus:border-blue focus:bg-paper focus:outline-none"></textarea>
            <div class="flex gap-2 mt-4"><button type="button" data-pt-lock-confirm="${p.id}" data-from-list class="${btnBase} bg-danger text-blueink hover:bg-ink">Confirm lock</button><button type="button" data-pt-close class="${btnBase} border border-line bg-paper text-ink hover:border-blue">Cancel</button></div>`, false);
    }
    async function lockCall(id, lock, note, reopen = false) {
        try {
            const res = await api(`/api/admin/partners/${id}/lock`, { method: 'POST', body: JSON.stringify({ lock, note }) });
            toast(res.message);
            await load();
            if (reopen) showView(id, false); else closeModal();
        } catch (err) { toast(err.message); }
    }

    /* ---- lightbox ---- */
    let lb = null, lbIdx = 0, lbZoom = 1;
    function lbRender() {
        const g = st.gallery[lbIdx]; if (!g) return;
        lbZoom = 1;
        lb.querySelector('[data-lb-title]').textContent = `${g.label} (${lbIdx + 1}/${st.gallery.length})`;
        lb.querySelector('[data-lb-open]').href = g.url;
        lb.querySelector('[data-lb-stage]').innerHTML = g.pdf
            ? `<iframe src="${g.url}" class="w-full h-full rounded-xl bg-paper"></iframe>`
            : `<img src="${g.url}" alt="${esc(g.label)}" class="max-w-full max-h-full object-contain transition-transform duration-150" style="transform:scale(1)">`;
        lb.querySelectorAll('[data-lb-prev],[data-lb-next]').forEach((b) => { b.hidden = st.gallery.length < 2; });
        lb.querySelectorAll('[data-lb-in],[data-lb-out]').forEach((b) => { b.hidden = g.pdf; });
    }
    function lbOpen(i) {
        if (!lb) {
            lb = document.createElement('div');
            lb.className = 'fixed inset-0 z-[70] bg-night/85 flex flex-col';
            const btn = 'w-10 h-10 grid place-items-center rounded-full bg-paper/10 text-footerink hover:bg-paper/25 cursor-pointer';
            lb.innerHTML = `
                <div class="flex items-center justify-between gap-3 px-4 py-3 text-footerink">
                    <b data-lb-title class="font-display font-medium text-sm"></b>
                    <div class="flex items-center gap-2">
                        <button type="button" data-lb-out class="${btn}" aria-label="Zoom out"><i class="hgi-stroke hgi-search-minus text-[20px] leading-none"></i></button>
                        <button type="button" data-lb-in class="${btn}" aria-label="Zoom in"><i class="hgi-stroke hgi-search-add text-[20px] leading-none"></i></button>
                        <a data-lb-open target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 h-10 px-4 rounded-full bg-paper/10 text-footerink hover:bg-paper/25 text-sm font-medium"><span>Open in new tab</span></a>
                        <button type="button" data-lb-close class="${btn}" aria-label="Close"><i class="hgi-stroke hgi-cancel-01 text-[20px] leading-none"></i></button>
                    </div>
                </div>
                <div class="relative flex-1 min-h-0 px-14 pb-6">
                    <button type="button" data-lb-prev class="${btn} absolute left-3 top-1/2 -translate-y-1/2" aria-label="Previous"><i class="hgi-stroke hgi-arrow-left-01 text-[22px] leading-none"></i></button>
                    <button type="button" data-lb-next class="${btn} absolute right-3 top-1/2 -translate-y-1/2" aria-label="Next"><i class="hgi-stroke hgi-arrow-right-01 text-[22px] leading-none"></i></button>
                    <div data-lb-stage class="w-full h-full grid place-items-center overflow-auto"></div>
                </div>`;
            document.body.appendChild(lb);
            lb.addEventListener('click', (e) => {
                const q = (s) => e.target.closest(s);
                const n = st.gallery.length;
                if (q('[data-lb-close]') || e.target === lb || e.target.matches('[data-lb-stage]')) lbClose();
                else if (q('[data-lb-prev]')) { lbIdx = (lbIdx - 1 + n) % n; lbRender(); }
                else if (q('[data-lb-next]')) { lbIdx = (lbIdx + 1) % n; lbRender(); }
                else if (q('[data-lb-in]') || q('[data-lb-out]')) {
                    lbZoom = Math.min(4, Math.max(0.5, lbZoom + (q('[data-lb-in]') ? 0.5 : -0.5)));
                    const im = lb.querySelector('[data-lb-stage] img'); if (im) im.style.transform = `scale(${lbZoom})`;
                }
            });
        }
        lb.hidden = false; lbIdx = i; lbRender();
    }
    function lbClose() { if (lb) lb.hidden = true; }
    document.addEventListener('keydown', (e) => {
        if (!lb || lb.hidden) return;
        const n = st.gallery.length;
        if (e.key === 'Escape') lbClose();
        else if (e.key === 'ArrowLeft' && n > 1) { lbIdx = (lbIdx - 1 + n) % n; lbRender(); }
        else if (e.key === 'ArrowRight' && n > 1) { lbIdx = (lbIdx + 1) % n; lbRender(); }
    });

    document.getElementById('ptTestClean')?.addEventListener('click', async () => {
        try {
            const { rows } = await api('/api/admin/partners/test-applications');
            if (!rows.length) { toast('No test applications found.'); return; }
            document.getElementById('ptTestRows').innerHTML = rows.map((r) => `<label class="flex items-center gap-2 text-sm text-ink cursor-pointer py-1"><input type="checkbox" value="${Number(r.id)}" checked class="w-4 h-4 accent-blue shrink-0"><span class="min-w-0 truncate">${String(r.name + ' · ' + r.email).replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]))}</span></label>`).join('');
            document.getElementById('ptTestBox').showModal();
        } catch (err) { toast(err.message); }
    });
    document.getElementById('ptTestNo')?.addEventListener('click', () => document.getElementById('ptTestBox').close());
    document.getElementById('ptTestYes')?.addEventListener('click', async () => {
        const ids = [...document.querySelectorAll('#ptTestRows input:checked')].map((i) => Number(i.value));
        document.getElementById('ptTestBox').close();
        if (!ids.length) return;
        try { const res = await api('/api/admin/partners/test-applications', { method: 'DELETE', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ ids }) }); toast(res.message); load(); } catch (err) { toast(err.message); }
    });

    document.addEventListener('partners:open', async (e) => {
        const id = e.detail?.id;
        if (id) { st.filter = 'all'; prefsLoaded = true; }
        await load();
        if (id) showView(id, false); else { st.pushed = false; if (st.modal) closeModal(true); }
    });

    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && st.modal && !st.modal.hidden && (!lb || lb.hidden)) closeModal(); });

    document.addEventListener('submit', async (e) => {
        const f = e.target.closest('#ptEditForm');
        if (!f) return;
        e.preventDefault();
        const b = f.querySelector('[type=submit]'); b.disabled = true;
        try {
            const res = await api(`/api/admin/partners/${f.dataset.id}/update`, { method: 'POST', body: new FormData(f) });
            toast(res.message);
            await load();
            showView(f.dataset.id, false);
        } catch (err) { toast(err.message); b.disabled = false; }
    });

    document.addEventListener('click', async (e) => {
        const t = (s) => e.target.closest(s);
        let el;
        if ((el = t('[data-pt-reason]'))) {
            const note = $('ptNote'), line = st.reasons[Number(el.dataset.ptReason)];
            const lines = note.value.split('\n').filter((l) => l.trim());
            const has = lines.includes(line), next = has ? lines.filter((l) => l !== line) : [...lines, line];
            note.value = next.join('\n').slice(0, 1000);
            el.setAttribute('aria-pressed', has ? 'false' : 'true');
            ['bg-blue', 'text-blueink', 'border-blue'].forEach((k) => el.classList.toggle(k, !has));
            ['bg-paper', 'text-ink', 'border-line'].forEach((k) => el.classList.toggle(k, has));
            return;
        }
        if ((el = t('[data-pt-filter]'))) { st.filter = el.dataset.ptFilter; persist(); load(); return; }
        if ((el = t('[data-pt-sort]'))) { const k = el.dataset.ptSort; st.dir = st.sort === k ? (st.dir === 'asc' ? 'desc' : 'asc') : (k === 'applied' ? 'desc' : 'asc'); st.sort = k; persist(); load(); return; }
        if ((el = t('[data-pt-zoom]'))) { lbOpen(Number(el.dataset.ptZoom)); return; }
        if ((el = t('[data-pt-view]'))) { showView(el.dataset.ptView); return; }
        if ((el = t('[data-pt-edit]'))) { showEdit(el.dataset.ptEdit); return; }
        if ((el = t('[data-pt-delete]'))) { showDelete(el.dataset.ptDelete); return; }
        if ((el = t('[data-pt-lockrow]'))) { showLock(el.dataset.ptLockrow); return; }
        if (t('[data-pt-close]')) { closeModal(); return; }
        if (t('[data-pt-lockopen]')) { $('ptLockBox').hidden = false; $('ptLockNote').focus(); return; }
        if (t('[data-pt-lock-cancel]')) { $('ptLockBox').hidden = true; return; }
        if ((el = t('[data-pt-lock-confirm]'))) {
            const note = $('ptLockNote').value.trim();
            if (!note) { toast('Lock note is required.'); return; }
            lockCall(el.dataset.ptLockConfirm, true, note, !el.hasAttribute('data-from-list'));
            return;
        }
        if ((el = t('[data-pt-unlock]'))) { lockCall(el.dataset.ptUnlock, false, '', true); return; }
        if ((el = t('[data-pt-delete-confirm]'))) {
            el.disabled = true;
            try { const res = await api(`/api/admin/partners/${el.dataset.ptDeleteConfirm}`, { method: 'DELETE' }); toast(res.message); closeModal(); load(); } catch (err) { toast(err.message); el.disabled = false; }
            return;
        }
        if ((el = t('[data-pt-decide]'))) {
            el.disabled = true;
            try {
                const res = await api(`/api/admin/partners/${el.dataset.id}/${el.dataset.ptDecide}`, { method: 'POST', body: JSON.stringify({ admin_note: $('ptNote').value }) });
                toast(res.message);
                await load();
                showView(el.dataset.id, false);
            } catch (err) { toast(err.message); el.disabled = false; }
        }
    });

    // Fill the sidebar new-requests dot as soon as an admin is logged in (silent when not).
    if (window.__AMBONS_ADMIN__.authenticated) fetch('/api/admin/partners?status=new', { credentials: 'same-origin', headers: { Accept: 'application/json' } }).then((r) => r.ok ? r.json() : null).then((r) => r && showCounts(r.counts || {})).catch(() => {});
}
