// Homepage hero scene: three stick figures push and drag the pieces of a mini website around.
// Some pieces are rock solid. One figure carries the animated chart out of a card, another brings it back.
import { themeColors, fig, ease, wob } from './doodle';

const W = 640, H = 320, TOP = 125, G = 420, K = 1.7, LOOP = 32000;
const lerp = (a, b, p) => a + (b - a) * p;
const seg = (t, a, b, x0, x1) => lerp(x0, x1, ease(a, b, t));
const wb = (t, t0, amp, rate = 2.4) => wob(t / 1000, t0 / 1000, amp, rate, 11);

// Boxes float above the walking lane: a figure's head (G - 62K = 315) always stays below the box bottoms (310),
// so nobody ever walks into a box; hands only touch edges.
const BOT = 310;
const A = { x: 46, y: 200, w: 150, h: 110 };   // image block, gets pushed
const B = { x: 221, y: 200, w: 150, h: 110 };  // card with the animated chart
const C = { x: 396, y: 200, w: 110, h: 110 };  // solid card
const D = { x: 531, y: 200, w: 95, h: 110 };   // buttons
const CH = { w: 118, h: 78 };                  // the chart "content"
const CARRY = 362; // chart held at chest height, below every box
const CH_HOME = { x: B.x + B.w / 2, y: B.y + B.h / 2 + 4 };

export function initHeroDoodle() {
    const cv = document.getElementById('heroDoodle');
    const meta = document.querySelector('meta[name="doodle-gags"]');
    if (!cv || !meta || meta.content !== 'on') return;
    const svg = document.getElementById('rig'); if (svg) svg.style.display = 'none';
    cv.style.display = 'block';
    const c = cv.getContext('2d');
    const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches && !/[?&]doodles=force/.test(location.search);
    let col = themeColors(), raf = 0, visible = true, t0 = performance.now();

    const fit = () => { const w = cv.clientWidth || W, dpr = Math.min(devicePixelRatio || 1, 2); cv.width = Math.round(w * dpr); cv.height = Math.round(w * dpr * H / W); const s = cv.width / W; c.setTransform(s, 0, 0, s, 0, -TOP * s); };
    const rr = (x, y, w, h, r) => { c.beginPath(); c.roundRect(x, y, w, h, r); };
    const panel = (x, y, w, h, r = 10) => { rr(x, y, w, h, r); c.fillStyle = col.CARD; c.fill(); c.strokeStyle = col.LINE; c.lineWidth = 1.4; c.stroke(); };

    function chart(cx, cy, t, sc = 1, rot = 0) {
        c.save(); c.translate(cx, cy); c.rotate(rot); c.scale(sc, sc);
        panel(-CH.w / 2, -CH.h / 2, CH.w, CH.h, 8);
        c.fillStyle = `rgba(${col.ACC},.85)`;
        for (let i = 0; i < 6; i++) { const h = 14 + 34 * (.5 + .5 * Math.sin(t / 520 + i * .9)); c.fillRect(-CH.w / 2 + 12 + i * 17, CH.h / 2 - 10 - h, 10, h); }
        c.strokeStyle = col.LINE; c.lineWidth = 1.2; c.beginPath(); c.moveTo(-CH.w / 2 + 10, -CH.h / 2 + 12); c.lineTo(-CH.w / 2 + 50, -CH.h / 2 + 12); c.stroke();
        c.restore();
    }
    function lines(x, y, w, n) { c.strokeStyle = col.SOFT; c.lineWidth = 1.4; c.lineCap = 'round'; c.beginPath(); for (let i = 0; i < n; i++) { c.moveTo(x, y + i * 9); c.lineTo(x + w * (i === n - 1 ? .6 : 1), y + i * 9); } c.stroke(); }

    function draw(t) {
        c.clearRect(0, TOP, W, H);
        // ground + nav bar of the mini website
        c.strokeStyle = col.SOFT; c.lineWidth = 1.4; c.beginPath(); c.moveTo(0, G); c.lineTo(W, G); c.stroke();
        panel(30, 134, 580, 44, 22);
        c.fillStyle = `rgba(${col.ACC},.9)`; rr(46, 147, 54, 18, 9); c.fill();
        lines(300, 149, 60, 2); lines(380, 149, 60, 2); lines(460, 149, 60, 2);
        c.fillStyle = col.INK; rr(548, 144, 50, 24, 12); c.fill();

        // piece A: image block, pushed right then pulled back
        const oA = 20 * ease(3000, 5400, t) - 20 * ease(23000, 25200, t);
        const rA = wb(t, 5400, .05) + wb(t, 25200, .05);
        c.save(); c.translate(A.x + oA + A.w / 2, A.y + A.h / 2); c.rotate(rA);
        panel(-A.w / 2, -A.h / 2, A.w, A.h); c.strokeStyle = col.LINE; c.lineWidth = 1.4;
        c.beginPath(); c.arc(-A.w / 2 + 38, -A.h / 2 + 32, 11, 0, 7); c.moveTo(-A.w / 2 + 12, A.h / 2 - 14); c.lineTo(-18, -6); c.lineTo(14, A.h / 2 - 30); c.lineTo(34, 2); c.lineTo(A.w / 2 - 12, A.h / 2 - 14); c.stroke();
        c.restore();

        // piece B: card that holds the animated chart
        const chartGone = t > 9200 && t < 20100;
        panel(B.x, B.y, B.w, B.h);
        lines(B.x + 16, B.y + 14, 60, 1);
        if (chartGone) { c.save(); c.setLineDash([5, 5]); c.strokeStyle = col.SOFT; rr(CH_HOME.x - CH.w / 2, CH_HOME.y - CH.h / 2, CH.w, CH.h, 8); c.stroke(); c.restore(); }

        // piece C: solid card, bolted down, never moves
        panel(C.x, C.y, C.w, C.h);
        c.fillStyle = col.SOFT; for (const [bx, by] of [[C.x + 10, C.y + 10], [C.x + C.w - 10, C.y + 10], [C.x + 10, C.y + C.h - 10], [C.x + C.w - 10, C.y + C.h - 10]]) { c.beginPath(); c.arc(bx, by, 3, 0, 7); c.fill(); }
        c.strokeStyle = col.LINE; c.lineWidth = 1.6; c.beginPath(); c.arc(C.x + C.w / 2, C.y + 44, 11, Math.PI, 0); c.stroke(); rr(C.x + C.w / 2 - 15, C.y + 44, 30, 24, 5); c.fillStyle = col.CARD; c.fill(); c.stroke();
        lines(C.x + 20, C.y + 82, 70, 2);

        // piece D: buttons
        panel(D.x, D.y, D.w, D.h); c.fillStyle = `rgba(${col.ACC},.9)`; rr(D.x + 12, D.y + 18, D.w - 24, 24, 12); c.fill();
        c.strokeStyle = col.LINE; c.lineWidth = 1.4; rr(D.x + 12, D.y + 58, D.w - 24, 24, 12); c.stroke();

        // ---- figure 1: pushes the image block right, later pulls it back ----
        let f = null;
        if (t < 9500) {
            const x = t < 3000 ? seg(t, 0, 2600, -40, A.x - 26) : t < 6600 ? A.x + oA - 26 : seg(t, 6600, 9000, A.x + oA - 26, -60);
            const push = t >= 3000 && t < 5400, walking = t < 2600 || t > 6600;
            f = { x, dir: 1, walk: walking, hands: push || (t >= 2600 && t < 3000) ? [[A.x + oA, BOT - 8], [A.x + oA, BOT - 18]] : null, lean: push ? 3 : 0 };
        } else if (t >= 21000 && t < 29500) {
            const pull = t >= 23000 && t < 25200;
            const x = t < 22600 ? seg(t, 21000, 22600, -40, A.x + 20 - 26) : t < 25200 ? A.x + oA - 26 : t < 26400 ? A.x - 26 : seg(t, 26400, 29000, A.x - 26, -60);
            f = { x, dir: 1, walk: t < 22600 || t > 26400, hands: t >= 22600 && t < 25200 ? [[A.x + oA, BOT - 8], [A.x + oA, BOT - 18]] : null, lean: pull ? -2 : 0 };
        }
        if (f) fig(c, col, { ...f, g: G, k: K, ph: f.x / 7, t });

        // ---- figure 3: tries to push the solid card, strains, shrugs, leaves; later returns with the chart ----
        let f3 = null; const cx3 = C.x + C.w + 26;
        if (t < 13500) {
            const x = t < 4000 ? seg(t, 1000, 4000, W + 40, cx3) : t < 11000 ? cx3 : seg(t, 11000, 13400, cx3, W + 60);
            const strain = t >= 4600 && t < 8600, shrug = t >= 8600 && t < 10600;
            const sh = strain ? Math.sin(t / 55) * 1.3 * ease(4600, 5400, t) : 0;
            const sr = ease(8700, 9300, t) * (1 - ease(10100, 10600, t));
            f3 = { x: x + sh, dir: -1, walk: t < 4000 && t > 1000 || t > 11000, lean: strain ? 3 : 0, hands: strain || (t >= 4000 && t < 4600) ? [[C.x + C.w, BOT - 8], [C.x + C.w, BOT - 18]] : shrug ? [[x - 20 * sr, G - 52 * K - 6 * sr], [x + 20 * sr, G - 52 * K - 6 * sr]] : null, hop: shrug ? Math.abs(Math.sin(t / 140)) * 3 * sr : 0 };
            if (strain) { c.save(); c.fillStyle = `rgba(${col.ACC},.8)`; for (let i = 0; i < 3; i++) { const p = ((t / 650) + i / 3) % 1; c.globalAlpha = 1 - p; c.beginPath(); c.arc(x + 4 + i * 5, G - 70 * K + p * 22, 2, 0, 7); c.fill(); } c.restore(); }
            if (t > 4600 && t < 8300) { c.save(); c.strokeStyle = col.LINE; c.lineWidth = 1.3; for (let i = -1; i <= 1; i++) { c.beginPath(); c.moveTo(C.x + C.w + 6, BOT - 14 + i * 7); c.lineTo(C.x + C.w + 15, BOT - 14 + i * 10 - 2); c.stroke(); } c.restore(); }
        } else if (t >= 16200 && t < 25800) {
            const bx = CH_HOME.x, x = t < 19800 ? seg(t, 16200, 19800, W + 70, bx) : t < 22600 ? bx : seg(t, 23000, 25600, bx, W + 70);
            const chy = t < 20100 ? CARRY : t < 20900 ? lerp(CARRY, CH_HOME.y, ease(20100, 20900, t)) : CH_HOME.y;
            f3 = { x, dir: -1, walk: t < 19800 || t > 23000, hands: t >= 16200 && t < 22000 ? [[x - CH.w / 2 + 4, chy + CH.h / 2 - 6], [x + CH.w / 2 - 4, chy + CH.h / 2 - 6]] : null };
            if (t >= 22000 && t < 23600) { const w = ease(22400, 22700, t); f3.hands = [[x + 22, G - 62 * K * (.78 + .12 * w * Math.abs(Math.sin(t / 180)))], [x - 8, G - 36 * K]]; }
        }
        if (f3) fig(c, col, { ...f3, g: G - (f3.hop || 0), k: K, ph: f3.x / 7, t });

        // ---- figure 2: stands under the card, the chart drops out of the card bottom into its hands, it carries it off ----
        let chPos = null; // {x,y,rot,sc}
        if (t < 9200) chPos = { x: CH_HOME.x, y: CH_HOME.y, rot: 0, sc: 1 };
        if (t >= 5200 && t < 16000) {
            const bx = CH_HOME.x, x = t < 8000 ? seg(t, 5200, 8000, W + 60, bx) : t < 11200 ? bx : seg(t, 11200, 15800, bx, W + 90);
            const reach = ease(8000, 9000, t);
            const chY = t < 9200 ? CH_HOME.y : lerp(CH_HOME.y, CARRY, ease(9200, 10800, t));
            let hands = null;
            if (t >= 9200) hands = [[x - CH.w / 2 + 4, chY + CH.h / 2 - 6], [x + CH.w / 2 - 4, chY + CH.h / 2 - 6]];
            else if (t >= 8000) hands = [[x - 22, lerp(G - 40 * K, BOT + 2, reach)], [x + 22, lerp(G - 36 * K, BOT + 2, reach)]];
            fig(c, col, { x, g: G, dir: -1, ph: x / 7, walk: t < 8000 || t > 11200, k: K, hands, t });
            if (t >= 9200 && t < 15800) chPos = { x, y: chY, rot: Math.sin(t / 330) * .05 * ease(10800, 11400, t), sc: 1 };
        }
        if (t >= 16200 && t < 19800) chPos = { x: f3.x, y: CARRY, rot: Math.sin(t / 300) * .04, sc: 1 };
        else if (t >= 19800 && t < 22600) { const up = ease(20100, 20900, t), bn = wb(t, 20900, .09, 3); chPos = { x: CH_HOME.x, y: lerp(CARRY, CH_HOME.y, up), rot: 0, sc: 1 + (t > 20900 ? bn : 0) }; }
        else if (t >= 22600) chPos = { x: CH_HOME.x, y: CH_HOME.y, rot: wb(t, 22600, .03), sc: 1 };
        if (chPos) chart(chPos.x, chPos.y, t, chPos.sc, chPos.rot); // drawn last: carried in front of the figure
    }

    function frame(now) {
        raf = 0; if (!visible || document.hidden) return;
        draw((now - t0) % LOOP); raf = requestAnimationFrame(frame);
    }
    const start = () => { if (!raf && visible && !document.hidden && !reduce) raf = requestAnimationFrame(frame); };
    const still = () => { col = themeColors(); fit(); draw(21500); };
    fit(); still();
    if (!reduce) {
        new IntersectionObserver(([e]) => { visible = e.isIntersecting; if (visible) start(); else { cancelAnimationFrame(raf); raf = 0; } }).observe(cv);
        document.addEventListener('visibilitychange', () => { if (!document.hidden) start(); });
        start();
    }
    new ResizeObserver(() => { fit(); if (reduce) draw(21500); }).observe(cv);
    new MutationObserver(() => { col = themeColors(); if (reduce) draw(21500); }).observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme'] });
}
