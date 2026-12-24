// Global motion layer: theme reveal, button progress, hold-to-confirm, haptics, swipe rows, elastic scroll,
// bulk toolbar with stacked selection, fade-in for loaded lists and empty states. Design is untouched; reduced motion turns it off.
const reduce = () => matchMedia('(prefers-reduced-motion: reduce)').matches;

// 1. Theme switch: circular reveal from the pressed control (View Transitions), fade fallback.
export function themeReveal(origin, apply) {
    if (reduce() || !document.startViewTransition) { apply(); return; }
    const r = origin?.getBoundingClientRect?.() || { left: innerWidth / 2, top: 0, width: 0, height: 0 };
    const x = r.left + r.width / 2, y = r.top + r.height / 2, end = Math.hypot(Math.max(x, innerWidth - x), Math.max(y, innerHeight - y));
    const vt = document.startViewTransition(apply);
    vt.ready.then(() => document.documentElement.animate(
        { clipPath: [`circle(0px at ${x}px ${y}px)`, `circle(${end}px at ${x}px ${y}px)`] },
        { duration: 520, easing: 'ease-in-out', pseudoElement: '::view-transition-new(root)' })).catch(() => {});
}

// 2. Progress: the pressed button is its own progress indicator (same size, spinner inside, then check or cross).
export function busy(btn, promise) {
    if (!btn || btn.classList.contains('is-busy')) return promise;
    btn.style.setProperty('--bc', getComputedStyle(btn).color);
    btn.classList.add('is-busy'); btn.setAttribute('aria-busy', 'true'); btn.dataset.wasDisabled = btn.disabled ? '1' : ''; btn.disabled = true;
    const done = (ok) => {
        btn.classList.remove('is-busy'); btn.classList.add(ok ? 'is-ok' : 'is-fail'); btn.removeAttribute('aria-busy');
        setTimeout(() => { btn.classList.remove('is-ok', 'is-fail'); btn.disabled = btn.dataset.wasDisabled === '1'; }, reduce() ? 0 : 900);
    };
    Promise.resolve(promise).then((r) => done(!(r && r.ok === false)), () => done(false));
    return promise;
}
function initBusy() {
    let last = null, lastAt = 0;
    const press = (e) => { const b = e.target.closest?.('button, a.btn, [role="button"]'); if (b && !b.closest('[data-no-busy], nav, [role="tablist"], [data-main-tab], [data-mk-tab], [data-sec]')) { last = b; lastAt = performance.now(); } };   // not on tabs and menus: no spinner or tick there
    document.addEventListener('pointerdown', press, true);
    document.addEventListener('keydown', (e) => { if (e.key === 'Enter' || e.key === ' ') press(e); }, true);
    const f = window.fetch;
    window.fetch = function (input, init) {
        const url = typeof input === 'string' ? input : input?.url || '';
        const p = f.apply(this, arguments);
        if (last && performance.now() - lastAt < 1500 && last.tagName === 'BUTTON' && !/\/api\/track|\/api\/admin\/(marketing|visitors)/.test(url)) { const b = last; last = null; busy(b, p); }
        return p;
    };
    document.addEventListener('submit', (e) => {
        setTimeout(() => { if (!e.defaultPrevented && e.submitter && !e.submitter.hasAttribute('data-no-busy')) { e.submitter.style.setProperty('--bc', getComputedStyle(e.submitter).color); e.submitter.classList.add('is-busy'); } }, 0);
    });
}

// 6. Hold to confirm: [data-hold-confirm] fills while pressed; the click only passes once it is full.
function initHold() {
    const MS = 700;
    document.addEventListener('click', (e) => {
        const b = e.target.closest('[data-hold-confirm]');
        if (b && !b.dataset.held) { e.preventDefault(); e.stopImmediatePropagation(); }
    }, true);
    let t = null, el = null;
    const stop = () => { clearTimeout(t); if (el) { el.classList.remove('is-holding'); el = null; } };
    const start = (e) => {
        const b = e.target.closest?.('[data-hold-confirm]');
        if (!b || b.disabled || (e.type === 'keydown' && (e.repeat || (e.key !== 'Enter' && e.key !== ' ')))) return;
        el = b; b.style.setProperty('--hold-ms', MS + 'ms'); b.classList.add('is-holding');
        t = setTimeout(() => { b.classList.remove('is-holding'); b.dataset.held = '1'; navigator.vibrate?.(20); b.click(); delete b.dataset.held; el = null; }, reduce() ? 250 : MS);
    };
    document.addEventListener('pointerdown', start);
    document.addEventListener('keydown', start);
    ['pointerup', 'pointercancel', 'pointerleave', 'keyup', 'blur'].forEach((n) => document.addEventListener(n, stop, true));
}

// 8. Haptics: a short pulse on key taps (phones that support it).
function initHaptics() {
    if (!navigator.vibrate) return;
    document.addEventListener('pointerdown', (e) => { if (e.pointerType === 'touch' && e.target.closest('button, a.btn, [role="button"], summary, [role="tab"]')) navigator.vibrate(8); }, { passive: true });
}

// 5. Elastic overscroll on scroll areas + swipe rows ([data-swipe] > [data-swipe-front] + [data-swipe-actions]).
function initTouch() {
    const spring = (el, prop) => { el.style.transition = reduce() ? 'none' : 'transform .35s cubic-bezier(.2,.9,.3,1.3)'; el.style[prop] = ''; };
    document.addEventListener('touchstart', (e) => {
        const sw = e.target.closest('[data-swipe]'), sc = !sw && e.target.closest('.overflow-y-auto, .overflow-auto, [data-elastic]');
        const t0 = e.touches[0]; let mode = null;
        const base = sw && sw.dataset.open ? -Number(sw.dataset.open) : 0;
        const move = (ev) => {
            const t = ev.touches[0], dx = t.clientX - t0.clientX, dy = t.clientY - t0.clientY;
            if (sw) {
                const fr = sw.querySelector('[data-swipe-front]'), act = sw.querySelector('[data-swipe-actions]'); if (!fr || !act) return;
                if (!mode && Math.abs(dx) > 8 && Math.abs(dx) > Math.abs(dy)) mode = 'x';
                if (mode === 'x') { const w = act.offsetWidth; fr.style.transition = 'none'; fr.style.transform = `translateX(${Math.max(-w - 24, Math.min(0, base + dx))}px)`; }
            } else if (sc) {
                if (!mode && Math.abs(dy) > 6) { const top = sc.scrollTop <= 0 && dy > 0, bot = sc.scrollTop + sc.clientHeight >= sc.scrollHeight - 1 && dy < 0; mode = top || bot ? 'y' : 'n'; }
                if (mode === 'y') { sc.style.transition = 'none'; sc.style.transform = `translateY(${dy * .3}px)`; }
            }
        };
        const end = () => {
            removeEventListener('touchmove', move); removeEventListener('touchend', end); removeEventListener('touchcancel', end);
            if (sw && mode === 'x') {
                const fr = sw.querySelector('[data-swipe-front]'), act = sw.querySelector('[data-swipe-actions]'), cur = -parseFloat((fr.style.transform.match(/-?[\d.]+/) || [0])[0]);
                const open = cur > act.offsetWidth / 2; sw.dataset.open = open ? act.offsetWidth : ''; if (!open) delete sw.dataset.open;
                fr.style.transition = reduce() ? 'none' : 'transform .25s ease'; fr.style.transform = open ? `translateX(${-act.offsetWidth}px)` : ''; if (open) navigator.vibrate?.(8);
            } else if (sc && mode === 'y') spring(sc, 'transform');
        };
        addEventListener('touchmove', move, { passive: true }); addEventListener('touchend', end); addEventListener('touchcancel', end);
    }, { passive: true });
}

// 7 + 9. Bulk toolbar: [data-bulk-scope] with input[data-bulk-item]; [data-bulk-bar] slides up and shows the selection as a stack.
function initBulk() {
    const bar = document.querySelector('[data-bulk-bar]'); if (!bar) return;
    const count = bar.querySelector('[data-bulk-count]'), stack = bar.querySelector('[data-bulk-stack]');
    const sync = () => {
        const sel = [...document.querySelectorAll('[data-bulk-item]:checked')];
        bar.classList.toggle('is-open', sel.length > 0); bar.setAttribute('aria-hidden', sel.length ? 'false' : 'true');
        if (count) count.textContent = sel.length;
        if (stack) stack.innerHTML = sel.slice(-3).map((_, i, a) => `<i style="--i:${a.length - 1 - i}"></i>`).join('');
    };
    document.addEventListener('change', (e) => {
        if (e.target.matches('[data-bulk-all]')) document.querySelectorAll('[data-bulk-item]').forEach((c) => { c.checked = e.target.checked; });
        if (e.target.matches('[data-bulk-item], [data-bulk-all]')) { sync(); if (!reduce()) navigator.vibrate?.(6); }
    });
    bar.querySelector('[data-bulk-clear]')?.addEventListener('click', () => { document.querySelectorAll('[data-bulk-item], [data-bulk-all]').forEach((c) => { c.checked = false; }); sync(); });
    bar.addEventListener('click', (e) => { const a = e.target.closest('[data-bulk-action]'); if (a) document.dispatchEvent(new CustomEvent('bulk:action', { detail: { action: a.dataset.bulkAction, ids: [...document.querySelectorAll('[data-bulk-item]:checked')].map((c) => c.value) } })); });
}

// 3 + 10. Loaded rows/cards fade in; empty states fade and scale in. Skeleton helper swaps with a crossfade.
function initFade() {
    if (reduce()) return;
    new MutationObserver((list) => {
        for (const m of list) for (const n of m.addedNodes) {
            if (n.nodeType !== 1 || n.classList.contains('rpl') || n.classList.contains('fe-ov')) continue;
            const p = n.parentElement;
            if (n.matches?.('p, div, td') && /^\s*No [\w\s-]{3,60}(yet|found|available)/i.test(n.textContent || '') && (n.textContent || '').length < 90) n.classList.add('empty-in');
            else if (p && (p.tagName === 'TBODY' || p.hasAttribute('data-live') || p.closest('[data-live]') === p)) n.classList.add('fade-in');
        }
    }).observe(document.documentElement, { childList: true, subtree: true });
}
export function skeletonSwap(el, html) {
    if (reduce()) { el.innerHTML = html; return; }
    el.classList.add('skel-out'); setTimeout(() => { el.innerHTML = html; el.classList.remove('skel-out'); el.classList.add('fade-in'); setTimeout(() => el.classList.remove('fade-in'), 400); }, 160);
}

export function initAmbonsMotion() {
    initBusy(); initHold(); initHaptics(); initTouch(); initBulk(); initFade();
    window.ambonsMotion = { themeReveal, busy, skeletonSwap };
}
