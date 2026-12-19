/** Marketing > Live Analytics > Traffic quality: human / bot / VPN counts and the waste leads list. */
export function initAmbonsQuality() {
    if (!window.__AMBONS_ADMIN__) return;
    const $ = (id) => document.getElementById(id);
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const toDate = (d) => new Date(/[TZ+]/.test(d) ? d : d.replace(' ', 'T') + 'Z');

    async function load() {
        if (!$('tqRows')) return;
        try {
            const res = await fetch('/api/admin/marketing/traffic-quality?days=' + $('tqDays').value, { credentials: 'same-origin', headers: { Accept: 'application/json' } });
            if (!res.ok) return;
            const d = await res.json();
            $('tqHuman').textContent = d.human; $('tqBot').textContent = d.bot; $('tqVpn').textContent = d.vpn;
            $('tqRows').innerHTML = d.rows.length ? d.rows.map((r) => `
                <tr class="align-top">
                    <td class="py-2.5 px-2 text-xs text-mute whitespace-nowrap">${esc(toDate(r.created_at).toLocaleString('en-IN', { day: 'numeric', month: 'short', hour: 'numeric', minute: '2-digit' }))}</td>
                    <td class="py-2.5 px-2"><span class="rounded-full px-2.5 py-0.5 text-[11px] ${r.kind === 'bot' ? 'bg-danger/10 text-danger' : 'bg-warn/10 text-warn'}">${r.kind === 'bot' ? 'Bot' : 'VPN'}${r.source_type === 'chat_lead' ? ' chat lead' : ''}</span></td>
                    <td class="py-2.5 px-2 text-xs text-ink">${esc(r.reasons || '-')}${r.message ? `<span class="block text-mute">${esc(r.message.slice(0, 120))}</span>` : ''}</td>
                    <td class="py-2.5 px-2 text-xs text-mute break-all">${esc(r.page_url || '-')}</td>
                    <td class="py-2.5 px-2 text-xs text-mute">${esc(r.ip_address || '-')}${r.country ? `<span class="block">${esc(r.country)}</span>` : ''}</td>
                    <td class="py-2.5 px-2 text-xs text-mute max-w-[240px] truncate" title="${esc(r.user_agent || '')}">${esc(r.user_agent || '-')}</td>
                </tr>`).join('') : '<tr><td colspan="6" class="py-8 text-center text-mute">No waste leads in this range.</td></tr>';
        } catch (e) { /* shown on next refresh */ }
    }

    document.addEventListener('visitors:load', load);
    $('tqDays')?.addEventListener('change', load);
}
