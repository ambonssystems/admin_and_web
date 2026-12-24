/** Draws the per-order UPI QR (amount and order number already filled in). */
export function initUpiQr() {
    const boxes = document.querySelectorAll('[data-upi-qr]');
    if (!boxes.length) return;
    import('qrcode-generator').then(({ default: make }) => boxes.forEach((box) => {
        const qr = make(0, 'M');
        qr.addData(box.dataset.upiQr);
        qr.make();
        box.innerHTML = qr.createSvgTag({ scalable: true, margin: 2 });
    }));
}
