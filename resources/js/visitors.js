import { cityLabel, pageName, pageExtra } from './format';

export function initAmbonsVisitors() {
    if (!window.__AMBONS_ADMIN__) return;

    const $ = (id) => document.getElementById(id);
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    // DB rows come as 'YYYY-MM-DD HH:MM:SS' in the app timezone (UTC); API events come as ISO strings.
    const fmt = (d) => new Date(/[TZ+]/.test(d) ? d : d.replace(' ', 'T') + 'Z').toLocaleString('en-IN', { day: 'numeric', month: 'short', hour: 'numeric', minute: '2-digit', second: '2-digit' });
    const dur = (n) => (n >= 60 ? `${Math.floor(n / 60)}m ${n % 60}s` : `${n}s`);
    let timer = null;
    const toDate = (d) => new Date(/[TZ+]/.test(d) ? d : d.replace(' ', 'T') + 'Z');
    const ago = (d) => {
        const m = Math.round((Date.now() - toDate(d)) / 60000);
        return m < 1 ? 'just now' : m < 60 ? `${m} min ago` : m < 1440 ? `${Math.floor(m / 60)} h ago` : `${Math.floor(m / 1440)} d ago`;
    };
    const dayLabel = (d) => {
        const x = toDate(d), t = new Date(); const diff = Math.round((new Date(t.getFullYear(), t.getMonth(), t.getDate()) - new Date(x.getFullYear(), x.getMonth(), x.getDate())) / 864e5);
        return diff === 0 ? 'Today' : diff === 1 ? 'Yesterday' : x.toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' });
    };
    const refLabel = (v) => { const r = v.first_referrer; if (!r) return 'None'; try { const h = new URL(r).hostname.replace(/^www\./, ''); return h === v.own_host?.replace(/^www\./, '') || ['localhost', '127.0.0.1'].includes(h) ? 'Internal' : r; } catch (e) { return r; } };
    const clock = (d) => toDate(d).toLocaleTimeString('en-IN', { hour: 'numeric', minute: '2-digit' });

    async function api(url) {
        const res = await fetch(url, { credentials: 'same-origin', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf } });
        const data = await res.json().catch(() => ({}));
        if (!res.ok) throw new Error(data.message || 'Request failed');
        return data;
    }

    function fillSelect(el, first, items) {
        const cur = el.value;
        el.innerHTML = `<option value="all">${first}</option>` + items.map((x) => `<option ${x === cur ? 'selected' : ''}>${esc(x)}</option>`).join('');
    }

    async function load() {
        try {
            const p = new URLSearchParams({ days: $('vtDays').value, city: $('vtCity').value, source: $('vtSource').value, device: $('vtDevice').value, lead: $('vtLead').value, who: $('vtWho').value });
            const res = await api('/api/admin/marketing/visitors?' + p);
            $('vtLive').textContent = res.live;
            fillSelect($('vtCity'), 'All cities', res.cities);
            fillSelect($('vtSource'), 'All sources', res.sources);
            $('vtAnon').textContent = `${res.anonymous_today} anonymous page views today (visitors who declined cookies are counted only, not tracked).${res.geo_ready ? '' : ' City lookup is off: the GeoIP file is missing in storage/app/geoip.'}`;
            $('vtRows').innerHTML = res.visitors.length ? res.visitors.map((v) => `
                <tr class="hover:bg-lav/30">
                    <td class="py-2.5 px-2"><b class="text-ink">${esc(v.visitor_id.slice(0, 8))}</b>
                        <span class="ml-1 px-2 py-0.5 rounded-full text-[11px] font-semibold ${v.returning ? 'bg-blue/10 text-bluetext' : 'bg-lav text-mute'}">${v.returning ? 'Returning' : 'New'}</span>
                        ${v.is_own ? '<span class="ml-1 inline-block whitespace-nowrap px-2 py-0.5 rounded-full text-[11px] font-semibold border border-line text-mute">Ours / test</span>' : ''}
                        ${v.has_lead ? '<span class="ml-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-success/10 text-success">Lead</span>' : ''}</td>
                    <td class="py-2.5 px-2 text-xs"><span class="font-medium text-ink">${esc(cityLabel(v.city))}</span><span class="block text-mute">${esc([v.region, v.country].filter(Boolean).join(', '))}</span></td>
                    <td class="py-2.5 px-2 text-xs"><span class="font-medium text-ink">${esc(v.source_label || 'Direct visit')}</span>${v.utm_campaign ? `<span class="block text-mute">${esc(v.utm_campaign)}</span>` : ''}<span class="block text-mute">${esc(pageName(v.landing_page))}</span>
                        ${Object.keys(v.source_mix || {}).length > 1 || v.visits > 1 ? `<span class="mt-1 flex flex-wrap gap-1">${Object.entries(v.source_mix || {}).map(([n, c]) => `<span class="rounded-full bg-lav px-2 py-0.5 text-[11px] text-ink">${esc(n)} ${c}</span>`).join('')}</span>` : ''}</td>
                    <td class="py-2.5 px-2 text-xs text-mute">${esc(v.device_type)} · ${esc(v.os)} · ${esc(v.browser)}</td>
                    <td class="py-2.5 px-2 text-xs text-mute"><span class="font-medium text-ink">${v.visits} ${v.visits === 1 ? 'visit' : 'visits'}</span><span class="block">${v.pageviews} views · ${v.clicks} clicks</span>${v.fp ? `<span class="block font-mono text-[11px]" title="Device fingerprint">FP ${esc(v.fp)}</span>` : ''}</td>
                    <td class="py-2.5 px-2 text-xs text-mute whitespace-nowrap">${esc(fmt(v.last_seen))}</td>
                    <td class="py-2.5 px-2"><button type="button" data-vt-view="${esc(v.visitor_id)}" class="inline-flex items-center justify-center min-h-[34px] px-3.5 rounded-full border border-line bg-paper text-ink hover:border-blue hover:text-bluetext font-display font-medium text-xs cursor-pointer">Timeline</button></td>
                </tr>`).join('') : '<tr><td colspan="7" class="py-8 text-center text-mute">No tracked visitors in this range yet.</td></tr>';
        } catch (e) { /* silent: shown on next refresh */ }
    }

    /** Fold the raw event stream into one entry per page visit. */
    function visits(events) {
        const out = [];
        const key = (u) => { try { return new URL(u, location.origin).pathname.replace(/\/+$/, '') || '/'; } catch (e) { return u || '/'; } };
        const cur = (path, at, extra) => {
            const last = out[out.length - 1];
            return last && last.path === path ? last : (out.push({ path, extra, at, dur: null, scroll: null, clicks: [], sections: [], forms: [] }), out[out.length - 1]);
        };
        events.forEach((ev) => {
            const path = key(ev.page_url);
            if (ev.event_type === 'pageview') {
                const last = out[out.length - 1];
                if (last && last.path === path && last.dur === null) return;   // reload / duplicate of the same open page
                out.push({ path, extra: pageExtra(ev.page_url), at: ev.created_at, dur: null, scroll: null, clicks: [], sections: [], forms: [] });
                return;
            }
            const v = [...out].reverse().find((x) => x.path === path) || cur(path, ev.created_at, pageExtra(ev.page_url));
            if (ev.event_type === 'page_exit') { v.dur = ev.duration || 0; v.scroll = ev.scroll_depth ?? 0; }
            else if (ev.event_type === 'click') { const n = (ev.element_name || 'click') + (ev.target && ev.target !== ev.element_name ? '' : ''); if (!v.clicks.includes(n)) v.clicks.push(n); }
            else if (ev.event_type === 'section_view') { if (!v.sections.includes(ev.element_name)) v.sections.push(ev.element_name); }
            else if (ev.event_type === 'form_start' || ev.event_type === 'form_submit') {
                const f = v.forms.find((x) => x.name === ev.element_name) || (v.forms.push({ name: ev.element_name, sent: false }), v.forms[v.forms.length - 1]);
                if (ev.event_type === 'form_submit') f.sent = true;
            }
        });
        return out.reverse();
    }

    const chip = (icon, text, cls = 'bg-lav text-ink') => `<span class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-[11px] font-medium ${cls}"><i class="hgi-stroke hgi-${icon} text-[13px] leading-none" aria-hidden="true"></i>${esc(text)}</span>`;

    function timeline(events) {
        const vs = visits(events);
        if (!vs.length) return '<p class="py-4 text-mute text-sm">No events.</p>';
        let day = '';
        return vs.map((v) => {
            const d = dayLabel(v.at); const head = d !== day ? `<h4 class="mt-4 mb-1 text-xs font-semibold text-mute">${esc(d)}</h4>` : ''; day = d;
            const chips = [
                v.dur !== null ? chip('clock-01', `Stayed ${dur(v.dur)}`) : chip('clock-01', 'Still on page / no exit recorded', 'bg-lav/60 text-mute'),
                v.scroll !== null ? chip('scroll-vertical', `Scrolled ${v.scroll}%`) : '',
                ...v.clicks.map((c) => chip('cursor-pointer-01', c, 'bg-blue/10 text-bluetext')),
                ...v.sections.map((c) => chip('layers-01', c)),
                ...v.forms.map((f) => chip('file-01', `${f.name}${f.sent ? ' submitted' : ' started'}`, f.sent ? 'bg-success/10 text-success' : 'bg-warn/10 text-warn')),
            ].join('');
            return `${head}<div class="flex gap-3 py-2.5 border-b border-line/60"><div class="w-[96px] shrink-0 text-xs text-mute"><b class="block text-ink font-medium">${esc(clock(v.at))}</b>${esc(ago(v.at))}</div>
                <div class="min-w-0"><b class="font-display font-semibold text-sm text-ink">${esc(pageName(v.path))}</b>${v.extra ? `<span class="ml-2 text-xs text-mute break-all">${esc(v.extra)}</span>` : ''}<div class="mt-1.5 flex flex-wrap gap-1.5">${chips}</div></div></div>`;
        }).join('');
    }

    const FP_LABEL = { COLORDEPTH: 'COLOR DEPTH' };
    const FP_ORDER = ['GPU', 'WEBGL', 'TZ', 'LANG', 'PLUG', 'DPR', 'CPU', 'RAM', 'TOUCH', 'DNT', 'MATH', 'MEDIA', 'CODEC', 'BATTERY', 'MOTION', 'COLORDEPTH', 'FONT', 'AUDIO', 'CANVAS', 'UA', 'PLAT', 'VEND', 'LS', 'SS', 'IDB', 'WRKR', 'RTC', 'SPCH', 'PERM', 'HDR', 'CONTRAST', 'INVR', 'FORCED', 'PDF', 'KBD', 'NET', 'EMOJI'];
    function fingerprintBlock(fp) {
        if (!fp) return '<h3 class="mt-5 font-display font-medium text-sm text-ink">Fingerprint</h3><p class="mt-1 mb-4 text-xs text-mute">No fingerprint yet (the visitor has not accepted the cookie notice on a page that ran it).</p>';
        const line = FP_ORDER.filter((c) => fp.signals[c] !== undefined).map((c) => `${FP_LABEL[c] || c}=${fp.signals[c]}`).join(', ');
        return `<h3 class="mt-5 font-display font-medium text-sm text-ink">Fingerprint <span class="ml-1 font-mono text-xs font-normal text-mute">${esc(fp.hash.slice(0, 12))}</span></h3>
            <p class="mt-1.5 mb-4 rounded-xl border border-line bg-lav/30 p-3 font-mono text-[11px] leading-relaxed text-ink break-words">${esc(line)}</p>`;
    }
    function sourcesBlock(r) {
        const mix = Object.entries(r.source_mix || {});
        const vs = r.visits || [];
        if (!vs.length) return '';
        return `<h3 class="font-display font-medium text-sm text-ink">Visits by source</h3>
            <div class="mt-1.5 mb-2 flex flex-wrap gap-1.5">${mix.map(([n, c]) => `<span class="rounded-full bg-lav px-2.5 py-0.5 text-[11px] text-ink">${esc(n)} ${c}</span>`).join('')}</div>
            <ul class="mb-3 grid gap-1 text-xs text-mute">${vs.slice().reverse().map((x, i) => `<li>Visit ${vs.length - i} · ${esc(dayLabel(x.at))}, ${esc(clock(x.at))} · <span class="text-ink">${esc(x.source)}</span> (${esc(x.group)})${x.campaign ? ` · ${esc(x.campaign)}${x.medium ? ' / ' + esc(x.medium) : ''}` : ''} · ${esc(pageName(x.landing))}</li>`).join('')}</ul>`;
    }

    let modal = null;
    function openModal(html) {
        if (!modal) {
            modal = document.createElement('div');
            modal.className = 'fixed inset-0 z-[60] bg-night/60 grid place-items-center p-4';
            modal.addEventListener('click', (e) => { if (e.target === modal || e.target.closest('[data-vt-close],[data-main-tab]')) modal.hidden = true; });
            document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && modal) modal.hidden = true; });
            document.body.appendChild(modal);
        }
        modal.innerHTML = `<div class="w-full max-w-[880px] max-h-[88vh] overflow-y-auto rounded-[22px] bg-paper border border-line p-6 shadow-xl">${html}</div>`;
        modal.hidden = false;
    }

    async function show(id) {
        try {
            const r = await api('/api/admin/marketing/visitors/' + encodeURIComponent(id));
            const v = r.visitor;
            const kv = (k, x) => `<div><span class="block text-[11px] text-mute">${k}</span><b class="text-ink text-sm">${esc(x || '-')}</b></div>`;
            const leads = r.leads.map((l) => l.lead_type === 'store' ? `<button type="button" data-main-tab="stores" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-success/10 text-success text-xs font-medium cursor-pointer">${esc(l.label)}</button>` : l.lead_type === 'partner'
                ? `<button type="button" data-main-tab="partners" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-success/10 text-success text-xs font-medium cursor-pointer">${esc(l.label)}</button>`
                : `<button type="button" data-main-tab="ambons" data-sec="chat_leads" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-success/10 text-success text-xs font-medium cursor-pointer">${esc(l.label)}</button>`).join(' ');
            openModal(`
                <header class="flex items-start justify-between gap-3 flex-wrap mb-4">
                    <div><h2 class="font-display font-semibold text-[19px] text-ink">Visitor ${esc(id.slice(0, 8))}</h2>
                    <p class="text-[13px] text-mute">${v.visits > 1 ? 'Returning visitor' : 'New visitor'} · first seen ${esc(dayLabel(v.first_seen))}, ${esc(clock(v.first_seen))} · last seen ${esc(ago(v.last_seen))}</p></div>
                    <button type="button" data-vt-close aria-label="Close" class="w-10 h-10 grid place-items-center rounded-full border border-line text-ink hover:border-blue hover:text-bluetext cursor-pointer"><i class="hgi-stroke hgi-cancel-01 text-[20px] leading-none" aria-hidden="true"></i></button>
                </header>
                ${leads ? `<div class="flex gap-2 flex-wrap mb-4">${leads}</div>` : ''}
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-5">
                    ${kv('City', cityLabel(v.city))}${kv('Region / Country', [v.region, v.country].filter(Boolean).join(', '))}${kv('Device', `${v.device_type} · ${v.os} · ${v.browser}`)}${kv('Screen / Language', `${v.screen || '-'} · ${v.language || '-'}`)}
                    ${kv('Landing page', pageName(v.landing_page))}${kv('Source', v.source_label)}${kv('Referrer', refLabel(v))}${kv('Sessions', v.visits)}
                </div>
                ${sourcesBlock(r)}
                ${fingerprintBlock(r.fingerprint)}
                <h3 class="font-display font-medium text-sm text-ink">Timeline</h3>
                ${timeline(r.events)}`);
        } catch (e) { /* ignore */ }
    }

    document.addEventListener('visitors:load', () => { load(); clearInterval(timer); timer = setInterval(() => { if (!$('mk-panel-analytics')?.classList.contains('hidden') && !$('mainTab-marketing')?.classList.contains('hidden')) load(); }, 20000); });
    $('vtClean')?.addEventListener('click', () => $('vtCleanBox').showModal());
    $('vtCleanBox')?.addEventListener('click', async (e) => {
        const b = e.target.closest('[data-clean]'); if (!b) return;
        $('vtCleanBox').close();
        if (!b.dataset.clean) return;
        try {
            const res = await fetch('/api/admin/marketing/visitors?scope=' + b.dataset.clean, { method: 'DELETE', credentials: 'same-origin', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf } });
            const d = await res.json(); $('admToastMsg').textContent = d.message || 'Request failed'; $('admToast').hidden = false; setTimeout(() => { $('admToast').hidden = true; }, 3500); load();
        } catch (err) { /* the next refresh shows the real state */ }
    });
    ['vtWho', 'vtDays', 'vtCity', 'vtSource', 'vtDevice', 'vtLead'].forEach((id) => $(id)?.addEventListener('change', load));
    $('mkAnRefreshBtn')?.addEventListener('click', load);
    document.addEventListener('click', (e) => {
        const v = e.target.closest('[data-vt-view]'); if (v) { show(v.dataset.vtView); return; }
    });
}
