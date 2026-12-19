/** Admin > Ambons Website > Policy & Pages > Rejection reasons (add, edit, reorder, on/off, delete). */
export function initAmbonsRejectReasons() {
    const list = document.getElementById('rrList');
    if (!list) return;
    const $ = (id) => document.getElementById(id);
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const toast = (m) => { const el = $('admToast'), t = $('admToastMsg'); if (!el || !t) return; t.textContent = m; el.hidden = false; clearTimeout(window.__mkToastTimer); window.__mkToastTimer = setTimeout(() => { el.hidden = true; }, 3500); };
    const api = async (url, method = 'GET', body) => {
        const res = await fetch(url, { method, credentials: 'same-origin', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf }, body: body ? JSON.stringify(body) : undefined });
        const data = await res.json().catch(() => ({}));
        if (!res.ok) throw new Error(Object.values(data.errors || {}).flat()[0] || data.message || 'Request failed');
        return data;
    };
    const U = '/api/admin/partners/reasons';
    let items = [];
    const ic = (n, c = '') => `<i class="hgi-stroke hgi-${n} text-[16px] ${c}" aria-hidden="true"></i>`;
    const btn = 'w-8 h-8 rounded-full border border-line bg-paper grid place-items-center text-ink hover:border-blue cursor-pointer disabled:opacity-30 disabled:cursor-default';

    function render() {
        list.innerHTML = items.length ? items.map((r, i) => `
            <div class="flex items-center gap-2 py-2.5" data-rr="${r.id}">
                <input data-rr-text value="${esc(r.text)}" maxlength="200" class="h-[38px] flex-1 min-w-0 rounded-xl border border-transparent hover:border-line focus:border-blue bg-transparent focus:bg-paper px-2.5 text-sm text-ink focus:outline-none ${r.is_active ? '' : 'opacity-50'}" aria-label="Reason">
                <button type="button" data-rr-toggle role="switch" aria-checked="${r.is_active}" aria-label="Active" class="relative w-10 h-6 rounded-full shrink-0 cursor-pointer transition-colors ${r.is_active ? 'bg-blue' : 'bg-line'}"><span class="absolute top-0.5 ${r.is_active ? 'left-[18px]' : 'left-0.5'} w-5 h-5 rounded-full bg-paper transition-all"></span></button>
                <button type="button" data-rr-up class="${btn}" ${i === 0 ? 'disabled' : ''} aria-label="Move up">${ic('arrow-up-01')}</button>
                <button type="button" data-rr-down class="${btn}" ${i === items.length - 1 ? 'disabled' : ''} aria-label="Move down">${ic('arrow-down-01')}</button>
                <button type="button" data-rr-del class="${btn} !text-danger hover:!border-danger/40" aria-label="Delete">${ic('delete-02')}</button>
            </div>`).join('') : '<p class="py-3 text-sm text-mute">No reasons yet. Add the first one below.</p>';
    }
    const load = async () => { try { items = (await api(U)).reasons; render(); } catch (e) { /* not logged in */ } };
    const find = (el) => items.find((r) => r.id === Number(el.closest('[data-rr]')?.dataset.rr));

    list.addEventListener('change', async (e) => {
        if (!e.target.matches('[data-rr-text]')) return;
        const r = find(e.target), v = e.target.value.trim();
        if (!v) { e.target.value = r.text; return; }
        try { await api(`${U}/${r.id}`, 'PUT', { text: v }); r.text = v; toast('Reason saved.'); } catch (err) { toast(err.message); }
    });
    list.addEventListener('click', async (e) => {
        const b = e.target.closest('button'); if (!b) return;
        const r = find(b); if (!r) return;
        const i = items.indexOf(r);
        try {
            if (b.matches('[data-rr-toggle]')) { await api(`${U}/${r.id}`, 'PUT', { is_active: !r.is_active }); r.is_active = !r.is_active; }
            else if (b.matches('[data-rr-del]')) { await api(`${U}/${r.id}`, 'DELETE'); items.splice(i, 1); toast('Reason deleted.'); }
            else if (b.matches('[data-rr-up],[data-rr-down]')) {
                const j = b.matches('[data-rr-up]') ? i - 1 : i + 1;
                [items[i], items[j]] = [items[j], items[i]];
                await api(`${U}/reorder`, 'POST', { ids: items.map((x) => x.id) });
            } else return;
            render();
        } catch (err) { toast(err.message); load(); }
    });
    $('rrAddForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const v = $('rrNew').value.trim(); if (!v) return;
        try { items.push((await api(U, 'POST', { text: v })).reason); $('rrNew').value = ''; render(); toast('Reason added.'); } catch (err) { toast(err.message); }
    });
    document.addEventListener('click', (e) => { if (e.target.closest('[data-sec="pages"]')) load(); });
    if (window.__AMBONS_ADMIN__?.authenticated) load();
}
