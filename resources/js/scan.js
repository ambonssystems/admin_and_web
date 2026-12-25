/**
 * Camera barcode scan for any [data-scan="#input"] button. The code is put in the input, then Enter is "pressed" on it,
 * which is what a hand-held scanner does, so both work the same way.
 * shortcut: uses the browser's BarcodeDetector (Android Chrome and ChromeOS); add a decoder library if iPhones must scan.
 */
export function initScan() {
    const box = document.getElementById('scanModal');
    if (!box) return;
    const video = document.getElementById('scanVideo'), msg = document.getElementById('scanMsg');
    let stream = null, run = 0;

    const stop = () => { run++; stream?.getTracks().forEach((t) => t.stop()); stream = null; };
    box.addEventListener('close', stop);

    document.addEventListener('click', async (e) => {
        const b = e.target.closest('[data-scan]');
        if (!b) return;
        const input = document.querySelector(b.dataset.scan);
        const under = b.closest('dialog');
        box.showModal();
        video.hidden = false;
        msg.textContent = 'Point the camera at the barcode on the box.';
        if (!('BarcodeDetector' in window) || !navigator.mediaDevices?.getUserMedia) {
            video.hidden = true;
            msg.textContent = 'This browser cannot scan with the camera. Use Chrome on an Android phone, or a barcode scanner machine.';
            return;
        }
        const mine = ++run;
        try {
            stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
            if (mine !== run) return stop();
            video.srcObject = stream;
            await video.play();
            const detector = new window.BarcodeDetector();
            while (mine === run) {
                const [found] = await detector.detect(video);
                if (found) {
                    box.close();
                    input.value = found.rawValue.slice(0, 20);
                    (under || input).focus?.();
                    input.dispatchEvent(new KeyboardEvent('keydown', { key: 'Enter', bubbles: true }));
                    if (input.hasAttribute('data-scan-submit')) input.form.requestSubmit();
                    return;
                }
                await new Promise((r) => setTimeout(r, 200));
            }
        } catch {
            if (mine === run) { video.hidden = true; msg.textContent = 'The camera could not be opened. Allow camera access and try again.'; }
        }
    });

    document.querySelector('[data-autoscan]')?.click();   // opened by scanning the Store app QR with a phone
}
