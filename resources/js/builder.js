/** Admin > Website Builder: upload themes, set free or paid, switch them on or off. */
export function initAmbonsBuilder() {
    const root = document.getElementById('mainTab-builder');
    if (!root) return;
    const $ = (id) => document.getElementById(id);
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const esc = (v) => String(v ?? '').replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
    const toast = (m) => { const el = $('admToast'), t = $('admToastMsg'); if (!el || !t || !m) return; t.textContent = m; el.hidden = false; clearTimeout(window.__mkToastTimer); window.__mkToastTimer = setTimeout(() => { el.hidden = true; }, 3500); };
    const api = async (url, method = 'GET', body = null) => {
        const isForm = body instanceof FormData;
        const res = await fetch('/api/admin/marketing/demos' + url, { method, credentials: 'same-origin', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf, ...(body && !isForm ? { 'Content-Type': 'application/json' } : {}) }, body: body ? (isForm ? body : JSON.stringify(body)) : undefined });
        const d = await res.json().catch(() => ({}));
        if (!res.ok) throw new Error(res.status === 413 ? 'The zip is larger than this server accepts.' : Object.values(d.errors || {}).flat()[0] || d.message || 'Request failed');
        return d;
    };
    let product = null;

    const load = async () => {
        try {
            const d = await api('');
            product = d.products.find((p) => p.slug === 'medical-store') || null;
            $('wbUsage').innerHTML = d.usage.length ? `<table class="w-full text-sm"><thead><tr class="text-left text-xs text-mute"><th class="py-2 pr-3 font-medium">Store</th><th class="pr-3 font-medium">Store ID</th><th class="pr-3 font-medium">Website</th><th class="pr-3 font-medium">Using</th><th class="font-medium">Bought</th></tr></thead><tbody>${d.usage.map((u) => `<tr class="border-t border-line"><td class="py-2 pr-3 text-ink">${esc(u.store)}</td><td class="pr-3 text-mute">${esc(u.code)}</td><td class="pr-3">${u.site ? `<a href="${esc(u.site)}" target="_blank" rel="noopener" class="text-bluetext hover:underline">${esc(u.site.replace(/^https?:\/\//, ''))}</a>` : '<span class="text-mute">No website yet</span>'}</td><td class="pr-3 text-ink">${esc(u.theme)}</td><td class="text-mute">${esc(u.bought || 'None')}</td></tr>`).join('')}</tbody></table>` : '<p class="text-sm text-mute">No stores yet.</p>';
        } catch (e) { return; }
        const themes = (product?.themes || []).filter((t) => t.source === 'upload');
        $('wbList').innerHTML = themes.length ? themes.map((t) => `<div class="rounded-2xl border border-line p-3 grid gap-2 content-start ${t.is_enabled ? '' : 'opacity-60'}" data-theme="${t.id}">
            ${t.thumbnail ? `<img src="${esc(t.thumbnail)}" alt="" class="w-full aspect-video object-cover rounded-xl">` : '<div class="w-full aspect-video rounded-xl bg-lav grid place-items-center text-xs text-mute">No picture</div>'}
            <p class="text-sm text-ink font-medium truncate">${esc(t.name)}</p>
            <label class="flex items-center gap-2 text-xs text-mute cursor-pointer"><input type="checkbox" role="switch" data-free ${t.is_free ? 'checked' : ''} class="w-4 h-4 accent-blue">Free for all stores</label>
            ${t.is_free ? '' : `<label class="flex items-center gap-2 text-xs text-mute">Price (₹)<input type="number" min="0" step="0.01" data-price value="${Number(t.price)}" aria-label="Price of ${esc(t.name)}" class="w-24 h-8 rounded-lg border border-line bg-paper px-2 text-xs text-ink focus:border-blue focus:outline-none"><span>${t.price > 0 ? 'On sale' : 'Not on sale'}</span></label>`}
            <div class="flex items-center justify-between gap-2 flex-wrap">
                <label class="flex items-center gap-2 text-xs text-mute cursor-pointer"><input type="checkbox" data-on ${t.is_enabled ? 'checked' : ''} class="w-4 h-4 accent-blue">On</label>
                <a href="${esc(t.preview_url)}" target="_blank" rel="noopener" class="text-xs text-bluetext hover:underline">Preview</a>
                <button type="button" data-del title="Delete theme" aria-label="Delete theme" class="w-9 h-9 shrink-0 inline-grid place-items-center rounded-full border bg-paper cursor-pointer border-danger/40 text-danger hover:border-danger"><i class="hgi-stroke hgi-delete-02 text-[18px] leading-none pointer-events-none" aria-hidden="true"></i></button>
            </div></div>`).join('') : '<p class="text-sm text-mute">No uploaded themes yet. Stores have the Ambons design.</p>';
    };

    const act = async (fn) => { try { await fn(); } catch (e) { toast(e.message); } load(); };
    $('wbUpload').addEventListener('click', async (e) => {
        e.preventDefault();
        const f = $('wbForm'), err = $('wbErr'); err.classList.add('hidden');
        if (!product || !f.elements.name.value.trim() || !f.elements.zip.files[0]) { err.textContent = 'Give a name and choose a zip file.'; err.classList.remove('hidden'); return; }
        try { await api(`/products/${product.id}/themes`, 'POST', new FormData(f)); f.reset(); f.querySelector('[data-price-box]').hidden = false; toast('Theme uploaded.'); load(); }
        catch (x) { err.textContent = x.message; err.classList.remove('hidden'); }
    });
    $('wbForm').addEventListener('submit', (e) => e.preventDefault());
    $('wbForm').elements.is_free.addEventListener('change', (e) => { $('wbForm').querySelector('[data-price-box]').hidden = e.target.checked; });
    $('wbList').addEventListener('change', (e) => {
        const card = e.target.closest('[data-theme]'); if (!card) return;
        const body = e.target.matches('[data-price]') ? { price: Number(e.target.value || 0) } : e.target.matches('[data-free]') ? { is_free: e.target.checked } : { is_enabled: e.target.checked };
        act(async () => { await api('/themes/' + card.dataset.theme, 'PUT', body); toast('Saved'); });
    });
    $('wbList').addEventListener('click', (e) => {
        const b = e.target.closest('[data-del]'); if (!b || !confirm('Delete this theme? Stores using it go back to the Ambons design.')) return;
        act(async () => { await api('/themes/' + b.closest('[data-theme]').dataset.theme, 'DELETE'); toast('Theme deleted.'); });
    });
    // Free downloads
    const dl = async (url = '', method = 'GET', body = null) => {
        const isForm = body instanceof FormData;
        const res = await fetch('/api/admin/marketing/downloads' + url, { method, credentials: 'same-origin', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf, ...(body && !isForm ? { 'Content-Type': 'application/json' } : {}) }, body: body ? (isForm ? body : JSON.stringify(body)) : undefined });
        const d = await res.json().catch(() => ({}));
        if (!res.ok) throw new Error(res.status === 413 ? 'The zip is larger than this server accepts.' : Object.values(d.errors || {}).flat()[0] || d.message || 'Request failed');
        return d;
    };
    const num = (cls, v, label) => `<input type="number" min="0" data-${cls} value="${v}" aria-label="${label}" class="w-24 h-8 rounded-lg border border-line bg-paper px-2 text-xs text-ink focus:border-blue focus:outline-none">`;
    const loadDl = async () => {
        const { items } = await dl().catch(() => ({ items: null }));
        if (!items) return;
        $('dlList').innerHTML = items.length ? `<table class="w-full text-sm"><thead><tr class="text-left text-xs text-mute"><th class="py-2 pr-3 font-medium">Title</th><th class="pr-3 font-medium">Price (₹)</th><th class="pr-3 font-medium">Download button</th><th class="pr-3 font-medium">Real count</th><th class="pr-3 font-medium">Fake count</th><th></th></tr></thead><tbody>${items.map((i) => `<tr class="border-t border-line" data-dl="${i.id}">
            <td class="py-2 pr-3 text-ink">${esc(i.title)}<span class="block text-xs text-mute">${esc(i.file_name)}</span></td><td class="pr-3">${num('price', i.price, 'Price')}</td>
            <td class="pr-3"><input type="checkbox" role="switch" data-on ${i.is_enabled ? 'checked' : ''} aria-label="Download button on" class="w-4 h-4 accent-blue"></td>
            <td class="pr-3 text-ink">${i.downloads}</td><td class="pr-3">${num('fake', i.fake_downloads, 'Fake count')}</td>
            <td class="text-right whitespace-nowrap">${i.fake_downloads > 0 && i.fake_downloads === i.downloads ? '<button type="button" data-merge class="mr-2 h-9 px-3 rounded-full border border-line text-xs text-ink cursor-pointer hover:border-blue">Merge real and fake</button>' : ''}<button type="button" data-del title="Delete file" aria-label="Delete file" class="w-9 h-9 inline-grid place-items-center rounded-full border bg-paper cursor-pointer border-danger/40 text-danger hover:border-danger"><i class="hgi-stroke hgi-delete-02 text-[18px] leading-none pointer-events-none" aria-hidden="true"></i></button></td></tr>`).join('')}</tbody></table>` : '<p class="text-sm text-mute">No files yet.</p>';
    };
    const actDl = async (fn) => { try { await fn(); } catch (e) { toast(e.message); } loadDl(); };
    $('dlForm').addEventListener('submit', (e) => e.preventDefault());
    $('dlUpload').addEventListener('click', (e) => {
        e.preventDefault();
        const f = $('dlForm');
        if (!f.elements.title.value.trim() || !f.elements.zip.files[0]) { toast('Give a title and choose a zip file.'); return; }
        actDl(async () => { await dl('', 'POST', new FormData(f)); f.reset(); toast('File uploaded.'); });
    });
    $('dlList').addEventListener('change', (e) => {
        const row = e.target.closest('[data-dl]'); if (!row) return;
        const t = e.target, body = t.matches('[data-price]') ? { price: Number(t.value || 0) } : t.matches('[data-fake]') ? { fake_downloads: Number(t.value || 0) } : { is_enabled: t.checked };
        actDl(async () => { await dl('/' + row.dataset.dl, 'PUT', body); toast('Saved'); });
    });
    $('dlList').addEventListener('click', (e) => {
        const b = e.target.closest('[data-del], [data-merge]'); if (!b) return;
        const id = b.closest('[data-dl]').dataset.dl;
        if (b.matches('[data-merge]')) actDl(async () => { await dl(`/${id}/merge`, 'POST'); toast('Merged. The fake count is cleared.'); });
        else if (confirm('Delete this file?')) actDl(async () => { await dl('/' + id, 'DELETE'); toast('File deleted.'); });
    });

    document.addEventListener('builder:open', () => { load(); loadDl(); });
    if (location.pathname.startsWith('/admin/builder') && window.__AMBONS_ADMIN__?.authenticated) { load(); loadDl(); }
}
