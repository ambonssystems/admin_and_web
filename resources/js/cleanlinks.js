/** Public pages: in-page links scroll smoothly and the address bar never shows "#hash"; the home link goes to a clean "/". */
export function initCleanLinks() {
    if (location.pathname.startsWith('/admin')) return;
    const clean = () => history.replaceState(null, '', location.pathname + location.search);
    const go = (hash) => {
        const el = hash ? document.getElementById(decodeURIComponent(hash.slice(1))) : null;
        if (hash && !el) return;
        (el || document.documentElement).scrollIntoView({ behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: el ? 'start' : 'start' });
        if (!el) window.scrollTo({ top: 0, behavior: 'smooth' });
        clean();
    };
    document.addEventListener('click', (e) => {
        if (e.defaultPrevented || e.button || e.metaKey || e.ctrlKey || e.shiftKey) return;
        const a = e.target.closest('a[href]');
        if (!a || a.target === '_blank') return;
        const u = new URL(a.href, location.href);
        if (u.origin !== location.origin || u.pathname !== location.pathname || u.search !== location.search) return;
        if (u.hash && u.hash !== '#') { if (!document.getElementById(decodeURIComponent(u.hash.slice(1)))) return; }
        e.preventDefault();
        go(u.hash && u.hash !== '#' ? u.hash : '');
        a.closest('details')?.removeAttribute('open');
    });
    if (location.hash) window.addEventListener('load', () => setTimeout(clean, 50));
}
