/** Shared display helpers for the admin (page names, city label). */
export const cityLabel = (c) => (c === 'Local' ? 'Local network' : !c || ['India', 'Unknown'].includes(c) ? 'City unknown' : c);

export function pagePath(u) {
    let p = String(u || '/');
    try { p = new URL(p, location.origin).pathname; } catch (e) { /* keep */ }
    return p.replace(/\/+$/, '') || '/';
}

/** Path with query/hash, only when it says more than the page name does (e.g. /become-a-partner?utm=ad). */
export function pageExtra(u) {
    try { const x = new URL(String(u || '/'), location.origin); return x.search || x.hash ? x.pathname + x.search + x.hash : ''; } catch (e) { return ''; }
}

export function pageName(u) {
    const p = pagePath(u);
    if (p === '/') return 'Home';
    const names = { '/become-a-partner': 'Become a partner', '/blog': 'Blog', '/privacy-policy': 'Privacy policy', '/terms': 'Terms' };
    if (names[p]) return names[p];
    const last = decodeURIComponent(p.split('/').filter(Boolean).pop()).replace(/[-_]+/g, ' ');
    return (p.startsWith('/blog/') ? 'Blog: ' : '') + last.charAt(0).toUpperCase() + last.slice(1);
}
