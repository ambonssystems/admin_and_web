/** Admin > Ambons Website > Policy & Pages: Partner terms and User policy editors (rich text). */
import { createRichText } from './richtext';

export function initPartnerTerms() {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const call = async (url, method, body) => {
        const res = await fetch(url, { method, credentials: 'same-origin', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf }, body: body ? JSON.stringify(body) : undefined });
        const d = await res.json().catch(() => ({}));
        if (!res.ok) throw new Error(Object.values(d.errors || {}).flat()[0] || d.message || 'Request failed');
        return d;
    };
    const toast = (m) => {
        const el = document.getElementById('admToast'), t = document.getElementById('admToastMsg');
        if (el && t) { t.textContent = m; el.hidden = false; clearTimeout(window.__mkToastTimer); window.__mkToastTimer = setTimeout(() => { el.hidden = true; }, 3500); }
    };

    [
        { prefix: 'pterms', url: '/api/admin/partners/terms', done: 'Partner terms saved.', version: true },
        { prefix: 'upol', url: '/api/admin/user-policy', done: 'User policy saved.', version: false },
    ].forEach((c) => {
        const mount = document.getElementById(c.prefix + 'Editor'), save = document.getElementById(c.prefix + 'Save');
        if (!mount || !save) return;
        const ed = createRichText(mount);
        const $ = (s) => document.getElementById(c.prefix + s);
        const err = (m) => { $('Err').textContent = m || ''; $('Err').classList.toggle('hidden', !m); };
        const load = () => call(c.url, 'GET').then((d) => { ed.setHtml(d.html); if (c.version) $('Version').value = d.version; }).catch(() => {});
        load();
        document.querySelector('[data-sec="pages"]')?.addEventListener('click', load);
        save.addEventListener('click', async () => {
            err('');
            try {
                const r = await call(c.url, 'PUT', { html: ed.getHtml(), ...(c.version ? { version: $('Version').value.trim() } : {}) });
                ed.setHtml(r.html);
                toast(c.done);
            } catch (e) { err(e.message); }
        });
    });
}
