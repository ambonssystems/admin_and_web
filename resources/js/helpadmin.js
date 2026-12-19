/** Admin > Plans > Setup help: bookable visit slots and the visit requests stores make. */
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
        if (!res.ok) throw new Error(Object.values(d.errors || {}).flat()[0] || d.message || 'Request failed');
        return d;
    };
    const STATUS = { requested: 'Requested', scheduled: 'Scheduled', done: 'Done' };
    const inp = 'h-[38px] rounded-xl border border-line bg-paper px-3 text-sm text-ink focus:border-blue focus:outline-none w-full';
    let S = { slots: [], requests: [] };

    function draw() {
        $('helpSlots').innerHTML = S.slots.length ? S.slots.map((s) => `<span class="inline-flex items-center gap-1.5 rounded-full border border-line pl-3 ${s.booked ? 'pr-3 bg-lav text-bluetext' : 'pr-1 bg-paper text-ink'} min-h-[32px] text-xs" data-slot="${s.id}">${esc(s.label)}${s.booked ? ' · booked' : `<button type="button" data-hs-del aria-label="Delete slot" class="w-6 h-6 rounded-full grid place-items-center hover:bg-lav cursor-pointer"><i class="hgi-stroke hgi-cancel-01 text-[13px]"></i></button>`}</span>`).join('') : '<p class="text-sm text-mute">No upcoming slots. Add some above so stores can book a visit.</p>';
        $('helpReqs').innerHTML = S.requests.length ? S.requests.map((r) => `<div class="rounded-2xl border border-line p-4 grid gap-3" data-req="${r.id}">
            <div class="flex items-start justify-between gap-3 flex-wrap">
                <div class="min-w-0"><p class="text-sm text-ink font-medium">${esc(r.store?.store_name || 'Deleted store')} <span class="text-mute font-normal">${esc(r.store?.code || '')}</span></p>
                    <p class="text-xs text-mute">${esc(r.store?.owner_name || '')} · ${esc(r.store?.mobile || '')} · ${esc(r.store?.email || '')}</p>
                    <p class="text-xs text-mute">${esc(r.store?.store_address || r.store?.city || '')} ${esc(r.store?.pincode || '')}</p></div>
                <div class="text-right"><p class="text-sm text-ink">${esc(r.slot || 'No slot')}</p><p class="text-xs text-mute">Asked ${esc(r.requested_at)}</p></div></div>
            <div class="grid gap-2 sm:grid-cols-[150px_1fr] items-end">
                <label class="grid gap-1 text-xs font-medium text-mute"><span>Status</span><select data-f="status" data-ui-select class="${inp}">${Object.entries(STATUS).map(([k, v]) => `<option value="${k}" ${r.status === k ? 'selected' : ''}>${v}</option>`).join('')}</select></label>
                <label class="grid gap-1 text-xs font-medium text-mute"><span>Assigned to</span><input data-f="assigned_to" maxlength="120" value="${esc(r.assigned_to)}" class="${inp}"></label></div>
            <label class="grid gap-1 text-xs font-medium text-mute"><span>Note</span><textarea data-f="note" rows="2" maxlength="2000" class="rounded-xl border border-line bg-paper px-3 py-2 text-sm text-ink focus:border-blue focus:outline-none">${esc(r.note)}</textarea></label>
            <div class="card-actions"><button type="button" data-hr="del" class="px-3 min-h-[34px] rounded-full border border-line text-xs cursor-pointer hover:border-blue">Delete</button><button type="button" data-hr="save" class="px-3 min-h-[34px] rounded-full bg-blue text-blueink text-xs font-medium cursor-pointer">Save</button></div></div>`).join('') : '<p class="text-sm text-mute">No visit requests yet.</p>';
        const open = S.requests.filter((r) => r.status === 'requested').length;
        document.querySelectorAll('[data-help-badge]').forEach((el) => { el.hidden = !open; el.textContent = open; });
    }
    const set = (d) => { S = { slots: d.slots, requests: d.requests }; draw(); toast(d.message); };
    const load = async () => { try { set(await api('')); } catch (e) { /* not logged in */ } };

    $('helpAdd').addEventListener('submit', async (e) => {
        e.preventDefault();
        const err = $('helpErr'); err.classList.add('hidden');
        try { set(await api('/slots', 'POST', { date: e.target.date.value.trim(), times: e.target.times.value.trim() })); e.target.times.value = ''; }
        catch (x) { err.textContent = x.message; err.classList.remove('hidden'); }
    });
    $('helpSlots').addEventListener('click', async (e) => {
        const b = e.target.closest('[data-hs-del]'); if (!b) return;
        try { set(await api('/slots/' + b.closest('[data-slot]').dataset.slot, 'DELETE')); } catch (x) { toast(x.message); }
    });
    $('helpReqs').addEventListener('click', async (e) => {
        const b = e.target.closest('[data-hr]'); if (!b) return;
        const card = b.closest('[data-req]'), id = card.dataset.req, f = (k) => card.querySelector(`[data-f="${k}"]`).value;
        try {
            if (b.dataset.hr === 'del') { if (!confirm('Delete this request? The slot becomes free again.')) return; set(await api('/requests/' + id, 'DELETE')); }
            else set(await api('/requests/' + id, 'PUT', { status: f('status'), assigned_to: f('assigned_to'), note: f('note') }));
        } catch (x) { toast(x.message); }
    });
    document.addEventListener('plans:open', load);
    if (window.__AMBONS_ADMIN__?.authenticated) load();
}
