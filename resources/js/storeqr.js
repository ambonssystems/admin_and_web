/** The store's own QR on its dashboard, with a download. */
export async function initStoreQr() {
    document.querySelectorAll('[data-copy]').forEach((b) => b.addEventListener('click', async () => {
        const label = b.textContent;
        try { await navigator.clipboard.writeText(b.dataset.copy); b.textContent = 'Copied'; } catch { b.textContent = 'Could not copy'; }
        setTimeout(() => { b.textContent = label; }, 2000);
    }));
    const box = document.querySelector('[data-qr]');
    if (!box) return;
    const qr = (await import('qrcode-generator')).default(0, 'M');
    qr.addData(box.dataset.qr); qr.make();
    box.innerHTML = qr.createSvgTag({ scalable: true });
    const a = document.querySelector('[data-qr-download]');
    if (a) { a.href = qr.createDataURL(10, 20); a.hidden = false; }
}
