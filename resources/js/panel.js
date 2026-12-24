import { themeReveal } from './motion';

/** The store panel's top right: the theme switch and the account menu. */
export function initPanel() {
    const root = document.documentElement;
    const dark = () => (root.dataset.theme || (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light')) === 'dark';
    const toggle = document.getElementById('panelTheme');
    if (!toggle) return;
    document.addEventListener('click', (e) => {
        const b = e.target.closest('#panelTheme, [data-theme-switch]');
        const menu = document.getElementById('profileMenu');
        if (menu.open && !menu.contains(e.target)) menu.open = false;
        if (!b) return;
        const next = dark() ? 'light' : 'dark';
        themeReveal(b, () => { root.dataset.theme = next; });
        try { localStorage.setItem('ambons-panel-theme', next); } catch { /* private window: the choice lasts for this page */ }
    });
}
