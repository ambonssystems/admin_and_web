export function initAmbonsWebsite() {
    if (!window.__AMBONS_SITE__) return;

    const root = document.documentElement;
    const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const hdr = document.getElementById('hdr');
    if (hdr) {
        const onScroll = () => hdr.classList.toggle('scrolled', scrollY > 8);
        addEventListener('scroll', onScroll, { passive: true });
        onScroll();
    }

    if (!calm && 'IntersectionObserver' in window) {
        root.classList.add('js');
        const io = new IntersectionObserver((es) => es.forEach((e) => {
            if (e.isIntersecting) {
                e.target.classList.add('in');
                io.unobserve(e.target);
            }
        }), { rootMargin: '0px 0px -8% 0px' });
        document.querySelectorAll('[data-reveal]').forEach((el) => io.observe(el));
    }

    const hero = document.getElementById('hero');
    const rig = document.getElementById('rig');
    if (hero && rig && !calm && matchMedia('(pointer: fine)').matches) {
        let raf = 0;
        hero.addEventListener('pointermove', (e) => {
            const b = hero.getBoundingClientRect();
            const x = (e.clientX - b.left) / b.width * 2 - 1;
            const y = (e.clientY - b.top) / b.height * 2 - 1;
            cancelAnimationFrame(raf);
            raf = requestAnimationFrame(() => {
                rig.style.setProperty('--mx', x.toFixed(3));
                rig.style.setProperty('--my', y.toFixed(3));
            });
        });
        hero.addEventListener('pointerleave', () => {
            rig.style.setProperty('--mx', 0);
            rig.style.setProperty('--my', 0);
        });
    }

    // Background bubble grid canvas
    const host = document.querySelector('#hero > .sheet');
    if (host && hero && !calm && matchMedia('(pointer: fine)').matches) {
        const cv = document.createElement('canvas');
        cv.className = 'bubble-grid';
        cv.setAttribute('aria-hidden', 'true');
        host.appendChild(cv);
        const ctx = cv.getContext('2d');
        const G = 28, R = 160, K = 0.4, STEP = 6;
        let w = 0, h = 0, dpr = 1, tx = -1e4, ty = -1e4, mx = -1e4, my = -1e4, ts = 0, s = 0, raf = 0;

        const warp = (x, y) => {
            const dx = x - mx, dy = y - my, d2 = dx * dx + dy * dy;
            if (s < 0.002 || d2 >= R * R) return [x, y];
            const t = 1 - Math.sqrt(d2) / R, f = 1 + K * s * t * t;
            return [mx + dx * f, my + dy * f];
        };

        const draw = () => {
            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
            ctx.clearRect(0, 0, w, h);
            ctx.strokeStyle = getComputedStyle(cv).color;
            ctx.lineWidth = 1;
            ctx.beginPath();
            for (let x = 0.5; x < w + G; x += G) {
                if (s < 0.002 || Math.abs(x - mx) > R) { ctx.moveTo(x, 0); ctx.lineTo(x, h); continue; }
                for (let y = 0; y <= h + STEP; y += STEP) {
                    const [px, py] = warp(x, Math.min(y, h));
                    y ? ctx.lineTo(px, py) : ctx.moveTo(px, py);
                }
            }
            for (let y = 0.5; y < h + G; y += G) {
                if (s < 0.002 || Math.abs(y - my) > R) { ctx.moveTo(0, y); ctx.lineTo(w, y); continue; }
                for (let x = 0; x <= w + STEP; x += STEP) {
                    const [px, py] = warp(Math.min(x, w), y);
                    x ? ctx.lineTo(px, py) : ctx.moveTo(px, py);
                }
            }
            ctx.stroke();
        };

        const size = () => {
            const b = host.getBoundingClientRect();
            dpr = Math.min(devicePixelRatio || 1, 2);
            w = b.width;
            h = b.height;
            cv.width = Math.round(w * dpr);
            cv.height = Math.round(h * dpr);
            draw();
        };

        const tick = () => {
            if (mx < -9e3) { mx = tx; my = ty; }
            mx += (tx - mx) * 0.22;
            my += (ty - my) * 0.22;
            s += (ts - s) * 0.12;
            draw();
            raf = (Math.abs(ts - s) > 0.002 || Math.abs(tx - mx) > 0.3 || Math.abs(ty - my) > 0.3)
                ? requestAnimationFrame(tick)
                : 0;
        };

        const kick = () => { if (!raf) raf = requestAnimationFrame(tick); };
        hero.addEventListener('pointermove', (e) => {
            const b = host.getBoundingClientRect();
            tx = e.clientX - b.left;
            ty = e.clientY - b.top;
            ts = 1;
            kick();
        });
        hero.addEventListener('pointerleave', () => { ts = 0; kick(); });
        new ResizeObserver(size).observe(host);
        matchMedia('(prefers-color-scheme: dark)').addEventListener('change', draw);
        size();
        host.classList.add('has-bubble');
    }

    // Chat widget connected via AJAX to Laravel (/api/chat)
    const chat = document.getElementById('chat');
    if (chat) {
        const fab = document.querySelector('.chat-fab');
        const log = document.getElementById('chat-log');
        const cf = document.getElementById('chat-form');
        const inp = cf.elements.msg;
        const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
        const history = [];

        const open = () => { chat.hidden = false; fab.setAttribute('aria-expanded', 'true'); inp.focus(); };
        const close = () => { chat.hidden = true; fab.setAttribute('aria-expanded', 'false'); fab.focus(); };

        document.querySelectorAll('[data-chat-open]').forEach((b) =>
            b.addEventListener('click', () => (chat.hidden ? open() : (b === fab ? close() : inp.focus())))
        );
        chat.querySelector('[data-chat-close]').addEventListener('click', close);
        addEventListener('keydown', (e) => { if (e.key === 'Escape' && !chat.hidden) close(); });

        const say = (t, who) => {
            const p = document.createElement('p');
            p.className = 'bub ' + who;
            p.textContent = t;
            log.appendChild(p);
            log.scrollTop = log.scrollHeight;
            return p;
        };

        const send = async (raw) => {
            const t = raw.trim();
            if (!t) return;
            say(t, 'me');
            const typingEl = say('Typing…', 'bot');
            typingEl.style.opacity = '0.65';
            inp.disabled = true;
            try {
                const res = await fetch('/api/chat', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': csrf,
                    },
                    body: JSON.stringify({ message: t, history: history.slice(-8) }),
                });
                const json = await res.json();
                const replyText = json.reply || window.__AMBONS_SITE__?.autoReply || 'Thanks! We received your message.';
                typingEl.textContent = replyText;
                typingEl.style.opacity = '1';
                history.push({ role: 'user', content: t });
                history.push({ role: 'assistant', content: replyText });
            } catch {
                typingEl.textContent = window.__AMBONS_SITE__?.autoReply || 'Thanks! We received your message.';
                typingEl.style.opacity = '1';
            } finally {
                inp.disabled = false;
                inp.focus();
                log.scrollTop = log.scrollHeight;
            }
        };

        cf.addEventListener('submit', (e) => { e.preventDefault(); send(inp.value); inp.value = ''; });
        log.querySelectorAll('.chat-quick button').forEach((b) => b.addEventListener('click', () => send(b.textContent)));
    }

    document.querySelectorAll('details a').forEach((a) =>
        a.addEventListener('click', () => { a.closest('details').open = false; })
    );
}

