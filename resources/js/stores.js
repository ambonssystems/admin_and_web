/** Admin > Stores: sign-ups and their progress. */
export function initAmbonsStores() {
    const root = document.getElementById('mainTab-stores');
    if (!root) return;
    const $ = (id) => document.getElementById(id);
    const esc = (v) => String(v ?? '').replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
    const day = (v) => (v ? new Date(v).toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' }) : '-');
    const STATUS = { none: 'Not started', trial: 'Free trial', payment_pending: 'Waiting for payment', fsda_review: 'FSDA check', fsda_rejected: 'Licence not verified', live: 'Live', paused: 'Paused' };
    let rows = [], users = [], plans = [];
    const toast = (m) => { const t = $('admToast'); if (t && m) { $('admToastMsg').textContent = m; t.hidden = false; setTimeout(() => { t.hidden = true; }, 3500); } };
    const send = async (url, method, body) => {
        const res = await fetch('/api/admin/stores-list' + url, { method, credentials: 'same-origin',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' }, body: JSON.stringify(body) });
        const d = await res.json().catch(() => ({}));
        if (d.stores) { rows = d.stores; users = d.users; plans = d.plans; draw(); drawUsers(); }
        toast(Object.values(d.errors || {}).flat()[0] || d.message || 'Not saved.');
        return res.ok;
    };
    const drawUsers = () => {
        const q = $('usSearch').value.trim().toLowerCase(), who = $('stWho').value;
        const list = users.filter((u) => (who === 'all' || u.test === (who === 'test')) && (!q || [u.id, u.name, u.mobile, u.email, u.product].join(' ').toLowerCase().includes(q)));
        $('usRows').innerHTML = list.length ? `<table class="w-full text-sm"><thead><tr class="text-left text-xs text-mute"><th class="py-2 pr-3 font-medium">ID</th><th class="pr-3 font-medium">First name</th><th class="pr-3 font-medium">Last name</th><th class="pr-3 font-medium">Contact</th><th class="font-medium">Product</th></tr></thead><tbody>${list.map((u) => `<tr class="border-t border-line"><td class="py-2 pr-3 text-xs text-ink">${esc(u.id)}</td><td class="pr-3 text-ink">${u.name ? esc(u.name.split(' ')[0]) : '<span class="text-mute">Not added</span>'}</td><td class="pr-3 text-ink">${esc(u.name.split(' ').slice(1).join(' '))}</td><td class="pr-3 text-xs text-mute">${esc([u.mobile, u.email].filter(Boolean).join(' · '))}</td><td class="text-xs text-ink">${esc(u.product)}</td></tr>`).join('')}</tbody></table>` : '<p class="text-sm text-mute">No users to show.</p>';
    };
    const edit = (s) => {
        const f = $('stForm');
        f.plan_id.innerHTML = '<option value="">No plan</option>' + plans.map((p) => `<option value="${p.id}">${esc(p.name)}</option>`).join('');
        f.dataset.id = s?.id || '';
        ['store_name', 'owner_name', 'mobile', 'email', 'city'].forEach((k) => { f.elements[k].value = s?.[k] || ''; });
        f.plan_id.value = s?.plan_id || '';
        f.hidden = false; f.elements.store_name.focus();
    };

    const draw = () => {
        const q = $('stSearch').value.trim().toLowerCase(), who = $('stWho').value;
        const list = rows.filter((s) => (who === 'all' || s.test === (who === 'test')) && (!q || [s.code, s.store_name, s.owner_name, s.mobile, s.email, s.city, s.state].join(' ').toLowerCase().includes(q)));
        const week = Date.now() - 7 * 864e5;
        $('stSum').textContent = `${list.length} shown · ${list.filter((s) => new Date(s.joined) > week).length} joined in the last 7 days · ${list.filter((s) => s.status === 'live').length} live`;
        $('stRows').innerHTML = list.length ? `<table class="w-full text-sm"><thead><tr class="text-left text-xs text-mute"><th class="py-2 pr-3 font-medium">Store ID</th><th class="pr-3 font-medium">Store</th><th class="pr-3 font-medium">Contact</th><th class="pr-3 font-medium">Progress</th><th class="pr-3 font-medium">Plan</th><th class="pr-3 font-medium">Joined</th><th class="pr-3 font-medium">Last login</th><th class="pr-3 font-medium">Website</th><th class="font-medium">Actions</th></tr></thead><tbody>
            ${list.map((s) => `<tr class="border-t border-line align-top">
                <td class="py-3 pr-3 text-xs text-ink whitespace-nowrap">${esc(s.code)}</td>
                <td class="py-3 pr-3"><p class="text-ink">${esc(s.store_name)}${s.test ? ' <span class="px-2 py-0.5 rounded-full border border-line text-[11px] text-mute">Test</span>' : ''}</p><p class="text-xs text-mute">${esc([s.owner_name, s.type].filter(Boolean).join(' · '))}</p></td>
                <td class="py-3 pr-3 text-xs text-mute"><p>${esc(s.mobile)}</p><p>${esc(s.email)}</p><p>${esc([s.city, s.state].filter(Boolean).join(', '))}</p></td>
                <td class="py-3 pr-3"><span class="inline-flex px-2.5 py-0.5 rounded-full bg-lav text-bluetext text-xs font-medium">${STATUS[s.status] || esc(s.status)}</span><p class="text-xs text-mute mt-1">${s.setup ? 'Set up on ' + day(s.setup) : 'Store details not filled'}</p></td>
                <td class="py-3 pr-3 text-xs"><p class="text-ink">${esc(s.plan || '-')}</p>${s.ends ? `<p class="text-mute">${new Date(s.ends) > Date.now() ? 'Ends' : 'Ended'} ${day(s.ends)}</p>` : ''}</td>
                <td class="py-3 pr-3 text-xs text-mute whitespace-nowrap">${day(s.joined)}</td>
                <td class="py-3 pr-3 text-xs text-mute whitespace-nowrap">${day(s.last_login)}</td>
                <td class="py-3 text-xs">${s.site ? `<a class="text-bluetext hover:underline break-all" target="_blank" rel="noopener" href="${esc(s.site)}">${esc(s.site.replace(/^https?:\/\//, ''))}</a>
                    <form data-domain="${s.id}" class="flex gap-1.5 mt-1.5"><input name="domain" value="${esc(s.domain)}" maxlength="120" placeholder="Own domain" aria-label="Own domain of ${esc(s.store_name)}" class="w-32 h-8 rounded-full border border-line bg-paper px-3 text-xs text-ink"><button class="px-3 h-8 rounded-full border border-line text-xs font-medium cursor-pointer">Save</button></form>` : '-'}</td>
                <td class="py-3 text-xs whitespace-nowrap"><button type="button" data-edit="${s.id}" data-no-busy title="Edit" aria-label="Edit" class="w-9 h-9 shrink-0 inline-grid place-items-center rounded-full border bg-paper cursor-pointer border-line text-ink hover:border-blue hover:text-bluetext"><i class="hgi-stroke hgi-pencil-edit-02 text-[18px] leading-none pointer-events-none" aria-hidden="true"></i></button> <button type="button" data-remove="${s.id}" data-no-busy title="Delete" aria-label="Delete" class="w-9 h-9 shrink-0 inline-grid place-items-center rounded-full border bg-paper cursor-pointer border-danger/40 text-danger hover:border-danger"><i class="hgi-stroke hgi-delete-02 text-[18px] leading-none pointer-events-none" aria-hidden="true"></i></button></td></tr>`).join('')}</tbody></table>` : '<p class="text-sm text-mute">No stores to show.</p>';
    };

    const load = async () => {
        try {
            const res = await fetch('/api/admin/stores-list', { credentials: 'same-origin', headers: { Accept: 'application/json' } });
            if (res.ok) { const d = await res.json(); rows = d.stores; users = d.users; plans = d.plans; draw(); drawUsers(); }
        } catch (e) { /* offline: keep what is shown */ }
    };
    $('stRows').addEventListener('submit', async (e) => {
        e.preventDefault();
        const form = e.target.closest('[data-domain]'); if (!form) return;
        const res = await fetch(`/api/admin/stores-list/${form.dataset.domain}/domain`, { method: 'PUT', credentials: 'same-origin',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' },
            body: JSON.stringify({ domain: form.domain.value }) });
        const d = await res.json().catch(() => ({}));
        if (d.stores) { rows = d.stores; draw(); }
        const t = $('admToast'); if (t) { $('admToastMsg').textContent = d.message || 'Not saved.'; t.hidden = false; setTimeout(() => { t.hidden = true; }, 3500); }
    });
    $('stAdd').addEventListener('click', () => edit(null));
    $('stCancel').addEventListener('click', () => { $('stForm').hidden = true; });
    $('stForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const f = e.target, body = Object.fromEntries(new FormData(f));
        if (await send(f.dataset.id ? '/' + f.dataset.id : '', f.dataset.id ? 'PUT' : 'POST', body)) f.hidden = true;
    });
    $('stRows').addEventListener('click', (e) => {
        const id = Number(e.target.closest('[data-edit]')?.dataset.edit || e.target.closest('[data-remove]')?.dataset.remove);
        const s = rows.find((x) => x.id === id);
        if (!s) return;
        if (e.target.closest('[data-edit]')) return edit(s);
        const typed = window.prompt(`Delete ${s.store_name} with its stock, bills and chats? This cannot be undone. Type ${s.code} to delete.`);
        if (typed !== null) send('/' + s.id, 'DELETE', { confirm: typed });
    });
    $('stSearch').addEventListener('input', draw); $('usSearch').addEventListener('input', drawUsers); $('stWho').addEventListener('change', () => { draw(); drawUsers(); });
    document.addEventListener('stores:open', load);
    if (!$('mainTab-stores').classList.contains('hidden')) load();   // opened or refreshed straight on /admin/stores: the event already fired
}
