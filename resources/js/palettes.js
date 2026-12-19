export const DEFAULT_THEME = {
    blue: '#2f3fe6',
    blue_ink: '#ffffff',
    blue_text: '#2f3fe6',
    paper: '#ffffff',
    ink: '#0d0f1a',
    mute: '#474c62',
    lav: '#eef0fd',
    line: '#d7daf1',
    grid: '#eceefb',
    night: '#0d0f1a',
    footer_ink: '#ffffff',
};

export const THEME_PRESETS = [
    { name: 'Ambons Blue', ...DEFAULT_THEME },
    { name: 'Emerald Tech', blue: '#0f766e', blue_ink: '#ffffff', blue_text: '#0f766e', paper: '#ffffff', ink: '#0f172a', mute: '#475569', lav: '#ecfdf5', line: '#ccebe0', grid: '#e6f7f1', night: '#0b1c1a', footer_ink: '#ecfdf5' },
    { name: 'Royal Violet', blue: '#6d28d9', blue_ink: '#ffffff', blue_text: '#6d28d9', paper: '#ffffff', ink: '#140e24', mute: '#524b69', lav: '#f3eeff', line: '#ddd4f5', grid: '#f0ebfc', night: '#140e24', footer_ink: '#ffffff' },
    { name: 'Warm Crimson', blue: '#be123c', blue_ink: '#ffffff', blue_text: '#be123c', paper: '#fffdfd', ink: '#1c1014', mute: '#5c474e', lav: '#fff0f3', line: '#f3d1da', grid: '#fbe8ed', night: '#1c1014', footer_ink: '#ffffff' },
];


/* ---- contrast helpers (WCAG) shared by the demo palette editor ---- */
const rgb = (h) => [1, 3, 5].map((i) => parseInt(h.slice(i, i + 2), 16));
const hex = (c) => '#' + c.map((v) => Math.max(0, Math.min(255, Math.round(v))).toString(16).padStart(2, '0')).join('');
export const lum = (h) => { const [r, g, b] = rgb(h).map((v) => { v /= 255; return v <= 0.03928 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4; }); return 0.2126 * r + 0.7152 * g + 0.0722 * b; };
export const ratio = (a, b) => { const [x, y] = [lum(a), lum(b)]; return (Math.max(x, y) + 0.05) / (Math.min(x, y) + 0.05); };
export const mix = (a, b, w) => { const [p, q] = [rgb(a), rgb(b)]; return hex(p.map((v, i) => v * (1 - w) + q[i] * w)); };
export const readableOn = (bg) => (ratio('#ffffff', bg) >= ratio('#0d0f1a', bg) ? '#ffffff' : '#0d0f1a');

/** [label, foreground token, background token] pairs that must stay readable. */
export const CONTRAST_PAIRS = [
    ['Button text on the brand colour', 'blue_ink', 'blue'],
    ['Headings on the page background', 'ink', 'paper'],
    ['Body text on the page background', 'mute', 'paper'],
    ['Links / accent on the page background', 'blue_text', 'paper'],
    ['Headings on cards', 'ink', 'lav'],
    ['Footer text on the footer background', 'footer_ink', 'night'],
];

export function contrastIssues(p, min = 4.5) {
    return CONTRAST_PAIRS.map(([label, fg, bg]) => ({ label, fg, bg, ratio: ratio(p[fg], p[bg]) })).filter((r) => r.ratio < min);
}

/** Move a foreground colour towards black or white until it reads on bg (keeps the hue where possible). */
function nudge(fg, bg, min) {
    const target = ratio('#000000', bg) >= ratio('#ffffff', bg) ? '#000000' : '#ffffff';
    for (let w = 0; w <= 1.001; w += 0.05) { const c = mix(fg, target, w); if (ratio(c, bg) >= min) return c; }
    return target;
}

/** Returns a copy of the palette with every failing pair fixed (button text picks black/white, the rest are nudged). */
export function fixContrast(p, min = 4.5) {
    const out = { ...p };
    out.blue_ink = readableOn(out.blue);
    ['ink', 'mute', 'blue_text'].forEach((k) => { if (ratio(out[k], out.paper) < min) out[k] = nudge(out[k], out.paper, min); });
    if (ratio(out.ink, out.lav) < min) out.lav = nudge(out.lav, out.ink, min);
    if (ratio(out.footer_ink, out.night) < min) out.footer_ink = nudge(out.footer_ink, out.night, min);
    return out;
}

/** After the brand colour changes: pick a readable button text and a link colour that reads on the page. */
export function adaptToBrand(p, blue) {
    const out = { ...p, blue, blue_ink: readableOn(blue) };
    out.blue_text = ratio(blue, out.paper) >= 4.5 ? blue : nudge(blue, out.paper, 4.5);
    return out;
}
