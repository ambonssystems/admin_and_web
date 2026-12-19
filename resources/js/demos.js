import { THEME_PRESETS, contrastIssues, fixContrast, adaptToBrand, ratio } from './palettes';

/** Admin > Ambons Website > UI & Font Colors: nested tabs (Ambons site + one per demo product), palette editor, preview window, themes manager. */
export function initAmbonsDemos() {
    const bar = document.getElementById('cuTabs');
    if (!bar) return;
    const $ = (id) => document.getElementById(id);
    const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content || '';
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const toast = (m) => { const el = $('admToast'), t = $('admToastMsg'); if (!el || !t) return; t.textContent = m; el.hidden = false; clearTimeout(window.__mkToastTimer); window.__mkToastTimer = setTimeout(() => { el.hidden = true; }, 3500); };
    async function api(url, method = 'GET', body) {
        const form = body instanceof FormData;
        const res = await fetch(url, { method, credentials: 'same-origin', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf(), ...(body && !form ? { 'Content-Type': 'application/json' } : {}) }, body: body ? (form ? body : JSON.stringify(body)) : undefined });
        const data = await res.json().catch(() => ({}));
        if (!res.ok) throw new Error(Object.values(data.errors || {}).flat()[0] || data.message || 'Request failed');
        return data;
    }

    const TOKENS = [
        ['Brand & Buttons', [['blue', 'Primary Brand'], ['blue_ink', 'Button Text'], ['blue_text', 'Link / Accent']]],
        ['Fonts & Background', [['paper', 'Page Background'], ['ink', 'Main Heading'], ['mute', 'Muted / Body']]],
        ['Cards & Borders', [['lav', 'Card Tint'], ['line', 'Borders & Lines']]],
        ['Footer', [['night', 'Footer Bg'], ['footer_ink', 'Footer Font']]],
    ];
    const KEYS = TOKENS.flatMap(([, r]) => r.map(([k]) => k));
    const CALM = { name: 'Calm teal', blue: '#2c7a8c', blue_ink: '#ffffff', blue_text: '#2c7a8c', paper: '#ffffff', ink: '#13232b', mute: '#526570', lav: '#e9f3f5', line: '#d2e3e7', night: '#13232b', footer_ink: '#e6f1f3' };
    const EXTRA = [
        CALM,
        { name: 'Warm Orange', blue: '#b45309', blue_ink: '#ffffff', blue_text: '#b45309', paper: '#ffffff', ink: '#1f1408', mute: '#5b4a36', lav: '#fff4e5', line: '#f1dcc0', night: '#1f1408', footer_ink: '#fff4e5' },
        { name: 'Slate', blue: '#3b4a63', blue_ink: '#ffffff', blue_text: '#3b4a63', paper: '#ffffff', ink: '#111827', mute: '#4b5563', lav: '#eef1f6', line: '#d5dbe6', night: '#111827', footer_ink: '#f3f4f6' },
    ];
    const PRESETS = [...EXTRA, ...THEME_PRESETS.slice(1)];

    const st = { products: [], tab: 'ambons', themeId: {}, pal: null, mode: 'desktop', timer: null };
    const product = () => st.products.find((p) => String(p.id) === String(st.tab));
    const theme = () => { const p = product(); return p ? (p.themes.find((t) => t.id === st.themeId[p.id]) || p.themes.find((t) => t.is_default) || p.themes[0]) : null; };
    const card = (inner, extra = '') => `<div class="ab-card ab-wide rounded-[24px] border border-line bg-paper p-5 shadow-xs ${extra}">${inner}</div>`;
    const btn = (id, label, icon, primary = false, extra = '') => `<button type="button" id="${id}" class="inline-flex items-center justify-center gap-1.5 min-h-[34px] px-3 rounded-full text-xs font-display font-medium cursor-pointer ${primary ? 'bg-blue text-white hover:bg-ink' : 'border border-line bg-paper text-ink hover:border-blue'} transition-colors ${extra}">${icon ? `<i class="hgi-stroke hgi-${icon} text-[15px]"></i>` : ''}${label}</button>`;

    /* ---------------- tabs ---------------- */
    function renderTabs() {
        $('cuProductTabs').innerHTML = st.products.map((p) => `<button type="button" role="tab" data-cu-tab="${p.id}" class="cu-tab shrink-0 min-h-[36px] px-4 rounded-full text-sm font-display font-medium cursor-pointer whitespace-nowrap">${esc(p.name)}</button>`).join('');
        bar.querySelectorAll('.cu-tab').forEach((b) => {
            const on = b.dataset.cuTab === String(st.tab);
            b.setAttribute('aria-selected', on);
            ['bg-blue', 'text-white'].forEach((k) => b.classList.toggle(k, on));
            ['text-ink', 'hover:bg-paper'].forEach((k) => b.classList.toggle(k, !on));
        });
        $('cuPane-ambons').hidden = st.tab !== 'ambons';
        $('cuPane-demo').hidden = st.tab === 'ambons';
    }

    function select(tab) {
        st.tab = tab;
        renderTabs();
        if (tab !== 'ambons') { const t = theme(); st.pal = t ? { ...t.effective } : null; renderPane(); }
    }

    /* ---------------- palette pane ---------------- */
    function paletteControls() {
        return TOKENS.map(([group, rows]) => `<div class="rounded-2xl border border-line bg-lav/15 p-3 space-y-2">
            <p class="text-[10px] font-medium uppercase tracking-wider text-mute">${esc(group)}</p>
            <div class="grid gap-1.5">${rows.map(([k, label]) => `<label class="flex items-center gap-2 rounded-xl border border-line bg-paper px-2 py-1.5 cursor-pointer">
                <input type="color" data-dm-key="${k}" value="${st.pal[k]}" class="w-7 h-7 rounded-md border-0 bg-transparent cursor-pointer shrink-0">
                <span class="min-w-0 flex-1"><span class="block text-[11px] font-medium text-ink truncate">${label}</span><small data-dm-hex="${k}" class="block font-mono text-[10px] text-mute">${st.pal[k]}</small></span></label>`).join('')}</div></div>`).join('');
    }

    function contrastBox() {
        const issues = contrastIssues(st.pal);
        return issues.length
            ? `<div class="rounded-2xl border border-amber-300 bg-amber-50 p-3 text-xs text-amber-900 grid gap-1.5"><span class="font-medium">Low contrast: some text may be hard to read.</span>
                ${issues.map((i) => `<span>${esc(i.label)}: ${i.ratio.toFixed(1)}:1 (needs 4.5:1)</span>`).join('')}
                <button type="button" data-dm-fix class="justify-self-start mt-1 px-3 py-1 rounded-full bg-amber-900 text-white cursor-pointer">Fix contrast automatically</button></div>`
            : '<div class="rounded-2xl border border-green-200 bg-green-50 p-3 text-xs text-green-800">Contrast looks good. All text is readable.</div>';
    }

    function previewSrc() {
        const t = theme();
        if (!t) return 'about:blank';
        const sep = t.preview_url.includes('?') ? '&' : '?';
        return t.source === 'external' ? t.preview_url : `${t.preview_url}${sep}palette=${encodeURIComponent(JSON.stringify(Object.fromEntries(KEYS.map((k) => [k, st.pal[k]]))))}&t=${Date.now()}`;
    }
    function reloadPreview(now = false) {
        clearTimeout(st.timer);
        const go = () => { const f = $('dmFrame'); if (f) f.src = previewSrc(); };
        if (now) go(); else st.timer = setTimeout(go, 300);
    }

    function refreshControls() {
        KEYS.forEach((k) => { const i = document.querySelector(`[data-dm-key="${k}"]`); if (i) i.value = st.pal[k]; const h = document.querySelector(`[data-dm-hex="${k}"]`); if (h) h.textContent = st.pal[k]; });
        $('dmContrast').innerHTML = contrastBox();
    }

    function renderPane() {
        const p = product(), t = theme();
        const pane = $('cuPane-demo');
        if (!p) { pane.innerHTML = ''; return; }
        if (!t) {
            pane.innerHTML = card(`<h2 class="font-display font-semibold text-[19px] text-ink">${esc(p.name)}</h2><p class="text-sm text-mute mt-1">No themes yet. Add the first theme below.</p>`) + `<div class="mt-5">${themesCard()}</div>`;
            return;
        }
        pane.innerHTML = `<div class="grid grid-cols-1 lg:grid-cols-[minmax(300px,30%)_minmax(0,1fr)] gap-5 items-start">
            <div class="ab-card ab-wide rounded-[24px] border border-line bg-paper p-5 shadow-xs lg:max-h-[calc(100vh-140px)] lg:overflow-y-auto">
                <header class="flex items-center justify-between gap-3 flex-wrap mb-4"><div><h2 class="font-display font-semibold text-[19px] text-ink leading-tight">${esc(p.name)} colours</h2><p class="text-[13px] text-mute mt-0.5">Palette for the selected theme. The preview updates as you change it.</p></div>
                    <div class="flex items-center gap-1.5">${btn('dmReset', 'Reset', 'refresh')}${btn('dmSaveTop', 'Save', 'tick-02', true)}</div></header>
                <label class="grid gap-1 text-xs font-medium text-mute mb-4"><span>Theme</span>
                    <select id="dmTheme" data-ui-select class="h-[38px] rounded-xl border border-line bg-paper px-3 text-sm text-ink">${p.themes.map((x) => `<option value="${x.id}" ${x.id === t.id ? 'selected' : ''}>${esc(x.name)}${x.is_default ? ' (default)' : ''}${x.is_enabled ? '' : ' (disabled)'}</option>`).join('')}</select></label>
                <div class="mb-4"><p class="text-[11px] font-medium uppercase tracking-wider text-mute mb-2">Quick Palettes</p>
                    <div class="grid grid-cols-2 gap-2">${PRESETS.map((x, i) => `<button type="button" data-dm-preset="${i}" class="rounded-2xl border border-line bg-paper p-2.5 text-left grid gap-2 hover:border-blue cursor-pointer transition-colors"><div class="flex h-6 rounded-lg overflow-hidden border border-line/50"><span class="flex-1" style="background:${x.blue}"></span><span class="flex-1" style="background:${x.lav}"></span><span class="flex-1" style="background:${x.ink}"></span><span class="flex-1" style="background:${x.night}"></span></div><span class="text-xs font-display font-medium text-ink">${esc(x.name)}</span></button>`).join('')}</div></div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">${paletteControls()}</div>
                <div id="dmContrast" class="mt-4">${contrastBox()}</div>
                <div class="mt-4 pt-3 border-t border-line">${btn('dmSave', 'Save colours', 'tick-02', true, 'w-full !min-h-[42px] !text-sm')}</div>
            </div>
            <div class="rounded-[24px] border border-line bg-paper overflow-hidden shadow-xs flex flex-col">
                <div class="px-4 py-3 border-b border-line bg-lav/30 flex items-center justify-between gap-3 flex-wrap">
                    <div class="flex items-center gap-2 min-w-0"><span class="w-2.5 h-2.5 rounded-full bg-red-400"></span><span class="w-2.5 h-2.5 rounded-full bg-amber-400"></span><span class="w-2.5 h-2.5 rounded-full bg-emerald-400"></span><span class="ml-2 text-xs font-mono text-mute truncate">${esc(t.preview_url)}</span></div>
                    <div class="flex items-center gap-1.5">
                        <button type="button" data-dm-mode="desktop" class="dm-mode inline-flex items-center gap-1.5 min-h-[34px] px-3 rounded-full text-xs font-medium cursor-pointer"><i class="hgi-stroke hgi-globe-02 text-[15px]"></i>Desktop</button>
                        <button type="button" data-dm-mode="mobile" class="dm-mode inline-flex items-center gap-1.5 min-h-[34px] px-3 rounded-full text-xs font-medium cursor-pointer"><i class="hgi-stroke hgi-smart-phone-01 text-[15px]"></i>Mobile 375px</button>
                        <button type="button" id="dmReload" title="Reload preview" class="w-8 h-8 rounded-full border border-line bg-paper text-ink grid place-items-center hover:border-blue cursor-pointer"><i class="hgi-stroke hgi-refresh text-[15px]"></i></button>
                        <a href="${esc(t.preview_url)}" target="_blank" rel="noopener" title="Open in a new tab" class="w-8 h-8 rounded-full border border-line bg-paper text-ink grid place-items-center hover:border-blue"><i class="hgi-stroke hgi-link-square-02 text-[15px]"></i></a>
                    </div>
                </div>
                <div class="bg-lav/40 p-3 flex justify-center overflow-x-auto"><iframe id="dmFrame" title="${esc(p.name)} preview" class="w-full h-[calc(100vh-210px)] min-h-[620px] rounded-2xl border border-line bg-white shadow-sm transition-all duration-300"></iframe></div>
            </div>
        </div>
        <div class="mt-5">${themesCard()}</div>`;
        setMode(st.mode);
        reloadPreview(true);
    }

    function setMode(mode) {
        st.mode = mode;
        const f = $('dmFrame'); if (f) f.style.width = mode === 'mobile' ? '375px' : '100%';
        document.querySelectorAll('.dm-mode').forEach((b) => {
            const on = b.dataset.dmMode === mode;
            ['bg-blue', 'text-white'].forEach((k) => b.classList.toggle(k, on));
            ['border', 'border-line', 'bg-paper', 'text-ink'].forEach((k) => b.classList.toggle(k, !on));
        });
    }

    /* ---------------- themes manager ---------------- */
    function themesCard() {
        const p = product();
        const cards = p.themes.map((x) => {
            const e = x.effective || {};
            const thumb = x.thumbnail ? `<img src="${esc(x.thumbnail)}" alt="" class="w-full h-full object-cover">` : `<div class="w-full h-full flex flex-col"><div class="flex-1" style="background:${e.lav || '#eee'}"></div><div class="h-4 flex"><span class="flex-1" style="background:${e.blue || '#999'}"></span><span class="flex-1" style="background:${e.ink || '#222'}"></span><span class="flex-1" style="background:${e.night || '#111'}"></span></div></div>`;
            const act = 'w-8 h-8 rounded-full border border-line bg-paper grid place-items-center text-ink hover:border-blue cursor-pointer';
            return `<div class="rounded-2xl border ${x.id === (theme()?.id) ? 'border-blue' : 'border-line'} bg-paper p-3 grid gap-2.5" data-dm-theme="${x.id}">
                <div class="aspect-[16/10] rounded-xl overflow-hidden border border-line bg-lav/30">${thumb}</div>
                <div class="flex items-center gap-1.5 flex-wrap"><span class="text-sm font-medium text-ink truncate">${esc(x.name)}</span>
                    ${x.is_default ? '<span class="px-2 py-0.5 rounded-full bg-lav text-bluetext text-[11px]">Default</span>' : ''}${x.is_enabled ? '' : '<span class="px-2 py-0.5 rounded-full bg-line text-mute text-[11px]">Disabled</span>'}${x.source === 'upload' ? '<span class="px-2 py-0.5 rounded-full bg-lav/60 text-mute text-[11px]">Zip</span>' : ''}</div>
                <div class="flex items-center gap-1.5">
                    <button type="button" data-dm-act="select" class="${act}" title="Preview and edit palette" aria-label="Preview"><i class="hgi-stroke hgi-view text-[16px]"></i></button>
                    <button type="button" data-dm-act="default" class="${act} ${x.is_default ? 'opacity-40 pointer-events-none' : ''}" title="Set as default" aria-label="Set as default"><i class="hgi-stroke hgi-star text-[16px]"></i></button>
                    <button type="button" data-dm-act="toggle" class="${act}" title="${x.is_enabled ? 'Disable' : 'Enable'}" aria-label="${x.is_enabled ? 'Disable' : 'Enable'}"><i class="hgi-stroke hgi-${x.is_enabled ? 'view-off' : 'tick-02'} text-[16px]"></i></button>
                    <button type="button" data-dm-act="delete" class="${act} !text-red-600 hover:!border-red-300 ml-auto" title="Delete" aria-label="Delete"><i class="hgi-stroke hgi-delete-02 text-[16px]"></i></button>
                </div></div>`;
        }).join('');
        const inp = 'h-[38px] rounded-xl border border-line bg-paper px-3 text-sm text-ink focus:border-blue focus:outline-none w-full';
        return card(`<header class="flex items-center justify-between gap-3 flex-wrap mb-4"><div><h2 class="font-display font-semibold text-[19px] text-ink leading-tight">Themes</h2><p class="text-[13px] text-mute mt-0.5">Templates for ${esc(p.name)}. Upload a zip (index.html at its root) or point to an existing page.</p></div></header>
            <div class="grid gap-3 grid-cols-1 sm:grid-cols-2 xl:grid-cols-4">${cards || '<p class="text-sm text-mute">No themes yet.</p>'}</div>
            <form id="dmAddTheme" class="mt-5 pt-4 border-t border-line grid gap-3 sm:grid-cols-2 xl:grid-cols-[1fr_1.3fr_1fr_auto] items-end">
                <label class="grid gap-1 text-xs font-medium text-mute"><span>Theme name</span><input name="name" required maxlength="80" class="${inp}"></label>
                <label class="grid gap-1 text-xs font-medium text-mute"><span>Preview URL (optional with a zip)</span><input name="preview_url" placeholder="/store-demo/my-theme/" class="${inp}"></label>
                <label class="grid gap-1 text-xs font-medium text-mute"><span>Theme zip (max 30 MB)</span><input name="zip" type="file" accept=".zip" class="${inp} !h-auto py-1.5 text-xs file:mr-2 file:rounded-full file:border-0 file:bg-lav file:px-3 file:py-1 file:text-xs"></label>
                ${btn('dmAddBtn', 'Add theme', 'add-01', true, '!min-h-[38px]')}
                <p id="dmAddErr" class="hidden sm:col-span-2 xl:col-span-4 text-sm text-red-600 bg-red-50 rounded-xl px-3 py-2"></p>
            </form>`);
    }

    function confirmBox(title, text, yes) {
        return new Promise((resolve) => {
            const o = document.createElement('div');
            o.className = 'fixed inset-0 z-[400] bg-ink/50 p-4 flex items-center justify-center';
            o.innerHTML = `<div class="w-full max-w-[380px] rounded-3xl bg-paper p-6 shadow-xl grid gap-3" role="dialog" aria-modal="true"><h3 class="font-display font-semibold text-[19px] text-ink">${esc(title)}</h3><p class="text-sm text-mute">${esc(text)}</p>
                <div class="flex justify-end gap-2 mt-2"><button type="button" data-no class="min-h-[38px] px-4 rounded-full border border-line text-sm cursor-pointer">Cancel</button><button type="button" data-yes class="min-h-[38px] px-4 rounded-full bg-red-600 text-white text-sm cursor-pointer">${esc(yes)}</button></div></div>`;
            const done = (v) => { o.remove(); resolve(v); };
            o.addEventListener('click', (e) => { if (e.target === o || e.target.closest('[data-no]')) done(false); if (e.target.closest('[data-yes]')) done(true); });
            document.body.appendChild(o);
        });
    }

    /* ---------------- data ---------------- */
    async function load(keepTab = true) {
        try {
            st.products = (await api('/api/admin/marketing/demos')).products;
            if (!keepTab || (st.tab !== 'ambons' && !product())) st.tab = 'ambons';
            renderTabs();
            if (st.tab !== 'ambons') { const t = theme(); st.pal = t ? { ...t.effective } : null; renderPane(); }
        } catch (e) { /* not logged in */ }
    }
    const patchTheme = (t) => { const p = product(); const i = p.themes.findIndex((x) => x.id === t.id); if (i >= 0) p.themes[i] = t; };

    async function savePalette() {
        const t = theme(); if (!t) return;
        let pal = { ...st.pal }, msg = 'Colours saved.';
        if (contrastIssues(pal).length) { pal = fixContrast(pal); st.pal = pal; refreshControls(); msg = 'Colours saved. Some text colours were adjusted to stay readable.'; }
        try { const r = await api(`/api/admin/marketing/demos/themes/${t.id}/palette`, 'PUT', { palette: Object.fromEntries(KEYS.map((k) => [k, pal[k]])) }); patchTheme(r.theme); reloadPreview(true); toast(msg); } catch (e) { toast(e.message); }
    }

    /* ---------------- events ---------------- */
    bar.addEventListener('click', (e) => {
        const b = e.target.closest('[data-cu-tab]'); if (b) select(b.dataset.cuTab);
        if (e.target.closest('#cuAddProduct')) addProduct();
    });

    async function addProduct() {
        const o = document.createElement('div');
        o.className = 'fixed inset-0 z-[400] bg-ink/50 p-4 flex items-center justify-center';
        o.innerHTML = `<form class="w-full max-w-[380px] rounded-3xl bg-paper p-6 shadow-xl grid gap-3"><h3 class="font-display font-semibold text-[19px] text-ink">Add a demo product</h3><p class="text-sm text-mute">It gets its own tab with a palette editor, preview and themes.</p>
            <input name="name" required maxlength="80" placeholder="e.g. E-commerce" class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink focus:border-blue focus:outline-none"><p data-err class="hidden text-sm text-red-600"></p>
            <div class="flex justify-end gap-2 mt-1"><button type="button" data-no class="min-h-[38px] px-4 rounded-full border border-line text-sm cursor-pointer">Cancel</button><button type="submit" class="min-h-[38px] px-4 rounded-full bg-blue text-white text-sm cursor-pointer">Add</button></div></form>`;
        o.addEventListener('click', (e) => { if (e.target === o || e.target.closest('[data-no]')) o.remove(); });
        o.querySelector('form').addEventListener('submit', async (e) => {
            e.preventDefault();
            try { const r = await api('/api/admin/marketing/demos/products', 'POST', { name: e.target.name.value }); o.remove(); await load(); select(String(r.product.id)); toast('Product added.'); } catch (err) { const p = o.querySelector('[data-err]'); p.textContent = err.message; p.classList.remove('hidden'); }
        });
        document.body.appendChild(o); o.querySelector('input').focus();
    }

    const pane = $('cuPane-demo');
    pane.addEventListener('input', (e) => {
        const k = e.target.dataset?.dmKey; if (!k) return;
        st.pal = k === 'blue' ? adaptToBrand(st.pal, e.target.value) : { ...st.pal, [k]: e.target.value };
        refreshControls(); reloadPreview();
    });
    pane.addEventListener('change', (e) => {
        if (e.target.id === 'dmTheme') { const p = product(); st.themeId[p.id] = Number(e.target.value); st.pal = { ...theme().effective }; renderPane(); }
    });
    pane.addEventListener('click', async (e) => {
        const t = theme(), q = (s) => e.target.closest(s);
        let el;
        if ((el = q('[data-dm-preset]'))) { const x = PRESETS[Number(el.dataset.dmPreset)]; st.pal = fixContrast(Object.fromEntries(KEYS.map((k) => [k, x[k]]))); refreshControls(); reloadPreview(); return; }
        if (q('[data-dm-fix]')) { st.pal = fixContrast(st.pal); refreshControls(); reloadPreview(); toast('Colours adjusted for readability. Save to keep them.'); return; }
        if ((el = q('[data-dm-mode]'))) { setMode(el.dataset.dmMode); return; }
        if (q('#dmReload')) { reloadPreview(true); return; }
        if (q('#dmSave') || q('#dmSaveTop')) { savePalette(); return; }
        if (q('#dmReset')) { try { const r = await api(`/api/admin/marketing/demos/themes/${t.id}/palette`, 'PUT', { reset: true }); patchTheme(r.theme); st.pal = { ...theme().effective }; renderPane(); toast(r.message); } catch (err) { toast(err.message); } return; }
        if ((el = q('[data-dm-act]'))) {
            const id = Number(el.closest('[data-dm-theme]').dataset.dmTheme), x = product().themes.find((y) => y.id === id), a = el.dataset.dmAct;
            try {
                if (a === 'select') { st.themeId[product().id] = id; st.pal = { ...x.effective }; renderPane(); return; }
                if (a === 'default') { await api(`/api/admin/marketing/demos/themes/${id}`, 'PUT', { is_default: true }); await load(); toast('Default theme set.'); return; }
                if (a === 'toggle') { await api(`/api/admin/marketing/demos/themes/${id}`, 'PUT', { is_enabled: !x.is_enabled }); await load(); toast(x.is_enabled ? 'Theme disabled.' : 'Theme enabled.'); return; }
                if (a === 'delete') { if (await confirmBox('Delete this theme?', `"${x.name}" and its files will be removed. This cannot be undone.`, 'Delete')) { await api(`/api/admin/marketing/demos/themes/${id}`, 'DELETE'); st.themeId[product().id] = undefined; await load(); toast('Theme deleted.'); } }
            } catch (err) { toast(err.message); }
        }
    });
    pane.addEventListener('submit', async (e) => {
        if (e.target.id !== 'dmAddTheme') return;
        e.preventDefault();
        const err = $('dmAddErr'), b = $('dmAddBtn'); err.classList.add('hidden'); b.disabled = true;
        const fd = new FormData(e.target); if (!fd.get('zip')?.size) fd.delete('zip');
        try { const r = await api(`/api/admin/marketing/demos/products/${product().id}/themes`, 'POST', fd); st.themeId[product().id] = r.theme.id; await load(); toast('Theme added.'); }
        catch (x) { err.textContent = x.message; err.classList.remove('hidden'); }
        b.disabled = false;
    });

    document.addEventListener('click', (e) => { if (e.target.closest('[data-sec="colors"]')) load(); });
    if (window.__AMBONS_ADMIN__?.authenticated) load();
}
