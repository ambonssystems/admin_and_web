/** Marketing > Top Traffic Source card + "Traffic sources" popup. */
export function initAmbonsTraffic() {
    if (!window.__AMBONS_ADMIN__) return;
    const $ = (id) => document.getElementById(id);
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    let modal = null;
    const GROUP_ICON = { Facebook: 'facebook-01', Google: 'google', 'Other social': 'share-08', 'AI tools': 'ai-chat-02', 'Referral sites': 'link-square-02', Direct: 'globe-02' };

    async function fetchData(days) {
        const res = await fetch('/api/admin/marketing/traffic-sources?days=' + days, { credentials: 'same-origin', headers: { Accept: 'application/json' } });
        if (!res.ok) throw new Error('failed');
        return res.json();
    }

    async function loadCard() {
        try {
            const d = await fetchData($('mkTopPeriod').value);
            const top = d.sources[0];
            $('mkKpiTopSrc').textContent = top && top.visits ? top.name : 'No visits yet';
            $('mkKpiTopPct').textContent = top && top.visits ? Math.round(top.pct) + '%' : '';
            const t3 = d.sources.filter((s) => s.visits).slice(0, 3);
            $('mkKpiTopList').textContent = t3.length ? t3.map((s) => `${s.name} ${Math.round(s.pct)}%`).join(' · ') : 'Top 3 sources will appear here';
        } catch (e) { /* keep the previous value */ }
    }

    const change = (s) => s.change === null
        ? (s.visits ? '<span class="text-bluetext">New</span>' : '<span class="text-mute">-</span>')
        : `<span class="${s.change >= 0 ? 'text-success' : 'text-danger'}">${s.change >= 0 ? '+' : ''}${s.change}%</span>`;

    function render(d) {
        const max = Math.max(1, ...d.sources.map((s) => s.visits));
        const tmax = Math.max(1, ...d.trend.map((t) => t.visits));
        const delta = d.prev_total > 0 ? Math.round((d.total - d.prev_total) * 100 / d.prev_total) : null;
        modal.querySelector('[data-tr-body]').innerHTML = `
            <p class="text-sm text-mute mb-3"><b class="text-ink font-semibold">${d.total}</b> visits${delta === null ? '' : ` · ${delta >= 0 ? '+' : ''}${delta}% vs previous period`}</p>
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5 mb-5">${(d.groups || []).map((g) => `
                <div class="rounded-2xl border border-line bg-lav/25 p-3 ${g.visits ? '' : 'opacity-60'}"><div class="flex items-center gap-2 text-xs text-mute"><i class="hgi-stroke hgi-${GROUP_ICON[g.name] || 'globe-02'} text-[17px] leading-none text-bluetext" aria-hidden="true"></i>${esc(g.name)}</div>
                <div class="mt-1.5 flex items-baseline gap-2"><span class="font-display font-medium text-[22px] text-ink tabular-nums">${g.visits}</span><span class="text-xs text-mute tabular-nums">${g.pct}%</span></div></div>`).join('')}</div>
            <div class="flex items-end gap-1 h-[70px] mb-5" aria-label="Visits trend">${d.trend.map((t) => `<div class="flex-1 min-w-[3px] rounded-t bg-blue/70" style="height:${Math.max(3, t.visits * 100 / tmax)}%" title="${esc(t.label)}: ${t.visits}"></div>`).join('')}</div>
            <div class="overflow-x-auto"><table class="w-full border-collapse text-sm">
                <thead><tr class="border-b border-line text-left text-xs font-medium text-mute"><th class="py-2 px-2">Source</th><th class="py-2 px-2 w-[30%]">Share</th><th class="py-2 px-2 text-right">Visits</th><th class="py-2 px-2 text-right">%</th><th class="py-2 px-2 text-right">Leads</th><th class="py-2 px-2 text-right">vs previous</th></tr></thead>
                <tbody class="divide-y divide-line/60">${d.sources.map((s) => `
                    <tr class="${s.visits ? '' : 'text-mute'}"><td class="py-2 px-2 font-medium ${s.visits ? 'text-ink' : ''}">${esc(s.name)}</td>
                    <td class="py-2 px-2"><div class="h-2 rounded-full bg-lav overflow-hidden"><div class="h-full rounded-full bg-blue" style="width:${s.visits * 100 / max}%"></div></div></td>
                    <td class="py-2 px-2 text-right tabular-nums">${s.visits}</td><td class="py-2 px-2 text-right tabular-nums">${s.pct}%</td><td class="py-2 px-2 text-right tabular-nums">${s.leads}</td><td class="py-2 px-2 text-right tabular-nums">${change(s)}</td></tr>`).join('')}</tbody>
            </table></div>
            <h3 class="mt-6 mb-2 font-display font-medium text-sm text-ink">Campaigns (UTM)</h3>
            ${(d.campaigns || []).length ? `<div class="overflow-x-auto"><table class="w-full border-collapse text-sm"><thead><tr class="border-b border-line text-left text-xs font-medium text-mute"><th class="py-2 px-2">Campaign</th><th class="py-2 px-2">Source</th><th class="py-2 px-2">Medium</th><th class="py-2 px-2 text-right">Visits</th></tr></thead>
                <tbody class="divide-y divide-line/60">${d.campaigns.map((c) => `<tr><td class="py-2 px-2 text-ink">${esc(c.campaign)}</td><td class="py-2 px-2 text-mute">${esc(c.source || '-')}</td><td class="py-2 px-2 text-mute">${esc(c.medium || '-')}</td><td class="py-2 px-2 text-right tabular-nums">${c.visits}</td></tr>`).join('')}</tbody></table></div>`
                : '<p class="text-xs text-mute">No campaign visits yet. Ad links need utm_source, utm_medium and utm_campaign.</p>'}`;
    }

    async function refreshModal() {
        const days = modal.querySelector('[data-tr-period]').value;
        try { render(await fetchData(days)); } catch (e) { modal.querySelector('[data-tr-body]').innerHTML = '<p class="py-6 text-mute text-sm">Could not load traffic sources.</p>'; }
    }

    function openModal() {
        if (!modal) {
            modal = document.createElement('div');
            modal.className = 'fixed inset-0 z-[60] bg-night/60 grid place-items-center p-4';
            modal.innerHTML = `<div class="w-full max-w-[880px] max-h-[88vh] overflow-y-auto rounded-[22px] bg-paper border border-line p-6 shadow-xl">
                <header class="flex items-center justify-between gap-3 mb-4">
                    <h2 class="font-display font-semibold text-[19px] text-ink">Traffic sources</h2>
                    <div class="flex items-center gap-2">
                        <select data-tr-period aria-label="Period" class="h-[38px] rounded-full border border-line bg-paper px-3 text-xs font-medium text-ink cursor-pointer"><option value="1">Today</option><option value="7">Last 7 days</option><option value="30">Last 30 days</option></select>
                        <button type="button" data-tr-close aria-label="Close" class="w-10 h-10 grid place-items-center rounded-full border border-line text-ink hover:border-blue hover:text-bluetext cursor-pointer"><i class="hgi-stroke hgi-cancel-01 text-[20px] leading-none" aria-hidden="true"></i></button>
                    </div>
                </header><div data-tr-body></div></div>`;
            modal.addEventListener('click', (e) => { if (e.target === modal || e.target.closest('[data-tr-close]')) modal.hidden = true; });
            modal.querySelector('[data-tr-period]').addEventListener('change', refreshModal);
            document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && modal) modal.hidden = true; });
            document.body.appendChild(modal);
        }
        modal.querySelector('[data-tr-period]').value = $('mkTopPeriod').value;
        modal.hidden = false;
        refreshModal();
    }

    $('mkTopPeriod')?.addEventListener('change', loadCard);
    $('mkTopPeriod')?.addEventListener('click', (e) => e.stopPropagation());
    $('mkTopCard')?.addEventListener('click', openModal);
    $('mkTopCard')?.addEventListener('keydown', (e) => { if (e.target === $('mkTopCard') && (e.key === 'Enter' || e.key === ' ')) { e.preventDefault(); openModal(); } });
    document.addEventListener('traffic:load', loadCard);
}
