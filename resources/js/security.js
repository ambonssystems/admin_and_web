/** Admin > Security and Admin > Scaling. */
export function initAmbonsSecurity() {
    if (!document.getElementById('mainTab-security')) return;
    const $ = (id) => document.getElementById(id);
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const esc = (v) => String(v ?? '').replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
    const toast = (m) => { const el = $('admToast'), t = $('admToastMsg'); if (!el || !t) return; t.textContent = m; el.hidden = false; clearTimeout(window.__mkToastTimer); window.__mkToastTimer = setTimeout(() => { el.hidden = true; }, 3500); };
    const api = async (url, method = 'GET', body = null) => {
        const res = await fetch('/api/admin' + url, { method, credentials: 'same-origin', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf, ...(body ? { 'Content-Type': 'application/json' } : {}) }, body: body ? JSON.stringify(body) : undefined });
        const d = await res.json().catch(() => ({}));
        if (!res.ok) throw new Error(Object.values(d.errors || {}).flat()[0] || d.message || 'Request failed');
        return d;
    };
    const KIND = { failed_login: 'Failed login', probe: 'Looked for hidden files', licence_download: 'Tried to download a licence', too_many_requests: 'Too many requests', bad_form_token: 'Bad form token', admin_no_session: 'Admin area without login', not_allowed: 'Not allowed', wrong_code: 'Wrong email code', not_found: 'Page not found', rejected_input: 'Form entry refused', refused: 'Refused', wrong_method: 'Wrong request type', bad_request: 'Bad request' };
    for (const [v, t] of Object.entries(KIND)) $('secKind').add(new Option(t, v));
    const when = (s) => new Date(String(s).replace(' ', 'T') + 'Z').toLocaleString('en-IN', { day: 'numeric', month: 'short', hour: 'numeric', minute: '2-digit' });
    const smallBtn = 'min-h-[30px] px-3 rounded-full border border-line bg-paper text-xs font-medium text-ink hover:border-blue cursor-pointer';

    const security = async () => {
        const d = await api(`/security?kind=${$('secKind').value}&days=${$('secDays').value}`);
        $('secMine').textContent = 'Your address: ' + d.your_ip;
        $('secToday').textContent = d.today + ' events in the last 24 hours';
        $('secBlocked').innerHTML = d.blocked.length ? d.blocked.map((b) => `<div class="flex items-center justify-between gap-3 flex-wrap rounded-xl border border-line px-3 py-2 text-sm"><span class="text-ink">${esc(b.ip)} <span class="text-xs text-mute">${esc(b.reason)}${b.until ? ' · until ' + esc(when(b.until)) : ''}</span></span><button type="button" data-unblock="${b.id}" class="${smallBtn}">Unblock</button></div>`).join('') : '<p class="text-sm text-mute">Nothing is blocked.</p>';
        $('secResets').innerHTML = d.resets.length ? d.resets.map((r) => `<tr class="border-t border-line align-top"><td class="py-2 pr-4 text-mute whitespace-nowrap">${esc(when(r.at))}</td><td class="py-2 pr-4 text-ink">${esc(r.store)}</td><td class="py-2 pr-4 ${r.risk ? 'text-danger' : 'text-ink'}">${esc(r.verdict)}</td><td class="py-2 text-xs text-mute" title="${esc(r.agent || '')}">${esc(r.ip)}</td></tr>`).join('') : '<tr><td class="py-2 text-mute">Nothing in this period.</td></tr>';
        $('secEvents').innerHTML = d.events.length ? d.events.map((e) => `<tr class="border-t border-line"><td class="py-2 pr-4 text-mute">${esc(when(e.created_at))}</td><td class="py-2 pr-4 text-ink">${esc(KIND[e.kind] || e.kind)}${e.n > 1 ? ` <span class="text-mute">× ${esc(e.n)}</span>` : ''}</td><td class="py-2 pr-4 text-ink">${esc(e.ip)}</td><td class="py-2 pr-4 text-mute" title="${esc(e.agent)}">${esc(e.store ? e.store + ' · ' : '')}${esc(e.path)}</td><td class="py-2"><button type="button" data-block="${esc(e.ip)}" class="${smallBtn}">Block</button></td></tr>`).join('') : '<tr><td class="text-mute">No events yet.</td></tr>';
    };
    const tiles = (o) => Object.entries(o).map(([k, v]) => `<div class="rounded-2xl border border-line p-3"><p class="text-xs text-mute">${esc(k)}</p><p class="text-lg text-ink font-medium break-all">${esc(v)}</p></div>`).join('');
    const health = async () => {
        const d = await api('/system-health');
        $('hlAdvice').innerHTML = d.advice.length ? d.advice.map((a) => `<li class="rounded-xl bg-lav/60 px-3 py-2 text-ink">${esc(a)}</li>`).join('') : '<li class="text-mute">Nothing right now.</li>';
        $('hlNumbers').innerHTML = tiles(d.numbers); $('hlRows').innerHTML = tiles(d.rows); $('hlSetup').innerHTML = tiles(d.setup);
    };
    const run = async (fn, after = security) => { try { await fn(); await after(); } catch (e) { toast(e.message); } };

    $('secForm').addEventListener('submit', (e) => { e.preventDefault(); const f = e.target; run(async () => { await api('/security/block', 'POST', { ip: f.elements.ip.value.trim() }); f.reset(); }); });
    $('mainTab-security').addEventListener('click', (e) => {
        const b = e.target.closest('[data-block]'), u = e.target.closest('[data-unblock]');
        if (b && confirm('Block ' + b.dataset.block + '? It will not be able to open anything.')) run(() => api('/security/block', 'POST', { ip: b.dataset.block }));
        if (u) run(() => api('/security/block/' + u.dataset.unblock, 'DELETE'));
    });
    $('hlClean').addEventListener('click', () => run(async () => { const d = await api('/system-health/clean', 'POST'); toast(d.removed + ' old records removed.'); }, health));
    $('secKind').addEventListener('change', () => run(async () => {}));
    $('secDays').addEventListener('change', () => run(async () => {}));

    // bottom notice, on every admin tab
    let last = 0;
    const seen = () => Number(localStorage.getItem('secSeen') || 0);
    const note = async () => {
        if (document.hidden) return;
        const d = await api('/security/summary').catch(() => null);
        if (!d) return;
        last = d.last;
        $('secNoteOpen').textContent = `Security: ${d.count} suspicious ${d.count === 1 ? 'try' : 'tries'} today` + (d.blocked ? `, ${d.blocked} blocked` : '');
        $('secNote').hidden = !d.count || d.last <= seen();
    };
    const dismiss = () => { localStorage.setItem('secSeen', last); $('secNote').hidden = true; };
    $('secNoteClose').addEventListener('click', dismiss);
    $('secNoteOpen').addEventListener('click', () => { dismiss(); document.querySelector('[data-main-tab="security"]')?.click(); });
    if (window.__AMBONS_ADMIN__?.authenticated) { note(); setInterval(note, 60000); }

    // load test: many page loads from this browser, at most 200 open at once
    let stop = false;
    $('ltStop').addEventListener('click', () => { stop = true; });
    $('ltStart').addEventListener('click', async () => {
        const total = Number($('ltVisitors').value), page = $('ltPage').value;
        if (!confirm(`Send ${total} visits to ${location.host}${page}?`)) return;
        stop = false; $('ltStart').disabled = true; $('ltResult').innerHTML = '';
        const times = []; let sent = 0, failed = 0, why = '';
        const began = performance.now();
        const visitor = async () => {
            while (!stop && sent < total) {
                sent++;
                const t = performance.now();
                try {
                    const r = await fetch(page, { cache: 'no-store', headers: { 'X-Load-Test': '1' }, signal: AbortSignal.timeout(30000) });
                    await r.arrayBuffer();
                    // the server is refusing this address: going on would only get it blocked
                    if (r.status === 429 || r.status === 403) { stop = true; why = `The server refused more requests (${r.status}).`; }
                    if (!r.ok) failed++;
                } catch { failed++; }
                times.push(performance.now() - t);
                if (failed >= 50 && failed > times.length / 2) { stop = true; why = 'More than half of the requests failed.'; }
                if (times.length % 25 === 0) $('ltStatus').textContent = `${times.length} of ${total} done, ${failed} failed`;
            }
        };
        await Promise.all(Array.from({ length: Math.min(total, 200) }, visitor));
        times.sort((a, b) => a - b);
        const sec = (ms) => (ms / 1000).toFixed(2) + ' s';
        $('ltStatus').textContent = why || (stop ? 'Stopped.' : 'Finished.');
        if (times.length) $('ltResult').innerHTML = tiles({ 'Visits done': times.length, Failed: failed, 'Pages per second': (times.length / ((performance.now() - began) / 1000)).toFixed(1), 'Usual wait': sec(times[Math.floor(times.length / 2)]), '95 of 100 within': sec(times[Math.floor(times.length * 0.95)]) });
        $('ltStart').disabled = false;
    });
    const open = { security: () => run(async () => {}), scaling: () => run(async () => {}, health) };
    document.addEventListener('security:open', open.security);
    document.addEventListener('scaling:open', open.scaling);
    const m = location.pathname.match(/^\/admin\/(security|scaling)/);
    if (m && window.__AMBONS_ADMIN__?.authenticated) open[m[1]]();
}
