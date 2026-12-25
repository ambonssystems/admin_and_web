/** The help desk: Admin > Customer Help and the support staff's /support page. Refreshes every 10 seconds; typed replies survive a refresh. */
export function initHelpAdmin() {
    const root = document.getElementById('helpCard');
    if (!root) return;
    const BASE = root.dataset.base || '/api/admin/help';
    const $ = (id) => document.getElementById(id);
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const esc = (v) => String(v ?? '').replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
    const toast = (m) => { const el = $('admToast'), t = $('admToastMsg'); if (!el || !t || !m) return; t.textContent = m; el.hidden = false; clearTimeout(window.__mkToastTimer); window.__mkToastTimer = setTimeout(() => { el.hidden = true; }, 3500); };
    const api = async (url, method = 'GET', body = null) => {
        const form = body instanceof FormData;
        const res = await fetch(url.startsWith('/api/') ? url : BASE + url, { method, credentials: 'same-origin', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf, ...(body && !form ? { 'Content-Type': 'application/json' } : {}) }, body: body ? (form ? body : JSON.stringify(body)) : undefined });
        const d = await res.json().catch(() => ({}));
        if (!res.ok) throw Object.assign(new Error(Object.values(d.errors || {}).flat()[0] || d.message || 'Request failed'), { status: res.status });
        return d;
    };
    let shown = '', all = [], picked = null, me = { commands: {} }, tab = 'open';
    const drafts = {}, outputs = {};
    const STATUS = { none: 'Not started', trial: 'Free trial', payment_pending: 'Waiting for payment', fsda_review: 'FSDA check', fsda_rejected: 'Licence not verified', live: 'Live', paused: 'Paused' };
    const btn = 'px-3 min-h-[34px] rounded-full border border-line text-xs text-ink cursor-pointer hover:border-blue';

    const site = (t) => (t.store?.site ? `<a href="${esc(t.store.site)}" target="_blank" rel="noopener" class="text-bluetext hover:underline break-all">${esc(t.store.site.replace(/^https?:\/\//, ''))}</a>` : '<span class="text-mute">No website yet</span>');
    const state = (t) => `<span class="shrink-0 px-2.5 py-0.5 rounded-full text-[11px] font-medium ${t.open ? 'bg-blue text-blueink' : 'bg-lav text-bluetext'}">${t.open ? 'OPEN' : 'Closed'}</span>`;

    let qrLib = null;
    async function drawQrImage(box, text) {
        qrLib ||= (await import('qrcode-generator')).default;
        const q = qrLib(0, 'M'); q.addData(text); q.make(); box.innerHTML = q.createSvgTag({ scalable: true });
    }

    // the store of the picked chat: QR, details and website, beside the chat
    function drawSide() {
        const box = $('helpSide'), t = all.find((x) => x.id === picked), st = t?.store;
        if (!st) { box.innerHTML = '<p class="text-sm text-mute">Pick a chat to see the store.</p>'; return; }
        const scan = st.qr || st.site;
        const rows = [['Store ID', st.code], ['Owner', st.owner_name], ['Mobile', st.mobile], ['Email', st.email], ['City', st.city], ['Plan', st.plan || 'No plan'], ['Status', STATUS[st.status]], ['Drug licence', st.licence]];
        const until = st.allowed_until ? 'Allowed until ' + new Date(st.allowed_until.replace(' ', 'T') + 'Z').toLocaleString('en-IN', { day: 'numeric', month: 'short', hour: 'numeric', minute: '2-digit' }) : 'No permission yet. Ask for it in the chat when you need to work on this store.';
        const canRun = me.terminal && st.allowed_until;
        box.innerHTML = `${scan ? '<div data-hqr class="w-[150px] h-[150px] rounded-2xl bg-white p-2 justify-self-center" role="img" aria-label="QR of this store"></div>' : ''}
            <p class="text-base text-ink font-medium">${esc(st.store_name)}</p>
            <p class="text-sm">${site(t)}</p>
            <dl class="grid grid-cols-[auto_1fr] gap-x-3 gap-y-1 text-xs">${rows.filter((r) => r[1]).map((r) => `<dt class="text-mute">${r[0]}</dt><dd class="text-ink break-all">${esc(r[1])}</dd>`).join('')}</dl>
            <div class="border-t border-line pt-3 grid gap-2"><p class="text-xs text-mute">${until}</p>
                ${st.allowed_until ? `<button type="button" data-side="open" class="${btn}">Open store panel</button>` : t.open ? `<button type="button" data-side="ask" class="${btn}">Ask permission in chat</button>` : ''}
            </div>
            ${me.admin ? `<div class="border-t border-line pt-3 flex items-center justify-between gap-3">
                <span class="text-sm text-ink">Terminal for this store<span class="block text-xs text-mute">${st.terminal_on ? 'The store can use it.' : 'The store cannot use it.'}</span></span>
                <button type="button" data-side="terminal" role="switch" aria-checked="${!!st.terminal_on}" class="shrink-0 min-h-[34px] px-4 rounded-full text-xs font-medium cursor-pointer border ${st.terminal_on ? 'bg-blue text-blueink border-blue' : 'bg-paper text-ink border-line'}">${st.terminal_on ? 'ON' : 'OFF'}</button></div>` : ''}
            ${canRun ? `<div class="border-t border-line pt-3 grid gap-2"><p class="text-sm text-ink font-medium">Terminal</p>
                <div class="grid rounded-xl border border-line overflow-hidden">${Object.entries(me.commands).map(([k, [label, what]]) => `<button type="button" data-run="${esc(k)}" class="text-left px-3 py-2 border-t border-line first:border-t-0 hover:bg-lav cursor-pointer"><span class="block text-xs text-ink font-medium">${esc(label)}</span><span class="block text-[11px] text-mute">${esc(what)}</span></button>`).join('')}</div>
                <pre aria-live="polite" class="text-xs font-mono whitespace-pre-wrap break-words rounded-xl bg-night text-footerink p-3 min-h-[120px] max-h-[260px] overflow-y-auto">${esc(outputs[st.id] || '> Click a command to run it.')}</pre></div>` : ''}`;
        const hq = box.querySelector('[data-hqr]'); if (hq) drawQrImage(hq, scan);
    }

    function drawChat() {
        const t = all.find((x) => x.id === picked), box = $('helpChat');
        if (!t) { box.innerHTML = `<p class="m-auto text-sm text-mute">${tab === 'open' ? 'No open chats.' : 'No closed chats.'}</p>`; return; }
        const typing = box.querySelector('textarea') === document.activeElement;
        const kept = box.querySelector('input[type=file]');   // a chosen file must survive the refresh
        const keep = kept && box.dataset.ticket === String(t.id) && kept.files.length ? kept : null;
        box.dataset.ticket = t.id;
        const who = { user: t.store?.owner_name || 'Store', admin: 'Ambons team', bot: 'Assistant', ask: 'Permission request' };
        box.innerHTML = `<div class="flex items-center gap-2 flex-wrap border-b border-line pb-3">
                <p class="text-base text-ink font-medium min-w-0 flex-1 truncate">${esc(t.store?.store_name || 'Deleted store')} <span class="text-mute font-normal text-sm">${esc(t.token)}</span></p>
                ${t.flag ? `<span class="px-2.5 py-0.5 rounded-full border border-danger/40 text-danger text-[11px]">${esc(t.flag)}</span>` : ''}${state(t)}</div>
            <div data-thread class="flex-1 grid gap-2 content-start overflow-y-auto max-h-[420px]">${t.messages.map((m) => `<div class="rounded-2xl px-3 py-2 text-sm max-w-[85%] ${m.from === 'user' ? 'justify-self-start border border-line text-ink' : 'justify-self-end bg-lav text-bluetext'}"><p class="text-[11px] text-mute">${esc(who[m.from])}</p>${m.text ? `<p class="whitespace-pre-wrap break-words">${esc(m.text)}</p>` : ''}${m.file ? `<a href="${BASE}/file/${Number(m.id)}" class="block underline break-all">${esc(m.file)}</a>` : ''}<p class="text-[11px] text-mute">${esc(m.at)}</p></div>`).join('')}</div>
            ${t.open ? `<textarea rows="2" maxlength="1000" aria-label="Reply to ${esc(t.token)}" placeholder="Write a reply" class="rounded-xl border border-line bg-paper px-3 py-2 text-sm text-ink focus:border-blue focus:outline-none"></textarea>
            <label class="text-xs text-mute grid gap-1">Attach a screenshot or file (image, PDF, TXT, CSV, XLSX, DOCX, up to 5 MB)<span data-file><input type="file" accept=".jpg,.jpeg,.png,.webp,.pdf,.txt,.csv,.xlsx,.docx" class="text-xs"></span></label>` : ''}
            <div class="flex flex-wrap justify-end gap-2">
                ${Object.entries({ delete_request: 'Request delete', dispute: 'Raise dispute', unsolved: 'Query not solved' }).map(([k, label]) => `<button type="button" data-hr="flag" data-flag="${k}" class="${btn}">${label}</button>`).join('')}
                ${me.admin && t.flag ? `<button type="button" data-hr="flag" data-flag="" class="${btn}">Clear flag</button>` : ''}
                ${me.admin ? '<button type="button" data-hr="delete" title="Delete chat" aria-label="Delete chat" class="w-9 h-9 shrink-0 inline-grid place-items-center rounded-full border bg-paper cursor-pointer border-danger/40 text-danger hover:border-danger"><i class="hgi-stroke hgi-delete-02 text-[18px] leading-none pointer-events-none" aria-hidden="true"></i></button>' : ''}
                ${t.open ? `<button type="button" data-hr="close" class="${btn}">Close chat</button><button type="button" data-hr="reply" class="px-3 min-h-[34px] rounded-full bg-blue text-blueink text-xs font-medium cursor-pointer">Send reply</button>` : ''}</div>`;
        if (keep) box.querySelector('[data-file]')?.replaceChildren(keep);
        const area = box.querySelector('textarea');
        if (area) { area.value = drafts[t.id] || ''; if (typing) area.focus(); }
        const thread = box.querySelector('[data-thread]'); thread.scrollTop = thread.scrollHeight;
    }

    const inTab = () => all.filter((t) => t.open === (tab === 'open'));
    function draw() {
        if (!inTab().some((t) => t.id === picked)) picked = inTab()[0]?.id ?? null;
        drawList(); drawChat(); drawSide();
    }
    function set(d) {
        const json = JSON.stringify(d.tickets);
        me = d.me || me;
        if (json !== shown) { shown = json; all = d.tickets; draw(); }
        const waiting = all.filter((t) => t.needs_reply).length;
        document.querySelectorAll('[data-help-badge]').forEach((el) => { el.hidden = !waiting; el.textContent = waiting; });
        toast(d.message);
    }
    function drawList() {
        root.querySelectorAll('[data-help-tab]').forEach((b) => {
            const on = b.dataset.helpTab === tab, n = all.filter((t) => t.open === (b.dataset.helpTab === 'open')).length;
            b.className = `px-3 min-h-[34px] rounded-full text-xs font-medium cursor-pointer ${on ? 'bg-blue text-blueink' : 'border border-line text-ink'}`;
            b.textContent = `${b.dataset.helpTab === 'open' ? 'Open' : 'Closed'} (${n})`;
        });
        $('helpReqs').innerHTML = inTab().map((t) => `<button type="button" data-pick="${t.id}" data-no-busy aria-current="${t.id === picked}" class="text-left rounded-2xl border p-3 cursor-pointer min-w-0 ${t.id === picked ? 'border-blue bg-lav/40' : 'border-line hover:border-blue'}">
            <span class="flex items-center justify-between gap-2"><span class="text-sm text-ink truncate">${esc(t.store?.store_name || 'Deleted store')}</span>${state(t)}</span>
            <span class="block text-xs text-mute truncate">${esc([t.store?.owner_name, t.token].filter(Boolean).join(' · '))}</span>
            <span class="block text-xs truncate ${t.flag ? 'text-danger' : 'text-mute'}">${esc(t.flag || (t.needs_reply ? 'Waiting for reply' : t.open ? 'Replied' : ''))}</span></button>`).join('');
    }
    let poll = null;
    // signed out: stop asking, or every try is logged as "admin area without login" and can block this address
    const load = async () => { try { set(await api('')); } catch (e) { if (e.status === 401) clearInterval(poll); } };
    const again = async () => { shown = ''; await load(); };

    root.addEventListener('click', (e) => { const b = e.target.closest('[data-help-tab]'); if (!b) return; tab = b.dataset.helpTab; draw(); });
    $('helpReqs').addEventListener('click', (e) => { const b = e.target.closest('[data-pick]'); if (!b) return; picked = Number(b.dataset.pick); drawList(); drawChat(); drawSide(); });
    $('helpChat').addEventListener('input', (e) => { if (e.target.matches('textarea')) drafts[picked] = e.target.value; });
    $('helpChat').addEventListener('click', async (e) => {
        const b = e.target.closest('[data-hr]'); if (!b) return;
        const id = picked, box = $('helpChat').querySelector('textarea'), file = $('helpChat').querySelector('input[type=file]')?.files[0];
        try {
            if (b.dataset.hr === 'close') return set(await api(`/tickets/${id}/close`, 'POST', {}));
            if (b.dataset.hr === 'flag') { shown = ''; return set(await api(`/tickets/${id}/flag`, 'POST', { flag: b.dataset.flag || null })); }
            if (b.dataset.hr === 'delete') { if (!confirm('Delete this chat and its files? This cannot be undone.')) return; shown = ''; return set(await api(`/tickets/${id}`, 'DELETE')); }
            if (!box.value.trim() && !file) return box.focus();
            const data = new FormData();
            data.append('message', box.value);
            if (file) data.append('file', file);
            const d = await api(`/tickets/${id}/reply`, 'POST', data);
            delete drafts[id]; $('helpChat').dataset.ticket = ''; shown = ''; set(d);
        } catch (x) { toast(x.message); }
    });
    $('helpSide').addEventListener('click', async (e) => {
        const b = e.target.closest('button'); if (!b) return;
        const st = all.find((x) => x.id === picked)?.store; if (!st) return;
        try {
            if (b.dataset.run) { const d = await api(`/stores/${st.id}/run`, 'POST', { command: b.dataset.run }); outputs[st.id] = d.output; drawSide(); }
            if (b.dataset.side === 'ask') { shown = ''; $('helpChat').dataset.ticket = ''; set(await api(`/tickets/${picked}/ask`, 'POST', {})); }
            if (b.dataset.side === 'open') window.location = (await api(`/stores/${st.id}/open`, 'POST', {})).redirect;
            if (b.dataset.side === 'terminal') { shown = ''; set(await api(`/stores/${st.id}/terminal`, 'PUT', { on: !st.terminal_on })); }
        } catch (x) { toast(x.message); }
    });
    document.addEventListener('help:open', again);
    if (window.__AMBONS_ADMIN__?.authenticated || root.dataset.base) { load(); poll = setInterval(() => { if (!document.hidden) load(); }, 10000); }
    initBot(api, toast, $); initStaff(api, toast, esc, $);
}

// the help bot's training text (admin only)
function initBot(api, toast, $) {
    const form = $('botForm');
    if (!form) return;
    const load = async () => { try { const d = await api('/bot'); form.enabled.checked = d.enabled; form.training.value = d.training; $('botNoKey').hidden = d.has_key; } catch (e) { /* signed out */ } };
    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        try { toast((await api('/bot', 'PUT', { enabled: form.enabled.checked, training: form.training.value })).message); } catch (x) { toast(x.message); }
    });
    $('botAsk').addEventListener('click', async () => {
        if (!form.question.value.trim()) return form.question.focus();
        try { $('botAnswer').textContent = (await api('/bot/test', 'POST', { question: form.question.value })).answer; } catch (x) { toast(x.message); }
    });
    if (window.__AMBONS_ADMIN__?.authenticated) load();
}

// support staff list (admin only)
function initStaff(api, toast, esc, $) {
    const form = $('staffForm');
    if (!form) return;
    let rows = [];
    const draw = (d) => {
        rows = d.staff;
        $('staffList').innerHTML = rows.length ? rows.map((s) => `<div class="rounded-2xl border border-line p-3 text-xs grid gap-1.5"><p class="text-sm text-ink">${esc(s.name)} <span class="text-mute">${s.type === 'technical' ? 'Technical support' : 'Support'}${s.is_active ? '' : ' · Off'}</span></p><p class="text-mute break-all">${esc(s.email)}</p>
            <div class="flex gap-1.5"><button type="button" data-staff="edit" data-id="${s.id}" data-no-busy title="Edit" aria-label="Edit" class="w-9 h-9 shrink-0 inline-grid place-items-center rounded-full border bg-paper cursor-pointer border-line text-ink hover:border-blue hover:text-bluetext"><i class="hgi-stroke hgi-pencil-edit-02 text-[18px] leading-none pointer-events-none" aria-hidden="true"></i></button><button type="button" data-staff="remove" data-id="${s.id}" title="Remove" aria-label="Remove" class="w-9 h-9 shrink-0 inline-grid place-items-center rounded-full border bg-paper cursor-pointer border-danger/40 text-danger hover:border-danger"><i class="hgi-stroke hgi-delete-02 text-[18px] leading-none pointer-events-none" aria-hidden="true"></i></button></div></div>`).join('') : '<p class="text-sm text-mute">No support staff yet.</p>';
    };
    const reset = () => { form.reset(); form.dataset.id = ''; };
    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const body = { name: form.elements.staff_name.value, email: form.elements.email.value, type: form.elements.type.value, is_active: form.elements.is_active.checked };
        try { draw(await api('/api/admin/support-staff' + (form.dataset.id ? '/' + form.dataset.id : ''), form.dataset.id ? 'PUT' : 'POST', body)); reset(); toast('Saved.'); } catch (x) { toast(x.message); }
    });
    $('staffList').addEventListener('click', async (e) => {
        const b = e.target.closest('[data-staff]'); if (!b) return;
        const s = rows.find((x) => x.id === Number(b.dataset.id));
        if (b.dataset.staff === 'edit') { form.dataset.id = s.id; form.elements.staff_name.value = s.name; form.elements.email.value = s.email; form.elements.type.value = s.type; form.elements.is_active.checked = s.is_active; return form.elements.staff_name.focus(); }
        if (!confirm(`Remove ${s.name} from the support team?`)) return;
        try { draw(await api('/api/admin/support-staff/' + s.id, 'DELETE')); reset(); toast('Removed.'); } catch (x) { toast(x.message); }
    });
    if (window.__AMBONS_ADMIN__?.authenticated) api('/api/admin/support-staff').then(draw).catch(() => {});
}
