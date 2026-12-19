/**
 * Small rich text editor for the admin (policy pages). contentEditable + a toolbar.
 * Pasting from Google Docs / Word keeps headings, lists, links and emphasis; everything else is dropped.
 * The server sanitizes again on save, so this is for editing comfort, not security.
 * Bold is shown as semibold (the site uses no heavier weight).
 */
const BLOCKS = new Set(['P', 'H2', 'H3', 'H4', 'UL', 'OL', 'LI', 'BLOCKQUOTE', 'TABLE', 'THEAD', 'TBODY', 'TR', 'TD', 'TH', 'HR']);
const INLINE = new Set(['STRONG', 'EM', 'U', 'A', 'BR']);
const RENAME = { H1: 'H2', H5: 'H4', H6: 'H4', B: 'STRONG', I: 'EM' };
const DROP = new Set(['SCRIPT', 'STYLE', 'IFRAME', 'OBJECT', 'EMBED', 'SVG', 'FORM', 'INPUT', 'BUTTON', 'TEXTAREA', 'SELECT', 'META', 'LINK', 'IMG', 'VIDEO', 'AUDIO', 'CANVAS', 'NOSCRIPT', 'TEMPLATE', 'HEAD', 'TITLE']);

export function cleanHtml(html) {
    const doc = new DOMParser().parseFromString('<div id="r">' + html + '</div>', 'text/html');
    const walk = (n) => {
        let out = '';
        n.childNodes.forEach((c) => { out += one(c); });
        return out;
    };
    const esc = (t) => t.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/\u00a0/g, ' ');
    const one = (n) => {
        if (n.nodeType === 3) return esc(n.nodeValue);
        if (n.nodeType !== 1) return '';
        let tag = n.tagName;
        if (DROP.has(tag)) return '';
        const style = (n.getAttribute('style') || '').toLowerCase();
        let inner = walk(n);
        if (tag === 'B' && /font-weight\s*:\s*(normal|400|300)/.test(style)) return inner;
        if (tag === 'SPAN' || tag === 'FONT' || (tag === 'DIV' && !n.querySelector('p,ul,ol,h1,h2,h3,h4,h5,h6,table,blockquote,div'))) {
            if (!inner.replace(/<[^>]*>|\s/g, '')) return inner;
            if (/font-weight\s*:\s*(bold|[6-9]00)/.test(style)) inner = '<strong>' + inner + '</strong>';
            if (/font-style\s*:\s*italic/.test(style)) inner = '<em>' + inner + '</em>';
            if (/text-decoration[^;]*underline/.test(style)) inner = '<u>' + inner + '</u>';
            return tag === 'DIV' ? '<p>' + inner + '</p>' : inner;
        }
        tag = RENAME[tag] || tag;
        const l = tag.toLowerCase();
        if (tag === 'A') {
            const href = (n.getAttribute('href') || '').trim();
            if (!/^(https?:\/\/|mailto:|tel:|\/|#)/i.test(href)) return inner;
            return '<a href="' + href.replace(/"/g, '&quot;') + '">' + inner + '</a>';
        }
        if (tag === 'BR' || tag === 'HR') return '<' + l + '>';
        if (!BLOCKS.has(tag) && !INLINE.has(tag)) return inner;
        if (/^H[2-4]$/.test(tag)) inner = inner.replace(/<\/?strong>/g, '');
        if (tag === 'P' && n.parentNode && n.parentNode.tagName === 'LI') return inner;
        return '<' + l + '>' + inner + '</' + l + '>';
    };
    return walk(doc.getElementById('r')).replace(/<(p|h2|h3|h4|li|strong|em|u)>(\s|&nbsp;|<br>)*<\/\1>/gi, '');
}

const TOOLS = [
    ['h2', 'Heading', 'heading-01', () => block('H2')],
    ['h3', 'Subheading', 'heading-02', () => block('H3')],
    ['p', 'Paragraph', 'paragraph', () => block('P')],
    null,
    ['bold', 'Bold', 'text-bold', () => document.execCommand('bold')],
    ['italic', 'Italic', 'text-italic', () => document.execCommand('italic')],
    ['underline', 'Underline', 'text-underline', () => document.execCommand('underline')],
    null,
    ['ul', 'Bulleted list', 'left-to-right-list-bullet', () => document.execCommand('insertUnorderedList')],
    ['ol', 'Numbered list', 'left-to-right-list-number', () => document.execCommand('insertOrderedList')],
    ['quote', 'Quote', 'quote-down', () => block('BLOCKQUOTE')],
    null,
    ['link', 'Link', 'link-01', null],
    ['unlink', 'Remove link', 'unlink-01', () => document.execCommand('unlink')],
    ['clear', 'Clear formatting', 'text-clear', () => { document.execCommand('removeFormat'); block('P'); }],
];
const block = (tag) => document.execCommand('formatBlock', false, tag);

/** @returns {{getHtml():string, setHtml(h:string):void, el:HTMLElement}} */
export function createRichText(mount, { placeholder = 'Write or paste your text here', minHeight = 360 } = {}) {
    mount.innerHTML = `<div class="rt rounded-2xl border border-line bg-paper overflow-hidden focus-within:border-blue">
        <div class="rt-bar flex flex-wrap items-center gap-1 border-b border-line bg-lav/30 px-2 py-1.5" role="toolbar" aria-label="Text formatting"></div>
        <div class="rt-link hidden items-center gap-2 border-b border-line bg-paper px-3 py-2">
            <input type="url" placeholder="https://" class="rt-url h-[34px] flex-1 min-w-0 rounded-lg border border-line bg-paper px-3 text-sm text-ink focus:border-blue focus:outline-none">
            <button type="button" data-rt-apply class="min-h-[34px] px-3 rounded-full bg-blue text-blueink text-xs font-medium cursor-pointer">Add link</button>
            <button type="button" data-rt-cancel class="min-h-[34px] px-3 rounded-full border border-line text-xs cursor-pointer">Cancel</button>
        </div>
        <div class="rt-body policy-doc px-5 py-4 focus:outline-none overflow-y-auto" contenteditable="true" role="textbox" aria-multiline="true" data-placeholder="${placeholder}" style="min-height:${minHeight}px;max-height:70vh"></div></div>`;
    const bar = mount.querySelector('.rt-bar'), body = mount.querySelector('.rt-body'), linkRow = mount.querySelector('.rt-link'), url = mount.querySelector('.rt-url');
    let saved = null;
    TOOLS.forEach((t) => {
        if (!t) { bar.insertAdjacentHTML('beforeend', '<span class="w-px h-5 bg-line mx-1" aria-hidden="true"></span>'); return; }
        const b = document.createElement('button');
        b.type = 'button'; b.title = t[1]; b.setAttribute('aria-label', t[1]); b.dataset.rt = t[0];
        b.className = 'w-8 h-8 rounded-lg grid place-items-center text-ink hover:bg-lav cursor-pointer';
        b.innerHTML = `<i class="hgi-stroke hgi-${t[2]} text-[17px]"></i>`;
        b.addEventListener('mousedown', (e) => e.preventDefault());   // keep the text selection
        b.addEventListener('click', () => {
            body.focus();
            if (t[0] === 'link') {
                const s = getSelection();
                saved = s.rangeCount ? s.getRangeAt(0).cloneRange() : null;
                linkRow.classList.replace('hidden', 'flex'); url.value = 'https://'; url.focus(); url.select();
                return;
            }
            t[3](); changed();
        });
        bar.appendChild(b);
    });
    const closeLink = () => { linkRow.classList.replace('flex', 'hidden'); body.focus(); };
    mount.querySelector('[data-rt-cancel]').addEventListener('click', closeLink);
    mount.querySelector('[data-rt-apply]').addEventListener('click', () => {
        const v = url.value.trim();
        closeLink();
        if (saved) { const s = getSelection(); s.removeAllRanges(); s.addRange(saved); }
        if (/^(https?:\/\/|mailto:|tel:)\S+/i.test(v) && v !== 'https://') document.execCommand('createLink', false, v);
        changed();
    });
    url.addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); mount.querySelector('[data-rt-apply]').click(); } });

    body.addEventListener('paste', (e) => {
        const html = e.clipboardData?.getData('text/html');
        e.preventDefault();
        if (html) {
            document.execCommand('insertHTML', false, cleanHtml(html));
        } else {
            const text = (e.clipboardData?.getData('text/plain') || '').trim();
            const paras = text.split(/\n{2,}/).map((p) => '<p>' + p.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/\n/g, '<br>') + '</p>').join('');
            document.execCommand('insertHTML', false, paras);
        }
        changed();
    });
    body.addEventListener('keydown', (e) => {   // Ctrl/Cmd+B/I are the usual shortcuts; Enter in a heading starts a paragraph
        if (e.key === 'Enter' && !e.shiftKey) setTimeout(() => { const n = getSelection().anchorNode?.parentElement?.closest('h2,h3,h4'); if (n && !n.textContent) block('P'); }, 0);
    });
    let onChange = () => {};
    function changed() { onChange(); }
    body.addEventListener('input', changed);

    return {
        el: body,
        getHtml: () => cleanHtml(body.innerHTML),
        setHtml: (h) => { body.innerHTML = cleanHtml(h || ''); },
        onChange: (fn) => { onChange = fn; },
    };
}
