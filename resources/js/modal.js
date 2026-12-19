/** Global modal behaviour for <x-modal>: open/close by data attributes, lock page scroll while open. */
export function initModals() {
    const lock = (on) => document.documentElement.classList.toggle('overflow-hidden', on);
    document.addEventListener('click', (e) => {
        const open = e.target.closest('[data-modal-open]');
        if (open) { e.preventDefault(); document.getElementById(open.dataset.modalOpen)?.showModal(); lock(true); return; }
        const dlg = e.target.closest('dialog.app-modal');
        if (e.target.closest('[data-modal-close]') || e.target === dlg) dlg?.close();
    });
    document.querySelectorAll('dialog.app-modal').forEach((d) => d.addEventListener('close', () => lock(false)));
}
