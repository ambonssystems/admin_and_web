const pageState = {};

/**
 * Render any array into a container with strict 10-per-page pagination.
 * Automatically injects/updates a compact pagination bar below the list or table.
 */
export function renderPaginated(key, items, containerEl, renderItem, emptyHtml, customPagerEl = null, perPage = 10) {
    if (!containerEl) return;

    const list = Array.isArray(items) ? items : [];
    const total = list.length;
    const totalPages = Math.max(1, Math.ceil(total / perPage));
    let cur = Math.min(Math.max(1, pageState[key] || 1), totalPages);
    pageState[key] = cur;

    const start = (cur - 1) * perPage;
    const slice = list.slice(start, start + perPage);

    containerEl.innerHTML = slice.length ? slice.map(renderItem).join('') : emptyHtml;

    let pager = customPagerEl;
    if (!pager) {
        const anchor = containerEl.tagName === 'TBODY' ? containerEl.closest('table') : containerEl;
        const parent = anchor?.parentElement;
        if (!parent) return;
        pager = parent.querySelector(`[data-pager-for="${key}"]`);
        if (!pager) {
            pager = document.createElement('div');
            pager.dataset.pagerFor = key;
            anchor.insertAdjacentElement('afterend', pager);
        }
    }

    if (total <= perPage) {
        pager.innerHTML = total > 0
            ? `<div class="pt-2.5 flex items-center justify-between text-[11px] text-mute"><span>Showing 1–${total} of ${total}</span><span>Page 1 / 1</span></div>`
            : '';
        return;
    }

    const from = start + 1;
    const to = Math.min(start + perPage, total);
    pager.innerHTML = `
        <div class="pt-3 flex items-center justify-between gap-2 flex-wrap text-xs">
            <span class="text-[11px] text-mute">Showing <b class="text-ink">${from}–${to}</b> of <b class="text-ink">${total}</b></span>
            <div class="flex items-center gap-1.5">
                <button type="button" data-pg-prev class="min-h-[30px] px-3 rounded-full border border-line bg-paper text-xs font-medium text-ink cursor-pointer disabled:opacity-40" ${cur <= 1 ? 'disabled' : ''}>← Prev</button>
                <span class="px-2 text-[11px] font-mono font-semibold text-ink">${cur} / ${totalPages}</span>
                <button type="button" data-pg-next class="min-h-[30px] px-3 rounded-full border border-line bg-paper text-xs font-medium text-ink cursor-pointer disabled:opacity-40" ${cur >= totalPages ? 'disabled' : ''}>Next →</button>
            </div>
        </div>
    `;

    pager.querySelector('[data-pg-prev]')?.addEventListener('click', () => {
        if (pageState[key] > 1) {
            pageState[key]--;
            renderPaginated(key, list, containerEl, renderItem, emptyHtml, customPagerEl, perPage);
        }
    });
    pager.querySelector('[data-pg-next]')?.addEventListener('click', () => {
        if (pageState[key] < totalPages) {
            pageState[key]++;
            renderPaginated(key, list, containerEl, renderItem, emptyHtml, customPagerEl, perPage);
        }
    });
}

