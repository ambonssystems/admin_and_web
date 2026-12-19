/** Admin > Ambons Website: lay half-width cards out as two independent columns (shortest column gets the next card). */
export function initAmbonsLayout() {
    const panels = [...document.querySelectorAll('#mainTab-ambons [id^="panel-"]')];
    if (!panels.length) return;
    const wide = () => window.matchMedia('(min-width: 1024px)').matches;
    const isHalf = (el) => el.classList?.contains('ab-card') && !el.classList.contains('ab-wide');

    function flatten(panel) {
        [...panel.children].filter((c) => c.classList.contains('ab-cols')).forEach((w) => {
            const cards = [...w.querySelectorAll('.ab-card')].sort((a, b) => a.dataset.abI - b.dataset.abI);
            cards.forEach((c) => w.before(c));
            w.remove();
        });
        [...panel.children].filter((c) => c.classList.contains('ab-card')).sort((a, b) => a.dataset.abI - b.dataset.abI).forEach((c) => panel.appendChild(c));
    }

    function layout(panel) {
        if (panel.classList.contains('hidden')) return;
        [...panel.children].forEach((c, i) => { if (c.dataset.abI === undefined && !c.classList.contains('ab-cols')) c.dataset.abI = i; });
        flatten(panel);
        if (!wide()) return;
        const kids = [...panel.children];
        for (let i = 0; i < kids.length;) {
            if (!isHalf(kids[i])) { i++; continue; }
            let j = i;
            while (j < kids.length && isHalf(kids[j])) j++;
            const run = kids.slice(i, j);
            if (run.length > 1) {
                const wrap = document.createElement('div');
                wrap.className = 'ab-cols';
                const cols = [document.createElement('div'), document.createElement('div')];
                cols.forEach((c) => { c.className = 'ab-col'; wrap.appendChild(c); });
                run[0].before(wrap);
                run.forEach((card) => {
                    // real heights: put each card under whichever column is currently shorter (Header stays above Business)
                    (cols[0].offsetHeight <= cols[1].offsetHeight ? cols[0] : cols[1]).appendChild(card);
                });
            }
            i = j;
        }
    }

    let t;
    const all = () => panels.forEach(layout);
    const later = () => { clearTimeout(t); t = setTimeout(all, 120); };
    panels.forEach((p) => new MutationObserver(() => { if (!p.classList.contains('hidden')) { requestAnimationFrame(() => layout(p)); setTimeout(() => layout(p), 700); } }).observe(p, { attributes: true, attributeFilter: ['class'] }));
    window.addEventListener('resize', later);
    all();
}
