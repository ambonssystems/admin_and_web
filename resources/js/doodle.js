// Shared doodle toolkit: theme colours, stick figure, cartoon props. Used by the hero scene and the site gags.
export function themeColors() {
    const px = document.createElement('canvas').getContext('2d', { willReadFrequently: true });
    px.canvas.width = px.canvas.height = 1;
    const probe = document.createElement('i'); probe.style.display = 'none'; document.body.appendChild(probe);
    const rgb = (expr) => { probe.style.color = expr; px.clearRect(0, 0, 1, 1); px.fillStyle = '#000'; px.fillStyle = getComputedStyle(probe).color; px.fillRect(0, 0, 1, 1); const d = px.getImageData(0, 0, 1, 1).data; return [d[0], d[1], d[2]]; };
    const css = (a) => `rgb(${a.join(',')})`;
    const o = {
        LINE: css(rgb('color-mix(in srgb, var(--ink) 55%, var(--paper))')),
        SOFT: css(rgb('color-mix(in srgb, var(--ink) 20%, var(--paper))')),
        CARD: css(rgb('var(--paper)')),
        INK: css(rgb('var(--ink)')),
        TEXTON: css(rgb('var(--blue-ink)')),
        ACC: rgb('var(--blue)').join(','),
    };
    probe.remove();
    return o;
}

export const ease = (a, b, t) => { const k = Math.max(0, Math.min(1, (t - a) / (b - a))); return k * k * (3 - 2 * k); };
export const wob = (t, t0, amp = 1, rate = 3.2, freq = 18) => (t < t0 ? 0 : Math.exp(-(t - t0) * rate) * Math.sin((t - t0) * freq) * amp);

// o: x, g (ground y), dir (1|-1), ph (walk phase), walk (bool), k (scale), hands [[x,y],[x,y]] | null, lean, tilt, alpha, t (ms, idle sway)
// Loose, bendy figure: curved spine, elbows and knees that bend, a body bob while walking and a slow sway when idle.
export function fig(c, col, o) {
    const k = o.k || 1, dir = o.dir || 1, g = o.g, t = o.t ?? performance.now();
    const bob = o.walk ? Math.abs(Math.sin(o.ph)) * 2.6 * k : Math.sin(t / 650) * 0.9 * k;
    const hipY = g - 26 * k - bob, shY = hipY - 20 * k, hx = o.x + (o.walk ? 0 : Math.sin(t / 900) * 1.2 * k);
    const sx = hx + (o.lean || 0) * dir * k + (o.walk ? dir * 1.5 * k : 0), headY = shY - 9 * k - (o.walk ? Math.sin(o.ph * 2) * .8 * k : 0);
    c.save(); c.globalAlpha = o.alpha ?? 1; c.strokeStyle = col.LINE; c.lineWidth = 1.4 * Math.max(.85, k); c.lineCap = 'round'; c.lineJoin = 'round';
    c.beginPath(); c.arc(sx + (o.tilt || 0) * k + (o.walk ? Math.sin(o.ph) * .8 * k : 0), headY, 6.5 * k, 0, 7);
    c.moveTo(sx, shY); c.quadraticCurveTo((sx + hx) / 2 + dir * 2.5 * k, (shY + hipY) / 2, hx, hipY);
    for (const sgn of [-1, 1]) {
        const sw = o.walk ? Math.sin(o.ph) * sgn * 9 * k : sgn * 3.5 * k;
        const lift = o.walk ? Math.max(0, Math.cos(o.ph) * sgn) * 4 * k : 0;
        const fx = hx + sw, fy = g - lift, kx = hx + sw * .45 + dir * (o.walk ? 3.5 : 1.2) * k, ky = (hipY + fy) / 2 + (o.walk ? 1.5 * k : 0);
        c.moveTo(hx, hipY); c.quadraticCurveTo(kx, ky, fx, fy);
    }
    const hands = o.hands || (o.walk
        ? [[sx + Math.sin(o.ph + 3.1) * 9 * k, shY + 15 * k + Math.cos(o.ph) * 1.5 * k], [sx + Math.sin(o.ph) * 9 * k, shY + 15 * k - Math.cos(o.ph) * 1.5 * k]]
        : [[sx - 6 * k + Math.sin(t / 800) * 1.5 * k, shY + 17 * k], [sx + 6 * k - Math.sin(t / 800) * 1.5 * k, shY + 17 * k]]);
    for (const h of hands) { // elbow droops under the straight line, so arms look loose
        const ex = (sx + h[0]) / 2, ey = (shY + 2 * k + h[1]) / 2 + Math.min(7 * k, Math.hypot(h[0] - sx, h[1] - shY) * .22);
        c.moveTo(sx, shY + 2 * k); c.quadraticCurveTo(ex, ey, h[0], h[1]);
    }
    c.stroke(); c.restore();
    return { sx, shY, headY, hipY };
}

// cartoon hammer: handle from the hand along `ang`, chunky head at the end
export function hammer(c, col, hx, hy, ang, k = 1) {
    const L = 34 * k, ex = hx + Math.cos(ang) * L, ey = hy + Math.sin(ang) * L;
    c.save(); c.lineWidth = 1.6; c.strokeStyle = col.LINE; c.lineCap = 'round';
    c.beginPath(); c.moveTo(hx, hy); c.lineTo(ex, ey); c.stroke();
    c.translate(ex, ey); c.rotate(ang);
    c.fillStyle = col.CARD; c.beginPath(); c.roundRect(-4 * k, -9 * k, 12 * k, 18 * k, 3 * k); c.fill(); c.stroke();
    c.fillStyle = `rgba(${col.ACC},.85)`; c.fillRect(-1 * k, -9 * k, 3 * k, 18 * k);
    c.restore();
    return [ex, ey];
}

// toy zapper: small blaster held at (hx,hy) pointing along ang; returns the nozzle point
export function zapper(c, col, hx, hy, ang, k = 1) {
    c.save(); c.translate(hx, hy); c.rotate(ang); c.lineWidth = 1.5; c.strokeStyle = col.LINE; c.fillStyle = col.CARD;
    c.beginPath(); c.roundRect(0, -5 * k, 18 * k, 10 * k, 4 * k); c.fill(); c.stroke();
    c.beginPath(); c.moveTo(18 * k, -2 * k); c.lineTo(26 * k, -2 * k); c.lineTo(26 * k, 2 * k); c.lineTo(18 * k, 2 * k); c.stroke();
    c.beginPath(); c.moveTo(4 * k, 5 * k); c.lineTo(2 * k, 13 * k); c.lineTo(8 * k, 13 * k); c.lineTo(9 * k, 5 * k); c.stroke();
    c.fillStyle = `rgba(${col.ACC},.9)`; c.beginPath(); c.arc(8 * k, 0, 2.2 * k, 0, 7); c.fill();
    c.restore();
    return [hx + Math.cos(ang) * 26 * k, hy + Math.sin(ang) * 26 * k];
}

export function bolt(c, col, x1, y1, x2, y2, a = 1) {
    c.save(); c.globalAlpha = a; c.strokeStyle = `rgba(${col.ACC},1)`; c.lineWidth = 2; c.lineJoin = 'round'; c.beginPath(); c.moveTo(x1, y1);
    const n = 6; for (let i = 1; i < n; i++) { const t = i / n, j = (i % 2 ? -1 : 1) * 7; c.lineTo(x1 + (x2 - x1) * t + (y2 - y1) / 40 * j, y1 + (y2 - y1) * t - (x2 - x1) / 40 * j); } c.lineTo(x2, y2); c.stroke(); c.restore();
}

export function crack(c, col, cx, cy, r, a = 1) {
    c.save(); c.globalAlpha = a; c.strokeStyle = col.INK; c.lineWidth = 1.6; c.lineCap = 'round'; c.beginPath();
    for (let i = 0; i < 7; i++) { const an = i * 0.9 + .3, l = r * (.6 + (i % 3) * .25); c.moveTo(cx, cy); c.lineTo(cx + Math.cos(an) * l * .5 + 3, cy + Math.sin(an) * l * .5); c.lineTo(cx + Math.cos(an + .25) * l, cy + Math.sin(an + .25) * l); }
    c.stroke(); c.restore();
}
