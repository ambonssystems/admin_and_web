/** Admin > Ambons Website > Policy & Pages > Partner terms editor. */
export function initPartnerTerms() {
    const save = document.getElementById('ptermsSave');
    if (!save) return;
    const $ = (id) => document.getElementById(id);
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const call = async (method, body) => {
        const res = await fetch('/api/admin/partners/terms', { method, credentials: 'same-origin', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf }, body: body ? JSON.stringify(body) : undefined });
        const d = await res.json().catch(() => ({}));
        if (!res.ok) throw new Error(Object.values(d.errors || {}).flat()[0] || d.message || 'Request failed');
        return d;
    };
    const err = (m) => { $('ptermsErr').textContent = m || ''; $('ptermsErr').classList.toggle('hidden', !m); };
    const load = () => call('GET').then((d) => { $('ptermsVersion').value = d.version; $('ptermsText').value = d.markdown; }).catch(() => {});
    load();
    document.querySelector('[data-sec="pages"]')?.addEventListener('click', load);
    save.addEventListener('click', async () => {
        err('');
        try {
            await call('PUT', { version: $('ptermsVersion').value.trim(), markdown: $('ptermsText').value });
            const el = $('admToast'), t = $('admToastMsg');
            if (el && t) { t.textContent = 'Partner terms saved.'; el.hidden = false; clearTimeout(window.__mkToastTimer); window.__mkToastTimer = setTimeout(() => { el.hidden = true; }, 3500); }
        } catch (e) { err(e.message); }
    });
}
