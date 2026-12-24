import { renderPaginated } from './paginate';
import { DEFAULT_THEME, THEME_PRESETS } from './palettes';

export function initAmbonsAdmin() {
    const boot = window.__AMBONS_ADMIN__;
    if (!boot) return;

    const getCsrf = () => document.querySelector('meta[name="csrf-token"]')?.content || '';
    const setCsrf = (tok) => {
        const meta = document.querySelector('meta[name="csrf-token"]');
        if (meta && tok) meta.content = tok;
    };
    const ICON_OPTS = ['ecommerce', 'medical', 'restaurants', 'realestate', 'classifieds', 'schools', 'billing', 'mobile'];
    const PANELS = ['brand_hero', 'colors', 'marquee', 'services', 'how', 'contact_footer', 'pages', 'chat_leads', 'otp'];

    const state = {
        auth: !!boot.authenticated,
        site: boot.site,
        leads: [],
        pages: [],
        activeSec: 'brand_hero',
    };

    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    let toastTimer = null;
    function toast(msg) {
        const el = document.getElementById('admToast');
        const txt = document.getElementById('admToastMsg');
        if (!el || !txt) return;
        txt.textContent = msg;
        el.hidden = false;
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => { el.hidden = true; }, 3500);
    }

    async function api(url, opts = {}) {
        const res = await fetch(url, {
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': getCsrf(),
                ...(opts.headers || {}),
            },
            ...opts,
        });
        const data = await res.json().catch(() => ({}));
        if (res.status === 401) {
            if (/\/api\/admin\/login/.test(url) && data.message) throw new Error(data.message);   // wrong email/password: say so, not "sign in again"
            setAuth(false);
            throw new Error('Please sign in again.');
        }
        if (!res.ok) throw new Error(data.message || 'Request failed');
        return data;
    }

    function setAuth(ok) {
        state.auth = ok;
        if (!ok) location.reload();   // session ended: the server now renders the login only
    }

    // Login / Logout
    let loginStage2 = false;
    function loginStage(two) {
        loginStage2 = two;
        document.getElementById('loginStep1').classList.toggle('hidden', two);
        document.getElementById('loginStep2').classList.toggle('hidden', !two);
        document.getElementById('loginSubmit').firstChild.textContent = two ? 'Verify' : 'Sign in';
        if (two) document.getElementById('loginCode').focus(); else { document.getElementById('loginCode').value = ''; document.getElementById('loginPass').value = ''; }
    }
    document.getElementById('loginBack')?.addEventListener('click', () => { loginStage(false); document.getElementById('loginErr').classList.add('hidden'); });
    document.getElementById('admLoginForm')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const errEl = document.getElementById('loginErr');
        errEl.classList.add('hidden');
        try {
            const res = await api(loginStage2 ? '/api/admin/login/2fa' : '/api/admin/login', {
                method: 'POST',
                body: JSON.stringify(loginStage2
                    ? { code: document.getElementById('loginCode').value, remember: document.getElementById('loginRemember').checked }
                    : { email: document.getElementById('loginEmail').value, password: document.getElementById('loginPass').value }),
            });
            if (res.two_factor) { loginStage(true); return; }
            if (res.csrf_token) setCsrf(res.csrf_token);
            location.reload();   // the admin screen is rendered by the server only for a signed-in session
        } catch (err) {
            errEl.textContent = err.message;
            errEl.classList.remove('hidden');
            if (loginStage2 && /sign in/i.test(err.message)) loginStage(false);
        }
    });

    if (!boot.authenticated) return;   // visitors get the login form only, nothing else is wired

    function updateLeadBadges(count) {
        ['sideLeadsBadge', 'pillLeadsBadge'].forEach((id) => {
            const el = document.getElementById(id);
            if (!el) return;
            el.textContent = count;
            el.classList.toggle('hidden', !(count > 0));
        });
    }

    function switchSec(sec) {
        if (!PANELS.includes(sec)) sec = 'brand_hero';
        state.activeSec = sec;
        PANELS.forEach((p) => document.getElementById(`panel-${p}`)?.classList.toggle('hidden', p !== sec));

        document.querySelectorAll('.sec-pill').forEach((btn) => {
            const on = btn.dataset.sec === sec;
            btn.setAttribute('aria-selected', on ? 'true' : 'false');
            btn.classList.toggle('bg-blue', on);
            btn.classList.toggle('text-blueink', on);
            btn.classList.toggle('border', !on);
            btn.classList.toggle('border-line', !on);
            btn.classList.toggle('bg-paper', !on);
            btn.classList.toggle('text-ink', !on);
        });

        document.querySelectorAll('.mob-sec-btn').forEach((btn) => {
            const on = btn.dataset.sec === sec;
            btn.classList.toggle('bg-lav', on);
            btn.classList.toggle('text-bluetext', on);
            btn.classList.toggle('text-mute', !on);
        });
    }

    async function loadContent() {
        try {
            const res = await api('/api/admin/content');
            state.site = res.site;
            state.leads = res.leads || [];
            state.pages = res.pages || [];
            updateLeadBadges(res.new_leads_count || 0);
            hydrateForms();
            renderLeads();
            renderCustomPages();
        } catch (err) {
            toast(err.message);
        }
    }

    function hydrateForms() {
        const s = state.site;
        const b = s.brand || {};
        document.getElementById('bWordmark').value = b.wordmark || '';
        document.getElementById('bSubmark').value = b.submark || '';
        document.getElementById('bNavHiLabel').value = b.nav_highlight_label || '';
        document.getElementById('bNavHiUrl').value = b.nav_highlight_url || '';
        document.getElementById('bNavSrv').value = b.nav_services_label || '';
        document.getElementById('bNavHow').value = b.nav_how_label || '';
        document.getElementById('bNavCon').value = b.nav_contact_label || '';
        document.getElementById('bNavPartner').value = b.nav_partner_label || '';
        document.getElementById('bCtaLabel').value = b.login_cta_label || '';
        const dg = document.getElementById('bDoodle'); if (dg) dg.checked = b.doodle_gags !== false;
        renderBrandMedia();
        renderThemeEditor();
        renderSectionToggles();

        const h = s.hero || {};
        document.getElementById('hHeadline').value = h.headline || '';
        document.getElementById('hSubtitle').value = h.subtitle || '';
        document.getElementById('hCta1').value = h.primary_cta_label || '';
        document.getElementById('hCta2').value = h.secondary_cta_label || '';
        document.getElementById('hDrawLabel').value = h.drawing_label || '';
        document.getElementById('hDrawUrl').value = h.drawing_url || '';
        const hls = h.highlights || [];
        document.getElementById('hHl0').value = hls[0]?.text || '';
        document.getElementById('hHl1').value = hls[1]?.text || '';
        document.getElementById('hHl2').value = hls[2]?.text || '';
        document.getElementById('hHl3').value = hls[3]?.text || '';
        document.getElementById('hDrawPrice').value = h.mock_price || '';
        document.getElementById('hDrawProp').value = h.mock_property_price || '';

        const seo = s.seo || {};
        document.getElementById('sTitle').value = seo.title || '';
        document.getElementById('sDesc').value = seo.description || '';

        renderMarqueeEditor();
        renderServicesEditor();
        renderHowEditor();

        const c = s.contact_section || {};
        document.getElementById('cHeading').value = c.heading || '';
        document.getElementById('cSubtitle').value = c.subtitle || '';
        document.getElementById('cHindi').value = c.hindi_line || '';
        document.getElementById('cChatCta').value = c.chat_cta_label || '';
        document.getElementById('cEmail').value = c.email || '';
        document.getElementById('cPhone').value = c.phone || '';
        document.getElementById('cSupport').value = c.support_email || '';

        const f = s.footer_section || {};
        document.getElementById('fTagline').value = f.tagline || '';
        document.getElementById('fGiant').value = f.giant_wordmark || '';
        document.getElementById('fCopy').value = f.copyright || '';

        const ch = s.chat_section || {};
        document.getElementById('chTitle').value = ch.title || '';
        document.getElementById('chSub').value = ch.subtitle || '';
        document.getElementById('chGreet').value = ch.greeting || '';
        document.getElementById('chQuick').value = (ch.quick_replies || []).join(', ');
        document.getElementById('chReply').value = ch.auto_reply || '';
    }

    function renderMarqueeEditor() {
        const list = state.site.marquee_fields || [];
        document.getElementById('marqueeEditorList').innerHTML = list.map((item, idx) => `
            <div class="flex flex-wrap sm:flex-nowrap items-center gap-2.5 p-3 rounded-2xl border border-line bg-lav/25">
                <select data-mq-icon="${idx}" class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm font-medium text-ink">
                    ${ICON_OPTS.map((ic) => `<option value="${ic}" ${item.icon === ic ? 'selected' : ''}>${ic}</option>`).join('')}
                </select>
                <input data-mq-label="${idx}" value="${esc(item.label)}" placeholder="Industry name" class="flex-1 h-[42px] rounded-xl border border-line bg-paper px-3.5 text-sm font-semibold text-ink">
                <button type="button" data-mq-rm="${idx}" aria-label="Remove" class="w-10 h-10 rounded-xl border border-line bg-paper text-danger hover:bg-danger/10 grid place-items-center cursor-pointer shrink-0">
                    <i class="hgi-stroke hgi-delete-02 text-[18px]"></i>
                </button>
            </div>
        `).join('');
    }

    function renderServicesEditor() {
        const srv = state.site.services_section || { heading: 'What we build', items: [] };
        document.getElementById('srvHeading').value = srv.heading || '';
        document.getElementById('servicesEditorList').innerHTML = (srv.items || []).map((item, idx) => `
            <div class="rounded-2xl border border-line bg-lav/25 p-4 grid gap-3">
                <div class="text-xs font-semibold uppercase tracking-wider text-bluetext">Card ${idx + 1} · ${esc(item.key)}</div>
                <label class="grid gap-1 text-xs font-semibold text-mute">
                    <span>Title</span>
                    <input data-srv-title="${idx}" value="${esc(item.title)}" class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm font-semibold text-ink">
                </label>
                <label class="grid gap-1 text-xs font-semibold text-mute">
                    <span>Description</span>
                    <textarea data-srv-desc="${idx}" rows="3" class="rounded-xl border border-line bg-paper p-3 text-sm text-ink">${esc(item.description)}</textarea>
                </label>
                <label class="grid gap-1 text-xs font-semibold text-mute">
                    <span>Chips (comma separated)</span>
                    <input data-srv-chips="${idx}" value="${esc((item.chips || []).join(', '))}" class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink">
                </label>
            </div>
        `).join('');
    }

    function renderHowEditor() {
        const how = state.site.how_section || { steps: [] };
        document.getElementById('howHeading').value = how.heading || '';
        document.getElementById('howIntro').value = how.intro || '';
        document.getElementById('howSideTitle').value = how.side_title || '';
        document.getElementById('howSideBody').value = how.side_body || '';
        document.getElementById('howMediaUrl').value = how.media_url || '';
        document.getElementById('howMediaLabel').value = how.media_label || '';
        [0, 1].forEach((i) => {
            document.getElementById(`howCard${i}Title`).value = how.cards?.[i]?.title || '';
            document.getElementById(`howCard${i}Items`).value = (how.cards?.[i]?.items || []).join('\n');
        });
        document.getElementById('howStepsList').innerHTML = (how.steps || []).map((st, idx) => `
            <div class="rounded-2xl border border-line bg-lav/25 p-4 grid gap-2.5">
                <div class="text-xs font-semibold uppercase tracking-wider text-bluetext">Step ${idx + 1}</div>
                <input data-how-title="${idx}" value="${esc(st.title)}" placeholder="Step title" class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm font-semibold text-ink">
                <textarea data-how-desc="${idx}" rows="2" class="rounded-xl border border-line bg-paper p-3 text-sm text-ink">${esc(st.description)}</textarea>
            </div>
        `).join('');
    }

    function renderLeads() {
        const el = document.getElementById('leadsList');
        renderPaginated(
            'chat_leads',
            state.leads || [],
            el,
            (lead) => {
                const dt = new Date(lead.created_at).toLocaleString('en-IN', { day: 'numeric', month: 'short', hour: 'numeric', minute: '2-digit' });
                const badge = lead.status === 'new'
                    ? `<span class="px-2.5 py-0.5 rounded-full bg-blue/10 text-bluetext text-xs font-semibold">New</span>`
                    : `<span class="px-2.5 py-0.5 rounded-full bg-lav text-mute text-xs font-semibold">${esc(lead.status)}</span>`;
                return `
                    <div class="py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2 mb-1">${badge}<span class="text-xs text-mute">${esc(dt)}</span></div>
                            <p class="text-sm font-medium text-ink">${esc(lead.message)}</p>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            ${lead.status === 'new' ? `<button type="button" data-lead-read="${lead.id}" class="min-h-[36px] px-3 rounded-full border border-line bg-paper text-xs font-medium hover:border-blue cursor-pointer">Mark Read</button>` : ''}
                            <button type="button" data-lead-del="${lead.id}" aria-label="Delete lead" class="w-9 h-9 rounded-full border border-line bg-paper text-danger hover:bg-danger/10 grid place-items-center cursor-pointer">
                                <i class="hgi-stroke hgi-delete-02 text-[17px]"></i>
                            </button>
                        </div>
                    </div>
                `;
            },
            `<p class="py-8 text-center text-sm text-mute">No visitor chat messages yet.</p>`,
        );
    }

    async function saveSection(section, data) {
        try {
            const res = await api(`/api/admin/content/${section}`, {
                method: 'PUT',
                body: JSON.stringify({ data }),
            });
            state.site = res.site;
            toast(res.message);
        } catch (err) {
            toast(err.message);
        }
    }

    // Event bindings
    document.addEventListener('click', async (e) => {
        const secBtn = e.target.closest('[data-sec]');
        if (secBtn) {
            switchSec(secBtn.dataset.sec);
            return;
        }
        const rmMq = e.target.closest('[data-mq-rm]');
        if (rmMq) {
            state.site.marquee_fields.splice(Number(rmMq.dataset.mqRm), 1);
            renderMarqueeEditor();
            return;
        }
        const readLead = e.target.closest('[data-lead-read]');
        if (readLead) {
            try {
                const res = await api(`/api/admin/leads/${readLead.dataset.leadRead}`, {
                    method: 'PATCH',
                    body: JSON.stringify({ status: 'read' }),
                });
                const idx = state.leads.findIndex((l) => l.id === Number(readLead.dataset.leadRead));
                if (idx >= 0) state.leads[idx] = res.lead;
                updateLeadBadges(res.new_leads_count);
                renderLeads();
                toast(res.message);
            } catch (err) { toast(err.message); }
            return;
        }
        const delLead = e.target.closest('[data-lead-del]');
        if (delLead) {
            try {
                const res = await api(`/api/admin/leads/${delLead.dataset.leadDel}`, { method: 'DELETE' });
                state.leads = state.leads.filter((l) => l.id !== Number(delLead.dataset.leadDel));
                updateLeadBadges(res.new_leads_count);
                renderLeads();
                toast(res.message);
            } catch (err) { toast(err.message); }
        }
    });

    async function doLogout() {
        try {
            const res = await api('/api/admin/logout', { method: 'POST' });
            if (res.csrf_token) setCsrf(res.csrf_token);
            setAuth(false);
            toast('Logged out');
        } catch (err) { toast(err.message); }
    }
    document.addEventListener('click', (e) => {
        document.querySelectorAll('details[data-adm-menu][open]').forEach((d) => { if (!d.contains(e.target) || e.target.closest('button')) d.open = false; });
        if (e.target.closest('[data-adm-logout]')) doLogout();
    });

    // ---- Logo slogan card: draft values live in sg; the preview uses the uploaded header logo and the same markup as the site ----
    const SG_DEF = { show: true, position: 'below', align: 'left', px: 11, text: 'Systems' };
    let sg = { ...SG_DEF };
    function renderSlogan(fromBrand) {
        if (!document.getElementById('sgText')) return;
        const b = state.site.brand || {};
        if (fromBrand) {
            const legacy = { S: 11, M: 13 }[b.slogan_size];
            sg = { text: b.slogan_text ?? b.submark ?? 'Systems', show: b.slogan_show !== false && b.slogan_show !== 'false', position: b.slogan_position === 'above' ? 'above' : 'below', align: ['left', 'center', 'right'].includes(b.slogan_align) ? b.slogan_align : 'left', px: Number(b.slogan_px ?? legacy ?? 11) };
            document.getElementById('sgText').value = sg.text;
        }
        document.getElementById('sgShow').checked = sg.show;
        document.getElementById('sgPx').value = sg.px;
        document.getElementById('sgPxLabel').textContent = sg.px + 'px';
        for (const k of ['position', 'align']) {
            document.querySelectorAll(`[data-sg-${k}]`).forEach((btn) => {
                const on = btn.dataset['sg' + k[0].toUpperCase() + k.slice(1)] === sg[k];
                btn.classList.toggle('bg-blue', on); btn.classList.toggle('text-blueink', on); btn.classList.toggle('border-blue', on);
            });
        }
        const h = Math.min(Number(b.logo_height || 36), 44);
        const logo = b.logo_url
            ? `<img src="${esc(b.logo_url)}" alt="" style="height:${h}px;max-width:100%" class="w-auto object-contain self-start">`
            : `<span class="font-logo tracking-[0.02em] text-blue self-start" style="font-size:27px">${esc(b.wordmark || 'AMBONS')}</span>`;
        const sl = sg.show && sg.text.trim() ? `<span class="font-display" style="display:block;width:0;min-width:100%;text-align:${sg.align};font-size:${sg.px}px;line-height:1.2;font-weight:500;letter-spacing:0.06em;color:var(--ink);white-space:nowrap;overflow:hidden;text-overflow:ellipsis">${esc(sg.text)}</span>` : '';
        document.getElementById('sgPreview').innerHTML = `<span class="inline-flex flex-col leading-none max-w-full" style="gap:3px">${sg.position === 'above' ? sl : ''}${logo}${sg.position === 'below' ? sl : ''}</span>`;
    }
    document.getElementById('panel-brand_hero')?.addEventListener('click', (e) => {
        for (const k of ['position', 'align']) {
            const btn = e.target.closest(`[data-sg-${k}]`);
            if (btn) { sg[k] = btn.dataset['sg' + k[0].toUpperCase() + k.slice(1)]; renderSlogan(false); return; }
        }
    });
    document.getElementById('sgText')?.addEventListener('input', (e) => { sg.text = e.target.value; renderSlogan(false); });
    document.getElementById('sgShow')?.addEventListener('change', (e) => { sg.show = e.target.checked; renderSlogan(false); });
    document.getElementById('sgPx')?.addEventListener('input', (e) => { sg.px = Number(e.target.value); renderSlogan(false); });
    document.getElementById('sgSave')?.addEventListener('click', () => {
        const { slogan_size, slogan_color, slogan_spacing, ...brand } = state.site.brand || {};
        saveSection('brand', { ...brand, slogan_text: sg.text.trim(), slogan_show: sg.show, slogan_position: sg.position, slogan_align: sg.align, slogan_px: sg.px })
            .then(() => { renderSlogan(true); const f = document.getElementById('liveSitePreviewFrame'); if (f) f.src = '/?preview=' + Date.now(); });
    });

    function paintLoginMob(px) {
        const lbl = document.getElementById('loginLogoMobLabel'); if (lbl) lbl.textContent = `${px}px`;
        const box = document.getElementById('loginLogoMobPreview'); if (!box) return;
        const u = (state.site.brand || {}).login_logo_url || '';
        box.innerHTML = u ? `<img src="${esc(u)}" alt="" style="height:${px}px;max-width:100%" class="w-auto object-contain" data-px="${px}">` : `<span class="font-logo tracking-[0.02em] text-ink" style="font-size:clamp(22px,7vw,30px)">AMBONS</span>`;
        const im = box.querySelector('img'); if (im) im.style.height = `${px}px`;
    }

    function renderBrandMedia() {
        renderSlogan(true);
        const b = state.site.brand || {};
        const logoUrl = b.logo_url || '';
        const logoH = Number(b.logo_height || 36);
        const footerLogoUrl = b.footer_logo_url || '';
        const footerLogoH = Number(b.footer_logo_height || logoH || 36);
        const favUrl = b.favicon_url || '';

        const slider = document.getElementById('bLogoHeight');
        const sizeLbl = document.getElementById('logoSizeLabel');
        if (slider) slider.value = logoH;
        if (sizeLbl) sizeLbl.textContent = `${logoH}px`;

        const fSlider = document.getElementById('bFooterLogoHeight');
        const fSizeLbl = document.getElementById('footerLogoSizeLabel');
        if (fSlider) fSlider.value = footerLogoH;
        if (fSizeLbl) fSizeLbl.textContent = `${footerLogoH}px`;

        const logoBox = document.getElementById('logoPreviewBox');
        const rmLogo = document.getElementById('removeLogoBtn');
        if (logoBox) {
            logoBox.innerHTML = logoUrl
                ? `<img id="logoPreviewImg" src="${esc(logoUrl)}" alt="Brand logo" style="height:${logoH}px" class="w-auto max-w-full object-contain">`
                : `<span class="text-xs text-mute text-center">Using text wordmark (PNG / SVG / WebP)</span>`;
        }
        if (rmLogo) rmLogo.classList.toggle('hidden', !logoUrl);

        const fLogoBox = document.getElementById('footerLogoPreviewBox');
        const rmFLogo = document.getElementById('removeFooterLogoBtn');
        if (fLogoBox) {
            fLogoBox.innerHTML = footerLogoUrl
                ? `<img id="footerLogoPreviewImg" src="${esc(footerLogoUrl)}" alt="Footer logo" style="height:${footerLogoH}px" class="w-auto max-w-full object-contain">`
                : `<span class="text-xs text-footerink/60 text-center">Falls back to main logo if empty</span>`;
        }
        if (rmFLogo) rmFLogo.classList.toggle('hidden', !footerLogoUrl);

        const loginUrl = b.login_logo_url || '';
        const loginBox = document.getElementById('loginLogoPreviewBox');
        if (loginBox) {
            loginBox.innerHTML = loginUrl
                ? `<img src="${esc(loginUrl)}" alt="Login page logo" style="height:44px" class="w-auto max-w-full object-contain">`
                : `<span class="text-xs text-mute text-center">Using the text Ambons Systems (PNG / SVG / WebP, light background)</span>`;
        }
        document.getElementById('removeLoginLogoBtn')?.classList.toggle('hidden', !loginUrl);
        const mobH = Number(b.login_logo_mobile_height || 28);
        const mobSl = document.getElementById('loginLogoMobH');
        if (mobSl) mobSl.value = mobH;
        paintLoginMob(mobH);

        const favBox = document.getElementById('faviconPreviewBox');
        const rmFav = document.getElementById('removeFaviconBtn');
        if (favBox) {
            favBox.innerHTML = favUrl
                ? `<img src="${esc(favUrl)}" alt="Favicon" class="w-16 h-16 object-contain"><img src="${esc(favUrl)}" alt="" class="w-8 h-8 object-contain">`
                : `<span class="text-xs text-mute">No custom favicon uploaded yet</span>`;
        }
        if (rmFav) rmFav.classList.toggle('hidden', !favUrl);

        // Live sync Admin Sidebar, Mobile Topbar & Browser Favicon
        const sideBrand = document.getElementById('admSideBrand');
        if (sideBrand) {
            sideBrand.innerHTML = logoUrl
                ? `<img src="${esc(logoUrl)}" alt="Logo" style="height:${Math.min(48, logoH)}px" class="w-auto max-w-[180px] object-contain object-left">`
                : `<span class="font-logo text-[25px] tracking-[0.02em] text-blue">${esc(b.wordmark || 'AMBONS')}</span><span class="font-display font-semibold text-[12px] text-ink tracking-[0.04em] mt-[3px]">Admin Panel</span>`;
        }
        const mobBrand = document.getElementById('admMobBrand');
        if (mobBrand) {
            mobBrand.innerHTML = logoUrl
                ? `<img src="${esc(logoUrl)}" alt="Logo" style="height:${Math.min(36, logoH)}px" class="w-auto max-w-[150px] object-contain object-left">`
                : `<span class="font-logo text-[22px] text-blue">${esc(b.wordmark || 'AMBONS')}</span><span class="font-display font-semibold text-[11px] text-ink">Admin Panel</span>`;
        }
        const favLink = document.getElementById('admFaviconLink');
        if (favLink && favUrl) favLink.setAttribute('href', favUrl);
    }

    async function uploadBrandFile(type, file) {
        if (!file) return;
        const fd = new FormData();
        fd.append('type', type);
        fd.append('file', file);
        try {
            const res = await fetch('/api/admin/media', {
                method: 'POST',
                credentials: 'same-origin',
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': getCsrf() },
                body: fd,
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok) throw new Error(data.message || 'Upload failed');
            state.site = data.site;
            renderBrandMedia();
        renderThemeEditor();
        renderSectionToggles();
            toast(data.message);
        } catch (err) {
            toast(err.message);
        }
    }

    async function removeBrandFile(type) {
        try {
            const res = await api(`/api/admin/media/${type}`, { method: 'DELETE' });
            state.site = res.site;
            renderBrandMedia();
        renderThemeEditor();
        renderSectionToggles();
            toast(res.message);
        } catch (err) {
            toast(err.message);
        }
    }

    function renderThemeEditor() {
        const t = { ...DEFAULT_THEME, ...(state.site.theme || {}) };
        document.querySelectorAll('[data-theme-key]').forEach((inp) => {
            const k = inp.dataset.themeKey;
            inp.value = t[k] || DEFAULT_THEME[k];
            const hex = document.querySelector(`[data-theme-hex="${k}"]`);
            if (hex) hex.textContent = inp.value;
        });

        const grid = document.getElementById('colorPresetsGrid');
        if (grid) {
            grid.innerHTML = THEME_PRESETS.map((p, idx) => `
                <button type="button" data-theme-preset="${idx}" class="rounded-2xl border border-line bg-paper p-2.5 text-left grid gap-2 hover:border-blue cursor-pointer transition-colors">
                    <div class="flex h-6 rounded-lg overflow-hidden border border-line/50">
                        <span class="flex-1" style="background:${p.blue}"></span>
                        <span class="flex-1" style="background:${p.lav}"></span>
                        <span class="flex-1" style="background:${p.ink}"></span>
                        <span class="flex-1" style="background:${p.night}"></span>
                    </div>
                    <b class="text-xs font-display font-semibold text-ink">${esc(p.name)}</b>
                </button>
            `).join('');
        }
        syncThemePreview();
    }

    function readThemeInputs() {
        const out = { ...DEFAULT_THEME };
        document.querySelectorAll('[data-theme-key]').forEach((inp) => {
            out[inp.dataset.themeKey] = inp.value;
        });
        return out;
    }

    function syncThemePreview() {
        const t = readThemeInputs();
        Object.entries(t).forEach(([k, v]) => {
            const hex = document.querySelector(`[data-theme-hex="${k}"]`);
            if (hex) hex.textContent = v;
        });

        // Push live CSS variables straight into the real website iframe (zero reload!)
        const frame = document.getElementById('liveSitePreviewFrame');
        try {
            const doc = frame?.contentDocument;
            if (doc?.documentElement) {
                // The site stylesheet declares these variables with !important, so the live override must be !important too.
                const s = doc.documentElement.style;
                const map = { blue: '--blue', blue_ink: '--blue-ink', blue_text: '--blue-text', paper: '--paper', ink: '--ink', mute: '--mute', lav: '--lav', line: '--line', grid: '--grid', night: '--night', footer_ink: '--footer-ink' };
                Object.entries(map).forEach(([k, v]) => s.setProperty(v, t[k], 'important'));
            }
        } catch {
            // ignore cross-origin if any
        }
    }

    document.getElementById('liveSitePreviewFrame')?.addEventListener('load', syncThemePreview);
    document.getElementById('reloadPreviewBtn')?.addEventListener('click', () => {
        const frame = document.getElementById('liveSitePreviewFrame');
        if (frame) frame.src = '/?preview=' + Date.now();
    });

    document.addEventListener('click', (e) => {
        const modeBtn = e.target.closest('[data-preview-mode]');
        if (modeBtn) {
            const mode = modeBtn.dataset.previewMode;
            const frame = document.getElementById('liveSitePreviewFrame');
            if (frame) {
                frame.style.width = mode === 'mobile' ? '375px' : '100%';
            }
            document.querySelectorAll('.pv-mode-btn').forEach((b) => {
                const on = b.dataset.previewMode === mode;
                b.classList.toggle('bg-blue', on);
                b.classList.toggle('text-blueink', on);
                b.classList.toggle('border', !on);
                b.classList.toggle('border-line', !on);
                b.classList.toggle('bg-paper', !on);
                b.classList.toggle('text-ink', !on);
            });
        }
    });

    let colorAutoSaveTimer = null;
    function queueColorAutoSave() {
        clearTimeout(colorAutoSaveTimer);
        colorAutoSaveTimer = setTimeout(() => {
            saveSection('theme', readThemeInputs());
        }, 450);
    }

    document.addEventListener('input', (e) => {
        if (e.target.matches('[data-theme-key]')) {
            syncThemePreview();
            queueColorAutoSave();
        }
    });

    document.addEventListener('click', (e) => {
        const pr = e.target.closest('[data-theme-preset]');
        if (pr) {
            const p = THEME_PRESETS[Number(pr.dataset.themePreset)];
            if (p) {
                Object.keys(DEFAULT_THEME).forEach((k) => {
                    const inp = document.querySelector(`[data-theme-key="${k}"]`);
                    if (inp) inp.value = p[k];
                });
                syncThemePreview();
                saveSection('theme', readThemeInputs());
            }
        }
    });

    document.getElementById('resetColorsBtn')?.addEventListener('click', () => {
        Object.keys(DEFAULT_THEME).forEach((k) => {
            const inp = document.querySelector(`[data-theme-key="${k}"]`);
            if (inp) inp.value = DEFAULT_THEME[k];
        });
        syncThemePreview();
        saveSection('theme', { ...DEFAULT_THEME });
    });

    document.getElementById('saveColorsBtn')?.addEventListener('click', () => {
        saveSection('theme', readThemeInputs());
    });
    document.getElementById('saveColorsTopBtn')?.addEventListener('click', () => {
        saveSection('theme', readThemeInputs());
    });

    function renderSectionToggles() {
        const secs = state.site.brand?.sections || {};
        document.querySelectorAll('[data-sec-toggle]').forEach((chk) => {
            const k = chk.dataset.secToggle;
            chk.checked = k in secs ? !!secs[k] : true;
        });
    }

    document.addEventListener('change', (e) => {
        if (e.target.matches('[data-sec-toggle]')) {
            const sections = {};
            document.querySelectorAll('[data-sec-toggle]').forEach((chk) => {
                sections[chk.dataset.secToggle] = chk.checked;
            });
            saveSection('brand', {
                ...(state.site.brand || {}),
                sections,
            }).then(() => {
                const frame = document.getElementById('liveSitePreviewFrame');
                if (frame) frame.src = '/?preview=' + Date.now();
            });
        }
    });

    // Save Brand
    document.getElementById('formBrand')?.addEventListener('submit', (e) => {
        e.preventDefault();
        saveSection('brand', {
            ...(state.site.brand || {}),
            wordmark: document.getElementById('bWordmark').value.trim(),
            submark: document.getElementById('bSubmark').value.trim(),
            nav_highlight_label: document.getElementById('bNavHiLabel').value.trim(),
            nav_highlight_url: document.getElementById('bNavHiUrl').value.trim() || '/#services',
            nav_services_label: document.getElementById('bNavSrv').value.trim(),
            nav_how_label: document.getElementById('bNavHow').value.trim(),
            nav_contact_label: document.getElementById('bNavCon').value.trim(),
            nav_partner_label: document.getElementById('bNavPartner').value.trim(),
            login_cta_label: document.getElementById('bCtaLabel').value.trim(),
            doodle_gags: document.getElementById('bDoodle')?.checked !== false,
        }).then(() => renderBrandMedia());
    });

    document.getElementById('bDoodle')?.addEventListener('change', (e) => saveSection('brand', { ...(state.site.brand || {}), doodle_gags: e.target.checked }));


    // ---- Two-factor (authenticator app) ----
    const tfa = (() => {
        const $ = (id) => document.getElementById(id);
        let st = null;
        let key = '';
        const msg = (t) => { const m = $('tfaMsg'); if (!m) return; m.textContent = t || ''; m.classList.toggle('hidden', !t); };
        const pass = () => $('tfaPass').value;
        const post = (path, body = {}) => api(`/api/admin/2fa${path}`, { method: 'POST', body: JSON.stringify(body) });
        function paint(s) {
            st = s;
            $('tfaChoice').classList.add('hidden');
            const on = s.enabled && s.configured;
            $('tfaToggle').checked = on || (s.pending_setup && !$('tfaSetup').classList.contains('hidden'));
            $('tfaState').textContent = on ? `On. ${s.recovery_left} backup codes left, ${s.trusted_devices} trusted device(s).` : s.configured ? 'Off. Your authenticator is kept, so you can switch it back on.' : s.pending_setup ? 'Setup started, not confirmed yet.' : 'Off.';
            $('tfaActions').classList.toggle('hidden', !s.configured);
            $('tfaPassRow').classList.toggle('hidden', !on);
            if (s.configured) $('tfaSetup').classList.add('hidden');
        }
        async function showSetup() {
            const r = await post('/setup');
            const qr = (await import('qrcode-generator')).default(0, 'M'); qr.addData(r.uri); qr.make();
            $('tfaQr').innerHTML = qr.createSvgTag({ cellSize: 4, margin: 0, scalable: true });
            key = r.secret.replace(/(.{4})/g, '$1 ').trim();
            $('tfaSetup').classList.remove('hidden'); $('tfaCode').value = ''; paint(r);
        }
        const run = async (fn) => { msg(''); try { await fn(); } catch (e) { msg(e.message); } };
        async function load() { if (!$('tfaBox')) return; $('tfaSetup').classList.add('hidden'); $('tfaCodes').classList.add('hidden'); $('tfaKey').textContent = ''; msg(''); try { paint(await api('/api/admin/2fa')); } catch (e) { $('tfaState').textContent = ''; } }
        document.addEventListener('keydown', (e) => { if (e.key === 'Enter' && e.target.closest?.('#tfaBox')) { e.preventDefault(); if (e.target.id === 'tfaCode') $('tfaConfirm').click(); } });
        $('tfaToggle')?.addEventListener('change', (e) => run(async () => {
            if (e.target.checked) {
                if (st.configured) $('tfaChoice').classList.remove('hidden'); else await showSetup();
            } else if (st.enabled && st.configured) { paint(await post('/disable')); toast('Two-factor turned off'); }
            else { $('tfaSetup').classList.add('hidden'); paint(st); }
            $('tfaCodes').classList.add('hidden');
        }).finally(() => { if (st) $('tfaToggle').checked = (st.enabled && st.configured) || !$('tfaSetup').classList.contains('hidden') || !$('tfaChoice').classList.contains('hidden'); }));
        $('tfaKeep')?.addEventListener('click', () => run(async () => { paint(await post('/enable')); toast('Two-factor is on'); }));
        $('tfaFresh')?.addEventListener('click', () => run(async () => { paint(await post('/reset')); await showSetup(); }));
        $('tfaConfirm')?.addEventListener('click', () => run(async () => {
            const r = await post('/confirm', { code: $('tfaCode').value });
            $('tfaSetup').classList.add('hidden'); $('tfaKey').textContent = key; $('tfaCodesList').textContent = r.recovery_codes.join('\n'); $('tfaCodes').classList.remove('hidden'); paint(r); toast('Two-factor is on');
        }));
        $('tfaNewCodes')?.addEventListener('click', () => run(async () => { const r = await post('/recovery', { password: pass() }); $('tfaCodesList').textContent = r.recovery_codes.join('\n'); $('tfaCodes').classList.remove('hidden'); paint(r); }));
        $('tfaForget')?.addEventListener('click', () => run(async () => { paint(await post('/devices/forget')); toast('Trusted devices forgotten'); }));
        $('tfaReset')?.addEventListener('click', () => run(async () => { if (!confirm('Reset the authenticator? The old one stops working and you must scan a new code.')) return; paint(await post('/reset', { password: pass() })); $('tfaPass').value = ''; toast('Authenticator reset'); }));
        document.addEventListener('click', (e) => {
            const open = e.target.closest('[data-open-modal="adminProfileModal"]');
            if (!open) return;
            load(); loadLimits();
            setTimeout(() => { $('admProfileScroll').scrollTop = open.hasAttribute('data-adm-settings') ? $('admLoginSection').offsetTop - $('admProfileScroll').offsetTop : 0; }, 50);
        });
        const paintLimits = (d) => { $('limitAdmin').value = d.admin; $('limitStore').value = d.store; $('limitPartner').value = d.partner; };
        const loadLimits = async () => { try { paintLimits(await api('/api/admin/login-limits')); } catch (e) { /* signed out */ } };
        $('limitSave')?.addEventListener('click', async () => {
            const m = $('limitMsg'); m.classList.add('hidden');
            try { paintLimits(await api('/api/admin/login-limits', { method: 'PUT', body: JSON.stringify({ admin: +$('limitAdmin').value, store: +$('limitStore').value, partner: +$('limitPartner').value }) })); toast('Limits saved'); }
            catch (e) { m.textContent = e.message; m.classList.remove('hidden'); }
        });
        return { load };
    })();

    // Logo & Favicon Upload / Resize / Remove listeners
    document.getElementById('uploadLogoBtn')?.addEventListener('click', () => document.getElementById('logoFileInput').click());
    document.getElementById('logoFileInput')?.addEventListener('change', (e) => {
        const f = e.target.files?.[0];
        e.target.value = '';
        uploadBrandFile('logo', f);
    });
    document.getElementById('removeLogoBtn')?.addEventListener('click', () => removeBrandFile('logo'));

    document.getElementById('uploadLoginLogoBtn')?.addEventListener('click', () => document.getElementById('loginLogoFileInput').click());
    document.getElementById('loginLogoFileInput')?.addEventListener('change', (e) => {
        const f = e.target.files?.[0];
        e.target.value = '';
        uploadBrandFile('login_logo', f);
    });
    document.getElementById('removeLoginLogoBtn')?.addEventListener('click', () => removeBrandFile('login_logo'));

    document.getElementById('loginLogoMobH')?.addEventListener('input', (e) => paintLoginMob(Number(e.target.value)));
    document.getElementById('saveLoginLogoMobBtn')?.addEventListener('click', () => {
        saveSection('brand', { ...(state.site.brand || {}), login_logo_mobile_height: Number(document.getElementById('loginLogoMobH').value || 28) }).then(() => renderBrandMedia());
    });

    document.getElementById('uploadFaviconBtn')?.addEventListener('click', () => document.getElementById('faviconFileInput').click());
    document.getElementById('faviconFileInput')?.addEventListener('change', (e) => {
        const f = e.target.files?.[0];
        e.target.value = '';
        uploadBrandFile('favicon', f);
    });
    document.getElementById('removeFaviconBtn')?.addEventListener('click', () => removeBrandFile('favicon'));

    document.getElementById('bLogoHeight')?.addEventListener('input', (e) => {
        const px = Number(e.target.value);
        document.getElementById('logoSizeLabel').textContent = `${px}px`;
        const prev = document.getElementById('logoPreviewImg');
        if (prev) prev.style.height = `${px}px`;
    });

    document.getElementById('saveLogoSizeBtn')?.addEventListener('click', () => {
        const px = Number(document.getElementById('bLogoHeight').value || 36);
        saveSection('brand', {
            ...(state.site.brand || {}),
            logo_height: px,
        }).then(() => renderBrandMedia());
    });

    // Separate Footer Logo Upload / Resize / Remove listeners
    document.getElementById('uploadFooterLogoBtn')?.addEventListener('click', () => document.getElementById('footerLogoFileInput').click());
    document.getElementById('footerLogoFileInput')?.addEventListener('change', (e) => {
        const f = e.target.files?.[0];
        e.target.value = '';
        uploadBrandFile('footer_logo', f);
    });
    document.getElementById('removeFooterLogoBtn')?.addEventListener('click', () => removeBrandFile('footer_logo'));

    document.getElementById('bFooterLogoHeight')?.addEventListener('input', (e) => {
        const px = Number(e.target.value);
        document.getElementById('footerLogoSizeLabel').textContent = `${px}px`;
        const prev = document.getElementById('footerLogoPreviewImg');
        if (prev) prev.style.height = `${px}px`;
    });

    document.getElementById('saveFooterLogoSizeBtn')?.addEventListener('click', () => {
        const px = Number(document.getElementById('bFooterLogoHeight').value || 36);
        saveSection('brand', {
            ...(state.site.brand || {}),
            footer_logo_height: px,
        }).then(() => renderBrandMedia());
    });

    // Save Hero
    document.getElementById('formHero')?.addEventListener('submit', (e) => {
        e.preventDefault();
        saveSection('hero', {
            headline: document.getElementById('hHeadline').value.trim(),
            subtitle: document.getElementById('hSubtitle').value.trim(),
            primary_cta_label: document.getElementById('hCta1').value.trim(),
            primary_cta_url: '#contact',
            secondary_cta_label: document.getElementById('hCta2').value.trim(),
            secondary_cta_url: '#services',
            drawing_label: document.getElementById('hDrawLabel').value.trim(),
            drawing_url: document.getElementById('hDrawUrl').value.trim(),
            mock_price: document.getElementById('hDrawPrice').value.trim(),
            mock_property_price: document.getElementById('hDrawProp').value.trim(),
            highlights: [
                { icon: 'clock', text: document.getElementById('hHl0').value.trim() },
                { icon: 'support', text: document.getElementById('hHl1').value.trim() },
                { icon: 'user', text: document.getElementById('hHl2').value.trim() },
                { icon: 'tag', text: document.getElementById('hHl3').value.trim() },
            ].filter((x) => x.text),
        });
    });

    // Save SEO
    document.getElementById('formSeo')?.addEventListener('submit', (e) => {
        e.preventDefault();
        saveSection('seo', {
            ...(state.site.seo || {}),
            title: document.getElementById('sTitle').value.trim(),
            description: document.getElementById('sDesc').value.trim(),
        });
    });

    // Marquee Add + Save
    document.getElementById('addMarqueeBtn')?.addEventListener('click', () => {
        state.site.marquee_fields = state.site.marquee_fields || [];
        state.site.marquee_fields.push({ icon: 'ecommerce', label: 'New industry' });
        renderMarqueeEditor();
    });
    document.getElementById('saveMarqueeBtn')?.addEventListener('click', () => {
        const items = [...document.querySelectorAll('[data-mq-label]')].map((inp, idx) => ({
            icon: document.querySelector(`[data-mq-icon="${idx}"]`)?.value || 'ecommerce',
            label: inp.value.trim(),
        })).filter((x) => x.label);
        saveSection('marquee_fields', items);
    });

    // Save Services
    document.getElementById('saveServicesBtn')?.addEventListener('click', () => {
        const orig = state.site.services_section?.items || [];
        const items = orig.map((item, idx) => ({
            key: item.key,
            title: document.querySelector(`[data-srv-title="${idx}"]`)?.value.trim() || item.title,
            description: document.querySelector(`[data-srv-desc="${idx}"]`)?.value.trim() || '',
            chips: (document.querySelector(`[data-srv-chips="${idx}"]`)?.value || '')
                .split(',')
                .map((x) => x.trim())
                .filter(Boolean),
        }));
        saveSection('services_section', {
            heading: document.getElementById('srvHeading').value.trim(),
            items,
        });
    });

    // Save How We Work
    document.getElementById('saveHowBtn')?.addEventListener('click', () => {
        const orig = state.site.how_section?.steps || [];
        const steps = orig.map((st, idx) => ({
            icon: st.icon,
            title: document.querySelector(`[data-how-title="${idx}"]`)?.value.trim() || st.title,
            description: document.querySelector(`[data-how-desc="${idx}"]`)?.value.trim() || '',
        }));
        saveSection('how_section', {
            heading: document.getElementById('howHeading').value.trim(),
            intro: document.getElementById('howIntro').value.trim(),
            steps,
            side_title: document.getElementById('howSideTitle').value.trim(),
            side_body: document.getElementById('howSideBody').value.trim(),
            media_url: document.getElementById('howMediaUrl').value.trim(),
            media_label: document.getElementById('howMediaLabel').value.trim(),
            cards: [0, 1].map((i) => ({
                title: document.getElementById(`howCard${i}Title`).value.trim(),
                items: document.getElementById(`howCard${i}Items`).value.split('\n').map((x) => x.trim()).filter(Boolean),
            })).filter((c) => c.title),
        });
    });

    // Save Contact
    document.getElementById('formContact')?.addEventListener('submit', (e) => {
        e.preventDefault();
        saveSection('contact_section', {
            ...(state.site.contact_section || {}),
            heading: document.getElementById('cHeading').value.trim(),
            subtitle: document.getElementById('cSubtitle').value.trim(),
            hindi_line: document.getElementById('cHindi').value.trim(),
            chat_cta_label: document.getElementById('cChatCta').value.trim(),
            email: document.getElementById('cEmail').value.trim(),
            phone: document.getElementById('cPhone').value.trim(),
            support_email: document.getElementById('cSupport').value.trim(),
        });
    });

    function renderCustomPages() {
        const el = document.getElementById('customPagesList');
        if (!el) return;
        renderPaginated(
            'custom_pages',
            state.pages || [],
            el,
            (p) => `
                <div class="py-3.5 flex items-start justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2 flex-wrap mb-0.5">
                            <b class="text-sm text-ink">${esc(p.title)}</b>
                            <span class="px-2 py-0.5 rounded-full bg-lav text-bluetext text-[11px] font-semibold">${p.footer_column === 'company' ? 'Company' : 'Legal & Play'}</span>
                        </div>
                        <a href="/${esc(p.slug)}" target="_blank" class="text-xs font-mono text-bluetext underline">/${esc(p.slug)}</a>
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0">
                        <button type="button" data-pg-toggle="${p.id}" data-active="${p.is_active ? '0' : '1'}" class="min-h-[30px] px-2.5 rounded-full border border-line text-[11px] font-medium cursor-pointer ${p.is_active ? 'bg-lav text-bluetext' : 'bg-paper text-mute'}">${p.is_active ? 'Live' : 'Hidden'}</button>
                        <button type="button" data-pg-edit="${p.id}" class="w-8 h-8 rounded-full border border-line grid place-items-center cursor-pointer"><i class="hgi-stroke hgi-pencil-edit-01 text-[15px]"></i></button>
                        <button type="button" data-pg-del="${p.id}" class="w-8 h-8 rounded-full border border-line text-danger grid place-items-center cursor-pointer"><i class="hgi-stroke hgi-delete-02 text-[15px]"></i></button>
                    </div>
                </div>
            `,
            `<p class="py-6 text-center text-xs text-mute">No pages yet.</p>`,
        );
    }

    document.getElementById('pgClearBtn')?.addEventListener('click', () => {
        document.getElementById('formCustomPage').reset();
        document.getElementById('pgId').value = '';
    });

    document.getElementById('formCustomPage')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            const res = await api('/api/admin/pages', {
                method: 'POST',
                body: JSON.stringify({
                    id: document.getElementById('pgId').value || null,
                    title: document.getElementById('pgTitle').value.trim(),
                    slug: document.getElementById('pgSlug').value.trim(),
                    footer_column: document.getElementById('pgCol').value,
                    content: document.getElementById('pgContent').value.trim(),
                    meta_title: document.getElementById('pgMetaTitle').value.trim(),
                    meta_description: document.getElementById('pgMetaDesc').value.trim(),
                    show_in_footer: document.getElementById('pgShowFooter').checked,
                    is_active: document.getElementById('pgActive').checked,
                }),
            });
            state.pages = res.pages || [];
            document.getElementById('formCustomPage').reset();
            document.getElementById('pgId').value = '';
            renderCustomPages();
            toast(res.message);
        } catch (err) { toast(err.message); }
    });

    document.addEventListener('click', async (e) => {
        const ed = e.target.closest('[data-pg-edit]');
        if (ed) {
            const p = state.pages.find((x) => x.id === Number(ed.dataset.pgEdit));
            if (p) {
                document.getElementById('pgId').value = p.id;
                document.getElementById('pgTitle').value = p.title;
                document.getElementById('pgSlug').value = p.slug;
                document.getElementById('pgCol').value = p.footer_column || 'legal';
                document.getElementById('pgContent').value = p.content || '';
                document.getElementById('pgMetaTitle').value = p.meta_title || '';
                document.getElementById('pgMetaDesc').value = p.meta_description || '';
                document.getElementById('pgShowFooter').checked = !!p.show_in_footer;
                document.getElementById('pgActive').checked = !!p.is_active;
            }
            return;
        }
        const tog = e.target.closest('[data-pg-toggle]');
        if (tog) {
            try {
                const res = await api(`/api/admin/pages/${tog.dataset.pgToggle}`, {
                    method: 'PATCH',
                    body: JSON.stringify({ is_active: tog.dataset.active === '1' }),
                });
                state.pages = res.pages || [];
                renderCustomPages();
                toast(res.message);
            } catch (err) { toast(err.message); }
            return;
        }
        const del = e.target.closest('[data-pg-del]');
        if (del) {
            try {
                const res = await api(`/api/admin/pages/${del.dataset.pgDel}`, { method: 'DELETE' });
                state.pages = res.pages || [];
                renderCustomPages();
                toast(res.message);
            } catch (err) { toast(err.message); }
        }
    });

    // Save Footer
    document.getElementById('formFooter')?.addEventListener('submit', (e) => {
        e.preventDefault();
        saveSection('footer_section', {
            tagline: document.getElementById('fTagline').value.trim(),
            giant_wordmark: document.getElementById('fGiant').value.trim(),
            copyright: document.getElementById('fCopy').value.trim(),
        });
    });

    // Save Chat Settings
    document.getElementById('formChat')?.addEventListener('submit', (e) => {
        e.preventDefault();
        saveSection('chat_section', {
            title: document.getElementById('chTitle').value.trim(),
            subtitle: document.getElementById('chSub').value.trim(),
            greeting: document.getElementById('chGreet').value.trim(),
            quick_replies: document.getElementById('chQuick').value.split(',').map((x) => x.trim()).filter(Boolean),
            auto_reply: document.getElementById('chReply').value.trim(),
        });
    });

    // Reset Defaults

    // Theme toggle
    function toggleTheme(e) {
        window.ambonsMotion.themeReveal(e?.currentTarget, () => applyTheme());
    }
    function applyTheme() {
        const next = (document.documentElement.getAttribute('data-theme') || 'light') === 'dark' ? 'light' : 'dark';
        document.documentElement.setAttribute('data-theme', next);
        localStorage.setItem('ambons-admin-theme', next);
    }
    const savedTheme = localStorage.getItem('ambons-admin-theme');
    if (savedTheme) document.documentElement.setAttribute('data-theme', savedTheme);
    document.getElementById('admThemeDesk')?.addEventListener('click', toggleTheme);
    document.getElementById('admThemeMob')?.addEventListener('click', toggleTheme);

    if (state.auth) {
        loadContent();
    }
}

