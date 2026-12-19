/** Global custom dropdown: replaces a native <select data-ui-select> and keeps the select as the value holder. */
export function enhanceSelect(sel) {
    if (sel.dataset.uiDone) return;
    sel.dataset.uiDone = '1';
    const wrap = document.createElement('div');
    wrap.className = 'relative inline-block';
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.setAttribute('aria-haspopup', 'listbox');
    btn.className = 'h-[38px] rounded-full border border-line bg-paper pl-3.5 pr-2.5 text-xs font-medium text-ink inline-flex items-center gap-2 cursor-pointer hover:border-blue focus:border-blue focus:outline-none';
    const lab = document.createElement('span');
    lab.className = 'truncate max-w-[160px]';
    btn.appendChild(lab);
    btn.insertAdjacentHTML('beforeend', '<i class="hgi-stroke hgi-arrow-down-01 text-[16px] leading-none text-mute" aria-hidden="true"></i>');
    const panel = document.createElement('ul');
    panel.hidden = true;
    panel.setAttribute('role', 'listbox');
    panel.className = 'absolute left-0 top-full mt-1 z-50 min-w-full w-max max-w-[260px] max-h-[min(18rem,50vh)] overflow-y-auto rounded-2xl border border-line bg-paper shadow-lg p-1.5';
    sel.parentNode.insertBefore(wrap, sel);
    wrap.append(btn, panel, sel);
    sel.style.cssText = 'position:absolute;opacity:0;pointer-events:none;height:1px;width:1px;bottom:0;left:0';
    sel.tabIndex = -1;
    let active = 0;

    const refresh = () => { lab.textContent = sel.options[sel.selectedIndex]?.text || ''; };
    const items = () => [...panel.children];
    const mark = () => items().forEach((li, i) => { li.classList.toggle('bg-lav', i === active); li.scrollIntoView?.({ block: 'nearest' }); });
    const close = (focus) => { panel.hidden = true; if (focus) btn.focus(); };
    const pick = (v) => { sel.value = v; sel.dispatchEvent(new Event('change', { bubbles: true })); refresh(); close(true); };
    function open() {
        panel.innerHTML = '';
        [...sel.options].forEach((o) => {
            const li = document.createElement('li');
            li.setAttribute('role', 'option');
            li.dataset.v = o.value;
            li.textContent = o.text;
            li.className = 'px-3 py-2 rounded-xl text-xs whitespace-nowrap cursor-pointer hover:bg-lav ' + (o.value === sel.value ? 'font-medium text-bluetext' : 'font-normal text-ink');
            li.addEventListener('mousedown', (e) => { e.preventDefault(); pick(o.value); });
            panel.appendChild(li);
        });
        active = Math.max(0, [...sel.options].findIndex((o) => o.value === sel.value));
        panel.hidden = false;
        mark();
    }
    btn.addEventListener('click', () => (panel.hidden ? open() : close(false)));
    btn.addEventListener('keydown', (e) => {
        if (panel.hidden) { if (['ArrowDown', 'ArrowUp', 'Enter', ' '].includes(e.key)) { e.preventDefault(); open(); } return; }
        const n = items().length;
        if (e.key === 'ArrowDown') { e.preventDefault(); active = Math.min(n - 1, active + 1); mark(); }
        else if (e.key === 'ArrowUp') { e.preventDefault(); active = Math.max(0, active - 1); mark(); }
        else if (e.key === 'Enter') { e.preventDefault(); pick(items()[active].dataset.v); }
        else if (e.key === 'Escape') { e.preventDefault(); close(true); }
        else if (e.key === 'Tab') close(false);
    });
    document.addEventListener('mousedown', (e) => { if (!panel.hidden && !wrap.contains(e.target)) close(false); });
    sel.addEventListener('change', refresh);
    new MutationObserver(refresh).observe(sel, { childList: true, subtree: true, attributes: true });
    refresh();
}
