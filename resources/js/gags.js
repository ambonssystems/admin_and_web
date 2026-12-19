// Site-wide doodle gags (Ambons website only). Pure visual overlay: figures are drawn on a pointer-events:none canvas,
// real elements only get short WAAPI animations (cancelled the moment the user acts) and are never disabled or moved out of reach.
import { themeColors, fig, hammer, zapper, bolt, crack, ease, wob } from './doodle';

const reduce = () => matchMedia('(prefers-reduced-motion: reduce)').matches;
const rnd = (a, b) => a + Math.random() * (b - a);
const SLOW = 0.6; // gag clock runs at 60% speed: calm, relaxed pace

export function initAmbonsGags() {
    const meta = document.querySelector('meta[name="doodle-gags"]');
    const force = /[?&]doodles=force/.test(location.search); // test switch: ignores the system reduce-motion setting
    if (!meta || meta.content !== 'on') { console.info('[ambons doodles] off: switched off in admin'); return; }
    if (reduce() && !force) { console.info('[ambons doodles] paused: your system has reduce-motion on. Open this page with ?doodles=force to see them anyway.'); return; }
    console.info('[ambons doodles] on');
    const hero = setupHeadline();
    let slow = SLOW, lastKind = '', lastEl = null, bag = [], lastInput = performance.now(), running = false, cv = null, c = null, col = null, raf = 0, plan = null, timer = 0, scrollStart = 0;
    const touch = () => { lastInput = performance.now(); };
    ['pointermove', 'keydown', 'touchstart', 'wheel', 'scroll', 'click'].forEach((n) => addEventListener(n, touch, { passive: true, capture: true }));

    const inView = (r) => r.width > 6 && r.height > 6 && r.top >= 4 && r.bottom <= innerHeight - 4 && r.left >= 0 && r.right <= innerWidth;
    const clean = (el) => el && !el.closest('form, [data-no-gag], dialog, [role="dialog"], #chat, .chat, .chat-fab, [data-art-card]') && !el.matches('[type="submit"], input, select, textarea');
    const free = (el) => { const r = el.getBoundingClientRect(), t = document.elementFromPoint(r.left + r.width / 2, r.top + r.height / 2); return t && (t === el || el.contains(t)); };
    const pick = (sel, f = () => true) => { const all = [...document.querySelectorAll(sel)].filter((e) => clean(e) && inView(e.getBoundingClientRect()) && f(e.getBoundingClientRect(), e) && free(e)); const a = all.filter((e) => e !== lastEl); const pool = a.length ? a : all; return pool[Math.floor(Math.random() * pool.length)] || null; };

    const kinds = {
        login: () => { const e = pick('header a.btn', (r) => r.width < 200); return e && planHit(e, 'smash', true); },
        logo: () => { const e = pick('header a[data-home]'); return e && planLogo(e); },
        smash: () => { const e = pick('a.btn, button.btn, main a[class*="rounded-full"], main button[class*="rounded-full"]', (r) => r.width < 300 && r.width > 50); return e && planHit(e, 'smash'); },
        zap: () => { const e = pick('a.btn, button.btn, main a[class*="rounded-full"], main button[class*="rounded-full"], main [class*="rounded-full"][class*="px-"]', (r) => r.width < 300 && r.width > 50); return e && planHit(e, 'zap'); },
        shake: () => { const e = pick('main [class*="rounded-[2"], main [class*="rounded-2xl"], main [class*="rounded-3xl"], main article, main li, main figure, main .card, footer li', (r) => r.width > 140 && r.width < 620 && r.height > 60 && r.height < 460); return e && planHit(e, 'shake'); },
        wobble: () => { const e = pick('main section, main > div, main article, main form, footer', (r) => r.width > 260 && r.height > 100 && r.height < innerHeight * 1.2); return e && planHit(e, 'wobble'); },
        solid: () => { const e = pick('main figure, footer, main img, main [class*="rounded-[2"], main [class*="rounded-2xl"], main table', (r) => r.width > 160 && r.height > 80 && r.width < innerWidth * .95); return e && planHit(e, 'solid'); },
        letters: () => planLetters(),
        walkby: () => planWalk(),
        peek: () => { const e = pick('section [class*="rounded-[2"], section [class*="rounded-2xl"], section article, section figure, main img', (r) => r.width > 120 && r.top > 80 && r.top < innerHeight - 120); return e && planPeek(e); },
        sit: () => { const e = pick('main h1, main h2, main h3', (r) => r.top > 90 && r.width > 120); return e && planSit(e); },
        wave: () => planWave(),
        icon: () => { const e = pick('main i[class*="hgi-"], main svg, footer svg', (r, el) => r.width >= 16 && r.width <= 44 && !el.closest('a, button')); return e && planIcon(e); },
    };

    // things the doodles left crooked; the angel puts them right, one at a time
    const damage = []; let damageAt = 0;
    const addDamage = (d) => { if (!damage.some((x) => x.el === d.el)) { damage.push(d); damageAt = performance.now(); } };
    const fixSet = {
        button: (el, p) => { const e = 1 - ease(0, 1, p); el.style.rotate = `${-9 * e + wob(p, .5, 4, 1, 14) * 6}deg`; el.style.translate = `0 ${5 * e}px`; },
        logo: (el, p) => { const e = 1 - ease(0, 1, p); el.style.rotate = `${7 * e + wob(p, .5, 3, 1, 14) * 4}deg`; },
        'letter-p': (el, p) => { el.style.scale = `1 ${1 + .22 * (1 - ease(0, 1, p)) + wob(p, .6, .06, 1, 16)}`; },
        'letter-y': (el, p) => { el.style.rotate = `${180 + 180 * ease(0, 1, p)}deg`; },
    };
    const clearFix = (d) => { d.el.style.rotate = ''; d.el.style.translate = ''; d.el.style.scale = ''; d.el.style.transformOrigin = ''; const i = damage.indexOf(d); if (i >= 0) damage.splice(i, 1); };

    function stand(el, k) {
        const r = el.getBoundingClientRect(), canL = r.left > 70, canR = innerWidth - r.right > 70, left = canL && canR ? Math.random() < .5 : canL, g = Math.min(r.bottom + (r.height < 60 ? 12 : 0), innerHeight - 4);
        const edge = () => (Math.random() < .5 ? -40 : innerWidth + 40); // each visit enters and leaves by a random edge
        const sx = Math.max(26, Math.min(innerWidth - 26, left ? r.left - 30 * k : r.right + 30 * k));
        return { dir: left ? 1 : -1, sx, g, from: edge(), to: edge(), hy: () => { const q = el.getBoundingClientRect(); return Math.max(q.top + 6, Math.min(q.bottom - 6, g - 38 * k)); }, ex: (q) => (left ? q.left : q.right) };
    }
    const walkX = (t, t0, t1, a, b) => a + (b - a) * ease(t0, t1, t);

    function planHit(el, kind, far = false) {
        const k = innerWidth < 600 ? .8 : 1, s = stand(el, k), dir = s.dir, anims = [], pieces = [];
        let hit = false;
        const m = (a) => (dir > 0 ? a : Math.PI - a);
        const durs = { smash: far ? 6200 : 4600, zap: 4000, shake: 3700, wobble: 3800, solid: 4900 };
        const draw = (t) => {
            const q = el.getBoundingClientRect(), qx = s.ex(q), hy = s.hy();
            let mv = dir, x = s.sx, walking = false, ph = 0, hands = null, lean = 0, tilt = 0, jx = 0;
            const D = durs[kind], inT = 1300, outT = D - 900;
            if (t < inT) { x = walkX(t, 0, inT, s.from, s.sx); walking = true; ph = x / 7; mv = s.sx >= s.from ? 1 : -1; }
            else if (t > outT) { x = walkX(t, outT, D, s.sx, s.to); walking = true; ph = x / 7; mv = s.to >= s.sx ? 1 : -1; }
            const sh = s.g - 46 * k;
            if (kind === 'smash') {
                const up = ease(1300, 1800, t) * (1 - ease(1950, 2150, t)), sw = ease(1950, 2150, t), rec = ease(2150, 2500, t);
                const ang = m(-2.3 + (2.2) * sw - .5 * rec + .5 * up * 0), handX = x + dir * (12 * k + 8 * sw * k), handY = sh - 8 * k * up + 14 * k * sw;
                if (t >= 1300 && t < outT) { hands = [[handX, handY], [handX - dir * 2, handY + 3]]; const tip = hammer(c, col, handX, handY, ang, k); lean = 3 * sw; }
                if (!hit && t >= 2150) { hit = true; fly(); }
                if (t >= 2500 && t < outT) { const sr = ease(2600, 3000, t); hands = [[x - 16 * k * sr, sh + 4 * k], [x + 16 * k * sr, sh + 4 * k]]; tilt = 2 * sr; }
                if (t >= 2150 && t < 3300) crack(c, col, q.left + q.width / 2, q.top + q.height / 2, Math.max(q.width, q.height) * .45, 1 - ease(2900, 3300, t));
                drawPieces(t);
            } else if (kind === 'zap') {
                const aim = ease(1300, 1700, t), tx = q.left + q.width / 2, ty = q.top + q.height / 2, a = Math.atan2(ty - (sh + 6 * k), tx - x);
                if (t >= 1300 && t < 2500) { const hx = x + dir * 10 * k, hy2 = sh + 8 * k - 6 * k * aim; hands = [[hx, hy2], [hx - dir * 2, hy2 + 4]]; const nz = zapper(c, col, hx, hy2, a, k); if (t >= 1700 && t < 1950) { bolt(c, col, nz[0], nz[1], tx, ty, 1 - ease(1850, 1950, t)); } if (!hit && t >= 1700) { hit = true; pop(); } }
                if (t >= 1700 && t < 2500) sparkles(q, t - 1700);
                if (t >= 2500 && t < outT) tilt = Math.sin(t / 120) * 1;
            } else if (kind === 'shake' || kind === 'wobble' || kind === 'solid') {
                const push = ease(1300, 1600, t), end = kind === 'solid' ? 3100 : 2800;
                if (t >= 1300 && t < end) {
                    const eff = kind === 'solid' ? 1 : 0, shk = kind === 'solid' ? Math.sin(t / 45) * 1.6 : (t > 1500 ? Math.sin(t / 55) * 2.2 * Math.exp(-(t - 1500) / 900) : 0);
                    hands = [[qx + dir * -1, hy], [qx - dir * 1, hy + 8 * k]]; lean = 5 * push; jx = shk;
                    if (!hit && t >= 1500 && kind !== 'solid') { hit = true; kind === 'shake' ? shakeEl() : wobbleEl(); }
                    if (eff) { sweat(x, sh - 8 * k, t, k); effort(qx, hy, dir, t); }
                } else if (t >= end && t < outT && kind === 'solid') { const sr = ease(3100, 3500, t); hands = [[x - 16 * k * sr, sh + 4 * k], [x + 16 * k * sr, sh + 4 * k]]; tilt = 2 * sr; }
            }
            fig(c, col, { x: x + jx, g: s.g, dir: walking ? mv : dir, ph, walk: walking, k, hands, lean, tilt });
        };
        const fly = () => { if (far) return flyFar(); const dx = dir * 170, a = el.animate([{ translate: '0 0', rotate: '0deg', scale: 1 }, { translate: `${dx}px -90px`, rotate: `${dir * 40}deg`, scale: .9, offset: .32 }, { translate: `${dx * 1.04}px -70px`, rotate: `${dir * 46}deg`, scale: .9, offset: .55 }, { translate: `${-dir * 6}px 3px`, rotate: `${-dir * 3}deg`, scale: 1.04, offset: .88 }, { translate: '0 0', rotate: '0deg', scale: 1 }], { duration: 1500, easing: 'cubic-bezier(.3,.7,.3,1)' }); anims.push(a); const q = el.getBoundingClientRect(); for (let i = 0; i < 9; i++) pieces.push({ x: q.left + q.width * rnd(.2, .8), y: q.top + q.height * rnd(.2, .8), vx: rnd(-160, 160), vy: rnd(-260, -60), r: rnd(0, 6), s: rnd(3, 6), born: performance.now() }); };
        const flyFar = () => { // the Login button is knocked off, tumbles down the page and bounces back into its place
            const q = el.getBoundingClientRect(), room = Math.max(40, innerWidth - q.right - 10), dx = dir * Math.min(230, room), dy = Math.min(190, innerHeight - q.bottom - 30);
            anims.push(el.animate([{ translate: '0 0', rotate: '0deg', scale: 1 }, { translate: `${dx * .5}px -40px`, rotate: `${dir * 140}deg`, scale: 1.05, offset: .18 }, { translate: `${dx}px ${dy}px`, rotate: `${dir * 330}deg`, scale: 1, offset: .42 }, { translate: `${dx * .96}px ${dy - 36}px`, rotate: `${dir * 380}deg`, offset: .52 }, { translate: `${dx * .9}px ${dy}px`, rotate: `${dir * 420}deg`, offset: .62 }, { translate: `${dx * .3}px ${dy * .3}px`, rotate: `${dir * 560}deg`, offset: .85 }, { translate: `${-dir * 5}px 3px`, rotate: `${dir * 715}deg`, scale: 1.06, offset: .95 }, { translate: '0 0', rotate: `${dir * 720}deg`, scale: 1 }], { duration: 2800, easing: 'ease-in-out' }));
            const n = performance.now(); for (let i = 0; i < 9; i++) pieces.push({ x: q.left + q.width * rnd(.2, .8), y: q.top + q.height * rnd(.2, .8), vx: rnd(-160, 160), vy: rnd(-260, -60), r: rnd(0, 6), s: rnd(3, 6), born: n });
        };
        const drawPieces = () => { const n = performance.now(); c.save(); c.strokeStyle = col.LINE; c.lineWidth = 1.2; for (const p of pieces) { const dt = (n - p.born) / 1000; if (dt > 1) continue; const x = p.x + p.vx * dt, y = p.y + p.vy * dt + 520 * dt * dt; c.globalAlpha = 1 - dt; c.save(); c.translate(x, y); c.rotate(p.r + dt * 8); c.beginPath(); c.moveTo(0, -p.s); c.lineTo(p.s, p.s); c.lineTo(-p.s, p.s * .6); c.closePath(); c.stroke(); c.restore(); } c.restore(); };
        const pop = () => anims.push(el.animate([{ translate: '0 0', scale: 1 }, { translate: '0 -16px', scale: 1.14, offset: .3 }, { translate: '0 2px', scale: .94, offset: .6 }, { translate: '0 0', scale: 1 }], { duration: 900, easing: 'ease-out' }));
        const shakeEl = () => anims.push(el.animate([{ translate: '0 0', rotate: '0deg' }, { translate: '-9px 0', rotate: '-.8deg' }, { translate: '8px 0', rotate: '.7deg' }, { translate: '-5px 0', rotate: '-.4deg' }, { translate: '3px 0', rotate: '.2deg' }, { translate: '0 0', rotate: '0deg' }], { duration: 1100, easing: 'ease-out' }));
        const wobbleEl = () => anims.push(el.animate([{ rotate: '0deg' }, { rotate: '-.5deg' }, { rotate: '.4deg' }, { rotate: '-.25deg' }, { rotate: '.1deg' }, { rotate: '0deg' }], { duration: 1300, easing: 'ease-out' }));
        const sparkles = (q, dt) => { c.save(); c.strokeStyle = `rgba(${col.ACC},${1 - dt / 800})`; c.lineWidth = 1.5; for (let i = 0; i < 6; i++) { const a = i * 1.05 + dt / 400, r = 14 + dt / 14, x = q.left + q.width / 2 + Math.cos(a) * (q.width / 2 + r), y = q.top + q.height / 2 + Math.sin(a) * (q.height / 2 + r); c.beginPath(); c.moveTo(x - 4, y); c.lineTo(x + 4, y); c.moveTo(x, y - 4); c.lineTo(x, y + 4); c.stroke(); } c.restore(); };
        const sweat = (x, y, t, k2) => { c.save(); c.fillStyle = `rgba(${col.ACC},.8)`; for (let i = 0; i < 3; i++) { const p = ((t / 700) + i / 3) % 1; c.beginPath(); c.arc(x + (i - 1) * 8, y + p * 18, 1.8, 0, 7); c.globalAlpha = 1 - p; c.fill(); } c.restore(); };
        const effort = (x, y, d, t) => { c.save(); c.strokeStyle = col.LINE; c.lineWidth = 1.3; for (let i = -1; i <= 1; i++) { c.beginPath(); c.moveTo(x + d * -6, y + i * 9 - 4); c.lineTo(x + d * -14, y + i * 12 - 6); c.stroke(); } c.restore(); };
        return { dur: durs[kind] + 200, draw, targets: [el], anims, finish: () => { if (far && Math.random() < .75) { el.style.rotate = '-9deg'; el.style.translate = '0 5px'; addDamage({ el, kind: 'button' }); } } };
    }

    function planLogo(el) {
        const k = innerWidth < 600 ? .8 : 1, r0 = el.getBoundingClientRect(), left = r0.left > 80, dir = left ? 1 : -1, g = Math.min(r0.bottom + 16, innerHeight - 4);
        const saved = { rotate: el.style.rotate, translate: el.style.translate, scale: el.style.scale }, D = 10200;
        const base = left ? r0.left - 30 * k : r0.right + 30 * k, from = left ? -40 : innerWidth + 40;
        const draw = (t) => {
            const flip = ease(2500, 3700, t) * (1 - ease(7000, 8200, t)), drag = ease(3700, 4100, t) * (1 - ease(6700, 7100, t));
            const ty = Math.sin((t - 3700) / 650) * 15 * drag, pop = 1 + (wob(t / 1000, 3.7, .05, 3, 12) + wob(t / 1000, 8.2, .05, 3, 12));
            const on = t >= 1900 && t < 8800; el.style.rotate = on ? `${180 * flip}deg` : saved.rotate; el.style.translate = on ? `0 ${ty}px` : saved.translate; el.style.scale = on ? `${pop}` : saved.scale;
            const cy = r0.top + r0.height / 2 + ty, cx = r0.left + r0.width / 2;
            let x = base, walk = false, hands = null, lean = 0;
            if (t < 1700) { x = walkX(t, 0, 1700, from, base); walk = true; } else if (t > 9000) { x = walkX(t, 9000, D, base, from); walk = true; }
            if (t >= 1700 && t < 9000) { const reach = ease(1700, 2400, t) * (1 - ease(8300, 8800, t)); hands = [[x + dir * 8 * k + (cx - x - dir * 8 * k) * reach, g - 40 * k + (cy - g + 40 * k) * reach], [x + dir * 6 * k + (cx + dir * 4 - x - dir * 6 * k) * reach, g - 36 * k + (cy + 4 - g + 36 * k) * reach]]; lean = 4 * reach; if (t >= 8300 && t < 9000) { const w = ease(8400, 8700, t); hands = [[x + 12 * k * dir, g - 62 * k * (.5 + .5 * Math.sin(t / 160)) * w - 20 * k * (1 - w)], [x - 6 * k * dir, g - 30 * k]]; lean = 0; } }
            fig(c, col, { x, g, dir: walk && t > 9000 ? -dir : dir, ph: x / 7, walk, k, hands, lean });
        };
        return { dur: D, draw, targets: [el], anims: [], finish: () => { el.style.rotate = saved.rotate; el.style.translate = saved.translate; el.style.scale = saved.scale; if (Math.random() < .55) { el.style.rotate = "7deg"; addDamage({ el, kind: "logo" }); } } };
    }

    // ---- small idle moments: no props, just life on the page ----
    const edgeX = () => (Math.random() < .5 ? -40 : innerWidth + 40);
    const kk = () => (innerWidth < 600 ? .8 : 1);
    function ground() { // walk along the viewport floor, or along the top edge of something visible anywhere on screen
        const els = [...document.querySelectorAll('main h2, main h3, section [class*="rounded-2xl"], section article, footer')].filter((e) => { const r = e.getBoundingClientRect(); return clean(e) && r.width > 160 && r.top > 90 && r.top < innerHeight - 20 && r.left < innerWidth - 100 && r.right > 100; });
        if (els.length && Math.random() < .65) { const e = els[Math.floor(Math.random() * els.length)], r = e.getBoundingClientRect(); return { y: r.top, x0: Math.max(10, r.left), x1: Math.min(innerWidth - 10, r.right), el: e }; }
        return { y: innerHeight - 6, x0: 10, x1: innerWidth - 90, el: null };
    }
    function planWalk() {
        const k = kk(), gr = ground(), a = Math.random() < .5, from = gr.el ? (a ? gr.x0 - 30 : gr.x1 + 30) : (a ? -40 : innerWidth + 40), to = gr.el ? (a ? gr.x1 + 30 : gr.x0 - 30) : (a ? innerWidth + 40 : -40);
        const stop = rnd(.3, .7), D = Math.max(7000, Math.abs(to - from) * 14), wavesAt = Math.random() < .5;
        const draw = (t) => {
            const p = t / D; let x, walk = true, hands = null;
            if (p < stop) x = from + (to - from) * (p / stop) * stop; else if (p < stop + .12) { x = from + (to - from) * stop; walk = false; if (wavesAt) { const w = Math.sin(t / 140); hands = [[x + 14 * k, gr.y - 62 * k - 4 * w * k], [x - 7 * k, gr.y - 24 * k]]; } } else x = from + (to - from) * (stop + (p - stop - .12) / (1 - stop - .12) * (1 - stop));
            fig(c, col, { x, g: gr.y, dir: to > from ? 1 : -1, ph: x / 7, walk, k, hands });
        };
        return { dur: D, draw, targets: gr.el ? [gr.el] : [document.body], anims: [], finish() {} };
    }
    function planPeek(el) { // climbs onto the top edge of a card, shades its eyes and looks around, then wanders off along the edge
        const k = kk(), r0 = el.getBoundingClientRect(), a = Math.random() < .5, x0 = r0.left + r0.width * rnd(.3, .7), from = a ? r0.left - 20 : r0.right + 20, to = a ? r0.right + 20 : r0.left - 20, D = 9600;
        const draw = (t) => {
            const r = el.getBoundingClientRect(), g = r.top, inn = ease(0, 2600, t), out = ease(7000, 9600, t), x = t < 7000 ? from + (x0 - from) * inn : x0 + (to - x0) * out;
            const look = t > 2800 && t < 6800, sw = Math.sin(t / 700), walk = !look;
            const hands = look ? [[x + 8 * k * Math.sign(sw || 1), g - 60 * k], [x - 6 * k, g - 26 * k]] : null;
            fig(c, col, { x, g, dir: look ? (sw > 0 ? 1 : -1) : (t < 7000 ? (x0 > from ? 1 : -1) : (to > x0 ? 1 : -1)), ph: x / 7, walk, k, hands, tilt: look ? sw * 2 : 0 });
        };
        return { dur: D, draw, targets: [el], anims: [], finish() {} };
    }
    function planSit(el) {
        const k = kk(), r0 = el.getBoundingClientRect(), left = Math.random() < .5, sitX = Math.min(r0.left + r0.width, innerWidth - 40) * rnd(.3, .9) + 0, from = left ? -40 : innerWidth + 40, D = 11500;
        const draw = (t) => {
            const r = el.getBoundingClientRect(), y = r.top, arr = ease(0, 2800, t), leave = ease(8400, 10800, t), x = t < 8400 ? from + (sitX - from) * arr : sitX + (from - sitX) * leave;
            const sitting = t > 3000 && t < 8200;
            if (!sitting) { fig(c, col, { x, g: y, dir: t < 8400 ? (sitX > from ? 1 : -1) : (from > sitX ? 1 : -1), ph: x / 7, walk: true, k }); return; }
            const hipY = y - 3 * k, shY = hipY - 20 * k, sw = Math.sin(t / 400) * 5 * k;
            c.save(); c.strokeStyle = col.LINE; c.lineWidth = 1.4 * Math.max(.85, k); c.lineCap = 'round'; c.lineJoin = 'round'; c.beginPath();
            c.arc(x + Math.sin(t / 1300) * 2 * k, shY - 9 * k, 6.5 * k, 0, 7); c.moveTo(x, shY); c.quadraticCurveTo(x + 1.5 * k, (shY + hipY) / 2, x, hipY);
            c.moveTo(x, hipY); c.quadraticCurveTo(x + 9 * k, hipY + 2 * k, x + 12 * k, hipY + 10 * k + sw * .4); c.quadraticCurveTo(x + 12 * k + sw * .3, hipY + 16 * k, x + 11 * k + sw, hipY + 22 * k);
            c.moveTo(x, hipY); c.quadraticCurveTo(x + 5 * k, hipY + 4 * k, x + 5 * k - sw * .3, hipY + 11 * k); c.quadraticCurveTo(x + 4 * k, hipY + 17 * k, x + 3 * k - sw, hipY + 22 * k);
            c.moveTo(x, shY + 2 * k); c.quadraticCurveTo(x - 4 * k, shY + 12 * k, x - 3 * k, hipY + 1); c.moveTo(x, shY + 2 * k); c.quadraticCurveTo(x + 6 * k, shY + 10 * k, x + 7 * k, hipY - 1);
            c.stroke(); c.restore();
        };
        return { dur: D, draw, targets: [el], anims: [], finish() {} };
    }
    function planWave() {
        const k = kk(), gr = { y: innerHeight - 6 }, x0 = rnd(60, Math.max(80, innerWidth - 120)), from = x0 < innerWidth / 2 ? -40 : innerWidth + 40, D = 8800;
        const draw = (t) => {
            const inn = ease(0, 2600, t), out = ease(6400, 8800, t), x = from + (x0 - from) * inn + (from - x0) * out, stand = t > 2600 && t < 6400, w = Math.sin(t / 150);
            fig(c, col, { x, g: gr.y, dir: stand ? 1 : (t < 6400 ? (x0 > from ? 1 : -1) : (from > x0 ? 1 : -1)), ph: x / 7, walk: !stand, k, hands: stand ? [[x + 15 * k + w * 3 * k, gr.y - 66 * k + Math.abs(w) * 4 * k], [x - 7 * k, gr.y - 24 * k]] : null });
        };
        return { dur: D, draw, targets: [document.body], anims: [], finish() {} };
    }

    // ---- hero headline mischief: pull the leg of the p, wobble the tail of the y until it flips (stays that way) ----
    function planLetters() {
        if (!hero || damage.some((d) => d.kind.startsWith('letter'))) return null;
        const h = hero.h, hr = h.getBoundingClientRect(); if (hr.bottom < 120 || hr.top > innerHeight - 80) return null;
        const words = [...h.querySelectorAll('.hw')], letterize = (w) => { if (w.querySelector('.lt')) return; const tx = w.textContent; w.textContent = ''; for (const ch of tx) { const s = document.createElement('span'); s.className = 'lt'; s.style.display = 'inline-block'; s.textContent = ch; w.appendChild(s); } };
        const find = (ch, not) => { for (const w of words) { if (w === not) continue; if (w.textContent.toLowerCase().includes(ch)) { letterize(w); return [...w.querySelectorAll('.lt')].find((l) => l.textContent.toLowerCase() === ch) || null; } } return null; };
        const pl = find('p'), yl = find('y', pl && pl.parentElement) || find('y');
        if (!pl && !yl) return null;
        const k = kk() * (innerWidth < 600 ? .9 : 1.1), side = () => (Math.random() < .5 ? -40 : innerWidth + 40), e0 = side(), e1 = side(), kf = [[0, e0]], marks = {};
        const pos = (el, f) => { const r = el.getBoundingClientRect(); return r.left + r.width * f; };
        let T = 1800; const px = pl ? pos(pl, .28) : 0, yx = yl ? pos(yl, .3) : 0;
        if (pl) { kf.push([T, px]); marks.p0 = T + 500; marks.p1 = T + 2800; kf.push([T + 4600, px]); T += 4600; }
        if (yl) { T += pl ? 1700 : 0; kf.push([T, yx]); marks.y0 = T + 500; marks.y1 = T + 4800; kf.push([T + 5600, yx]); T += 5600; }
        kf.push([T + 2200, e1]); const D = T + 2200;
        const xAt = (t) => { for (let i = 1; i < kf.length; i++) if (t <= kf[i][0]) { const a = kf[i - 1], b = kf[i]; return a[1] + (b[1] - a[1]) * ease(a[0], b[0], t); } return kf[kf.length - 1][1]; };
        const draw = (t) => {
            const x = xAt(t), prev = xAt(t - 40), mv = Math.abs(x - prev) > .35, face = x >= prev ? 1 : -1;
            let hands = null, g, tip;
            if (pl) { const r = pl.getBoundingClientRect(), pull = ease(marks.p0 + 500, marks.p1, t), s = 1 + .35 * pull - (t > marks.p1 ? .13 * ease(marks.p1, marks.p1 + 600, t) - wob(t / 1000, marks.p1 / 1000, .06, 3, 16) : 0); pl.style.transformOrigin = '50% 55%'; if (t >= marks.p0) pl.style.scale = `1 ${s}`; if (t >= marks.p0 - 500 && t < marks.p1 + 300) { tip = [r.left + r.width * .26, r.bottom - r.height * .02]; g = tip[1] + 46 * k; hands = [[tip[0], tip[1]], [tip[0] + 3, tip[1] - 5]]; } }
            if (yl && marks.y0) { const r = yl.getBoundingClientRect(), q = ease(marks.y0, marks.y1, t), amp = 6 + 70 * q, fin = ease(marks.y1 - 400, marks.y1 + 600, t); if (t >= marks.y0) yl.style.rotate = `${Math.sin((t - marks.y0) / (170 - 60 * q)) * amp * (1 - fin) + 180 * fin}deg`; if (t >= marks.y0 - 500 && t < marks.y1 + 400) { tip = [r.left + r.width * .2, r.bottom - r.height * .1]; g = tip[1] + 46 * k; hands = [[tip[0] + Math.sin(t / 140) * 4, tip[1]], [tip[0] + 3, tip[1] - 6]]; } }
            const gy = g ?? Math.min(innerHeight - 6, (pl || yl).getBoundingClientRect().bottom + 46 * k);
            fig(c, col, { x, g: gy, dir: hands ? (tip[0] >= x ? 1 : -1) : face, ph: x / 7, walk: mv, k, hands, lean: hands ? 2 : 0 });
        };
        const finish = () => { if (pl) { pl.style.transformOrigin = '50% 55%'; pl.style.scale = '1 1.22'; addDamage({ el: pl, kind: 'letter-p' }); } if (yl) { yl.style.rotate = '180deg'; addDamage({ el: yl, kind: 'letter-y' }); } };
        return { dur: D, draw, targets: [h], anims: [], finish };
    }

    // ---- the angel: halo over its head, fixes what the others broke, one thing at a time ----
    function planAngel() {
        const items = damage.filter((d) => d.el.isConnected && inView(d.el.getBoundingClientRect())).slice(0, 3); if (!items.length) return null;
        const k = kk(), side = () => (Math.random() < .5 ? -40 : innerWidth + 40), e0 = side(), e1 = side(), started = new Set();
        const spot = (d) => { const r = d.el.getBoundingClientRect(), left = r.left > 90; return { x: Math.max(30, Math.min(innerWidth - 30, left ? r.left - 34 * k : r.right + 34 * k)), g: Math.min(innerHeight - 4, r.bottom + (d.kind.startsWith('letter') ? 40 * k : 16)) }; };
        const kf = [[0, e0, 0]]; let T = 2000; items.forEach((d, i) => { const sp = spot(d); kf.push([T, sp.x, sp.g]); d.t0 = T + 500; d.t1 = T + 2300; T += 3400; if (i < items.length - 1) T += 900; }); kf.push([T + 1800, e1, 0]); const D = T + 1800;
        const at = (t) => { for (let i = 1; i < kf.length; i++) if (t <= kf[i][0]) { const a = kf[i - 1], b = kf[i], p = ease(a[0], b[0], t), ga = a[2] || b[2], gb = b[2] || a[2]; return { x: a[1] + (b[1] - a[1]) * p, g: ga + (gb - ga) * p }; } const l = kf[kf.length - 1]; return { x: l[1], g: kf[kf.length - 2][2] }; };
        const draw = (t) => {
            const { x, g } = at(t), px = at(t - 40).x, hover = 7 * k + Math.sin(t / 380) * 2.5 * k;
            let hands = null, cur = null; for (const d of items) if (t >= d.t0 - 300 && t < d.t1 + 400) cur = d;
            if (cur) { const r = cur.el.getBoundingClientRect(), p = Math.max(0, Math.min(1, (t - cur.t0) / (cur.t1 - cur.t0))); if (t >= cur.t0 && d_ok(cur)) { started.add(cur); fixSet[cur.kind](cur.el, p); } hands = [[r.left + r.width / 2, r.top + r.height / 2], [r.left + r.width / 2 + 4, r.top + r.height / 2 + 5]];
                if (t >= cur.t0 && t < cur.t1 + 600) { const sp = ease(cur.t0, cur.t1 + 600, t); c.save(); c.strokeStyle = `rgba(${col.ACC},${1 - sp})`; c.lineWidth = 1.6; for (let i = 0; i < 6; i++) { const a = i * 1.05 + t / 500, rr2 = Math.max(r.width, r.height) * .5 + 8 + sp * 16, sx = r.left + r.width / 2 + Math.cos(a) * rr2, sy = r.top + r.height / 2 + Math.sin(a) * rr2 * .7; c.beginPath(); c.moveTo(sx - 4, sy); c.lineTo(sx + 4, sy); c.moveTo(sx, sy - 4); c.lineTo(sx, sy + 4); c.stroke(); } c.restore(); } }
            for (const d of items) if (started.has(d) && t >= d.t1 && damage.includes(d)) clearFix(d);
            const walk = Math.abs(x - px) > .35, dir = cur ? (cur.el.getBoundingClientRect().left > x ? 1 : -1) : (x >= px ? 1 : -1), gy = g - hover;
            c.save(); c.strokeStyle = col.LINE; c.lineWidth = 1.3; c.lineCap = 'round'; const wy = gy - 46 * k, flap = Math.sin(t / 260) * 3 * k;
            for (const sg of [-1, 1]) { c.beginPath(); c.moveTo(x, wy + 2 * k); c.quadraticCurveTo(x + sg * 22 * k, wy - 14 * k - flap, x + sg * 17 * k, wy + 6 * k); c.quadraticCurveTo(x + sg * 12 * k, wy + 3 * k, x, wy + 8 * k); c.stroke(); } c.restore();
            const pos = fig(c, col, { x, g: gy, dir, ph: x / 7, walk, k, hands });
            c.save(); c.strokeStyle = `rgba(${col.ACC},1)`; c.lineWidth = 2; c.beginPath(); c.ellipse(pos.sx, pos.headY - 6.5 * k - 6 * k, 8 * k, 2.6 * k, 0, 0, 7); c.stroke(); c.restore();
        };
        const d_ok = (d) => damage.includes(d);
        return { dur: D, draw, targets: items.map((d) => d.el), anims: [], finish: () => { for (const d of started) { if (damage.includes(d)) clearFix(d); } } };
    }

    function planIcon(el) {
        const k = innerWidth < 600 ? .8 : 1, r0 = el.getBoundingClientRect(), left = r0.left > 120, dir = left ? -1 : 1, g = Math.min(r0.bottom + 22, innerHeight - 4), saved = el.style.translate;
        const D = 8200, away = dir * -1 * 0, off = (left ? -1 : 1) * 190; // icon is carried toward the nearer edge and brought back
        let ix = 0;
        const draw = (t) => {
            const r = el.getBoundingClientRect(), cx = r0.left + r0.width / 2, hy = g - 44 * k;
            // figure A drags the icon away (0-4000), figure B brings it back (3800-7900)
            const A = (() => { const inT = 1300; let x, w = false, hands = null; const base = cx - dir * 28 * k;
                if (t < inT) { x = walkX(t, 0, inT, left ? -40 : innerWidth + 40, base); w = true; }
                else if (t < 1700) { x = base; hands = [[cx, r0.top + r0.height / 2], [cx + 3, r0.top + r0.height / 2 + 3]]; }
                else if (t < 3300) { x = base + off * ease(1700, 3300, t); w = true; ix = off * ease(1700, 3300, t); hands = [[x + dir * 28 * k, r0.top + r0.height / 2], [x + dir * 28 * k + 3, r0.top + r0.height / 2 + 3]]; }
                else if (t < 4200) { x = base + off + (left ? -1 : 1) * 300 * ease(3300, 4200, t) * 0 ; x = walkX(t, 3300, 4200, base + off, left ? -50 : innerWidth + 50); w = true; }
                else return null;
                return { x, w, hands }; })();
            const B = (() => { if (t < 3800 || t > 7900) return null; const px = cx + off, home = cx - dir * 28 * k, side = left ? innerWidth + 40 : -40; let x, w = false, hands = null;
                if (t < 5000) { x = walkX(t, 3800, 5000, side, px - dir * 28 * k); w = true; }
                else if (t < 5400) { x = px - dir * 28 * k; hands = [[px, r0.top + r0.height / 2], [px + 3, r0.top + r0.height / 2 + 3]]; }
                else if (t < 6800) { const p = ease(5400, 6800, t); x = px - dir * 28 * k + (home - (px - dir * 28 * k)) * p; ix = off * (1 - p); w = true; hands = [[x + dir * 28 * k, r0.top + r0.height / 2], [x + dir * 28 * k + 3, r0.top + r0.height / 2 + 3]]; }
                else { x = home; if (t < 7000) ix = 0; const wv = ease(6800, 7000, t); hands = [[x + 10 * k, hy - 20 * k * wv], [x - 6 * k, hy + 14 * k]]; if (t > 7400) { x = walkX(t, 7400, 7900, home, side); w = true; hands = null; } }
                return { x, w, hands }; })();
            if (t >= 1700 && t < 6900) el.style.translate = `${ix}px 0`; else el.style.translate = saved;
            if (A) fig(c, col, { x: A.x, g, dir: A.w && t >= 1700 && t < 3300 ? -dir : (A.x < r0.left ? 1 : -1), ph: A.x / 7, walk: A.w, k, hands: A.hands });
            if (B) fig(c, col, { x: B.x, g, dir: B.w && t >= 5400 && t < 6800 ? dir : (B.x < r0.left ? 1 : -1), ph: B.x / 7, walk: B.w, k, hands: B.hands });
        };
        return { dur: D, draw, targets: [el], anims: [], finish: () => { el.style.translate = saved; } };
    }

    // ---- hero headline rotator: a figure hammers a word, another carries the new word in ----
    function setupHeadline() {
        const h = document.querySelector('h1.hero-h'); if (!h) return null;
        let lines = []; try { lines = JSON.parse(h.dataset.lines || '[]'); } catch (e) { /* default */ }
        const first = h.textContent.trim(); lines = [first, ...lines.filter((l) => l && l.trim() !== first)];
        if (lines.length < 2) return null;
        // keep the box height of the longest variant so the buttons below never jump
        const probe = h.cloneNode(false); probe.style.cssText = 'position:absolute;visibility:hidden;width:' + h.getBoundingClientRect().width + 'px;left:-9999px'; h.parentElement.appendChild(probe);
        let mh = 0; for (const l of lines) { probe.textContent = l; mh = Math.max(mh, probe.getBoundingClientRect().height); } probe.remove(); h.style.minHeight = Math.ceil(mh) + 'px';
        const wrap = (txt) => { h.textContent = ''; txt.split(' ').forEach((w, i, a) => { const s = document.createElement('span'); s.className = 'hw'; s.style.display = 'inline-block'; s.textContent = w; h.appendChild(s); if (i < a.length - 1) h.appendChild(document.createTextNode(' ')); }); };
        wrap(first);
        return { h, lines, i: 0, wrap };
    }
    function planHeadline() {
        if (!hero) return null; const { h } = hero; const r = h.getBoundingClientRect(); if (!inView({ ...r.toJSON(), top: r.top, bottom: Math.min(r.bottom, r.top + 10) })) return null;
        const from = hero.lines[hero.i], to = hero.lines[(hero.i + 1) % hero.lines.length], a = from.split(' '), b = to.split(' ');
        let idx = []; if (a.length === b.length) a.forEach((w, i) => { if (w !== b[i]) idx.push(i); });
        if (!idx.length || idx.length > 2) idx = null;
        const k = innerWidth < 600 ? .7 : 1, spans = () => [...h.querySelectorAll('.hw')], anims = [];
        const per = 5200, jobs = idx || [0], D = per * jobs.length + 1200, done = new Set();
        const wordFont = () => { const cs = getComputedStyle(h); return `${cs.fontWeight} ${cs.fontSize} ${cs.fontFamily}`; };
        const swapAll = () => { hero.wrap(to); hero.i = (hero.i + 1) % hero.lines.length; };
        const draw = (t) => {
            const jn = Math.min(jobs.length - 1, Math.floor(t / per)), lt = t - jn * per, j = jobs[jn], sp = spans()[j]; if (!sp) return;
            const q = sp.getBoundingClientRect(), g = Math.min(q.bottom + 8, innerHeight - 4), dir = 1, x0 = Math.max(26, q.left - 34 * k), sh = g - 46 * k;
            // F1 hammers (0-2600), F2 carries the new word in (2300-4800)
            let x = x0, walk = false, hands = null, tilt = 0;
            if (lt < 1200) { x = walkX(lt, 0, 1200, -40, x0); walk = true; }
            else if (lt > 3000) { x = walkX(lt, 3000, 3900, x0, -50); walk = true; }
            if (lt >= 1200 && lt < 3000) { const up = ease(1200, 1600, lt), sw = ease(1700, 1850, lt), hX = x + 14 * k, hY = sh - 10 * k * up + 16 * sw * k; hands = [[hX, hY], [hX - 2, hY + 3]]; hammer(c, col, hX, hY, -2.3 + 2.2 * sw, k); if (lt >= 1850 && !done.has('hit' + jn)) { done.add('hit' + jn); anims.push(sp.animate([{ translate: '0 0', rotate: '0deg', opacity: 1 }, { translate: '0 6px', rotate: '3deg', offset: .15 }, { translate: `${rnd(-10, 10)}px 150px`, rotate: `${rnd(20, 50)}deg`, opacity: 0, offset: 1 }], { duration: 750, easing: 'ease-in', fill: 'forwards' })); } if (lt >= 1850 && lt < 2400) crack(c, col, q.left + q.width / 2, q.top + q.height / 2, Math.max(q.width, 40) * .5, 1 - ease(2200, 2400, lt)); }
            fig(c, col, { x, g, dir: walk && lt > 3000 ? -1 : 1, ph: x / 7, walk, k, hands, tilt });
            if (lt >= 2000) {
                // F2 enters from the right carrying the new word overhead, drops it into the slot
                const word = (b[j] || '').toString(), inN = 2000, dropT = 4000; let x2, w2 = true, hands2 = null;
                const slotX = q.left + q.width / 2 + 10; // slot is where the old word was
                if (lt < dropT) { x2 = walkX(lt, inN, dropT - 400, innerWidth + 50, slotX + 26 * k); hands2 = [[x2 - 7 * k, g - 86 * k], [x2 + 7 * k, g - 86 * k]]; }
                else if (lt < 4800) { x2 = slotX + 26 * k; w2 = false; const d = ease(dropT - 400, dropT, lt); hands2 = [[x2 - 7 * k, g - 86 * k + 20 * k * d], [x2 + 7 * k, g - 86 * k + 20 * k * d]]; }
                else { x2 = walkX(lt, 4800, per, slotX + 26 * k, innerWidth + 50); }
                if (lt < dropT - 100) { const px = x2, py = g - 94 * k - 6; c.save(); c.font = wordFont(); const tw = c.measureText(word).width; c.fillStyle = col.CARD; c.strokeStyle = col.LINE; c.lineWidth = 1.4; c.beginPath(); c.roundRect(px - tw / 2 - 8, py - parseFloat(getComputedStyle(h).fontSize) * .9, tw + 16, parseFloat(getComputedStyle(h).fontSize) * 1.15, 8); c.fill(); c.stroke(); c.fillStyle = col.INK; c.textAlign = 'center'; c.fillText(word, px, py - 4); c.restore(); }
                if (lt >= dropT - 100 && !done.has('put' + jn)) { done.add('put' + jn); anims.forEach((an) => { try { an.cancel(); } catch (e) { /* done */ } }); sp.textContent = word; sp.animate([{ scale: .55, opacity: 0 }, { scale: 1.1, opacity: 1, offset: .6 }, { scale: 1, opacity: 1 }], { duration: 500, easing: 'ease-out' }); }
                fig(c, col, { x: x2, g, dir: -1, ph: x2 / 7, walk: w2, k, hands: hands2 });
            }
        };
        const finish = (aborted) => { if (aborted && !done.has('all')) { /* keep the line consistent */ const ok = idx ? jobs.every((_, n) => done.has('put' + n)) : true; if (!ok) { swapAll(); return; } } if (!done.has('all')) { done.add('all'); if (idx) { hero.i = (hero.i + 1) % hero.lines.length; hero.wrap(to); } else swapAll(); } };
        if (!idx) { // different word counts: one figure whacks the headline, the whole line is swapped with a wobble
            const dr = (t) => { const q = h.getBoundingClientRect(), g = Math.min(q.bottom + 8, innerHeight - 4), x0 = Math.max(26, q.left - 34 * k); let x = x0, walk = false, hands = null;
                if (t < 1200) { x = walkX(t, 0, 1200, -40, x0); walk = true; } else if (t > 3600) { x = walkX(t, 3600, 4400, x0, -50); walk = true; }
                if (t >= 1200 && t < 3600) { const sw = ease(1700, 1850, t), hX = x + 14 * k, hY = g - 56 * k + 16 * sw * k; hands = [[hX, hY], [hX - 2, hY + 3]]; hammer(c, col, hX, hY, -2.3 + 2.2 * sw, k); if (t >= 1850 && !done.has('hit')) { done.add('hit'); anims.push(h.animate([{ rotate: '0deg' }, { rotate: '-.6deg' }, { rotate: '.5deg' }, { rotate: '-.2deg' }, { rotate: '0deg' }], { duration: 900 })); } if (t >= 1850 && t < 2300) crack(c, col, q.left + 80, q.top + q.height / 2, 60, 1 - ease(2100, 2300, t)); if (t >= 2300 && !done.has('swap')) { done.add('swap'); swapAll(); done.add('all'); h.animate([{ opacity: 0, translate: '0 10px' }, { opacity: 1, translate: '0 0' }], { duration: 450 }); } }
                fig(c, col, { x, g, dir: 1, ph: x / 7, walk, k, hands }); };
            return { dur: 4600, draw: dr, targets: [h], anims, finish };
        }
        return { dur: D, draw, targets: [h], anims, finish };
    }

    // ---- runner ----
    function play(p) {
        running = true; plan = p; col = themeColors(); slow = SLOW * rnd(.8, 1.3); lastEl = p.targets && p.targets[0] || null;
        cv = document.createElement('canvas'); cv.setAttribute('aria-hidden', 'true'); cv.style.cssText = 'position:fixed;inset:0;width:100%;height:100%;pointer-events:none;z-index:2147483000';
        const dpr = Math.min(devicePixelRatio || 1, 2); cv.width = innerWidth * dpr; cv.height = innerHeight * dpr; document.body.appendChild(cv); c = cv.getContext('2d'); c.setTransform(dpr, 0, 0, dpr, 0, 0);
        scrollStart = scrollY; const t0 = performance.now(); lastInput = t0;
        const loop = (now) => { if (!running) return; const t = (now - t0) * slow; c.clearRect(0, 0, innerWidth, innerHeight); try { plan.draw(t); } catch (e) { stop(true); return; } if (t >= plan.dur) { stop(false); return; } raf = requestAnimationFrame(loop); };
        raf = requestAnimationFrame(loop);
    }
    function stop(aborted) {
        if (!running) return; running = false; cancelAnimationFrame(raf);
        try { plan.anims.forEach((a) => a.cancel()); plan.finish && plan.finish(aborted); } catch (e) { /* ignore */ }
        cv && cv.remove(); cv = null; plan = null; removeEventListener('pointermove', onMove, true); schedule(rnd(10000, 22000));
    }
    const onMove = (e) => { if (!running || !plan) return; for (const el of plan.targets) { const r = el.getBoundingClientRect(); if (e.clientX > r.left - 14 && e.clientX < r.right + 14 && e.clientY > r.top - 14 && e.clientY < r.bottom + 14) { stop(true); return; } } };
    const userActed = () => { if (running) stop(true); };
    ['keydown', 'wheel', 'touchstart', 'pointerdown'].forEach((n) => addEventListener(n, userActed, { passive: true, capture: true }));
    addEventListener('focusin', (e) => { if (running && plan && plan.targets.some((t) => t.contains(e.target))) stop(true); });
    addEventListener('scroll', () => { if (running && Math.abs(scrollY - scrollStart) > 30) stop(true); }, { passive: true });
    addEventListener('resize', () => stop(true));
    document.addEventListener('visibilitychange', () => { if (document.hidden) { stop(true); clearTimeout(timer); } else schedule(rnd(8000, 15000)); });

    function ready() {
        if (running || document.hidden) return false;
        if (performance.now() - lastInput < 2000) return false;
        const a = document.activeElement; if (a && a.matches('input, textarea, select, [contenteditable="true"]')) return false;
        if (document.querySelector('dialog[open], [role="dialog"]:not([hidden]), .chat:not([hidden])')) return false;
        return true;
    }
    function schedule(ms) {
        clearTimeout(timer);
        timer = setTimeout(function go() {
            if (!ready()) { timer = setTimeout(go, 3000); return; }
            let p = null, used = '';
            if (damage.length && performance.now() - damageAt > 8000 && lastKind !== 'angel' && Math.random() < .85) { p = planAngel(); if (p) used = 'angel'; }
            if (!p && !lastKind && hero) { p = planLetters(); if (p) used = 'letters'; } // first gag on the home page: the p and y letters
            if (bag.length < 3) { bag = [...Object.keys(kinds), 'walkby', 'peek', 'sit', 'wave', ...(hero ? ['headline'] : [])].sort(() => Math.random() - .5); }
            for (let i = 0; i < bag.length && !p; i++) {
                const n = bag[i]; if (n === lastKind) continue;
                const tryP = n === 'headline' ? (hero.h.getBoundingClientRect().bottom > 0 && hero.h.getBoundingClientRect().top < innerHeight ? planHeadline() : null) : kinds[n]();
                if (tryP) { p = tryP; used = n; bag.splice(i, 1); }
            }
            if (!p) { timer = setTimeout(go, 4000); return; }
            lastKind = used;
            addEventListener('pointermove', onMove, true); play(p);
        }, ms);
    }
    schedule(rnd(5000, 8000));
    window.ambonsGag = (name) => { const p = name === 'headline' ? planHeadline() : name === 'angel' ? planAngel() : kinds[name]?.(); if (p) lastKind = name; if (p && !running) { addEventListener('pointermove', onMove, true); play(p); } return !!p; };
}
