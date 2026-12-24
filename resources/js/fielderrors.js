/**
 * Global field errors (window.FieldErr). A wrong field turns red and its message appears INSIDE the field:
 * over the empty text input / dropdown / upload box, or next to a checkbox. If the field holds a value or the
 * message is too long for the box, the message sits right under the field instead. Typing / choosing clears it.
 *   FieldErr.begin(form)            clear all
 *   FieldErr.set(el, 'message')     el = input, select, file input, checkbox or any element with data-err-slot
 *   FieldErr.apply(form, errors)    server errors {name: [msg]} -> fields; returns messages that matched no field
 *   FieldErr.reveal(form)           scroll to and focus the first invalid field; returns true if any
 *   FieldErr.notify('text')         small toast for errors that belong to no field
 */
const STATE = new WeakMap();
const ACTIVE = new Set();

function resolve(src) {
    if (src.dataset.errSlot) return { mode: 'slot', ctl: src, container: src, slot: document.querySelector(src.dataset.errSlot) };
    if (src.type === 'checkbox') return { mode: 'check', ctl: src, container: src.closest('label') || src.parentElement };
    if (src.tagName === 'SELECT') {
        const btn = src.parentElement?.querySelector(':scope > button[aria-haspopup]');
        if (btn) return { mode: 'field', ctl: btn, container: src.parentElement, chevron: true };
        return { mode: 'field', ctl: src, container: src.closest('label') || src.parentElement, chevron: true };
    }
    return { mode: 'field', ctl: src, container: src.closest('label') || src.parentElement };
}

function isEmpty(src) {
    if (src.type === 'file') return !src.files?.length;
    return !String(src.value ?? '').trim();
}

function place(st) {
    const { ctl, container, ov } = st;
    if (!ov) return;
    const cs = getComputedStyle(ctl);
    Object.assign(ov.style, {
        top: ctl.offsetTop + 1 + 'px', left: ctl.offsetLeft + 1 + 'px', width: ctl.offsetWidth - 2 + 'px', height: ctl.offsetHeight - 2 + 'px',
        paddingLeft: cs.paddingLeft, paddingRight: st.chevron ? '2.5rem' : cs.paddingRight, fontSize: cs.fontSize, borderRadius: cs.borderRadius,
    });
}

function set(src, msg) {
    if (!src) return;
    clear(src);
    const r = resolve(src), st = { ...r, src };
    r.ctl.classList.add('fe-invalid');
    if (r.mode === 'slot') {
        if (r.slot) { r.slot.textContent = msg; r.slot.className = 'text-xs text-danger fe-slot'; }
    } else if (r.mode === 'check') {
        r.container.classList.add('fe-chk');
        st.below = Object.assign(document.createElement('p'), { className: 'fe-below', textContent: msg });
        r.container.after(st.below);
    } else {
        if (getComputedStyle(r.container).position === 'static') r.container.style.position = 'relative';
        const useOverlay = isEmpty(src) && !src.closest('[data-err-below]');
        if (useOverlay) {
            st.ov = Object.assign(document.createElement('span'), { className: 'fe-ov', textContent: msg });
            r.container.appendChild(st.ov);
            place(st);
            if (st.ov.scrollWidth > st.ov.clientWidth + 1) { st.ov.remove(); st.ov = null; }   // too long for one line
        }
        if (!st.ov) {
            st.below = Object.assign(document.createElement('p'), { className: 'fe-below', textContent: msg });
            r.ctl.after(st.below);
        }
    }
    STATE.set(src, st); ACTIVE.add(src);
}

function clear(src) {
    const st = STATE.get(src);
    if (!st) return;
    st.ctl.classList.remove('fe-invalid');
    st.container?.classList?.remove('fe-chk');
    st.ov?.remove(); st.below?.remove();
    if (st.mode === 'slot' && st.slot) { st.slot.textContent = ''; st.slot.className = 'text-xs font-medium'; }
    STATE.delete(src); ACTIVE.delete(src);
}

const begin = (root) => [...ACTIVE].filter((s) => !root || root.contains(s)).forEach(clear);

function find(form, key) {
    const esc = (window.CSS && CSS.escape) ? CSS.escape(key) : key;
    return form.querySelector(`[data-err-key="${key}"]`) || form.querySelector(`[name="${key}"]`) || form.querySelector(`#${esc}`);
}

function reveal(root) {
    const list = [...ACTIVE].filter((s) => !root || root.contains(s)).sort((a, b) => (a.compareDocumentPosition(b) & Node.DOCUMENT_POSITION_FOLLOWING ? -1 : 1));
    if (!list.length) return false;
    const st = STATE.get(list[0]), target = st.ctl;
    target.scrollIntoView({ behavior: 'smooth', block: 'center' });
    setTimeout(() => { try { (st.mode === 'slot' ? target : (list[0].offsetParent !== null || list[0].type === 'file' ? list[0] : target)).focus({ preventScroll: true }); if (st.ctl !== list[0] && st.mode === 'field') st.ctl.focus({ preventScroll: true }); } catch (e) { /* not focusable */ } }, 250);
    return true;
}

function apply(form, errors, map = {}) {
    const left = [];
    Object.entries(errors || {}).forEach(([k, v]) => {
        const msg = Array.isArray(v) ? v[0] : String(v);
        const el = find(form, map[k] || k);
        if (el) set(el, msg); else left.push(msg);
    });
    reveal(form);
    if (left.length) notify(left[0]);

    return left;
}

function notify(text) {
    let t = document.getElementById('feToast');
    if (!t) { t = Object.assign(document.createElement('div'), { id: 'feToast', className: 'fe-toast', role: 'alert' }); document.body.appendChild(t); }
    t.textContent = text; t.style.display = 'block';
    clearTimeout(t._t); t._t = setTimeout(() => { t.style.display = 'none'; }, 6000);
}

export function initFieldErrors() {
    window.FieldErr = { set, clear, begin, apply, reveal, notify, find };
    const off = (e) => { const el = e.target; if (el && STATE.has(el)) clear(el); };
    document.addEventListener('input', off);
    document.addEventListener('change', off);
    window.addEventListener('resize', () => ACTIVE.forEach((s) => place(STATE.get(s))));
}
