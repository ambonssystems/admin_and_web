/** Admin > Customer Help: who is asking, from which site, and the chat beside it. Refreshes every 10 seconds; typed replies survive a refresh. */
export function initHelpAdmin() {
    const root = document.getElementById('helpCard');
    if (!root) return;
    const $ = (id) => document.getElementById(id);
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const esc = (v) => String(v ?? '').replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
    const toast = (m) => { const el = $('admToast'), t = $('admToastMsg'); if (!el || !t || !m) return; t.textContent = m; el.hidden = false; clearTimeout(window.__mkToastTimer); window.__mkToastTimer = setTimeout(() => { el.hidden = true; }, 3500); };
    const api = async (url, method = 'GET', body = null) => {
        const res = await fetch('/api/admin/help' + url, { method, credentials: 'same-origin', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf, ...(body ? { 'Content-Type': 'application/json' } : {}) }, body: body ? JSON.stringify(body) : undefined });
        const d = await res.json().catch(() => ({}));
        if (!res.ok) throw Object.assign(new Error(Object.values(d.errors || {}).flat()[0] || d.message || 'Request failed'), { status: res.status });
        return d;
    };
    let shown = '', all = [], picked = null;
    const drafts = {};

    const site = (t) => (t.store?.site ? `<a href="${esc(t.store.site)}" target="_blank" rel="noopener" class="text-bluetext hover:underline break-all">${esc(t.store.site.replace('https://', ''))}</a>` : '<span class="text-mute">No website yet</span>');
    const state = (t) => `<span class="shrink-0 px-2.5 py-0.5 rounded-full text-xs font-medium ${t.needs_reply ? 'bg-blue text-blueink' : 'bg-lav text-bluetext'}">${t.needs_reply ? 'Waiting' : t.open ? 'Replied' : 'Closed'}</span>`;

    let qrLib = null;
    async function drawQrImage(box, text) {
        qrLib ||= (await import('qrcode-generator')).default;
        const q = qrLib(0, 'M'); q.addData(text); q.make(); box.innerHTML = q.createSvgTag({ scalable: true });
    }
    const STATUS = { none: 'Not started', trial: 'Free trial', payment_pending: 'Waiting for payment', fsda_review: 'FSDA check', fsda_rejected: 'Licence not verified', live: 'Live', paused: 'Paused' };

    function drawChat() {
        const t = all.find((x) => x.id === picked), box = $('helpChat');
        if (!t) { box.innerHTML = '<p class="m-auto text-sm text-mute">When a store asks for help, the chat opens here with their website, QR and details.</p>'; return; }
        const typing = box.querySelector('textarea') === document.activeElement;
        box.dataset.ticket = t.id;
        const st = t.store || {}, scan = st.qr || st.site;
        box.innerHTML = `<div class="flex items-start gap-3 flex-wrap border-b border-line pb-3">
                ${scan ? `<div data-hqr class="w-[92px] h-[92px] shrink-0 rounded-xl bg-white p-1.5" role="img" aria-label="QR of this store"></div>` : ''}
                <div class="min-w-0 flex-1 basis-56"><p class="text-base text-ink font-medium">${esc(st.store_name || 'Deleted store')} <span class="text-mute font-normal text-sm">${esc([st.code, t.token].filter(Boolean).join(' · '))}</span></p>
                    <p class="text-sm">${site(t)}</p>
                    <p class="text-xs text-mute">${esc([st.owner_name, st.mobile, st.email].filter(Boolean).join(' · '))}</p>
                    <p class="text-xs text-mute">${esc([st.plan ? st.plan + ' plan' : 'No plan', STATUS[st.status], st.city, st.licence ? 'DL ' + st.licence : ''].filter(Boolean).join(' · '))}</p></div>${state(t)}</div>
            <div data-thread class="flex-1 grid gap-2 content-start overflow-y-auto max-h-[420px]">${t.messages.map((m) => `<div class="rounded-2xl px-3 py-2 text-sm max-w-[85%] ${m.from === 'admin' ? 'justify-self-end bg-lav text-bluetext' : 'justify-self-start border border-line text-ink'}"><p class="whitespace-pre-wrap break-words">${esc(m.text)}</p>${m.file ? `<a href="/api/admin/help/file/${Number(m.id)}" class="block underline break-all">${esc(m.file)}</a>` : ''}<p class="text-[11px] text-mute">${esc(m.at)}</p></div>`).join('')}</div>
            ${t.open ? `<textarea rows="2" maxlength="1000" aria-label="Reply to ${esc(t.token)}" placeholder="Write a reply" class="rounded-xl border border-line bg-paper px-3 py-2 text-sm text-ink focus:border-blue focus:outline-none"></textarea>
            <div class="flex justify-end gap-2"><button type="button" data-hr="close" class="px-3 min-h-[34px] rounded-full border border-line text-xs cursor-pointer hover:border-blue">Close chat</button><button type="button" data-hr="reply" class="px-3 min-h-[34px] rounded-full bg-blue text-blueink text-xs font-medium cursor-pointer">Send reply</button></div>` : ''}`;
        const hq = box.querySelector('[data-hqr]'); if (hq) drawQrImage(hq, scan);
        const area = box.querySelector('textarea');
        if (area) { area.value = drafts[t.id] || ''; if (typing) area.focus(); }
        const thread = box.querySelector('[data-thread]'); thread.scrollTop = thread.scrollHeight;
    }

    function draw(tickets) {
        const json = JSON.stringify(tickets);
        if (json === shown) return;
        shown = json; all = tickets;
        if (!all.some((t) => t.id === picked)) picked = all[0]?.id ?? null;
        drawList(); drawChat();
        const waiting = tickets.filter((t) => t.needs_reply).length;
        document.querySelectorAll('[data-help-badge]').forEach((el) => { el.hidden = !waiting; el.textContent = waiting; });
    }
    function drawList() {
        $('helpReqs').innerHTML = all.length ? all.map((t) => `<button type="button" data-pick="${t.id}" data-no-busy aria-current="${t.id === picked}" class="text-left rounded-2xl border p-3 cursor-pointer min-w-0 ${t.id === picked ? 'border-blue bg-lav/40' : 'border-line hover:border-blue'}">
            <span class="flex items-center justify-between gap-2"><span class="text-sm text-ink truncate">${esc(t.store?.store_name || 'Deleted store')}</span>${state(t)}</span>
            <span class="block text-xs text-mute truncate">${esc([t.store?.owner_name, t.token].filter(Boolean).join(' · '))}</span>
            <span class="block text-xs text-mute truncate">${esc(t.store?.site ? t.store.site.replace('https://', '') : 'No website yet')}</span></button>`).join('') : '<p class="text-sm text-mute">No help requests yet.</p>';
    }
    const set = (d) => { draw(d.tickets); toast(d.message); };
    let poll = null;
    // signed out: stop asking, or every try is logged as "admin area without login" and can block this address
    const load = async () => { try { set(await api('')); } catch (e) { if (e.status === 401) clearInterval(poll); } };

    $('helpReqs').addEventListener('click', (e) => { const b = e.target.closest('[data-pick]'); if (!b) return; picked = Number(b.dataset.pick); drawList(); drawChat(); });
    $('helpChat').addEventListener('input', (e) => { if (e.target.matches('textarea')) drafts[picked] = e.target.value; });
    $('helpChat').addEventListener('click', async (e) => {
        const b = e.target.closest('[data-hr]'); if (!b) return;
        const id = picked, box = $('helpChat').querySelector('textarea');
        try {
            if (b.dataset.hr === 'close') { set(await api('/tickets/' + id + '/close', 'POST', {})); return; }
            if (!box.value.trim()) return box.focus();
            b.disabled = true;
            const d = await api('/tickets/' + id + '/reply', 'POST', { message: box.value });
            delete drafts[id]; shown = ''; set(d);
        } catch (x) { toast(x.message); b.disabled = false; }
    });
    document.addEventListener('help:open', load);
    if (window.__AMBONS_ADMIN__?.authenticated) { load(); poll = setInterval(() => { if (!document.hidden) load(); }, 10000); }
}
