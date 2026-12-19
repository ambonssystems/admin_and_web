// Login art: shops going digital. Canvas behind the form on Ambons login/signup pages. Colours come from the theme CSS variables.
export function initAmbonsLoginArt() {
    const c = document.querySelector('canvas[data-login-art]');
    if (!c) return;
    const x = c.getContext('2d');
    const card = document.querySelector('[data-art-card]');
    const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const NAMES = ['Pharmacy', 'Bakery', 'Salon', 'Hardware', 'Books', 'Cafe', 'Grocery', 'Tailor', 'Mobiles', 'Sweets'];
    let LINE, SOFT, GOLD, CARD, TEXTON;

    // resolve any CSS colour expression (var, color-mix, light-dark) to r,g,b through a 1px canvas
    const px = document.createElement('canvas').getContext('2d', { willReadFrequently: true });
    px.canvas.width = px.canvas.height = 1;
    const probe = document.createElement('i');
    probe.style.display = 'none';
    document.body.appendChild(probe);
    const rgb = (expr) => {
        probe.style.color = expr;
        const col = getComputedStyle(probe).color;
        px.clearRect(0, 0, 1, 1); px.fillStyle = '#000'; px.fillStyle = col; px.fillRect(0, 0, 1, 1);
        const d = px.getImageData(0, 0, 1, 1).data;
        return [d[0], d[1], d[2]];
    };
    const css = (a) => `rgb(${a.join(',')})`;
    function readTheme() {
        LINE = css(rgb('color-mix(in srgb, var(--ink) 50%, var(--paper))'));
        SOFT = css(rgb('color-mix(in srgb, var(--ink) 18%, var(--paper))'));
        CARD = css(rgb('var(--paper)'));
        TEXTON = css(rgb('var(--blue-ink)'));
        GOLD = rgb('var(--blue)').join(',');
    }
    readTheme();
    // re-read when the theme switches (data-theme attribute or OS scheme)
    new MutationObserver(readTheme).observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme', 'style'] });
    matchMedia('(prefers-color-scheme: dark)').addEventListener('change', readTheme);

    let sky = [], people = [], formHover = false, nextPick = 0, nextRetire = 0, pulse = 0, W, H, dpr, shops = [], street, t = 0, mx = -999, my = -999, active = null;
    if (card) { card.addEventListener('pointerenter', () => formHover = true); card.addEventListener('pointerleave', () => formHover = false); }

    let box = c.getBoundingClientRect(), sc = 1, artPx = 300;
    const probe2 = document.createElement('i'); probe2.style.cssText = 'position:absolute;left:0;top:0;width:0;height:var(--art-h);pointer-events:none;visibility:hidden'; c.parentElement.appendChild(probe2);
    // the art is drawn in a 340px tall space and scaled down when its strip is shorter, so it is never cut off
    function size() { dpr = Math.min(devicePixelRatio || 1, 2); box = c.getBoundingClientRect(); artPx = probe2.getBoundingClientRect().height || 300; sc = Math.min(1, artPx / 340); W = Math.round(box.width / sc); H = Math.round(box.height / sc); c.width = box.width * dpr; c.height = box.height * dpr; x.setTransform(dpr * sc, 0, 0, dpr * sc, 0, 0); layout(); fit(); }
    // fit the form card between the top bar and the art: shrink it (zoom) before it could touch the shops
    function fit() {
        if (!card) return;
        card.style.zoom = ''; const main = c.parentElement, mr = main.getBoundingClientRect(), cr0 = card.getBoundingClientRect();
        const availH = mr.height - artPx - 16, availW = mr.width - 24;
        const z = Math.max(.7, Math.min(1, availH / cr0.height, availW / cr0.width));
        card.style.zoom = z < 1 ? z.toFixed(3) : '';
    }
    function layout() {
        street = H - 60; const n = Math.max(4, Math.min(10, Math.floor(W / 150))), gap = W / n; shops = [];
        for (let i = 0; i < n; i++) { const w = Math.min(118, gap - 22), h = 130 + (i % 3) * 10; shops.push({ i, name: NAMES[i % NAMES.length], x: gap * i + (gap - w) / 2, w, h, y: street - h, p: 0, done: false }); }
        // faint two-layer skyline behind the shops (deterministic, so it does not jump on resize)
        sky = [];
        for (let layer = 0; layer < 2; layer++) {
            let bx = -10 + layer * 19, k = 0;
            while (bx < W + 20) {
                const r = ((k * 7919 + layer * 104729) % 97) / 97, r2 = ((k * 31 + layer * 13) % 23) / 23, w = 26 + r * 34;
                const h = street * ((layer ? .22 : .35) + r2 * (layer ? .42 : .55)); // far layer taller, both dense and uneven
                sky.push({ layer, x: bx, w, h, tank: (k + layer) % 6 === 2, rows: Math.floor(h / 22), cols: Math.max(2, Math.floor(w / 14)) });
                bx += w + 2 + r * 4; k++;
            }
        }
        active = null; people = []; const N = Math.min(50, n * 5);
        for (let k = 0; k < N; k++) { const home = W * ((k * 0.618) % 1); people.push({ k, x: home, home, row: k % 3, ph: 0, dir: k % 2 ? 1 : -1, off: ((k * 37) % 21) / 10 - 1, st: 'idle', shop: null, tx: home, wait: 0, a: 1, m: false }); }
        if (reduce) for (const s of shops) { s.p = 1; s.done = true; s.since = 0; }
    }
    new ResizeObserver(size).observe(c.parentElement);
    addEventListener('scroll', () => { box = c.getBoundingClientRect(); }, { passive: true });
    const aim = (e) => { box = c.getBoundingClientRect(); mx = (e.clientX - box.left) / sc; my = (e.clientY - box.top) / sc; };
    addEventListener('pointermove', aim, { passive: true });
    // touch has no hover: a tap counts as a short dwell on that shop
    addEventListener('pointerdown', (e) => { if (e.pointerType === 'touch') { aim(e); setTimeout(() => { mx = my = -999; }, 1200); } }, { passive: true });
    document.addEventListener('pointerleave', () => { mx = my = -999; });

    function glow(px_, py, r, a) { r = Math.max(0.01, r); const g = x.createRadialGradient(px_, py, 0, px_, py, r); g.addColorStop(0, `rgba(${GOLD},${a})`); g.addColorStop(1, `rgba(${GOLD},0)`); x.fillStyle = g; x.beginPath(); x.arc(px_, py, r, 0, 7); x.fill(); }
    function sketch(pts, f, stroke, lw) {
        let len = 0; const seg = [];
        for (let i = 1; i < pts.length; i++) { const d = Math.hypot(pts[i][0] - pts[i - 1][0], pts[i][1] - pts[i - 1][1]); seg.push(d); len += d; }
        let left = len * Math.max(0, Math.min(1, f)); x.strokeStyle = stroke; x.lineWidth = lw || 1.2; x.beginPath(); x.moveTo(pts[0][0], pts[0][1]);
        for (let i = 1; i < pts.length && left > 0; i++) { const d = seg[i - 1], k = Math.min(1, left / d); x.lineTo(pts[i - 1][0] + (pts[i][0] - pts[i - 1][0]) * k, pts[i - 1][1] + (pts[i][1] - pts[i - 1][1]) * k); left -= d; }
        x.stroke();
    }
    const rectPts = (a, b, w, h) => [[a, b], [a + w, b], [a + w, b + h], [a, b + h], [a, b]];

    function shop(s) {
        const { x: sx, y: sy, w, h } = s, lit = s.p;
        x.fillStyle = CARD; x.fillRect(sx, sy, w, h);
        x.strokeStyle = LINE; x.lineWidth = 1.2; x.lineJoin = 'round'; x.beginPath(); x.rect(sx, sy, w, h); x.stroke();
        const sb = 22; x.beginPath(); x.rect(sx + 6, sy + 6, w - 12, sb); x.stroke();
        if (lit > 0) { x.fillStyle = `rgba(${GOLD},${.9 * lit})`; x.fillRect(sx + 6.5, sy + 6.5, w - 13, sb - 1); }
        if (s.hl > 0) { glow(sx + w / 2, sy + h / 2, w * .9, .22 * s.hl); x.strokeStyle = `rgba(${GOLD},${.95 * s.hl})`; x.lineWidth = 2; x.strokeRect(sx - 3, sy - 3, w + 6, h + 6); x.lineWidth = 1.2; }
        x.fillStyle = lit > .5 ? TEXTON : LINE; x.font = '500 11px system-ui,sans-serif'; x.textAlign = 'center'; x.fillText(s.name, sx + w / 2, sy + 6 + sb / 2 + 4);
        const ay = sy + sb + 12, o = 3, aw = w + o * 2, k = 6, sw = aw / k;
        // awning: top line and whole scallops, equal overhang both sides, one continuous path so no stray tail
        x.beginPath(); x.moveTo(sx - o, ay); x.lineTo(sx + w + o, ay); x.moveTo(sx - o, ay);
        for (let i = 0; i < k; i++) x.quadraticCurveTo(sx - o + sw * i + sw / 2, ay + 12, sx - o + sw * (i + 1), ay);
        x.stroke();
        const dy = ay + 18, dh = sy + h - dy; x.beginPath(); x.rect(sx + 10, dy, w - 20, dh); for (let r = dy + 5; r < dy + dh * .35; r += 5) { x.moveTo(sx + 10, r); x.lineTo(sx + w - 10, r); } x.stroke();
        x.strokeStyle = SOFT; x.beginPath(); x.moveTo(sx + 14, dy + dh * .62); x.lineTo(sx + w - 14, dy + dh * .62); x.stroke();
        if (lit > 0) { x.fillStyle = `rgba(${GOLD},${.22 * lit})`; x.fillRect(sx + 10.5, dy + dh * .35, w - 21, dh * .65 - .5); glow(sx + w / 2, dy + dh * .6, w * .45, .25 * lit); }
        if (s.p > 0) {
            const cw = Math.min(w - 4, 104), ch = 64, cx = sx + (w - cw) / 2, cy = sy - ch - 26, f = s.p;
            x.setLineDash([3, 4]); sketch([[sx + w / 2, sy], [sx + w / 2, cy + ch]], Math.min(1, f * 3), `rgba(${GOLD},.9)`, 1); x.setLineDash([]);
            if (f > .2) {
                const g = (f - .2) / .8; x.fillStyle = CARD; x.fillRect(cx, cy, cw, ch); sketch(rectPts(cx, cy, cw, ch), g * 1.4, LINE, 1.1);
                if (g > .4) {
                    const a = Math.min(1, (g - .4) / .3); x.globalAlpha = a; x.strokeStyle = SOFT; x.beginPath(); x.moveTo(cx, cy + 11); x.lineTo(cx + cw, cy + 11); x.stroke();
                    x.fillStyle = SOFT; for (let d = 0; d < 3; d++) { x.beginPath(); x.arc(cx + 7 + d * 6, cy + 5.5, 1.6, 0, 7); x.fill(); }
                    x.fillStyle = `rgba(${GOLD},.9)`; x.fillRect(cx + 7, cy + 18, cw * .45, 6);
                    x.fillStyle = SOFT; x.fillRect(cx + 7, cy + 30, cw - 14, 3); x.fillRect(cx + 7, cy + 37, cw * .6, 3);
                    x.strokeStyle = SOFT; x.strokeRect(cx + 7, cy + 45, cw * .28, 13); x.strokeRect(cx + cw * .38, cy + 45, cw * .28, 13); x.strokeRect(cx + cw * .69, cy + 45, cw * .24, 13); x.globalAlpha = 1;
                }
                if (g > .75) {
                    const a = Math.min(1, (g - .75) / .25), p = cx + cw - 6, py = cy + ch - 30; x.globalAlpha = a; x.fillStyle = CARD; x.fillRect(p, py, 20, 36); x.strokeStyle = LINE; x.beginPath(); x.roundRect(p, py, 20, 36, 4); x.stroke();
                    x.fillStyle = `rgba(${GOLD},.9)`; x.fillRect(p + 4, py + 7, 12, 5); x.fillStyle = SOFT; x.fillRect(p + 4, py + 15, 12, 2); x.fillRect(p + 4, py + 20, 9, 2); x.globalAlpha = 1;
                }
                if (s.done) { glow(cx + cw - 2, cy + 2, 10, .8); x.fillStyle = `rgb(${GOLD})`; x.beginPath(); x.arc(cx + cw - 2, cy + 2, 3, 0, 7); x.fill(); }
            }
        }
    }

    const initCrowd = {};
    function drawSky() {
        x.lineJoin = 'round'; x.lineWidth = 1;
        for (const b of sky) {
            const far = b.layer === 0, by = street - b.h * (far ? 1 : 1), a = far ? .2 : .36;
            x.globalAlpha = a; x.fillStyle = CARD; x.strokeStyle = far ? SOFT : LINE;
            x.fillRect(b.x, by, b.w, b.h); x.strokeRect(b.x, by, b.w, b.h);
            // a few windows
            x.strokeStyle = SOFT;
            for (let r = 0; r < b.rows - 1; r++) for (let c2 = 0; c2 < b.cols; c2++) if ((r * 3 + c2 * 5 + Math.round(b.x)) % 4 !== 0) x.strokeRect(b.x + 6 + c2 * ((b.w - 12) / b.cols), by + 8 + r * 22, Math.max(3, (b.w - 12) / b.cols - 5), 8);
            // roof water tank on stilts
            if (b.tank) { const tx = b.x + b.w * .3, tw = 14, ty = by - 14; x.strokeStyle = far ? SOFT : LINE; x.strokeRect(tx, ty - 8, tw, 12); x.beginPath(); x.moveTo(tx - 1, ty - 8); x.lineTo(tx + tw / 2, ty - 13); x.lineTo(tx + tw + 1, ty - 8); x.moveTo(tx + 2, ty + 4); x.lineTo(tx + 2, by); x.moveTo(tx + tw - 2, ty + 4); x.lineTo(tx + tw - 2, by); x.stroke(); }
        }
        x.globalAlpha = 1;
    }
    let last = performance.now();
    function frame() {
        const now = performance.now(), dt = Math.min(4, (now - last) / 16.67); last = now;
        x.clearRect(0, 0, W, H);
        x.strokeStyle = LINE; x.lineWidth = 1.2; x.beginPath(); x.moveTo(0, street); x.lineTo(W, street); x.stroke();
        x.strokeStyle = SOFT; x.setLineDash([16, 12]); x.beginPath(); x.moveTo(0, street + 38); x.lineTo(W, street + 38); x.stroke(); x.setLineDash([]);
        {
            const HW = Math.min(H, 340), yo = H - HW, tx = active ? active.x + active.w / 2 : W * .5, boost = active && active.run > 45 ? 1 : 0; pulse += (boost - pulse) * .05;
            for (let k = 0; k < 5; k++) {
                const base = HW * (.28 + k * .1), amp = HW * (.035 + k * .008) * (1 + pulse * .6), len = W * (.55 + k * .12), thick = HW * (.06 + k * .015) * (1 + pulse * .4), top = [];
                for (let wx = -40; wx <= W + 40; wx += 8) { const pull = Math.exp(-Math.pow((wx - tx) / (W * .25), 2)); top.push([wx, yo + base + Math.sin(wx / len * 6.283 - t * .012 - k * .8) * amp + pull * HW * .04 * (k - 2) * pulse]); }
                x.beginPath(); top.forEach((p, i) => i ? x.lineTo(p[0], p[1]) : x.moveTo(p[0], p[1]));
                for (let i = top.length - 1; i >= 0; i--) { const [wx, y] = top[i]; x.lineTo(wx, y + thick * (.55 + .45 * Math.sin(wx / len * 9 + t * .008 + k))); }
                x.closePath(); x.filter = `blur(${14 + k * 3}px)`; x.fillStyle = `rgba(${GOLD},${.06 + k * .014 + pulse * .05})`; x.fill(); x.filter = 'none';
            }
        }
        if (!reduce) {
            if (!active && t >= nextPick) {
                const left = shops.filter((s) => !s.done && !s.out);
                if (left.length) { active = left[Math.floor(Math.random() * left.length)]; active.run = 0; }
                else if (t >= nextRetire) { const old = shops.filter((s) => t - (s.since || 0) > 900).sort((a, b) => (a.since || 0) - (b.since || 0))[0]; if (old) { old.done = false; old.out = true; nextRetire = t + 420; } }
            }
            for (const s of shops) if (s.out) { s.p = Math.max(0, s.p - .01 * dt); if (!s.p) s.out = false; }
            if (active) {
                active.run += dt; const travel = Math.min(1, active.run / 45);
                if (travel >= 1) { active.p = Math.min(1, active.p + .045 * dt); if (active.p >= 1) { active.done = true; active.since = t; active = null; nextPick = t + 180; } }
            }
            let over = null;
            for (const s of shops) {
                // hit area: the whole shop (sign, awning, shutter) plus a little padding
                const on = mx > s.x - 8 && mx < s.x + s.w + 8 && my > s.y - 8 && my < street + 6;
                if (on) over = s;
                s.hov = on ? (s.hov || 0) + dt : 0;
                s.hl = on ? Math.min(1, (s.hl || 0) + .3 * dt) : Math.max(0, (s.hl || 0) - .12 * dt); // instant highlight
                if (on && s.hov > 5 && !s.done && !s.out) { if (active === s) active = null; s.p = Math.min(1, s.p + .07 * dt); if (s.p >= 1) { s.done = true; s.since = t; nextPick = Math.max(nextPick, t + 180); } } // ~0.5s to online
                else if (!on && !s.done && !s.out && s !== active && s.p > 0) s.p = Math.max(0, s.p - .06 * dt); // leaving cancels
            }
            c.parentElement.style.cursor = over ? 'pointer' : '';
        }
        drawSky();
        for (const s of shops) shop(s);
        const live = shops.filter((s) => s.done), cr = card ? (({ left, width }) => ({ left: (left - box.left) / sc, width: width / sc }))(card.getBoundingClientRect()) : { left: W / 2, width: 0 };
        const door = (s, p) => s.x + 10 + ((p.off + 1) / 2) * (s.w - 20);
        const nowMs = now;
        if (!reduce) {
            // a shop that just went online calls the nearest walkers to its door
            for (const s of live) if (!s.called) {
                s.called = true;
                people.filter((p) => p.st === 'idle' || p.st === 'back').sort((a, b) => Math.abs(a.x - s.x) - Math.abs(b.x - s.x)).slice(0, 9).forEach((p, i) => { p.st = 'go'; p.shop = s; p.tx = door(s, p); p.wait = nowMs + i * 220; });
            }
            for (const s of shops) if (!s.done && s.called) s.called = false;
            // keep life going: every ~2s one idle walker visits a random online shop
            if (live.length && nowMs > (initCrowd.next || 0)) {
                initCrowd.next = nowMs + 1800 + Math.random() * 1500;
                const p = people.filter((q) => q.st === 'idle')[Math.floor(Math.random() * 12)] || people.find((q) => q.st === 'idle');
                const s = live[Math.floor(Math.random() * live.length)];
                if (p) { p.st = 'go'; p.shop = s; p.tx = door(s, p); p.wait = nowMs; }
            }
            // offline streets: a couple of passers-by stroll along
            if (nowMs > (initCrowd.stroll || 0)) {
                initCrowd.stroll = nowMs + 2500 + Math.random() * 2500;
                const p = people.find((q) => q.st === 'idle' && Math.random() < .3);
                if (p) { p.tx = Math.max(10, Math.min(W - 10, p.x + (Math.random() < .5 ? -1 : 1) * (80 + Math.random() * 160))); p.st = 'stroll'; p.wait = nowMs; }
            }
        }
        for (const p of people) {
            if (reduce) { p.m = false; }
            else {
                let sp = (1.5 + ((p.k * 37) % 10) / 10) * dt;
                if (formHover && card) { p.st = 'rush'; p.tx = cr.left + cr.width / 2 + p.off * cr.width * .45; sp *= 2.2; }
                else if (p.st === 'rush') { p.st = 'back'; p.shop = null; }
                if (p.st === 'inside') { if (nowMs > p.wait) { p.st = 'exit'; p.a = 0; p.x = door(p.shop, p); p.tx = p.home; p.wait = 0; } continue; }
                if (nowMs < p.wait && (p.st === 'go')) { p.m = false; }
                else {
                    const d = p.tx - p.x; p.m = Math.abs(d) > 1;
                    if (p.m) { p.x += Math.sign(d) * Math.min(Math.abs(d), sp); p.ph += sp * .22; p.dir = Math.sign(d); }
                    else if (p.st === 'go') { p.st = 'queue'; p.wait = nowMs + 500 + Math.random() * 1200; }
                    else if (p.st === 'queue' && nowMs > p.wait) { p.st = 'enter'; }
                    else if (p.st === 'enter') { p.a = Math.max(0, p.a - .08 * dt); if (p.a <= 0) { p.st = 'inside'; p.wait = nowMs + 1500 + Math.random() * 3000; } }
                    else if (p.st === 'exit') { p.a = Math.min(1, p.a + .08 * dt); if (p.a >= 1) p.st = 'back'; }
                    else if (p.st === 'stroll' || p.st === 'back') { p.st = 'idle'; p.shop = null; }
                    if (p.st === 'back') p.tx = p.home;
                }
                if (p.st === 'exit') { p.a = Math.min(1, p.a + .06 * dt); if (p.a >= 1) { p.st = 'back'; p.tx = p.home; } }
            }
            const X = p.x, Y = street + 12 + p.row * 7, st = p.m ? Math.sin(p.ph) * 3.2 : 2.5, bob = p.m ? -Math.abs(Math.cos(p.ph)) * 1.2 : 0, arm = p.m ? -Math.sin(p.ph) * 3 : p.dir * 4;
            x.globalAlpha = (.55 + p.row * .15) * p.a; x.strokeStyle = LINE; x.lineWidth = 1.2; x.beginPath();
            x.arc(X, Y - 17 + bob, 2.8, 0, 7); x.moveTo(X, Y - 14 + bob); x.lineTo(X, Y - 6 + bob); x.moveTo(X, Y - 6 + bob); x.lineTo(X - st, Y); x.moveTo(X, Y - 6 + bob); x.lineTo(X + st, Y); x.moveTo(X, Y - 11 + bob); x.lineTo(X + arm, Y - 7 + bob); x.stroke();
            if (!p.m && p.st === 'queue' && p.k % 3 == 0) { x.fillStyle = `rgba(${GOLD},.8)`; x.fillRect(X + (p.k % 2 ? 3 : -6), Y - 11, 3, 5); }
        }
        x.globalAlpha = 1; t += dt;
        if (!reduce) requestAnimationFrame(frame);
    }
    size();
    frame(); // reduced motion: one still frame with every shop online
}
