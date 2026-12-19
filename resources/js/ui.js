import { enhanceSelect } from './dropdown';

/** Shared UI helpers (used by the public site, the partner form and the admin SPA). */

const EYE = '<i class="hgi-stroke hgi-view text-[18px] leading-none" aria-hidden="true"></i>';
const EYE_OFF = '<i class="hgi-stroke hgi-view-off text-[18px] leading-none" aria-hidden="true"></i>';

/** Wrap a password input with a show/hide eye button (idempotent). */
export function enhancePassword(input) {
    if (input.dataset.eye) return;
    input.dataset.eye = '1';
    const wrap = document.createElement('span');
    wrap.className = 'relative block w-full';
    input.parentNode.insertBefore(wrap, input);
    wrap.appendChild(input);
    input.style.paddingRight = '2.75rem';
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'absolute right-1.5 top-1/2 -translate-y-1/2 w-9 h-9 grid place-items-center rounded-full text-mute hover:text-ink hover:bg-lav cursor-pointer';
    btn.setAttribute('aria-label', 'Show password');
    btn.innerHTML = EYE;
    btn.addEventListener('click', () => {
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.innerHTML = show ? EYE_OFF : EYE;
        btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        input.focus();
    });
    wrap.appendChild(btn);
}

function initRipple() {
    if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    document.addEventListener('pointerdown', (e) => {
        const b = e.target.closest('button, .btn, [role="button"], summary');
        if (!b || b.disabled) return;
        const r = b.getBoundingClientRect(), d = Math.max(r.width, r.height) * 2;
        const s = document.createElement('span');
        s.className = 'rpl';
        s.style.cssText = `width:${d}px;height:${d}px;left:${e.clientX - r.left - d / 2}px;top:${e.clientY - r.top - d / 2}px`;
        b.appendChild(s);
        setTimeout(() => s.remove(), 450);
    }, { passive: true });
}

export function initAmbonsUi() {
    initRipple();
    const scan = (root = document) => root.querySelectorAll('input[type="password"]').forEach(enhancePassword);
    scan();
    const scanSel = (root = document) => root.querySelectorAll('select[data-ui-select]').forEach(enhanceSelect);
    scanSel();
    new MutationObserver((muts) => muts.forEach((m) => m.addedNodes.forEach((n) => { if (n.nodeType === 1) { scan(n); scanSel(n); } }))).observe(document.body, { childList: true, subtree: true });
}
