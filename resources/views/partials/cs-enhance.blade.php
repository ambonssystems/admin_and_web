<script>
window.csEnhance = (function () {
  function csEnhance(sel) {
    var search = sel.hasAttribute('data-search'), ph = sel.getAttribute('data-placeholder') || 'Select';
    var wrap = document.createElement('div'); wrap.className = 'relative';
    var btn = document.createElement('button'); btn.type = 'button'; btn.setAttribute('data-field', ''); btn.setAttribute('aria-haspopup', 'listbox'); btn.setAttribute('aria-expanded', 'false');
    btn.className = 'w-full h-[46px] rounded-2xl border border-line bg-lav/40 px-4 text-base text-ink font-normal text-left flex items-center justify-between gap-2 cursor-pointer focus:border-blue focus:bg-paper focus:outline-none';
    var lab = document.createElement('span'); lab.className = 'truncate';
    btn.appendChild(lab);
    btn.insertAdjacentHTML('beforeend', '<svg width="16" height="16" viewBox="0 0 16 16" aria-hidden="true" class="shrink-0 text-mute"><path d="m4 6 4 4 4-4" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>');
    var panel = document.createElement('div'); panel.hidden = true;
    if (sel.dataset.panel) panel.style.minWidth = sel.dataset.panel + 'px';
    panel.className = 'absolute left-0 right-0 top-full mt-1 z-50 rounded-2xl border border-line bg-paper shadow-lg p-1.5';
    var q = null;
    if (search) {
      q = document.createElement('input'); q.type = 'text'; q.placeholder = 'Search...'; q.autocomplete = 'off'; q.setAttribute('aria-label', 'Search');
      q.className = 'w-full h-10 rounded-xl border border-line bg-lav/40 px-3 text-[16px] text-ink font-normal focus:border-blue focus:bg-paper focus:outline-none mb-1.5';
      panel.appendChild(q);
    }
    var list = document.createElement('ul'); list.setAttribute('role', 'listbox'); list.className = 'max-h-[min(15rem,50vh)] overflow-y-auto';
    panel.appendChild(list);
    sel.parentNode.insertBefore(wrap, sel); wrap.appendChild(btn); wrap.appendChild(panel); wrap.appendChild(sel);
    sel.style.cssText = 'position:absolute;opacity:0;pointer-events:none;height:1px;width:1px;bottom:0;left:0'; sel.tabIndex = -1;
    var active = -1, items = [];

    function refresh() {
      var o = sel.options[sel.selectedIndex];
      lab.textContent = o && o.value ? o.text : ph; lab.className = 'truncate ' + (o && o.value ? '' : 'text-mute');
      btn.disabled = sel.disabled;
    }
    function render() {
      var term = q ? q.value.trim().toLowerCase() : '';
      list.innerHTML = ''; items = [];
      Array.prototype.forEach.call(sel.options, function (o) {
        if (!o.value || (term && o.text.toLowerCase().indexOf(term) < 0)) return;
        var li = document.createElement('li'); li.setAttribute('role', 'option'); li.dataset.v = o.value; li.textContent = o.text;
        li.className = 'px-3 py-2 rounded-xl text-[15px] font-normal cursor-pointer hover:bg-lav' + (o.value === sel.value ? ' bg-lav text-bluetext font-medium' : '');
        li.addEventListener('mousedown', function (e) { e.preventDefault(); pick(o.value); });
        list.appendChild(li); items.push(li);
      });
      if (!items.length) list.innerHTML = '<li class="px-3 py-3 text-sm text-mute">No match</li>';
      active = Math.max(0, items.findIndex(function (li) { return li.dataset.v === sel.value; }));
      mark();
    }
    function mark() {
      items.forEach(function (li, i) { li.classList.toggle('bg-lav', i === active || li.dataset.v === sel.value); });
      if (items[active]) items[active].scrollIntoView({ block: 'nearest' });
    }
    function open(ch) {
      if (btn.disabled) return;
      panel.hidden = false; btn.setAttribute('aria-expanded', 'true');
      if (q) q.value = ch || ''; render();
      if (q) q.focus();
    }
    function close(focusBtn) { panel.hidden = true; btn.setAttribute('aria-expanded', 'false'); if (focusBtn) btn.focus(); }
    function pick(v) { sel.value = v; sel.dispatchEvent(new Event('change', { bubbles: true })); refresh(); close(true); }
    function keys(e) {
      if (e.key === 'ArrowDown') { e.preventDefault(); active = Math.min(items.length - 1, active + 1); mark(); }
      else if (e.key === 'ArrowUp') { e.preventDefault(); active = Math.max(0, active - 1); mark(); }
      else if (e.key === 'Enter') { e.preventDefault(); if (items[active]) pick(items[active].dataset.v); }
      else if (e.key === 'Escape') { e.preventDefault(); close(true); }
      else if (e.key === 'Tab') close(false);
    }
    btn.addEventListener('click', function () { panel.hidden ? open() : close(false); });
    btn.addEventListener('keydown', function (e) {
      if (panel.hidden) {
        if (e.key === 'ArrowDown' || e.key === 'ArrowUp' || e.key === 'Enter' || e.key === ' ') { e.preventDefault(); open(); }
        else if (search && e.key.length === 1 && !e.ctrlKey && !e.metaKey) { e.preventDefault(); open(e.key); if (q) q.dispatchEvent(new Event('input')); }
      } else keys(e);
    });
    if (q) { q.addEventListener('input', render); q.addEventListener('keydown', keys); }
    document.addEventListener('mousedown', function (e) { if (!panel.hidden && !wrap.contains(e.target)) close(false); });
    sel.addEventListener('cs:refresh', refresh);
    sel.addEventListener('change', refresh);
    refresh();
  }
  return csEnhance;
})();
</script>
