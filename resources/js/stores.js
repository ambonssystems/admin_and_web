/** Admin > Stores: sign-ups and their progress. */
export function initAmbonsStores() {
    const root = document.getElementById('mainTab-stores');
    if (!root) return;
    const $ = (id) => document.getElementById(id);
    const esc = (v) => String(v ?? '').replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
    const day = (v) => (v ? new Date(v).toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' }) : '-');
    const STATUS = { none: 'Not started', trial: 'Free trial', payment_pending: 'Waiting for payment', fsda_review: 'FSDA check', fsda_rejected: 'Licence not verified', live: 'Live', paused: 'Paused' };
    let rows = [];

    const draw = () => {
        const q = $('stSearch').value.trim().toLowerCase(), who = $('stWho').value;
        const list = rows.filter((s) => (who === 'all' || s.test === (who === 'test')) && (!q || [s.code, s.store_name, s.owner_name, s.mobile, s.email, s.city, s.state].join(' ').toLowerCase().includes(q)));
        const week = Date.now() - 7 * 864e5;
        $('stSum').textContent = `${list.length} shown · ${list.filter((s) => new Date(s.joined) > week).length} joined in the last 7 days · ${list.filter((s) => s.status === 'live').length} live`;
        $('stRows').innerHTML = list.length ? `<table class="w-full text-sm"><thead><tr class="text-left text-xs text-mute"><th class="py-2 pr-3 font-medium">Store</th><th class="pr-3 font-medium">Contact</th><th class="pr-3 font-medium">Progress</th><th class="pr-3 font-medium">Plan</th><th class="pr-3 font-medium">Joined</th><th class="pr-3 font-medium">Last login</th><th class="font-medium">Website</th></tr></thead><tbody>
            ${list.map((s) => `<tr class="border-t border-line align-top">
                <td class="py-3 pr-3"><p class="text-ink">${esc(s.store_name)}${s.test ? ' <span class="px-2 py-0.5 rounded-full border border-line text-[11px] text-mute">Test</span>' : ''}</p><p class="text-xs text-mute">${esc([s.code, s.owner_name, s.type].filter(Boolean).join(' · '))}</p></td>
                <td class="py-3 pr-3 text-xs text-mute"><p>${esc(s.mobile)}</p><p>${esc(s.email)}</p><p>${esc([s.city, s.state].filter(Boolean).join(', '))}</p></td>
                <td class="py-3 pr-3"><span class="inline-flex px-2.5 py-0.5 rounded-full bg-lav text-bluetext text-xs font-medium">${STATUS[s.status] || esc(s.status)}</span><p class="text-xs text-mute mt-1">${s.setup ? 'Set up on ' + day(s.setup) : 'Store details not filled'}</p></td>
                <td class="py-3 pr-3 text-xs"><p class="text-ink">${esc(s.plan || '-')}</p>${s.ends ? `<p class="text-mute">${new Date(s.ends) > Date.now() ? 'Ends' : 'Ended'} ${day(s.ends)}</p>` : ''}</td>
                <td class="py-3 pr-3 text-xs text-mute whitespace-nowrap">${day(s.joined)}</td>
                <td class="py-3 pr-3 text-xs text-mute whitespace-nowrap">${day(s.last_login)}</td>
                <td class="py-3 text-xs">${s.site ? `<a class="text-bluetext hover:underline break-all" target="_blank" rel="noopener" href="${esc(s.site)}">${esc(s.site.replace(/^https?:\/\//, ''))}</a>
                    <form data-domain="${s.id}" class="flex gap-1.5 mt-1.5"><input name="domain" value="${esc(s.domain)}" maxlength="120" placeholder="Own domain" aria-label="Own domain of ${esc(s.store_name)}" class="w-32 h-8 rounded-full border border-line bg-paper px-3 text-xs text-ink"><button class="px-3 h-8 rounded-full border border-line text-xs font-medium cursor-pointer">Save</button></form>` : '-'}</td></tr>`).join('')}</tbody></table>` : '<p class="text-sm text-mute">No stores to show.</p>';
    };

    const load = async () => {
        try {
            const res = await fetch('/api/admin/stores-list', { credentials: 'same-origin', headers: { Accept: 'application/json' } });
            if (res.ok) { rows = (await res.json()).stores; draw(); }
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
    $('stSearch').addEventListener('input', draw); $('stWho').addEventListener('change', draw);
    document.addEventListener('stores:open', load);
}
