/** The billing counter. The page holds the stock list; the server works the bill out again when it is saved. */
export function initAmbonsPos() {
    const data = document.getElementById('posData');
    if (!data) return;
    const $ = (id) => document.getElementById(id);
    const { items, cart } = JSON.parse(data.textContent);
    const byId = new Map(items.map((i) => [String(i.id), i]));
    const bill = new Map(Object.entries(cart).filter(([id]) => byId.has(id)).map(([id, q]) => [id, Number(q) || 1]));
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const money = (n) => '₹' + Number(n).toLocaleString('en-IN', { minimumFractionDigits: n % 1 ? 2 : 0, maximumFractionDigits: 2 });
    const r2 = (n) => Math.round(n * 100) / 100;
    const q = $('bq'), msg = $('bMsg'), disc = $('disc');
    const max = (i) => (i.x || i.out ? 0 : i.q ?? 10000);
    const small = 'btn !min-h-[36px] !px-3 border border-line bg-paper text-ink hover:border-blue text-sm';

    function add(id, n = 1) {
        const item = byId.get(id), now = bill.get(id) || 0, next = now + n;
        msg.textContent = '';
        if (next <= 0) bill.delete(id);
        else if (n > 0 && next > max(item)) msg.textContent = item.x ? `${item.n} has expired and cannot be sold.` : max(item) ? `Only ${max(item)} of ${item.n} left.` : `${item.n} is out of stock.`;
        else bill.set(id, next);
        draw();
    }

    function list() {
        const s = q.value.trim().toLowerCase();
        const found = s ? items.filter((i) => `${i.n} ${i.g}`.toLowerCase().includes(s) || i.bc.toLowerCase() === s) : items;
        $('res').innerHTML = found.slice(0, 120).map((i) => {
            const state = i.x ? 'Expired' : i.out || !max(i) ? 'Out of stock' : i.q === null ? '' : i.q + ' in stock';
            return `<li class="min-w-0 aspect-square rounded-2xl border border-line bg-paper p-1.5 flex flex-col gap-1" title="${esc([i.n, i.g, i.p, i.b && 'Batch ' + i.b, i.e && 'Exp ' + i.e].filter(Boolean).join(' · '))}">
            <div class="relative flex-1 min-h-0 aspect-square self-center max-w-full rounded-xl bg-lav/60 grid place-items-center overflow-hidden">
                ${i.ph ? `<img src="${esc(i.ph)}" alt="" loading="lazy" class="absolute inset-0 w-full h-full object-cover">` : '<i class="hgi-stroke hgi-medicine-02 text-[34px] leading-none text-bluetext" aria-hidden="true"></i>'}
                ${i.r ? '<span class="absolute top-1 right-1 rounded-full bg-danger text-white text-[9px] font-medium leading-none px-1.5 py-0.5">Rx</span>' : ''}
                ${state ? `<span class="absolute bottom-0 inset-x-0 bg-paper/85 text-center text-[9px] leading-[13px] ${max(i) ? 'text-mute' : 'text-danger'}">${state}</span>` : ''}
            </div>
            <p class="text-[12px] leading-4 h-4 shrink-0 text-ink text-center line-clamp-1 break-all">${esc(i.n)}</p>
            <div class="flex items-center justify-between gap-1">
                <span class="min-w-0 truncate text-[13px] font-medium text-ink">${money(i.m)}</span>
                <button type="button" class="shrink-0 h-[28px] px-3 rounded-lg bg-blue text-blueink hover:bg-ink hover:text-paper text-xs font-medium cursor-pointer disabled:opacity-40" data-add="${i.id}" aria-label="Add ${esc(i.n)}" ${max(i) ? '' : 'disabled'}>Add</button>
            </div></li>`;
        }).join('')
            || `<li class="col-span-full text-sm text-mute py-3">${items.length ? 'Nothing matches your search.' : 'No medicines yet. Add them in My stock.'}</li>`;
    }

    function draw() {
        const d = Math.min(100, Math.max(0, Number(disc.value) || 0));
        let mrp = 0, sum = 0, rx = false;
        $('lines').innerHTML = [...bill].map(([id, n]) => {
            const i = byId.get(id), amount = r2(r2(i.m * (1 - d / 100)) * n);
            mrp += i.m * n; sum += amount; rx ||= i.r;
            return `<li class="flex items-center gap-2 border-t border-line py-2.5"><input type="hidden" name="lines[${i.id}]" value="${n}">
                <div class="min-w-0 flex-1"><p class="text-ink text-sm">${esc(i.n)}</p><p class="text-xs text-mute">${money(i.m)}${i.b ? ' · Batch ' + esc(i.b) : ''}</p></div>
                <button type="button" class="${small}" data-add="${i.id}" data-n="-1" aria-label="One less">−</button><span class="w-7 text-center">${n}</span>
                <button type="button" class="${small}" data-add="${i.id}" aria-label="One more">+</button>
                <span class="text-sm w-20 text-right">${money(amount)}</span></li>`;
        }).join('') || '<li class="text-sm text-mute">No medicines on this bill yet.</li>';
        $('rxBox').hidden = !rx;
        const total = Math.round(sum);
        $('tot').innerHTML = bill.size ? `<dt class="text-mute">MRP total</dt><dd class="text-right">${money(r2(mrp))}</dd>`
            + (d ? `<dt class="text-mute">Discount</dt><dd class="text-right">−${money(r2(mrp - sum))}</dd>` : '')
            + `<dt class="font-semibold text-lg">Total</dt><dd class="text-right font-semibold text-lg">${money(total)}</dd>` : '';
        $('saveBill').disabled = !bill.size;
    }

    document.addEventListener('click', (e) => {
        const b = e.target.closest('[data-add]');
        if (b) add(b.dataset.add, Number(b.dataset.n || 1));
    });
    q.addEventListener('input', list);
    q.addEventListener('keydown', (e) => {
        if (e.key !== 'Enter') return;
        e.preventDefault();
        const s = q.value.trim().toLowerCase();
        const item = s && items.find((i) => i.bc.toLowerCase() === s);
        if (item) { add(String(item.id)); q.value = ''; list(); }
    });
    disc.addEventListener('input', draw);
    $('billForm').addEventListener('keydown', (e) => { if (e.key === 'Enter' && e.target.tagName === 'INPUT') e.preventDefault(); });
    list(); draw();
}
