/** The billing counter. The page holds the stock list; the server works the bill out again when it is saved. */
export function initAmbonsPos() {
    const data = document.getElementById('posData');
    if (!data) return;
    const $ = (id) => document.getElementById(id);
    const { store, items, cart } = JSON.parse(data.textContent);
    const byId = new Map(items.map((i) => [String(i.id), i]));
    const bill = new Map(Object.entries(cart).filter(([id]) => byId.has(id)).map(([id, q]) => [id, Number(q) || 1]));
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const money = (n) => '₹' + Number(n).toLocaleString('en-IN', { minimumFractionDigits: n % 1 ? 2 : 0, maximumFractionDigits: 2 });
    const r2 = (n) => Math.round(n * 100) / 100;
    const q = $('bq'), disc = $('disc'), toast = $('toast');
    let timer;
    const say = (text) => { clearTimeout(timer); $('toastText').textContent = text; toast.hidden = !text; toast.classList.add('text-danger'); if (text) timer = setTimeout(() => { toast.hidden = true; }, 6000); };
    $('toastClose').addEventListener('click', () => { toast.hidden = true; });
    const max = (i) => (i.x || i.out ? 0 : i.q ?? 10000);
    const step = 'w-8 h-8 shrink-0 grid place-items-center rounded-lg border border-line bg-paper text-ink text-lg leading-none hover:border-blue cursor-pointer';
    const rxChip = '<span class="ml-1.5 inline-block align-middle rounded-full bg-danger text-white text-[9px] font-medium leading-none px-1.5 py-0.5">Rx</span>';

    function add(id, n = 1) {
        const item = byId.get(id), now = bill.get(id) || 0, next = now + n;
        if (next <= 0) bill.delete(id);
        else if (n > 0 && next > max(item)) say(item.x ? `${item.n} has expired and cannot be sold.` : max(item) ? `Only ${max(item)} of ${item.n} left.` : `${item.n} is out of stock.`);
        else bill.set(id, next);
        draw();
    }

    function list() {
        const s = q.value.trim().toLowerCase();
        const found = s ? items.filter((i) => `${i.n} ${i.g}`.toLowerCase().includes(s) || i.bc.toLowerCase() === s) : items;
        $('resT').textContent = `${found.length} ${found.length === 1 ? 'medicine' : 'medicines'}`;
        $('res').innerHTML = found.slice(0, 120).map((i) => {
            const state = i.x ? 'Expired' : i.out || !max(i) ? 'Out of stock' : i.q === null ? '' : i.q + ' in stock';
            return `<li class="min-w-0 aspect-square rounded-2xl border border-line bg-paper p-1.5 flex flex-col gap-1" title="${esc([i.n, i.g, i.p, i.b && 'Batch ' + i.b, i.e && 'Exp ' + i.e].filter(Boolean).join(' · '))}">
            <div class="relative flex-1 min-h-0 w-full rounded-xl bg-lav/60 grid place-items-center overflow-hidden">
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
        let mrp = 0, sum = 0, tax = 0, units = 0, rx = false;
        $('lines').innerHTML = [...bill].map(([id, n]) => {
            const i = byId.get(id), amount = r2(r2(i.m * (1 - d / 100)) * n);
            mrp += i.m * n; sum += amount; tax += amount - amount / (1 + i.gst / 100); units += n; rx ||= i.r;
            return `<li class="flex items-center gap-2 border-t border-line py-2.5"><input type="hidden" name="lines[${i.id}]" value="${n}">
                <div class="min-w-0 flex-1"><p class="text-ink text-sm">${esc(i.n)}${i.r ? rxChip : ''}</p><p class="text-xs text-mute">${money(i.m)}${i.b ? ' · Batch ' + esc(i.b) : ''}</p></div>
                <button type="button" class="${step}" data-add="${i.id}" data-n="-1" aria-label="One less of ${esc(i.n)}">−</button>
                <input value="${n}" inputmode="numeric" maxlength="5" data-set="${i.id}" aria-label="Quantity of ${esc(i.n)}" class="h-8 w-11 shrink-0 rounded-lg border border-line bg-lav/40 text-center text-sm focus:border-blue focus:outline-none">
                <button type="button" class="${step}" data-add="${i.id}" aria-label="One more of ${esc(i.n)}">+</button>
                <span class="text-sm w-20 text-right">${money(amount)}</span></li>`;
        }).join('') || '<li class="text-sm text-mute">No medicines on this bill yet.</li>';
        $('docNeed').textContent = rx ? '(required for Rx)' : '(optional)';
        $('doc').required = rx;
        const total = Math.round(sum);
        $('tot').innerHTML = bill.size ? `<dt class="text-mute">Items</dt><dd class="text-right">${units}</dd><dt class="text-mute">MRP total</dt><dd class="text-right">${money(r2(mrp))}</dd>`
            + (d ? `<dt class="text-mute">Discount</dt><dd class="text-right">−${money(r2(mrp - sum))}</dd>` : '')
            + `<dt class="text-mute text-xs">GST included</dt><dd class="text-right text-xs">${money(r2(tax))}</dd>`
            + `<dt class="text-mute text-xs">Round off</dt><dd class="text-right text-xs">${total - sum >= 0 ? '+' : '−'}${money(r2(Math.abs(total - sum)))}</dd>`
            + `<dt class="font-semibold text-lg">Total</dt><dd class="text-right font-semibold text-lg">${money(total)}</dd>` : '';
        $('saveDraft').disabled = !bill.size;
        $('saveBill').disabled = !bill.size || !$('billForm').querySelector('input[name=pay]:checked');
    }

    document.addEventListener('click', (e) => {
        const b = e.target.closest('[data-add]');
        if (b) add(b.dataset.add, Number(b.dataset.n || 1));
    });
    q.addEventListener('input', list);
    $('lines').addEventListener('change', (e) => {
        const box = e.target.closest('[data-set]');
        if (!box) return;
        const id = box.dataset.set, want = Math.max(0, parseInt(box.value, 10) || 0);
        add(id, want - (bill.get(id) || 0));
    });
    $('clearBill').addEventListener('click', () => { bill.clear(); $('billForm').reset(); $('billForm').querySelectorAll('input[name=customer], input[name=mobile], #doc, #disc').forEach((f) => { f.value = ''; }); draw(); });
    q.addEventListener('keydown', (e) => {
        if (e.key !== 'Enter') return;
        e.preventDefault();
        const s = q.value.trim().toLowerCase();
        const item = s && items.find((i) => i.bc.toLowerCase() === s);
        // a scanner types a code and presses Enter; typed words with letters and spaces are not one
        if (/^\d{6,}$/.test(s) || item) { $('scanState').textContent = 'Scanner: working, last scan ' + new Date().toLocaleTimeString('en-IN', { hour: 'numeric', minute: '2-digit' }); $('scanState').classList.add('text-success'); }
        if (item) { add(String(item.id)); q.value = ''; list(); }
    });
    disc.addEventListener('input', draw);
    $('billForm').addEventListener('keydown', (e) => { if (e.key === 'Enter' && e.target.tagName === 'INPUT') e.preventDefault(); });
    // drafts: bills waiting for payment
    // shortcut: kept in this browser only; move to the database when two counters must share them
    const key = 'ambons-drafts-' + store;
    const read = () => { try { const d = JSON.parse(localStorage.getItem(key)); return Array.isArray(d) ? d : []; } catch { return []; } };
    const field = (n) => $('billForm').querySelector(`input[name=${n}]`);
    const names = ['customer', 'mobile', 'doctor', 'discount'];
    function keep(list) {
        try { localStorage.setItem(key, JSON.stringify(list)); return true; } catch { say('This browser could not save the draft.'); return false; }
    }
    function drafts() {
        const all = read();
        $('draftOpen').textContent = `Drafts (${all.length})`;
        $('draftList').innerHTML = all.map((d, n) => `<li class="flex items-center gap-3 border-t border-line py-2.5">
            <button type="button" data-draft="${n}" class="min-w-0 flex-1 text-left cursor-pointer hover:text-bluetext"><span class="block text-sm text-ink">${esc(d.customer || 'Walk-in')}${d.mobile ? ' · ' + esc(d.mobile) : ''}</span>
            <span class="block text-xs text-mute">${esc(d.at)} · ${d.lines.map(([id, q]) => esc(byId.get(id)?.n ?? 'Removed medicine') + ' × ' + Number(q)).join(', ')}</span></button>
            <button type="button" data-drop="${n}" aria-label="Remove draft" title="Remove" class="${step} text-danger"><i class="hgi-stroke hgi-delete-02" aria-hidden="true"></i></button></li>`).join('')
            || '<li class="text-sm text-mute">No drafts.</li>';
    }
    function empty() { bill.clear(); names.forEach((n) => { field(n).value = ''; }); $('billForm').querySelectorAll('input[name=pay]').forEach((r) => { r.checked = false; }); draw(); }
    function park() {
        const d = { at: new Date().toLocaleString('en-IN', { day: 'numeric', month: 'short', hour: 'numeric', minute: '2-digit' }), lines: [...bill] };
        names.forEach((n) => { d[n] = field(n).value; });
        if (!keep([d, ...read()])) return false;
        empty(); drafts();
        return true;
    }
    $('saveDraft').addEventListener('click', () => { if (park()) say('Saved as a draft.'); });
    $('billForm').addEventListener('change', (e) => { if (e.target.name === 'pay') draw(); });
    $('draftList').addEventListener('click', (e) => {
        const open = e.target.closest('[data-draft]'), drop = e.target.closest('[data-drop]');
        if (drop) { const all = read(); all.splice(Number(drop.dataset.drop), 1); keep(all); drafts(); return; }
        if (!open) return;
        const d = read()[Number(open.dataset.draft)];
        if (!d || (bill.size && !park())) return;   // the cart on screen becomes a draft, nothing is lost
        const all = read(); all.splice(all.findIndex((x) => JSON.stringify(x) === JSON.stringify(d)), 1); keep(all);
        empty();
        d.lines.forEach(([id, n]) => { if (byId.has(id)) bill.set(id, n); });
        names.forEach((n) => { field(n).value = d[n] || ''; });
        draw(); drafts(); $('draftModal').close();
    });

    // barcode scanners type like a keyboard, very fast; catch that wherever the cursor is
    let code = '', last = 0, wait, into, before;
    function scanned() {
        const text = code.trim(), item = items.find((i) => i.bc && i.bc.toLowerCase() === text.toLowerCase());
        code = ''; clearTimeout(wait);
        if (into && into.value !== undefined && into !== q) { into.value = before; into.dispatchEvent(new Event('input', { bubbles: true })); }
        $('scanState').textContent = 'Scanner: working, last scan ' + new Date().toLocaleTimeString('en-IN', { hour: 'numeric', minute: '2-digit' });
        $('scanState').classList.add('text-success');
        if (item) { q.value = ''; add(String(item.id)); } else { q.value = text; say(`No medicine has the barcode ${text}. Add it in My stock.`); }
        list(); q.focus();
    }
    document.addEventListener('keydown', (e) => {
        if (e.ctrlKey || e.altKey || e.metaKey) return;
        if (e.timeStamp - last > 60) code = '';
        if (e.key === 'Enter' || e.key === 'Tab') {
            if (code.length >= 4) { e.preventDefault(); e.stopPropagation(); scanned(); }
            code = '';
            return;
        }
        if (e.key.length !== 1) return;
        last = e.timeStamp;
        if (!code) { into = e.target; before = into.value; }
        code += e.key;
        clearTimeout(wait);
        wait = setTimeout(() => { if (/^\d{8,}$/.test(code)) scanned(); }, 150);   // a scanner set to send no Enter
    }, true);

    drafts(); list(); draw();
}
