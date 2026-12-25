import { cityLabel, pageName, pageExtra } from './format';
import { renderPaginated } from './paginate';

export function initAmbonsMarketing() {
    if (!window.__AMBONS_ADMIN__) return;

    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const SUB_TABS = ['analytics', 'seo_geo', 'search_console', 'ads_pixels', 'blogs', 'whatsapp', 'email', 'reviews'];
    const st = { tab: 'analytics', blogs: [], brands: [], reviews: [], waPhone: '+918884560800' };

    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    function toast(msg) {
        const el = document.getElementById('admToast');
        const txt = document.getElementById('admToastMsg');
        if (!el || !txt) return;
        txt.textContent = msg;
        el.hidden = false;
        clearTimeout(window.__mkToastTimer);
        window.__mkToastTimer = setTimeout(() => { el.hidden = true; }, 3500);
    }

    async function api(url, opts = {}) {
        const res = await fetch(url, {
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, ...(opts.headers || {}) },
            ...opts,
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok) throw new Error(data.message || 'Request failed');
        return data;
    }

    // Main Sidebar Tab Switcher (Ambons <-> Marketing)
    function switchMainTab(tab, sub = null, push = true) {
        const isMk = tab === 'marketing';
        const isPt = tab === 'partners';
        const isPl = tab === 'plans';
        const isSt = tab === 'stores';
        const isHp = tab === 'help';
        const isWb = tab === 'builder';
        const isSys = tab === 'security' || tab === 'scaling';
        for (const t of ['security', 'scaling']) document.getElementById('mainTab-' + t)?.classList.toggle('hidden', tab !== t);
        document.getElementById('mainTab-builder')?.classList.toggle('hidden', !isWb);
        document.getElementById('mainTab-help')?.classList.toggle('hidden', !isHp);
        document.getElementById('mainTab-stores')?.classList.toggle('hidden', !isSt);
        document.getElementById('mainTab-plans')?.classList.toggle('hidden', !isPl);
        document.getElementById('mainTab-ambons')?.classList.toggle('hidden', isMk || isPt || isPl || isSt || isHp || isWb || isSys);
        document.getElementById('mainTab-marketing')?.classList.toggle('hidden', !isMk);
        document.getElementById('mainTab-partners')?.classList.toggle('hidden', !isPt);

        document.querySelectorAll('[data-main-tab]').forEach((b) => {
            const on = b.dataset.mainTab === tab;
            b.setAttribute('aria-current', on ? 'page' : 'false');
            b.classList.toggle('bg-lav', on);
            b.classList.toggle('text-bluetext', on);
            b.classList.toggle('font-semibold', on);
            b.classList.toggle('text-mute', !on);
            b.classList.toggle('font-medium', !on);
        });

        if (isMk) {
            switchMkTab(sub || st.tab, push);
        } else if (isPt) {
            const target = sub ? `/admin/partners/${sub}` : '/admin/partners';   // for partners, `sub` is an optional application id
            if (push && window.location.pathname !== target) window.history.pushState({ tab: 'partners', id: sub }, '', target);
            document.dispatchEvent(new CustomEvent('partners:open', { detail: { id: sub } }));
        } else if (isPl) {
            if (push && window.location.pathname !== '/admin/plans') window.history.pushState({ tab: 'plans' }, '', '/admin/plans');
            document.dispatchEvent(new CustomEvent('plans:open'));
        } else if (isSt) {
            if (push && window.location.pathname !== '/admin/stores') window.history.pushState({ tab: 'stores' }, '', '/admin/stores');
            document.dispatchEvent(new CustomEvent('stores:open'));
        } else if (isHp) {
            if (push && window.location.pathname !== '/admin/help') window.history.pushState({ tab: 'help' }, '', '/admin/help');
            document.dispatchEvent(new CustomEvent('help:open'));
        } else if (isSys) {
            if (push && window.location.pathname !== '/admin/' + tab) window.history.pushState({ tab }, '', '/admin/' + tab);
            document.dispatchEvent(new CustomEvent(tab + ':open'));
        } else if (isWb) {
            if (push && window.location.pathname !== '/admin/builder') window.history.pushState({ tab: 'builder' }, '', '/admin/builder');
            document.dispatchEvent(new CustomEvent('builder:open'));
        } else if (push && window.location.pathname !== '/admin') {
            window.history.pushState({ tab: 'ambons' }, '', '/admin');
        }
    }

    function switchMkTab(sub, push = true) {
        if (!SUB_TABS.includes(sub)) sub = 'analytics';
        st.tab = sub;

        SUB_TABS.forEach((k) => document.getElementById(`mk-panel-${k}`)?.classList.toggle('hidden', k !== sub));
        document.querySelectorAll('.mk-pill').forEach((b) => {
            const on = b.dataset.mkTab === sub;
            b.setAttribute('aria-selected', on ? 'true' : 'false');
            b.classList.toggle('bg-blue', on);
            b.classList.toggle('text-blueink', on);
            b.classList.toggle('border', !on);
            b.classList.toggle('border-line', !on);
            b.classList.toggle('bg-paper', !on);
            b.classList.toggle('text-ink', !on);
        });

        if (push) {
            const target = `/admin/marketing/${sub}`;
            if (window.location.pathname !== target) window.history.pushState({ tab: 'marketing', sub }, '', target);
        }

        if (sub === 'analytics') loadAnalytics();
        else if (['seo_geo', 'search_console', 'ads_pixels'].includes(sub)) loadMarketingSettings();
        else if (sub === 'blogs') loadBlogs();
        else if (sub === 'whatsapp') loadWhatsapp();
        else if (sub === 'email') loadEmail();
        else if (sub === 'reviews') loadReviews();
    }

    // A. Live Analytics
    async function loadAnalytics() {
        document.dispatchEvent(new Event('visitors:load'));
        try {
            const days = document.getElementById('mkAnDays')?.value || 7;
            const source = document.getElementById('mkAnSource')?.value || 'all';
            const type = document.getElementById('mkAnType')?.value || 'main';
            const res = await api(`/api/admin/marketing/analytics?days=${days}&source=${encodeURIComponent(source)}&type=${type}`);

            document.getElementById('mkKpiVisitors').textContent = res.kpis.today_visitors;
            document.getElementById('mkKpiClicks').textContent = res.kpis.total_clicks;
            document.getElementById('mkKpiWaCall').textContent = res.kpis.wa_call_clicks;
            document.dispatchEvent(new Event('traffic:load'));

            const srcSel = document.getElementById('mkAnSource');
            const cur = srcSel.value;
            srcSel.innerHTML = `<option value="all">All sources</option>` + (res.sources || []).map((s) => `<option value="${esc(s)}" ${s === cur ? 'selected' : ''}>${esc(s)}</option>`).join('');

            const rows = res.events || [];
            renderPaginated(
                'analytics_clicks',
                rows,
                document.getElementById('mkAnRows'),
                (ev) => {
                    const dt = new Date(ev.created_at).toLocaleString('en-IN', { day: 'numeric', month: 'short', hour: 'numeric', minute: '2-digit' });
                    const chip = (icon, text, cls) => `<span class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-medium ${cls}"><i class="hgi-stroke hgi-${icon} text-[13px] leading-none" aria-hidden="true"></i>${esc(text)}</span>`;
                    const pill = {
                        pageview: () => chip('view', 'Pageview', 'bg-lav text-mute'),
                        click: () => chip('cursor-pointer-01', `Click: ${ev.element_name || 'element'}`, 'bg-blue/10 text-bluetext'),
                        form_start: () => chip('file-01', `Form started: ${ev.element_name || ''}`, 'bg-warn/10 text-warn'),
                        form_submit: () => chip('file-01', `Form submitted: ${ev.element_name || ''}`, 'bg-success/10 text-success'),
                        section_view: () => chip('layers-01', `Section: ${ev.element_name || ''}`, 'bg-lav text-mute'),
                        page_exit: () => chip('clock-01', `Left after ${ev.duration || 0}s, scrolled ${ev.scroll_depth ?? 0}%`, 'bg-lav text-mute'),
                    }[ev.event_type]?.() || chip('view', ev.event_type, 'bg-lav text-mute');
                    const place = [cityLabel(ev.city), ev.region && cityLabel(ev.city) !== 'City unknown (local)' ? ev.region : ''].filter(Boolean).join(', ');
                    const visitor = ev.visitor_id
                        ? `<button type="button" data-vt-view="${esc(ev.visitor_id)}" title="Open visitor" class="inline-flex items-center gap-1.5 rounded-full border border-line bg-paper px-2.5 py-1 text-xs font-medium text-ink hover:border-blue hover:text-bluetext cursor-pointer">${esc(ev.visitor_id.slice(0, 6))}<span class="text-mute font-normal">${ev.consent_level === 'all' ? 'all' : 'default'}</span>${ev.has_lead ? '' : ''}</button>`
                        : '<span class="text-xs text-mute">Anonymous</span>';
                    return `
                        <tr class="hover:bg-lav/30">
                            <td class="py-2.5 px-2 text-xs text-mute whitespace-nowrap">${esc(dt)}</td>
                            <td class="py-2.5 px-2"><span class="font-medium text-ink">${esc(pageName(ev.page_url))}</span>${pageExtra(ev.page_url) ? `<span class="block text-xs text-mute break-all">${esc(pageExtra(ev.page_url))}</span>` : ''}</td>
                            <td class="py-2.5 px-2">${pill}</td>
                            <td class="py-2.5 px-2 text-xs font-normal text-ink">${esc(ev.source_label || 'Direct')}${ev.utm_campaign ? `<span class="block text-mute">${esc(ev.utm_campaign)}</span>` : ''}</td>
                            <td class="py-2.5 px-2 text-xs text-mute"><span class="text-ink">${esc(ev.device || 'Web')}${ev.browser ? ' · ' + esc(ev.browser) : ''}</span><span class="block">${esc(place)}</span></td>
                            <td class="py-2.5 px-2">${visitor}</td>
                        </tr>
                    `;
                },
                `<tr><td colspan="6" class="py-8 text-center text-mute">No tracked events in this range yet.</td></tr>`,
            );
        } catch (err) { toast(err.message); }
    }

    // B + C + D. Settings, SEO, Search Console, Ads & Pixels
    async function loadMarketingSettings() {
        try {
            const res = await api('/api/admin/marketing/settings');
            const m = res.settings || {};
            const val = (k) => m[k]?.value ?? '';
            const on = (k) => !!m[k]?.is_active;

            document.getElementById('mkRobotsTxt').value = val('robots_txt');
            document.getElementById('mkLlmsTxt').value = val('llms_txt');

            document.getElementById('wmGoogle').value = val('google_verification_tag');
            document.getElementById('wmBing').value = val('bing_verification_tag');
            const vf = val('verification_filename');
            document.getElementById('wmFileStatus').textContent = vf ? `Active file: /${vf}` : 'No verification file uploaded yet.';

            document.getElementById('adMetaPixel').value = val('meta_pixel_id');
            document.getElementById('adMetaCapi').value = val('meta_capi_token');
            document.getElementById('adMetaOn').checked = on('meta_pixel_id');

            document.getElementById('adGa4').value = val('ga4_id');
            document.getElementById('adGtm').value = val('gtm_id');
            document.getElementById('adGoogleOn').checked = on('ga4_id') || on('gtm_id');

            document.getElementById('adGadsId').value = val('gads_id');
            document.getElementById('adGadsLabel').value = val('gads_label');
            document.getElementById('adGadsOn').checked = on('gads_id');

            document.getElementById('adClarityId').value = val('clarity_id');
            document.getElementById('adClarityOn').checked = on('clarity_id');

            // SEO pages list (10 per page)
            renderPaginated(
                'seo_pages',
                res.seo_pages || [],
                document.getElementById('mkSeoPagesList'),
                (p) => `
                    <div class="py-3 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <b class="text-sm text-ink">${esc(p.page_key)}</b> <code class="text-xs text-bluetext">${esc(p.page_path)}</code>
                            <p class="text-xs text-mute truncate">${esc(p.meta_title)}</p>
                        </div>
                        <button type="button" data-del-seopage="${p.id}" class="w-9 h-9 rounded-full border border-line text-danger grid place-items-center cursor-pointer shrink-0"><i class="hgi-stroke hgi-delete-02 text-[17px]"></i></button>
                    </div>
                `,
                `<p class="py-4 text-xs text-mute">No SEO pages yet.</p>`,
            );

            // pSEO list (10 per page)
            renderPaginated(
                'pseo_pages',
                res.pseo_pages || [],
                document.getElementById('mkPseoList'),
                (p) => `
                    <div class="py-3 flex items-center justify-between gap-3 flex-wrap">
                        <div class="min-w-0">
                            <b class="text-sm text-ink">${esc(p.headline)}</b>
                            <div class="text-xs text-mute">${esc(p.city)} · ${esc(p.industry)} · <a href="/${esc(p.slug)}" target="_blank" class="text-bluetext font-mono underline">/${esc(p.slug)}</a></div>
                        </div>
                        <button type="button" data-del-pseo="${p.id}" class="w-9 h-9 rounded-full border border-line text-danger grid place-items-center cursor-pointer"><i class="hgi-stroke hgi-delete-02 text-[17px]"></i></button>
                    </div>
                `,
                `<p class="py-4 text-xs text-mute">No pSEO landing pages yet.</p>`,
            );
        } catch (err) { toast(err.message); }
    }

    // E. Blogs (10 per page)
    async function loadBlogs() {
        try {
            const res = await api('/api/admin/marketing/blogs');
            st.blogs = res.data || [];
            renderPaginated(
                'blogs',
                st.blogs,
                document.getElementById('mkBlogsList'),
                (b) => `
                    <div class="py-3.5 flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 mb-0.5">
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold ${b.status === 'published' ? 'bg-blue/10 text-bluetext' : 'bg-lav text-mute'}">${esc(b.status)}</span>
                                <span class="text-xs text-mute">${esc(b.category)}</span>
                            </div>
                            <b class="block text-sm text-ink">${esc(b.title)}</b>
                            <a href="/blog/${esc(b.slug)}" target="_blank" class="text-xs font-mono text-bluetext underline">/blog/${esc(b.slug)}</a>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <button type="button" data-edit-blog="${b.id}" class="w-9 h-9 rounded-full border border-line grid place-items-center cursor-pointer"><i class="hgi-stroke hgi-pencil-edit-01 text-[16px]"></i></button>
                            <button type="button" data-del-blog="${b.id}" class="w-9 h-9 rounded-full border border-line text-danger grid place-items-center cursor-pointer"><i class="hgi-stroke hgi-delete-02 text-[16px]"></i></button>
                        </div>
                    </div>
                `,
                `<p class="py-6 text-center text-xs text-mute">No blog posts yet.</p>`,
            );
        } catch (err) { toast(err.message); }
    }

    // F. WhatsApp
    async function loadWhatsapp() {
        try {
            const res = await api('/api/admin/marketing/whatsapp');
            const s = res.settings || {};
            st.waPhone = s.wa_default_phone?.value || '+918884560800';
            document.getElementById('waDefaultPhone').value = st.waPhone;
            document.getElementById('waPhoneId').value = s.wa_phone_number_id?.value || '';
            document.getElementById('waToken').value = s.wa_access_token?.value || '';

            const cleanNum = st.waPhone.replace(/\D/g, '');
            const tpls = res.templates || [];
            const quickSel = document.getElementById('waQuickTplSelect');
            if (quickSel) {
                quickSel.innerHTML = `<option value="">Insert saved template…</option>` + tpls.map((t) => `<option value="${esc(t.body)}">${esc(t.name)}</option>`).join('');
            }

            document.getElementById('mkWaTemplatesList').innerHTML = tpls.map((t) => {
                const url = `https://wa.me/${cleanNum}?text=${encodeURIComponent(t.body)}`;
                return `
                    <div class="rounded-2xl border border-line bg-lav/25 p-4 flex flex-col gap-3">
                        <div class="flex items-center justify-between gap-2">
                            <b class="font-display text-sm font-semibold text-ink">${esc(t.name)}</b>
                            <span class="text-[11px] font-semibold px-2 py-0.5 rounded-full bg-paper border border-line text-mute">${t.click_count} clicks</span>
                        </div>
                        <p class="text-xs text-mute flex-1 leading-relaxed">${esc(t.body)}</p>
                        <div class="flex items-center justify-between gap-2 pt-2 border-t border-line/60">
                            <a href="${url}" target="_blank" rel="noopener" data-wa-launch="${t.id}" class="inline-flex items-center gap-1.5 rounded-full bg-blue text-blueink px-3.5 py-2 text-xs font-display font-medium">
                                Launch wa.me
                            </a>
                            <button type="button" data-del-watpl="${t.id}" class="w-8 h-8 rounded-full border border-line bg-paper text-danger grid place-items-center cursor-pointer"><i class="hgi-stroke hgi-delete-02 text-[15px]"></i></button>
                        </div>
                    </div>
                `;
            }).join('') || `<p class="text-xs text-mute">No templates yet.</p>`;

            await loadWhatsappInbox();
            startWhatsappPolling();
        } catch (err) { toast(err.message); }
    }

    let waActiveConvId = null;
    let waPollTimer = null;

    function fmtWaTime(ts) {
        if (!ts) return '';
        const d = new Date(ts);
        if (Number.isNaN(d.getTime())) return '';
        return d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    }

    function updateBotStatusUI(enabled) {
        const tog = document.getElementById('waBot247Toggle');
        const pill = document.getElementById('waBotStatusPill');
        if (tog) tog.checked = !!enabled;
        if (pill) {
            pill.className = enabled
                ? 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-success/15 text-success text-[11px] font-semibold'
                : 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-lav text-mute text-[11px] font-semibold';
            pill.innerHTML = enabled
                ? '<span class="w-2 h-2 rounded-full bg-success animate-pulse"></span>24/7 Active'
                : '<span class="w-2 h-2 rounded-full bg-mute"></span>Bot Paused';
        }
    }

    async function loadWhatsappInbox(silent = false) {
        try {
            const res = await api('/api/admin/marketing/whatsapp/inbox');
            st.waConversations = res.conversations || [];

            const unreadEl = document.getElementById('waUnreadBadge');
            if (unreadEl) {
                unreadEl.textContent = String(res.unread_total || 0);
                unreadEl.classList.toggle('hidden', !(res.unread_total > 0));
            }

            const whInput = document.getElementById('waWebhookUrl');
            if (whInput) whInput.value = res.webhook_url || '';
            const vt = document.getElementById('waVerifyTokenTxt');
            if (vt) vt.textContent = res.verify_token || 'ambons_wa_247_verify';
            const cb = document.getElementById('waCloudBadge');
            if (cb) {
                cb.textContent = res.cloud_connected ? 'Meta Cloud Connected' : 'Local Sandbox';
                cb.className = res.cloud_connected
                    ? 'text-[11px] font-semibold px-2 py-0.5 rounded-full bg-success/15 text-success'
                    : 'text-[11px] font-semibold px-2 py-0.5 rounded-full bg-paper border border-line text-mute';
            }
            updateBotStatusUI(res.bot_247_enabled);

            const listEl = document.getElementById('waConvList');
            if (listEl) {
                renderPaginated(
                    'wa_convs',
                    st.waConversations,
                    listEl,
                    (c) => {
                        const active = c.id === waActiveConvId;
                        const initial = (c.contact_name || c.phone || 'W').trim().charAt(0).toUpperCase();
                        return `
                            <button type="button" data-wa-conv="${c.id}" class="w-full text-left px-3.5 py-3 flex items-start gap-2.5 transition cursor-pointer ${active ? 'bg-lav/70' : 'hover:bg-lav/30'}">
                                <div class="w-9 h-9 rounded-full ${active ? 'bg-success text-blueink' : 'bg-lav text-bluetext'} font-display font-semibold text-xs grid place-items-center shrink-0">${esc(initial)}</div>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center justify-between gap-1">
                                        <b class="text-xs font-display font-semibold text-ink truncate">${esc(c.contact_name)}</b>
                                        <span class="text-[10px] text-mute shrink-0">${esc(fmtWaTime(c.last_message_at))}</span>
                                    </div>
                                    <div class="flex items-center justify-between gap-1.5 mt-0.5">
                                        <p class="text-[11px] text-mute truncate">${esc(c.last_message_preview || c.phone)}</p>
                                        ${c.unread_count > 0 ? `<span class="px-1.5 py-0.5 rounded-full bg-success text-blueink text-[10px] font-semibold shrink-0">${c.unread_count}</span>` : ''}
                                    </div>
                                </div>
                            </button>
                        `;
                    },
                    `<p class="p-6 text-center text-xs text-mute">No WhatsApp messages yet.</p>`,
                );
            }

            const rulesEl = document.getElementById('waAutoRulesList');
            if (rulesEl) {
                rulesEl.innerHTML = (res.auto_replies || []).map((r) => `
                    <div class="py-2 flex items-start justify-between gap-2">
                        <div class="min-w-0 flex-1">
                            <span class="inline-block px-2 py-0.5 rounded-full bg-lav text-bluetext font-mono text-[10px] font-semibold mb-0.5">${esc(r.keyword === '*' ? '* (Default 24/7)' : r.keyword)}</span>
                            <p class="text-[11px] text-ink leading-snug">${esc(r.reply_text)}</p>
                        </div>
                        <div class="flex items-center gap-1 shrink-0">
                            <button type="button" data-wa-rule-toggle="${r.id}" class="px-2 py-0.5 rounded-full border border-line text-[10px] font-medium cursor-pointer ${r.is_active ? 'bg-success/15 text-success border-success/30' : 'bg-paper text-mute'}">${r.is_active ? 'ON' : 'OFF'}</button>
                            <button type="button" data-wa-rule-del="${r.id}" class="w-6 h-6 rounded-full border border-line text-danger grid place-items-center cursor-pointer"><i class="hgi-stroke hgi-delete-02 text-[13px]"></i></button>
                        </div>
                    </div>
                `).join('') || `<p class="py-3 text-xs text-mute">No 24/7 auto-reply rules yet.</p>`;
            }

            if (!waActiveConvId && st.waConversations.length > 0) {
                await openWhatsappConversation(st.waConversations[0].id, true);
            } else if (waActiveConvId) {
                await openWhatsappConversation(waActiveConvId, true);
            }
        } catch (err) {
            if (!silent) toast(err.message);
        }
    }

    async function openWhatsappConversation(convId, silent = false) {
        waActiveConvId = Number(convId);
        try {
            const res = await api(`/api/admin/marketing/whatsapp/conversations/${waActiveConvId}/messages`);
            const c = res.conversation;
            const msgs = res.messages || [];

            const avatar = document.getElementById('waChatAvatar');
            const nameEl = document.getElementById('waChatName');
            const phoneEl = document.getElementById('waChatPhone');
            const extLink = document.getElementById('waChatOpenExt');
            if (avatar) avatar.textContent = (c.contact_name || c.phone || 'W').trim().charAt(0).toUpperCase();
            if (nameEl) nameEl.textContent = c.contact_name || c.phone;
            if (phoneEl) phoneEl.textContent = c.phone;
            if (extLink) {
                extLink.href = `https://wa.me/${String(c.phone || '').replace(/\D/g, '')}`;
                extLink.classList.remove('hidden');
            }

            const box = document.getElementById('waMessagesBox');
            if (box) {
                const nearBottom = (box.scrollHeight - box.scrollTop - box.clientHeight) < 80;
                box.innerHTML = msgs.map((m) => {
                    const isOut = m.direction === 'outbound';
                    const isBot = m.sender_type === 'bot';
                    const bubbleCls = isOut
                        ? (isBot ? 'bg-blue text-blueink rounded-2xl rounded-tr-sm' : 'bg-success text-blueink rounded-2xl rounded-tr-sm')
                        : 'bg-paper border border-line text-ink rounded-2xl rounded-tl-sm';
                    return `
                        <div class="flex ${isOut ? 'justify-end' : 'justify-start'}">
                            <div class="max-w-[85%] px-3.5 py-2 shadow-xs ${bubbleCls}">
                                ${isBot ? `<span class="block text-[10px] font-semibold uppercase tracking-wider text-footerink/80 mb-0.5">24/7 Auto-Reply</span>` : ''}
                                <p class="text-[13px] leading-relaxed whitespace-pre-wrap break-words">${esc(m.body)}</p>
                                <div class="flex items-center justify-end gap-1 mt-1 text-[10px] ${isOut ? 'text-footerink/75' : 'text-mute'}">
                                    <span>${esc(fmtWaTime(m.created_at))}</span>
                                    ${isOut ? `<i class="hgi-stroke hgi-tick-02 text-[12px]"></i>` : ''}
                                </div>
                            </div>
                        </div>
                    `;
                }).join('') || `<p class="text-center text-xs text-mute py-16">No messages in this chat yet. Send a reply below!</p>`;
                if (!silent || nearBottom) {
                    box.scrollTop = box.scrollHeight;
                }
            }

            document.querySelectorAll('[data-wa-conv]').forEach((btn) => {
                const isAct = Number(btn.dataset.waConv) === waActiveConvId;
                btn.classList.toggle('bg-lav/70', isAct);
            });
        } catch (err) {
            if (!silent) toast(err.message);
        }
    }

    function startWhatsappPolling() {
        if (waPollTimer) return;
        waPollTimer = window.setInterval(() => {
            const panel = document.getElementById('mk-panel-whatsapp');
            const mkRoot = document.getElementById('panel-marketing');
            if (!panel || panel.classList.contains('hidden') || !mkRoot || mkRoot.classList.contains('hidden')) return;
            loadWhatsappInbox(true);
        }, 5000);
    }

    // G. Email Marketing (HTML Builder + Scrolling Niche Strip Groups + Editable Header/Signature/Footer + Live Preview)
    let etActiveFilter = 'ALL';

    function getEmailLogoTag(centered = false) {
        const url = document.getElementById('emLogoUrl')?.value.trim() || st.siteLogoUrl || '';
        const h = Number(document.getElementById('emLogoHeight')?.value || 34);
        if (url) {
            return `<img src="${esc(url)}" alt="Ambons Systems" style="height:${h}px;width:auto;max-width:200px;display:block;${centered ? 'margin:0 auto;' : ''}object-fit:contain;">`;
        }
        return `<span style="font-size:22px;font-weight:900;letter-spacing:0.5px;color:${centered ? '#0d0f1a' : '#ffffff'};">AMBONS</span>`;
    }

    function updateEmailLogoPreviewBox() {
        const box = document.getElementById('emLogoPreviewBox');
        const hVal = document.getElementById('emLogoHeightVal');
        const h = Number(document.getElementById('emLogoHeight')?.value || 34);
        if (hVal) hVal.textContent = `${h}px`;
        if (box) {
            const url = document.getElementById('emLogoUrl')?.value.trim() || st.siteLogoUrl || '';
            box.innerHTML = url
                ? `<img src="${esc(url)}" alt="Email Logo" style="height:${Math.min(38, h)}px;width:auto;max-width:140px;object-fit:contain;">`
                : `<span class="font-logo text-sm text-footerink">AMBONS</span>`;
        }
    }

    function renderEmailPreview() {
        const iframe = document.getElementById('etLivePreview');
        if (!iframe) return;

        const subj = document.getElementById('etSubject')?.value.trim() || '(No subject yet)';
        const cat = document.getElementById('etCategory')?.value || 'General';
        const prevSubj = document.getElementById('etPrevSubject');
        const prevCat = document.getElementById('etPrevCat');
        if (prevSubj) prevSubj.textContent = subj;
        if (prevCat) prevCat.textContent = cat;

        const incH = document.getElementById('etIncHeader')?.checked && document.getElementById('emHeaderOn')?.checked;
        const incS = document.getElementById('etIncSig')?.checked && document.getElementById('emSigOn')?.checked;
        const incF = document.getElementById('etIncFooter')?.checked && document.getElementById('emFooterOn')?.checked;

        const logoLeft = getEmailLogoTag(false);
        const logoCenter = getEmailLogoTag(true);
        const headerHtml = (incH ? (document.getElementById('emHeaderHtml')?.value || '') : '')
            .replaceAll('{{email_logo}}', logoLeft)
            .replaceAll('{{email_logo_center}}', logoCenter);
        const sigHtml = (incS ? (document.getElementById('emSigHtml')?.value || '') : '')
            .replaceAll('{{email_logo}}', logoLeft)
            .replaceAll('{{email_logo_center}}', logoCenter);
        const footerHtml = (incF ? (document.getElementById('emFooterHtml')?.value || '') : '')
            .replaceAll('{{email_logo}}', logoLeft)
            .replaceAll('{{email_logo_center}}', logoCenter);
        const bodyHtml = (document.getElementById('etBody')?.value || '<p style="color:#64748b;">Write your HTML email body on the left to preview it live here…</p>')
            .replaceAll('{{name}}', 'Rajesh Sharma')
            .replaceAll('{{email}}', 'rajesh@example.com')
            .replaceAll('{{email_logo}}', logoLeft)
            .replaceAll('{{email_logo_center}}', logoCenter);

        iframe.srcdoc = `<!DOCTYPE html><html><head><meta charset="utf-8"><style>body{margin:0;padding:18px;background:#f4f5fc;font-family:Inter,Arial,sans-serif;}</style></head><body>`
            + `<div style="max-width:620px;margin:0 auto;background:#ffffff;border:1px solid #d7daf1;border-radius:16px;overflow:hidden;color:#0d0f1a;">`
            + headerHtml
            + `<div style="padding:24px 26px;font-size:15px;line-height:1.7;">${bodyHtml}${sigHtml}</div>`
            + footerHtml
            + `</div></body></html>`;
    }

    function renderEmailTemplates() {
        const listEl = document.getElementById('mkEmailTemplatesList');
        if (!listEl) return;
        const all = st.emailTemplates || [];
        const rows = etActiveFilter === 'ALL'
            ? all
            : all.filter((t) => (t.category || 'Other / General') === etActiveFilter);

        renderPaginated(
            'email_templates',
            rows,
            listEl,
            (tpl) => `
                <div class="py-3.5 flex items-center justify-between gap-3 flex-wrap">
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2 flex-wrap mb-0.5">
                            <b class="text-sm text-ink">${esc(tpl.name)}</b>
                            <span class="px-2.5 py-0.5 rounded-full bg-lav text-bluetext text-[11px] font-semibold">${esc(tpl.category || 'Other / General')}</span>
                            ${tpl.include_header !== false ? '<span class="px-2 py-0.5 rounded-full bg-success/10 text-success text-[10px] font-semibold">Header</span>' : ''}
                            ${tpl.include_signature !== false ? '<span class="px-2 py-0.5 rounded-full bg-blue/10 text-bluetext text-[10px] font-semibold">Signature</span>' : ''}
                            ${tpl.include_footer !== false ? '<span class="px-2 py-0.5 rounded-full bg-paper border border-line text-mute text-[10px] font-semibold">Footer</span>' : ''}
                        </div>
                        <p class="text-xs text-mute truncate">Subject: ${esc(tpl.subject)}</p>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <button type="button" data-edit-etpl="${tpl.id}" title="Edit template" class="w-9 h-9 rounded-full border border-line hover:border-blue grid place-items-center cursor-pointer"><i class="hgi-stroke hgi-pencil-edit-01 text-[16px]"></i></button>
                        <button type="button" data-send-campaign="${tpl.id}" class="inline-flex items-center gap-1.5 rounded-full bg-blue text-blueink px-4 py-2 text-xs font-display font-medium cursor-pointer">
                            Send Campaign (Queued)
                        </button>
                        <button type="button" data-del-etpl="${tpl.id}" class="w-9 h-9 rounded-full border border-line text-danger grid place-items-center cursor-pointer"><i class="hgi-stroke hgi-delete-02 text-[16px]"></i></button>
                    </div>
                </div>
            `,
            `<p class="py-5 text-center text-xs text-mute">No templates in "${esc(etActiveFilter)}" group yet.</p>`,
        );
    }

    // Email Inbox State & Helpers (10 per page)
    let emFolder = 'all';
    let emSelectedId = null;

    function openEmailMessage(id) {
        const msg = (st.emailMessages || []).find((m) => m.id === Number(id));
        if (!msg) return;
        emSelectedId = msg.id;

        const subjEl = document.getElementById('emReadSubject');
        const metaEl = document.getElementById('emReadMeta');
        const frame = document.getElementById('emReadFrame');
        const delBtn = document.getElementById('emDeleteCurrentBtn');
        const repTo = document.getElementById('emReplyTo');
        const repSubj = document.getElementById('emReplySubject');
        const repLbl = document.getElementById('emReplyToLabel');

        if (subjEl) subjEl.textContent = msg.subject || '(No subject)';
        if (metaEl) {
            const dt = msg.received_at ? new Date(msg.received_at).toLocaleString('en-IN', { day: 'numeric', month: 'short', hour: 'numeric', minute: '2-digit' }) : '';
            metaEl.textContent = `${msg.folder === 'sent' ? 'To: ' + (msg.to_email || '') : 'From: ' + (msg.from_name || '') + ' <' + msg.from_email + '>'} · ${dt}`;
        }
        if (frame) {
            frame.srcdoc = `<!DOCTYPE html><html><head><meta charset="utf-8"><style>body{margin:0;padding:16px;font-family:Inter,Arial,sans-serif;font-size:14px;line-height:1.65;color:#0d0f1a;}</style></head><body>${msg.body_html || ''}</body></html>`;
        }
        if (delBtn) delBtn.classList.remove('hidden');

        const targetEmail = msg.folder === 'sent' ? (msg.to_email || msg.from_email) : msg.from_email;
        const replySubject = /^re:/i.test(msg.subject || '') ? msg.subject : `Re: ${msg.subject || ''}`;
        if (repTo) repTo.value = targetEmail || '';
        if (repSubj) repSubj.value = replySubject;
        if (repLbl) repLbl.textContent = targetEmail ? `To: ${targetEmail}` : '';

        if (!msg.is_read) {
            msg.is_read = true;
            api(`/api/admin/marketing/email/inbox/${msg.id}/read`, { method: 'PATCH' }).catch(() => {});
            renderEmailInboxList();
        }
    }

    function renderEmailInboxList() {
        const listEl = document.getElementById('emInboxList');
        const pagerEl = document.getElementById('emInboxPager');
        const rows = st.emailMessages || [];
        const cntEl = document.getElementById('emInboxCount');
        if (cntEl) cntEl.textContent = `${rows.length} email${rows.length === 1 ? '' : 's'}`;

        renderPaginated(
            'email_inbox',
            rows,
            listEl,
            (m) => {
                const active = m.id === emSelectedId;
                const dt = m.received_at ? new Date(m.received_at).toLocaleDateString('en-IN', { day: 'numeric', month: 'short' }) : '';
                const who = m.folder === 'sent' ? `To: ${m.to_email || ''}` : (m.from_name || m.from_email);
                const plain = String(m.body_html || '').replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').trim();
                return `
                    <button type="button" data-em-open="${m.id}" class="w-full text-left px-4 py-3 transition cursor-pointer ${active ? 'bg-lav/70' : 'hover:bg-lav/30'}">
                        <div class="flex items-center justify-between gap-2">
                            <span class="flex items-center gap-1.5 min-w-0">
                                ${!m.is_read && m.folder === 'inbox' ? '<span class="w-2 h-2 rounded-full bg-blue shrink-0"></span>' : ''}
                                <b class="text-xs font-display font-semibold text-ink truncate">${esc(who)}</b>
                                <span class="px-1.5 py-0.5 rounded-full text-[9px] font-semibold uppercase ${m.folder === 'sent' ? 'bg-success/15 text-success' : 'bg-lav text-bluetext'}">${esc(m.folder)}</span>
                            </span>
                            <span class="text-[10px] text-mute shrink-0">${esc(dt)}</span>
                        </div>
                        <b class="block text-xs text-ink truncate mt-0.5">${esc(m.subject)}</b>
                        <p class="text-[11px] text-mute truncate mt-0.5">${esc(plain)}</p>
                    </button>
                `;
            },
            `<p class="p-8 text-center text-xs text-mute">No emails in this folder yet.</p>`,
            pagerEl,
        );
    }

    async function loadEmailInbox(silent = false) {
        try {
            const res = await api(`/api/admin/marketing/email/inbox?folder=${encodeURIComponent(emFolder)}`);
            st.emailMessages = res.messages || [];
            const badge = document.getElementById('emUnreadBadge');
            if (badge) {
                badge.textContent = String(res.unread_count || 0);
                badge.classList.toggle('hidden', !(res.unread_count > 0));
            }
            const whEl = document.getElementById('emInboundWebhookUrl');
            if (whEl) whEl.value = res.inbound_webhook_url || '';

            renderEmailInboxList();
            if (!emSelectedId && st.emailMessages.length > 0) {
                openEmailMessage(st.emailMessages[0].id);
            }
        } catch (err) {
            if (!silent) toast(err.message);
        }
    }

    async function loadEmail() {
        try {
            const res = await api('/api/admin/marketing/email');
            const s = res.settings || {};
            st.emailDefaults = res.defaults || {};
            st.emailTemplates = res.templates || [];
            st.emailNiches = res.niches || ['Medical stores', 'E-commerce', 'Schools', 'Other / General'];
            st.siteLogoUrl = res.site_logo_url || '';

            const logoUrlEl = document.getElementById('emLogoUrl');
            const logoHEl = document.getElementById('emLogoHeight');
            if (logoUrlEl) logoUrlEl.value = s.email_logo_url?.value || st.siteLogoUrl || '';
            if (logoHEl) logoHEl.value = s.email_logo_height?.value || '34';
            updateEmailLogoPreviewBox();

            document.getElementById('emHost').value = s.smtp_host?.value || '';
            document.getElementById('emPort').value = s.smtp_port?.value || '587';
            document.getElementById('emUser').value = s.smtp_username?.value || '';
            document.getElementById('emPass').value = s.smtp_password?.value || '';
            document.getElementById('emFromName').value = s.smtp_from_name?.value || '';
            document.getElementById('emFromEmail').value = s.smtp_from_email?.value || '';
            if (document.getElementById('emImapHost')) document.getElementById('emImapHost').value = s.imap_host?.value || '';
            if (document.getElementById('emImapPort')) document.getElementById('emImapPort').value = s.imap_port?.value || '993';
            if (document.getElementById('emImapUser')) document.getElementById('emImapUser').value = s.imap_username?.value || '';
            if (document.getElementById('emImapPass')) document.getElementById('emImapPass').value = s.imap_password?.value || '';

            // Populate Pre-Made Editable Header, Signature & Footer
            const hEl = document.getElementById('emHeaderHtml');
            const sEl = document.getElementById('emSigHtml');
            const fEl = document.getElementById('emFooterHtml');
            if (hEl) hEl.value = s.email_header_html?.value ?? st.emailDefaults.header_html ?? '';
            if (sEl) sEl.value = s.email_signature_html?.value ?? st.emailDefaults.signature_html ?? '';
            if (fEl) fEl.value = s.email_footer_html?.value ?? st.emailDefaults.footer_html ?? '';
            const hOn = document.getElementById('emHeaderOn');
            const sOn = document.getElementById('emSigOn');
            const fOn = document.getElementById('emFooterOn');
            if (hOn) hOn.checked = s.email_header_html ? !!s.email_header_html.is_active : true;
            if (sOn) sOn.checked = s.email_signature_html ? !!s.email_signature_html.is_active : true;
            if (fOn) fOn.checked = s.email_footer_html ? !!s.email_footer_html.is_active : true;

            // Populate Category / Group select & filter pills dynamically from Scrolling Niche Strip!
            const catSel = document.getElementById('etCategory');
            if (catSel) {
                const prevVal = catSel.value;
                catSel.innerHTML = st.emailNiches.map((n) => `<option value="${esc(n)}">${esc(n)}</option>`).join('');
                if (prevVal && st.emailNiches.includes(prevVal)) catSel.value = prevVal;
            }
            const filterBar = document.getElementById('etCatFilterBar');
            if (filterBar) {
                const pills = ['ALL', ...st.emailNiches];
                filterBar.innerHTML = pills.map((p) => {
                    const active = etActiveFilter === p;
                    return `<button type="button" data-et-filter="${esc(p)}" class="min-h-[30px] px-3 rounded-full text-xs font-medium cursor-pointer ${active ? 'bg-blue text-blueink' : 'bg-paper border border-line text-mute hover:border-blue'}">${esc(p === 'ALL' ? 'All' : p)}</button>`;
                }).join('');
            }

            renderPaginated(
                'email_subscribers',
                res.subscribers || [],
                document.getElementById('mkSubscribersList'),
                (sub) => `
                    <div class="py-2.5 flex items-center justify-between gap-2 text-sm">
                        <div class="min-w-0"><b class="text-ink">${esc(sub.name || 'Lead')}</b> <span class="text-xs text-mute">${esc(sub.email)}</span></div>
                        <button type="button" data-del-sub="${sub.id}" class="w-8 h-8 rounded-full border border-line text-danger grid place-items-center cursor-pointer shrink-0"><i class="hgi-stroke hgi-delete-02 text-[15px]"></i></button>
                    </div>
                `,
                `<p class="py-4 text-xs text-mute">No subscribers yet.</p>`,
            );

            renderEmailTemplates();
            renderEmailPreview();
            await loadEmailInbox(true);
        } catch (err) { toast(err.message); }
    }

    // H. Brand Logos (10 per page)
    async function loadBrands() {
        try {
            const res = await api('/api/admin/marketing/brands');
            st.brands = res.data || [];
            renderPaginated(
                'brands',
                st.brands,
                document.getElementById('mkBrandsList'),
                (b) => `
                    <div class="py-3 flex items-center justify-between gap-3 flex-wrap">
                        <div class="flex items-center gap-3 min-w-0">
                            <img src="${esc(b.logo_path)}" alt="${esc(b.name)}" class="h-10 w-28 object-contain rounded-xl border border-line bg-paper p-1.5 shrink-0">
                            <div class="min-w-0">
                                <b class="block text-sm text-ink truncate">${esc(b.name)}</b>
                                <span class="text-xs text-mute">Order #${b.sort_order} · ${b.is_active ? 'Active' : 'Hidden'}</span>
                            </div>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <button type="button" data-br-order="${b.id}" data-dir="-1" title="Move up" class="w-8 h-8 rounded-full border border-line grid place-items-center cursor-pointer"><i class="hgi-stroke hgi-arrow-up-01 text-[15px]"></i></button>
                            <button type="button" data-br-order="${b.id}" data-dir="1" title="Move down" class="w-8 h-8 rounded-full border border-line grid place-items-center cursor-pointer"><i class="hgi-stroke hgi-arrow-down-01 text-[15px]"></i></button>
                            <button type="button" data-br-toggle="${b.id}" data-active="${b.is_active ? '0' : '1'}" class="min-h-[32px] px-3 rounded-full border border-line text-xs font-medium cursor-pointer ${b.is_active ? 'bg-lav text-bluetext' : 'bg-paper text-mute'}">${b.is_active ? 'Active' : 'Hidden'}</button>
                            <button type="button" data-del-brand="${b.id}" class="w-8 h-8 rounded-full border border-line text-danger grid place-items-center cursor-pointer"><i class="hgi-stroke hgi-delete-02 text-[15px]"></i></button>
                        </div>
                    </div>
                `,
                `<p class="py-6 text-center text-xs text-mute">No brand logos yet.</p>`,
            );
        } catch (err) { toast(err.message); }
    }

    // I. Client Reviews (10 per page)
    async function loadReviews() {
        try {
            const res = await api('/api/admin/marketing/reviews');
            st.reviews = res.data || [];
            renderPaginated(
                'reviews',
                st.reviews,
                document.getElementById('mkReviewsList'),
                (r) => `
                    <div class="py-3.5 flex items-start justify-between gap-3">
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2 flex-wrap mb-1">
                                <b class="text-sm text-ink">${esc(r.client_name)}</b>
                                <span class="px-2 py-0.5 rounded-full bg-lav text-bluetext text-[11px] font-semibold">${esc(r.industry)}</span>
                                <span class="text-xs font-semibold text-warn">${'★'.repeat(r.rating)}</span>
                            </div>
                            <p class="text-xs text-mute mb-1">${esc(r.business_name)}</p>
                            <p class="text-xs text-ink leading-relaxed">“${esc(r.review_text)}”</p>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <button type="button" data-rv-toggle="${r.id}" data-active="${r.is_active ? '0' : '1'}" class="min-h-[32px] px-2.5 rounded-full border border-line text-[11px] font-medium cursor-pointer ${r.is_active ? 'bg-lav text-bluetext' : 'bg-paper text-mute'}">${r.is_active ? 'Live' : 'Hidden'}</button>
                            <button type="button" data-edit-rv="${r.id}" class="w-8 h-8 rounded-full border border-line grid place-items-center cursor-pointer"><i class="hgi-stroke hgi-pencil-edit-01 text-[15px]"></i></button>
                            <button type="button" data-del-rv="${r.id}" class="w-8 h-8 rounded-full border border-line text-danger grid place-items-center cursor-pointer"><i class="hgi-stroke hgi-delete-02 text-[15px]"></i></button>
                        </div>
                    </div>
                `,
                `<p class="py-6 text-center text-xs text-mute">No client reviews yet.</p>`,
            );
        } catch (err) { toast(err.message); }
    }

    // Event Delegation
    document.addEventListener('click', async (e) => {
        const mainBtn = e.target.closest('[data-main-tab]');
        if (mainBtn) { switchMainTab(mainBtn.dataset.mainTab, mainBtn.dataset.ptId || null, true); return; }

        const mkBtn = e.target.closest('[data-mk-tab]');
        if (mkBtn) { switchMkTab(mkBtn.dataset.mkTab, true); return; }

        const delSeo = e.target.closest('[data-del-seopage]');
        if (delSeo) {
            try { await api(`/api/admin/marketing/seo-pages/${delSeo.dataset.delSeopage}`, { method: 'DELETE' }); toast('SEO page deleted'); loadMarketingSettings(); } catch (err) { toast(err.message); }
            return;
        }
        const delPseo = e.target.closest('[data-del-pseo]');
        if (delPseo) {
            try { await api(`/api/admin/marketing/pseo-pages/${delPseo.dataset.delPseo}`, { method: 'DELETE' }); toast('pSEO page removed'); loadMarketingSettings(); } catch (err) { toast(err.message); }
            return;
        }
        const edBl = e.target.closest('[data-edit-blog]');
        if (edBl) {
            const b = st.blogs.find((x) => x.id === Number(edBl.dataset.editBlog));
            if (b) {
                document.getElementById('blId').value = b.id;
                document.getElementById('blTitle').value = b.title;
                document.getElementById('blSlug').value = b.slug;
                document.getElementById('blCat').value = b.category;
                document.getElementById('blStatus').value = b.status;
                document.getElementById('blExcerpt').value = b.excerpt || '';
                document.getElementById('blMetaTitle').value = b.meta_title || '';
                document.getElementById('blMetaDesc').value = b.meta_description || '';
                setCoverPreview(b.featured_image || '');
                const raw = b.content || '';
                const editor = document.getElementById('blEditor');
                if (editor) {
                    editor.innerHTML = /<[a-z][\s\S]*>/i.test(raw)
                        ? raw
                        : raw.split(/\n{2,}/).filter(Boolean).map((p) => `<p>${esc(p).replace(/\n/g, '<br>')}</p>`).join('');
                }
                selectBlogFigure(null);
                renderFaqRows(Array.isArray(b.faq_json) ? b.faq_json : []);
                document.getElementById('mkBlogForm')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
            return;
        }
        const delBl = e.target.closest('[data-del-blog]');
        if (delBl) {
            try { await api(`/api/admin/marketing/blogs/${delBl.dataset.delBlog}`, { method: 'DELETE' }); toast('Blog deleted'); loadBlogs(); } catch (err) { toast(err.message); }
            return;
        }
        const waGo = e.target.closest('[data-wa-launch]');
        if (waGo) {
            api(`/api/admin/marketing/whatsapp/templates/${waGo.dataset.waLaunch}/click`, { method: 'POST' }).then(() => loadWhatsapp()).catch(() => {});
            return;
        }
        const delWa = e.target.closest('[data-del-watpl]');
        if (delWa) {
            try { await api(`/api/admin/marketing/whatsapp/templates/${delWa.dataset.delWatpl}`, { method: 'DELETE' }); toast('Template deleted'); loadWhatsapp(); } catch (err) { toast(err.message); }
            return;
        }
        const waConv = e.target.closest('[data-wa-conv]');
        if (waConv) {
            openWhatsappConversation(waConv.dataset.waConv);
            return;
        }
        const waRuleTog = e.target.closest('[data-wa-rule-toggle]');
        if (waRuleTog) {
            try { await api(`/api/admin/marketing/whatsapp/auto-replies/${waRuleTog.dataset.waRuleToggle}`, { method: 'PATCH' }); loadWhatsappInbox(true); toast('24/7 rule updated'); } catch (err) { toast(err.message); }
            return;
        }
        const waRuleDel = e.target.closest('[data-wa-rule-del]');
        if (waRuleDel) {
            try { await api(`/api/admin/marketing/whatsapp/auto-replies/${waRuleDel.dataset.waRuleDel}`, { method: 'DELETE' }); loadWhatsappInbox(true); toast('Rule deleted'); } catch (err) { toast(err.message); }
            return;
        }
        const delSub = e.target.closest('[data-del-sub]');
        if (delSub) {
            try { await api(`/api/admin/marketing/email/subscribers/${delSub.dataset.delSub}`, { method: 'DELETE' }); toast('Subscriber removed'); loadEmail(); } catch (err) { toast(err.message); }
            return;
        }
        const delEtpl = e.target.closest('[data-del-etpl]');
        if (delEtpl) {
            try { await api(`/api/admin/marketing/email/templates/${delEtpl.dataset.delEtpl}`, { method: 'DELETE' }); toast('Template deleted'); loadEmail(); } catch (err) { toast(err.message); }
            return;
        }
        const editEtpl = e.target.closest('[data-edit-etpl]');
        if (editEtpl) {
            const tpl = (st.emailTemplates || []).find((x) => x.id === Number(editEtpl.dataset.editEtpl));
            if (tpl) {
                document.getElementById('etId').value = tpl.id;
                document.getElementById('etName').value = tpl.name || '';
                const catSel = document.getElementById('etCategory');
                if (catSel && tpl.category) {
                    if (![...catSel.options].some((o) => o.value === tpl.category)) {
                        const opt = document.createElement('option');
                        opt.value = tpl.category;
                        opt.textContent = tpl.category;
                        catSel.appendChild(opt);
                    }
                    catSel.value = tpl.category;
                }
                document.getElementById('etSubject').value = tpl.subject || '';
                document.getElementById('etBody').value = tpl.html_body || '';
                document.getElementById('etIncHeader').checked = tpl.include_header !== false;
                document.getElementById('etIncSig').checked = tpl.include_signature !== false;
                document.getElementById('etIncFooter').checked = tpl.include_footer !== false;
                renderEmailPreview();
                document.getElementById('mkEmailTplForm')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
            return;
        }
        const etFilterBtn = e.target.closest('[data-et-filter]');
        if (etFilterBtn) {
            etActiveFilter = etFilterBtn.dataset.etFilter;
            document.querySelectorAll('[data-et-filter]').forEach((b) => {
                const act = b.dataset.etFilter === etActiveFilter;
                b.className = `min-h-[30px] px-3 rounded-full text-xs font-semibold cursor-pointer ${act ? 'bg-blue text-blueink' : 'bg-paper border border-line text-mute hover:border-blue'}`;
            });
            renderEmailTemplates();
            return;
        }
        const emFolderBtn = e.target.closest('[data-em-folder]');
        if (emFolderBtn) {
            emFolder = emFolderBtn.dataset.emFolder;
            emSelectedId = null;
            document.querySelectorAll('[data-em-folder]').forEach((b) => {
                const act = b.dataset.emFolder === emFolder;
                b.className = `em-folder-btn min-h-[34px] px-3.5 rounded-full text-xs font-display font-semibold cursor-pointer ${act ? 'bg-blue text-blueink' : 'bg-paper border border-line text-ink hover:border-blue'}`;
            });
            loadEmailInbox();
            return;
        }
        const emOpenBtn = e.target.closest('[data-em-open]');
        if (emOpenBtn) {
            openEmailMessage(emOpenBtn.dataset.emOpen);
            return;
        }
        const etSnip = e.target.closest('[data-et-snip]');
        if (etSnip) {
            const ta = document.getElementById('etBody');
            if (ta) {
                const map = {
                    h2: '<h2 style="margin:0 0 12px;font-size:22px;color:#0d0f1a;">Hello {{name}},</h2>\n',
                    p: '<p style="margin:0 0 14px;color:#474c62;">Write your message here…</p>\n',
                    btn: '<p style="margin:20px 0;"><a href="https://ambons.com" style="display:inline-block;background:#2f3fe6;color:#ffffff;text-decoration:none;font-weight:700;padding:12px 24px;border-radius:999px;">Book a Free Demo</a></p>\n',
                    name: '{{name}}',
                };
                const snip = map[etSnip.dataset.etSnip] || '';
                const start = ta.selectionStart ?? ta.value.length;
                const end = ta.selectionEnd ?? ta.value.length;
                ta.value = ta.value.slice(0, start) + snip + ta.value.slice(end);
                ta.focus();
                renderEmailPreview();
            }
            return;
        }
        const sendCamp = e.target.closest('[data-send-campaign]');
        if (sendCamp) {
            try {
                const res = await api('/api/admin/marketing/email/send-campaign', { method: 'POST', body: JSON.stringify({ template_id: Number(sendCamp.dataset.sendCampaign) }) });
                toast(res.message);
            } catch (err) { toast(err.message); }
            return;
        }
        const brTog = e.target.closest('[data-br-toggle]');
        if (brTog) {
            try { await api(`/api/admin/marketing/brands/${brTog.dataset.brToggle}`, { method: 'PATCH', body: JSON.stringify({ is_active: brTog.dataset.active === '1' }) }); toast('Brand updated'); loadBrands(); } catch (err) { toast(err.message); }
            return;
        }
        const brOrd = e.target.closest('[data-br-order]');
        if (brOrd) {
            const b = st.brands.find((x) => x.id === Number(brOrd.dataset.brOrder));
            if (b) {
                try { await api(`/api/admin/marketing/brands/${b.id}`, { method: 'PATCH', body: JSON.stringify({ sort_order: b.sort_order + Number(brOrd.dataset.dir) }) }); loadBrands(); } catch (err) { toast(err.message); }
            }
            return;
        }
        const delBr = e.target.closest('[data-del-brand]');
        if (delBr) {
            try { await api(`/api/admin/marketing/brands/${delBr.dataset.delBrand}`, { method: 'DELETE' }); toast('Brand logo deleted'); loadBrands(); } catch (err) { toast(err.message); }
            return;
        }
        const rvTog = e.target.closest('[data-rv-toggle]');
        if (rvTog) {
            try { await api(`/api/admin/marketing/reviews/${rvTog.dataset.rvToggle}`, { method: 'PATCH', body: JSON.stringify({ is_active: rvTog.dataset.active === '1' }) }); toast('Review visibility updated'); loadReviews(); } catch (err) { toast(err.message); }
            return;
        }
        const edRv = e.target.closest('[data-edit-rv]');
        if (edRv) {
            const r = st.reviews.find((x) => x.id === Number(edRv.dataset.editRv));
            if (r) {
                document.getElementById('rvId').value = r.id;
                document.getElementById('rvName').value = r.client_name;
                document.getElementById('rvBiz').value = r.business_name;
                document.getElementById('rvInd').value = r.industry;
                document.getElementById('rvRating').value = r.rating;
                document.getElementById('rvText').value = r.review_text;
                document.getElementById('rvActive').checked = !!r.is_active;
            }
            return;
        }
        const delRv = e.target.closest('[data-del-rv]');
        if (delRv) {
            try { await api(`/api/admin/marketing/reviews/${delRv.dataset.delRv}`, { method: 'DELETE' }); toast('Review deleted'); loadReviews(); } catch (err) { toast(err.message); }
        }
    });

    // Analytics filters
    ['mkAnDays', 'mkAnSource', 'mkAnType'].forEach((id) => document.getElementById(id)?.addEventListener('change', loadAnalytics));
    document.getElementById('mkAnRefreshBtn')?.addEventListener('click', loadAnalytics);

    // SEO & GEO forms
    document.getElementById('mkSeoPageForm')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            const res = await api('/api/admin/marketing/seo-pages', {
                method: 'POST',
                body: JSON.stringify({
                    page_key: document.getElementById('spKey').value.trim(),
                    page_path: document.getElementById('spPath').value.trim(),
                    meta_title: document.getElementById('spTitle').value.trim(),
                    meta_description: document.getElementById('spDesc').value.trim(),
                    canonical_url: document.getElementById('spCanon').value.trim(),
                }),
            });
            e.target.reset();
            toast(res.message);
            loadMarketingSettings();
        } catch (err) { toast(err.message); }
    });

    document.getElementById('mkSaveSeoFilesBtn')?.addEventListener('click', async () => {
        try {
            const res = await api('/api/admin/marketing/settings', {
                method: 'PUT',
                body: JSON.stringify({
                    settings: {
                        robots_txt: { value: document.getElementById('mkRobotsTxt').value, is_active: true, group: 'seo' },
                        llms_txt: { value: document.getElementById('mkLlmsTxt').value, is_active: true, group: 'seo' },
                    },
                }),
            });
            toast(res.message);
        } catch (err) { toast(err.message); }
    });

    document.getElementById('mkGenSitemapBtn')?.addEventListener('click', async () => {
        try {
            const res = await api('/api/admin/marketing/sitemap/generate', { method: 'POST' });
            toast(`${res.message} (${res.urls_count} URLs)`);
        } catch (err) { toast(err.message); }
    });

    document.getElementById('mkPseoForm')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            const res = await api('/api/admin/marketing/pseo-pages', {
                method: 'POST',
                body: JSON.stringify({
                    city: document.getElementById('psCity').value.trim(),
                    industry: document.getElementById('psIndustry').value.trim(),
                    slug: document.getElementById('psSlug').value.trim(),
                    headline: document.getElementById('psHeadline').value.trim(),
                    subheadline: document.getElementById('psSub').value.trim(),
                    highlights: document.getElementById('psHighlights').value.split(',').map((x) => x.trim()).filter(Boolean),
                }),
            });
            e.target.reset();
            toast(res.message);
            loadMarketingSettings();
        } catch (err) { toast(err.message); }
    });

    // Search Console
    document.getElementById('mkWebmasterForm')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            const res = await api('/api/admin/marketing/settings', {
                method: 'PUT',
                body: JSON.stringify({
                    settings: {
                        google_verification_tag: { value: document.getElementById('wmGoogle').value.trim(), is_active: true, group: 'webmaster' },
                        bing_verification_tag: { value: document.getElementById('wmBing').value.trim(), is_active: true, group: 'webmaster' },
                    },
                }),
            });
            toast(res.message);
        } catch (err) { toast(err.message); }
    });

    document.getElementById('mkCopySitemapBtn')?.addEventListener('click', async () => {
        const url = document.getElementById('mkSitemapUrlText')?.textContent?.trim() || `${location.origin}/sitemap.xml`;
        try { await navigator.clipboard.writeText(url); toast('Sitemap URL copied'); } catch { toast('Copy failed'); }
    });

    document.getElementById('wmFileUploadBtn')?.addEventListener('click', () => document.getElementById('wmFileInput').click());
    document.getElementById('wmFileInput')?.addEventListener('change', async (e) => {
        const f = e.target.files?.[0];
        e.target.value = '';
        if (!f) return;
        const fd = new FormData();
        fd.append('file', f);
        try {
            const res = await fetch('/api/admin/marketing/verification-file', {
                method: 'POST', credentials: 'same-origin', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf }, body: fd,
            });
            const data = await res.json();
            if (!res.ok) throw new Error(data.message || 'Upload failed');
            toast(data.message);
            loadMarketingSettings();
        } catch (err) { toast(err.message); }
    });

    // Ads & Pixels
    document.getElementById('mkAdsForm')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const metaOn = document.getElementById('adMetaOn').checked;
        const googleOn = document.getElementById('adGoogleOn').checked;
        const gadsOn = document.getElementById('adGadsOn').checked;
        const clOn = document.getElementById('adClarityOn').checked;
        try {
            const res = await api('/api/admin/marketing/settings', {
                method: 'PUT',
                body: JSON.stringify({
                    settings: {
                        meta_pixel_id: { value: document.getElementById('adMetaPixel').value.trim(), is_active: metaOn, group: 'ads' },
                        meta_capi_token: { value: document.getElementById('adMetaCapi').value.trim(), is_active: metaOn, group: 'ads' },
                        ga4_id: { value: document.getElementById('adGa4').value.trim(), is_active: googleOn, group: 'ads' },
                        gtm_id: { value: document.getElementById('adGtm').value.trim(), is_active: googleOn, group: 'ads' },
                        gads_id: { value: document.getElementById('adGadsId').value.trim(), is_active: gadsOn, group: 'ads' },
                        gads_label: { value: document.getElementById('adGadsLabel').value.trim(), is_active: gadsOn, group: 'ads' },
                        clarity_id: { value: document.getElementById('adClarityId').value.trim(), is_active: clOn, group: 'ads' },
                    },
                }),
            });
            toast(res.message);
        } catch (err) { toast(err.message); }
    });

    // Blogs — Medium-Style Rich-Text Editor
    const blEditor = document.getElementById('blEditor');
    const edImgAlignBar = document.getElementById('edImgAlignBar');
    let selectedImgFigure = null;
    let savedEditorRange = null;

    function saveEditorSelection() {
        const sel = window.getSelection();
        if (sel && sel.rangeCount > 0 && blEditor && blEditor.contains(sel.anchorNode)) {
            savedEditorRange = sel.getRangeAt(0).cloneRange();
        }
    }

    function insertHtmlAtEditor(html) {
        if (!blEditor) return;
        blEditor.focus();
        const sel = window.getSelection();
        let range = null;
        if (savedEditorRange && blEditor.contains(savedEditorRange.commonAncestorContainer)) {
            range = savedEditorRange.cloneRange();
        } else if (sel && sel.rangeCount > 0 && blEditor.contains(sel.anchorNode)) {
            range = sel.getRangeAt(0);
        }
        const tpl = document.createElement('template');
        tpl.innerHTML = html.trim();
        const frag = tpl.content;
        const lastNode = frag.lastChild;
        if (range) {
            range.deleteContents();
            range.insertNode(frag);
            if (lastNode) {
                const after = document.createRange();
                after.setStartAfter(lastNode);
                after.collapse(true);
                sel.removeAllRanges();
                sel.addRange(after);
                savedEditorRange = after.cloneRange();
            }
        } else {
            blEditor.appendChild(frag);
        }
    }

    async function uploadBlogImage(file) {
        const fd = new FormData();
        fd.append('image', file);
        const res = await fetch('/api/admin/marketing/blogs/upload-image', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
            body: fd,
        });
        const data = await res.json();
        if (!res.ok) throw new Error(data.message || 'Image upload failed');
        return data.url;
    }

    function setCoverPreview(url) {
        const input = document.getElementById('blFeaturedUrl');
        const box = document.getElementById('blCoverPreview');
        const img = document.getElementById('blCoverImg');
        if (input) input.value = url || '';
        if (url && box && img) {
            img.src = url;
            box.classList.remove('hidden');
        } else if (box) {
            box.classList.add('hidden');
            if (img) img.src = '';
        }
    }

    function getFigureWidthPct(fig) {
        if (!fig) return 60;
        if (fig.dataset.align === 'full') return 100;
        const inline = fig.style.width || '';
        const m = inline.match(/^(\d+(?:\.\d+)?)%$/);
        if (m) return Math.min(100, Math.max(20, Math.round(parseFloat(m[1]))));
        if (blEditor && blEditor.clientWidth > 0 && fig.clientWidth > 0) {
            return Math.min(100, Math.max(20, Math.round((fig.clientWidth / blEditor.clientWidth) * 100)));
        }
        return 60;
    }

    function applyFigureWidth(fig, pct) {
        if (!fig) return;
        const clamped = Math.min(100, Math.max(20, Math.round(Number(pct) || 60)));
        fig.style.width = `${clamped}%`;
        if (clamped < 100 && fig.dataset.align === 'full') {
            fig.dataset.align = 'center';
        }
        const badge = fig.querySelector('.blog-img-size-badge');
        if (badge) badge.textContent = `${clamped}% · ${fig.dataset.align || 'center'}`;
        const range = document.getElementById('edImgWidthRange');
        const valEl = document.getElementById('edImgWidthVal');
        if (range) range.value = String(clamped);
        if (valEl) valEl.textContent = `${clamped}%`;
        edImgAlignBar?.querySelectorAll('[data-img-width]').forEach((b) => {
            const active = Number(b.dataset.imgWidth) === clamped;
            b.classList.toggle('bg-blue', active);
            b.classList.toggle('text-blueink', active);
            b.classList.toggle('bg-paper', !active);
        });
    }

    function stripEditorImageChrome() {
        blEditor?.querySelectorAll('.blog-img-resize-handle, .blog-img-size-badge').forEach((el) => el.remove());
        blEditor?.querySelectorAll('figure.blog-img.is-selected').forEach((el) => el.classList.remove('is-selected'));
    }

    function attachDragResize(fig) {
        fig.querySelectorAll('.blog-img-resize-handle, .blog-img-size-badge').forEach((el) => el.remove());

        const badge = document.createElement('span');
        badge.className = 'blog-img-size-badge';
        badge.setAttribute('contenteditable', 'false');
        badge.textContent = `${getFigureWidthPct(fig)}% · ${fig.dataset.align || 'center'}`;
        fig.appendChild(badge);

        const handle = document.createElement('span');
        handle.className = 'blog-img-resize-handle';
        handle.setAttribute('contenteditable', 'false');
        handle.title = 'Drag left or right to resize image';
        fig.appendChild(handle);

        handle.addEventListener('pointerdown', (e) => {
            e.preventDefault();
            e.stopPropagation();
            const startX = e.clientX;
            const startW = fig.getBoundingClientRect().width;
            const editorW = blEditor?.clientWidth || 720;
            const dir = fig.dataset.align === 'right' ? -1 : 1;

            function onMove(ev) {
                const delta = (ev.clientX - startX) * dir;
                const nextPct = Math.round(((startW + delta) / editorW) * 100);
                applyFigureWidth(fig, nextPct);
            }
            function onUp() {
                window.removeEventListener('pointermove', onMove);
                window.removeEventListener('pointerup', onUp);
            }
            window.addEventListener('pointermove', onMove);
            window.addEventListener('pointerup', onUp);
        });
    }

    function selectBlogFigure(fig) {
        stripEditorImageChrome();
        selectedImgFigure = fig || null;
        if (selectedImgFigure) {
            selectedImgFigure.classList.add('is-selected');
            const cur = selectedImgFigure.dataset.align || 'center';
            edImgAlignBar?.querySelectorAll('[data-img-align]').forEach((btn) => {
                const active = btn.dataset.imgAlign === cur;
                btn.classList.toggle('bg-blue', active);
                btn.classList.toggle('text-blueink', active);
                btn.classList.toggle('bg-paper', !active);
            });
            attachDragResize(selectedImgFigure);
            applyFigureWidth(selectedImgFigure, getFigureWidthPct(selectedImgFigure));
            edImgAlignBar?.classList.remove('hidden');
        } else {
            edImgAlignBar?.classList.add('hidden');
        }
    }

    function renderFaqRows(faqs = []) {
        const list = document.getElementById('blFaqList');
        if (!list) return;
        list.innerHTML = '';
        faqs.forEach((f) => addFaqRow(f.q || '', f.a || ''));
    }

    function addFaqRow(q = '', a = '') {
        const list = document.getElementById('blFaqList');
        if (!list) return;
        const row = document.createElement('div');
        row.className = 'grid grid-cols-1 sm:grid-cols-[1fr_1.3fr_auto] gap-2 items-center';
        row.innerHTML = `
            <input data-faq-q value="${esc(q)}" placeholder="Question" class="h-[38px] rounded-xl border border-line bg-paper px-3 text-xs font-semibold text-ink">
            <input data-faq-a value="${esc(a)}" placeholder="Answer" class="h-[38px] rounded-xl border border-line bg-paper px-3 text-xs text-ink">
            <button type="button" data-del-faq class="w-9 h-9 rounded-full border border-line text-danger grid place-items-center cursor-pointer" title="Remove FAQ"><i class="hgi-stroke hgi-delete-02 text-[15px]"></i></button>
        `;
        list.appendChild(row);
    }

    function collectFaqs() {
        const list = document.getElementById('blFaqList');
        if (!list) return [];
        const rows = [];
        list.querySelectorAll(':scope > div').forEach((row) => {
            const q = row.querySelector('[data-faq-q]')?.value.trim() || '';
            const a = row.querySelector('[data-faq-a]')?.value.trim() || '';
            if (q && a) rows.push({ q, a });
        });
        return rows;
    }

    function resetBlogEditor() {
        document.getElementById('mkBlogForm')?.reset();
        const idEl = document.getElementById('blId');
        if (idEl) idEl.value = '';
        setCoverPreview('');
        if (blEditor) blEditor.innerHTML = '';
        selectBlogFigure(null);
        renderFaqRows([]);
        savedEditorRange = null;
    }

    blEditor?.addEventListener('keyup', saveEditorSelection);
    blEditor?.addEventListener('mouseup', saveEditorSelection);
    blEditor?.addEventListener('blur', saveEditorSelection);

    blEditor?.addEventListener('click', (e) => {
        const fig = e.target.closest('figure.blog-img');
        if (fig) {
            if (selectedImgFigure !== fig) selectBlogFigure(fig);
        } else {
            selectBlogFigure(null);
        }
    });

    document.querySelectorAll('[data-ed-cmd]').forEach((btn) => {
        btn.addEventListener('mousedown', (e) => e.preventDefault());
        btn.addEventListener('click', () => {
            if (!blEditor) return;
            blEditor.focus();
            document.execCommand(btn.dataset.edCmd, false, btn.dataset.edVal || null);
            saveEditorSelection();
        });
    });

    document.getElementById('edLinkBtn')?.addEventListener('mousedown', (e) => e.preventDefault());
    document.getElementById('edLinkBtn')?.addEventListener('click', () => {
        saveEditorSelection();
        const url = window.prompt('Enter link URL (https://...):', 'https://');
        if (!url || !url.trim()) return;
        blEditor?.focus();
        if (savedEditorRange) {
            const sel = window.getSelection();
            sel.removeAllRanges();
            sel.addRange(savedEditorRange);
        }
        document.execCommand('createLink', false, url.trim());
    });

    document.getElementById('edInsertImgBtn')?.addEventListener('click', () => {
        saveEditorSelection();
        document.getElementById('edInlineImgFile')?.click();
    });

    document.getElementById('edInlineImgFile')?.addEventListener('change', async (e) => {
        const file = e.target.files?.[0];
        e.target.value = '';
        if (!file) return;
        try {
            toast('Uploading image…');
            const url = await uploadBlogImage(file);
            insertHtmlAtEditor(`
                <figure class="blog-img" data-align="center" style="width: 60%;">
                    <img src="${esc(url)}" alt="${esc(file.name.replace(/\.[^.]+$/, ''))}">
                    <figcaption contenteditable="true">Click to add caption…</figcaption>
                </figure>
                <p><br></p>
            `);
            const allFigs = blEditor?.querySelectorAll('figure.blog-img');
            const inserted = allFigs?.length ? allFigs[allFigs.length - 1] : null;
            if (inserted) selectBlogFigure(inserted);
            toast('Image inserted! Use Align / Size slider or drag the blue handle to resize.');
        } catch (err) { toast(err.message); }
    });

    document.getElementById('edInsertCmdBtn')?.addEventListener('click', () => {
        saveEditorSelection();
        const label = window.prompt('Command label (e.g. bash, terminal, composer, npm, artisan):', 'bash');
        if (label === null) return;
        const cleanLabel = (label.trim() || 'bash');
        insertHtmlAtEditor(`
            <div class="cmd-block">
                <div class="cmd-head">
                    <span contenteditable="true">${esc(cleanLabel)}</span>
                    <button type="button" class="cmd-copy-btn" contenteditable="false"><span>Copy</span></button>
                </div>
                <pre contenteditable="true">php artisan migrate</pre>
            </div>
            <p><br></p>
        `);
        toast('Copyable command block added — edit command directly inside the box');
    });

    edImgAlignBar?.querySelectorAll('[data-img-align]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!selectedImgFigure) return;
            const align = btn.dataset.imgAlign;
            selectedImgFigure.dataset.align = align;
            if (align === 'full') {
                applyFigureWidth(selectedImgFigure, 100);
            } else if ((align === 'left' || align === 'right') && getFigureWidthPct(selectedImgFigure) > 65) {
                applyFigureWidth(selectedImgFigure, 45);
            }
            selectBlogFigure(selectedImgFigure);
            toast(`Image aligned: ${align}`);
        });
    });

    document.getElementById('edImgWidthRange')?.addEventListener('input', (e) => {
        if (!selectedImgFigure) return;
        applyFigureWidth(selectedImgFigure, e.target.value);
    });

    edImgAlignBar?.querySelectorAll('[data-img-width]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!selectedImgFigure) return;
            applyFigureWidth(selectedImgFigure, Number(btn.dataset.imgWidth));
        });
    });

    document.getElementById('edImgDeleteBtn')?.addEventListener('click', () => {
        if (!selectedImgFigure) return;
        selectedImgFigure.remove();
        selectBlogFigure(null);
        toast('Image removed');
    });

    document.getElementById('blCoverBtn')?.addEventListener('click', () => {
        document.getElementById('blCoverFile')?.click();
    });

    document.getElementById('blCoverFile')?.addEventListener('change', async (e) => {
        const file = e.target.files?.[0];
        e.target.value = '';
        if (!file) return;
        try {
            toast('Uploading cover image…');
            const url = await uploadBlogImage(file);
            setCoverPreview(url);
            toast('Cover image uploaded');
        } catch (err) { toast(err.message); }
    });

    document.getElementById('blCoverRemove')?.addEventListener('click', () => setCoverPreview(''));
    document.getElementById('blAddFaqBtn')?.addEventListener('click', () => addFaqRow('', ''));
    document.getElementById('blFaqList')?.addEventListener('click', (e) => {
        const del = e.target.closest('[data-del-faq]');
        if (del) del.closest('div')?.remove();
    });

    document.getElementById('blClearBtn')?.addEventListener('click', resetBlogEditor);
    const aiTopic = document.getElementById('blAiTopic');
    const aiDraft = async () => {
        const topic = aiTopic.value.trim(), btn = document.getElementById('blAiBtn');
        if (!topic) { toast('Type what the blog should be about.'); aiTopic.focus(); return; }
        if (blEditor?.textContent.trim() && !window.confirm('Replace what is in the editor with the AI draft?')) return;
        btn.disabled = true; toast('Writing the draft, this takes up to a minute…');
        try {
            const d = await api('/api/admin/marketing/blogs/ai-draft', { method: 'POST', body: JSON.stringify({ topic }) });
            document.getElementById('blTitle').value = d.title;
            document.getElementById('blExcerpt').value = d.excerpt;
            blEditor.innerHTML = d.content;   // cleaned on the server
            document.getElementById('blStatus').value = 'draft';
            toast('Draft ready. Read it before you publish.');
        } catch (err) { toast(err.message); }
        btn.disabled = false;
    };
    document.getElementById('blAiBtn')?.addEventListener('click', aiDraft);
    aiTopic?.addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); aiDraft(); } });
    document.getElementById('mkBlogForm')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        selectBlogFigure(null);
        const contentHtml = blEditor ? blEditor.innerHTML.trim() : '';
        if (!contentHtml || contentHtml === '<br>' || contentHtml === '<p><br></p>') {
            toast('Please write some blog content before saving.');
            blEditor?.focus();
            return;
        }
        try {
            const res = await api('/api/admin/marketing/blogs', {
                method: 'POST',
                body: JSON.stringify({
                    id: document.getElementById('blId').value || null,
                    title: document.getElementById('blTitle').value.trim(),
                    slug: document.getElementById('blSlug').value.trim(),
                    category: document.getElementById('blCat').value.trim(),
                    status: document.getElementById('blStatus').value,
                    excerpt: document.getElementById('blExcerpt').value.trim(),
                    featured_image: document.getElementById('blFeaturedUrl').value.trim() || null,
                    content: contentHtml,
                    meta_title: document.getElementById('blMetaTitle').value.trim(),
                    meta_description: document.getElementById('blMetaDesc').value.trim(),
                    faq_json: collectFaqs(),
                }),
            });
            resetBlogEditor();
            toast(res.message);
            loadBlogs();
        } catch (err) { toast(err.message); }
    });

    // WhatsApp Live Chat & 24/7 Auto-Responder Handlers
    document.getElementById('waNewChatToggle')?.addEventListener('click', () => {
        document.getElementById('waNewChatForm')?.classList.toggle('hidden');
    });

    document.getElementById('waNewChatForm')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            const res = await api('/api/admin/marketing/whatsapp/conversations/start', {
                method: 'POST',
                body: JSON.stringify({
                    phone: document.getElementById('waNewPhone').value.trim(),
                    contact_name: document.getElementById('waNewName').value.trim(),
                }),
            });
            e.target.reset();
            e.target.classList.add('hidden');
            waActiveConvId = res.conversation.id;
            await loadWhatsappInbox();
            toast('Chat opened');
        } catch (err) { toast(err.message); }
    });

    document.getElementById('waQuickTplSelect')?.addEventListener('change', (e) => {
        const val = e.target.value;
        if (!val) return;
        const inp = document.getElementById('waReplyInput');
        if (inp) {
            inp.value = val;
            inp.focus();
        }
        e.target.value = '';
    });

    document.getElementById('waRefreshChatBtn')?.addEventListener('click', () => {
        loadWhatsappInbox();
        toast('Inbox synced');
    });

    document.getElementById('waReplyForm')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const inp = document.getElementById('waReplyInput');
        const body = inp?.value.trim() || '';
        if (!waActiveConvId) { toast('Select or start a chat first'); return; }
        if (!body) return;
        try {
            inp.value = '';
            await api(`/api/admin/marketing/whatsapp/conversations/${waActiveConvId}/reply`, {
                method: 'POST',
                body: JSON.stringify({ body }),
            });
            await loadWhatsappInbox(true);
        } catch (err) { toast(err.message); }
    });

    document.getElementById('waBot247Toggle')?.addEventListener('change', async (e) => {
        const enabled = e.target.checked;
        updateBotStatusUI(enabled);
        try {
            await api('/api/admin/marketing/settings', {
                method: 'PUT',
                body: JSON.stringify({
                    settings: {
                        wa_bot_247_enabled: { value: enabled ? '1' : '0', is_active: enabled, group: 'whatsapp' },
                    },
                }),
            });
            toast(enabled ? '24/7 Auto-Reply Bot Activated' : '24/7 Auto-Reply Bot Paused');
        } catch (err) { toast(err.message); }
    });

    document.getElementById('waCopyWebhookBtn')?.addEventListener('click', async () => {
        const url = document.getElementById('waWebhookUrl')?.value || '';
        if (!url) return;
        try { await navigator.clipboard.writeText(url); toast('Webhook URL copied!'); } catch { toast('Copy failed'); }
    });

    document.getElementById('waAutoRuleForm')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            const res = await api('/api/admin/marketing/whatsapp/auto-replies', {
                method: 'POST',
                body: JSON.stringify({
                    keyword: document.getElementById('waRuleKeyword').value.trim(),
                    reply_text: document.getElementById('waRuleReply').value.trim(),
                }),
            });
            e.target.reset();
            toast(res.message);
            loadWhatsappInbox(true);
        } catch (err) { toast(err.message); }
    });

    // WhatsApp
    document.getElementById('mkWaSettingsForm')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            const res = await api('/api/admin/marketing/settings', {
                method: 'PUT',
                body: JSON.stringify({
                    settings: {
                        wa_default_phone: { value: document.getElementById('waDefaultPhone').value.trim(), is_active: true, group: 'whatsapp' },
                        wa_phone_number_id: { value: document.getElementById('waPhoneId').value.trim(), is_active: true, group: 'whatsapp' },
                        wa_access_token: { value: document.getElementById('waToken').value.trim(), is_active: true, group: 'whatsapp' },
                    },
                }),
            });
            toast(res.message);
            loadWhatsapp();
        } catch (err) { toast(err.message); }
    });
    document.getElementById('mkWaTplForm')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            const res = await api('/api/admin/marketing/whatsapp/templates', {
                method: 'POST',
                body: JSON.stringify({
                    name: document.getElementById('waTplName').value.trim(),
                    category: document.getElementById('waTplCat').value.trim(),
                    body: document.getElementById('waTplBody').value.trim(),
                }),
            });
            e.target.reset();
            toast(res.message);
            loadWhatsapp();
        } catch (err) { toast(err.message); }
    });

    // Email
    document.getElementById('mkSmtpForm')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            const res = await api('/api/admin/marketing/settings', {
                method: 'PUT',
                body: JSON.stringify({
                    settings: {
                        smtp_host: { value: document.getElementById('emHost').value.trim(), is_active: true, group: 'email' },
                        smtp_port: { value: document.getElementById('emPort').value.trim(), is_active: true, group: 'email' },
                        smtp_username: { value: document.getElementById('emUser').value.trim(), is_active: true, group: 'email' },
                        smtp_password: { value: document.getElementById('emPass').value, is_active: true, group: 'email' },
                        smtp_from_name: { value: document.getElementById('emFromName').value.trim(), is_active: true, group: 'email' },
                        smtp_from_email: { value: document.getElementById('emFromEmail').value.trim(), is_active: true, group: 'email' },
                        imap_host: { value: document.getElementById('emImapHost')?.value.trim() || '', is_active: true, group: 'email' },
                        imap_port: { value: document.getElementById('emImapPort')?.value.trim() || '993', is_active: true, group: 'email' },
                        imap_username: { value: document.getElementById('emImapUser')?.value.trim() || '', is_active: true, group: 'email' },
                        imap_password: { value: document.getElementById('emImapPass')?.value || '', is_active: true, group: 'email' },
                    },
                }),
            });
            toast('SMTP & IMAP settings saved!');
        } catch (err) { toast(err.message); }
    });

    document.getElementById('emSyncImapBtn')?.addEventListener('click', async () => {
        try {
            toast('Syncing IMAP Inbox…');
            const res = await api('/api/admin/marketing/email/inbox/sync-imap', { method: 'POST' });
            toast(res.message);
            loadEmailInbox();
        } catch (err) { toast(err.message); }
    });

    document.getElementById('emDeleteCurrentBtn')?.addEventListener('click', async () => {
        if (!emSelectedId) return;
        try {
            await api(`/api/admin/marketing/email/inbox/${emSelectedId}`, { method: 'DELETE' });
            emSelectedId = null;
            document.getElementById('emReadSubject').textContent = 'Select an email to read';
            document.getElementById('emReadMeta').textContent = '';
            document.getElementById('emReadFrame').srcdoc = '';
            document.getElementById('emDeleteCurrentBtn').classList.add('hidden');
            toast('Email deleted');
            loadEmailInbox();
        } catch (err) { toast(err.message); }
    });

    document.getElementById('emDirectReplyForm')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const to = document.getElementById('emReplyTo')?.value.trim();
        const subject = document.getElementById('emReplySubject')?.value.trim() || 'Re: Ambons Systems';
        const body = document.getElementById('emReplyBody')?.value.trim();
        if (!to) { toast('Select an email to reply to first'); return; }
        if (!body) return;
        try {
            const res = await api('/api/admin/marketing/email/inbox/send', {
                method: 'POST',
                body: JSON.stringify({
                    to_email: to,
                    subject,
                    body_html: `<p>${esc(body).replace(/\n/g, '<br>')}</p>`,
                    include_header: true,
                    include_signature: true,
                    include_footer: true,
                }),
            });
            document.getElementById('emReplyBody').value = '';
            toast(res.message);
            loadEmailInbox();
        } catch (err) { toast(err.message); }
    });

    document.getElementById('emComposeForm')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            const rawBody = document.getElementById('emCompBody').value.trim();
            const bodyHtml = /<[a-z][\s\S]*>/i.test(rawBody) ? rawBody : `<p>${esc(rawBody).replace(/\n/g, '<br>')}</p>`;
            const res = await api('/api/admin/marketing/email/inbox/send', {
                method: 'POST',
                body: JSON.stringify({
                    to_email: document.getElementById('emCompTo').value.trim(),
                    subject: document.getElementById('emCompSubject').value.trim(),
                    body_html: bodyHtml,
                    include_header: document.getElementById('emCompH').checked,
                    include_signature: document.getElementById('emCompS').checked,
                    include_footer: document.getElementById('emCompF').checked,
                }),
            });
            e.target.reset();
            document.getElementById('emCompH').checked = true;
            document.getElementById('emCompS').checked = true;
            document.getElementById('emCompF').checked = true;
            document.getElementById('emComposeModal')?.close();
            toast(res.message);
            loadEmailInbox();
        } catch (err) { toast(err.message); }
    });
    document.getElementById('mkSubForm')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            const res = await api('/api/admin/marketing/email/subscribers', {
                method: 'POST',
                body: JSON.stringify({
                    name: document.getElementById('subName').value.trim(),
                    email: document.getElementById('subEmail').value.trim(),
                }),
            });
            e.target.reset();
            toast(res.message);
            loadEmail();
        } catch (err) { toast(err.message); }
    });
    ['etSubject', 'etBody', 'etCategory', 'etIncHeader', 'etIncSig', 'etIncFooter', 'emHeaderHtml', 'emSigHtml', 'emFooterHtml', 'emHeaderOn', 'emSigOn', 'emFooterOn', 'emLogoHeight'].forEach((id) => {
        const el = document.getElementById(id);
        el?.addEventListener('input', () => { updateEmailLogoPreviewBox(); renderEmailPreview(); });
        el?.addEventListener('change', () => { updateEmailLogoPreviewBox(); renderEmailPreview(); });
    });

    document.getElementById('emUploadLogoBtn')?.addEventListener('click', () => {
        document.getElementById('emLogoFile')?.click();
    });

    document.getElementById('emLogoFile')?.addEventListener('change', async (e) => {
        const file = e.target.files?.[0];
        e.target.value = '';
        if (!file) return;
        const fd = new FormData();
        fd.append('logo', file);
        try {
            toast('Uploading email logo…');
            const res = await fetch('/api/admin/marketing/email/upload-logo', {
                method: 'POST', credentials: 'same-origin', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf }, body: fd,
            });
            const data = await res.json();
            if (!res.ok) throw new Error(data.message || 'Upload failed');
            document.getElementById('emLogoUrl').value = data.url;
            // Auto-upgrade legacy text AMBONS header to {{email_logo}} so logo shows immediately
            const hTa = document.getElementById('emHeaderHtml');
            if (hTa && !hTa.value.includes('{{email_logo}}') && hTa.value.includes('>AMBONS</span>')) {
                hTa.value = hTa.value.replace(/<span[^>]*>AMBONS<\/span>/i, '{{email_logo}}');
            }
            updateEmailLogoPreviewBox();
            renderEmailPreview();
            toast('Email logo uploaded! Click Save to keep changes.');
        } catch (err) { toast(err.message); }
    });

    document.getElementById('emUseSiteLogoBtn')?.addEventListener('click', () => {
        if (!st.siteLogoUrl) { toast('No website logo uploaded yet — upload one above or in Brand & Hero.'); return; }
        document.getElementById('emLogoUrl').value = st.siteLogoUrl;
        const hTa = document.getElementById('emHeaderHtml');
        if (hTa && !hTa.value.includes('{{email_logo}}') && hTa.value.includes('>AMBONS</span>')) {
            hTa.value = hTa.value.replace(/<span[^>]*>AMBONS<\/span>/i, '{{email_logo}}');
        }
        updateEmailLogoPreviewBox();
        renderEmailPreview();
        toast('Website logo applied to Email! Click Save.');
    });

    document.getElementById('emInsertLogoHeaderBtn')?.addEventListener('click', () => {
        const hTa = document.getElementById('emHeaderHtml');
        if (!hTa) return;
        if (!hTa.value.includes('{{email_logo}}')) {
            hTa.value = hTa.value.includes('>AMBONS</span>')
                ? hTa.value.replace(/<span[^>]*>AMBONS<\/span>/i, '{{email_logo}}')
                : `{{email_logo}}\n${hTa.value}`;
        }
        renderEmailPreview();
        toast('Logo added to Email Header');
    });

    document.getElementById('emInsertLogoFooterBtn')?.addEventListener('click', () => {
        const fTa = document.getElementById('emFooterHtml');
        if (!fTa) return;
        if (!fTa.value.includes('{{email_logo_center}}') && !fTa.value.includes('{{email_logo}}')) {
            fTa.value = fTa.value.replace(/(<div[^>]*>)/i, `$1\n  <div style="margin-bottom:8px;">{{email_logo_center}}</div>`);
        }
        renderEmailPreview();
        toast('Logo added to Email Footer');
    });

    document.getElementById('etClearBtn')?.addEventListener('click', () => {
        document.getElementById('mkEmailTplForm')?.reset();
        document.getElementById('etId').value = '';
        document.getElementById('etIncHeader').checked = true;
        document.getElementById('etIncSig').checked = true;
        document.getElementById('etIncFooter').checked = true;
        renderEmailPreview();
    });

    document.getElementById('emResetBrandingBtn')?.addEventListener('click', () => {
        if (!st.emailDefaults) return;
        document.getElementById('emHeaderHtml').value = st.emailDefaults.header_html || '';
        document.getElementById('emSigHtml').value = st.emailDefaults.signature_html || '';
        document.getElementById('emFooterHtml').value = st.emailDefaults.footer_html || '';
        document.getElementById('emHeaderOn').checked = true;
        document.getElementById('emSigOn').checked = true;
        document.getElementById('emFooterOn').checked = true;
        renderEmailPreview();
        toast('Pre-made defaults restored — click Save to apply');
    });

    document.getElementById('mkEmailBrandingForm')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            await api('/api/admin/marketing/settings', {
                method: 'PUT',
                body: JSON.stringify({
                    settings: {
                        email_logo_url: { value: document.getElementById('emLogoUrl')?.value.trim() || '', is_active: true, group: 'email' },
                        email_logo_height: { value: String(document.getElementById('emLogoHeight')?.value || '34'), is_active: true, group: 'email' },
                        email_header_html: { value: document.getElementById('emHeaderHtml').value, is_active: document.getElementById('emHeaderOn').checked, group: 'email' },
                        email_signature_html: { value: document.getElementById('emSigHtml').value, is_active: document.getElementById('emSigOn').checked, group: 'email' },
                        email_footer_html: { value: document.getElementById('emFooterHtml').value, is_active: document.getElementById('emFooterOn').checked, group: 'email' },
                    },
                }),
            });
            renderEmailPreview();
            toast('Email Logo, Header, Signature & Footer saved!');
            document.getElementById('emSettingsModal')?.close();
        } catch (err) { toast(err.message); }
    });

    document.getElementById('mkEmailTplForm')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            const res = await api('/api/admin/marketing/email/templates', {
                method: 'POST',
                body: JSON.stringify({
                    id: document.getElementById('etId').value || null,
                    name: document.getElementById('etName').value.trim(),
                    category: document.getElementById('etCategory').value,
                    subject: document.getElementById('etSubject').value.trim(),
                    html_body: document.getElementById('etBody').value.trim(),
                    include_header: document.getElementById('etIncHeader').checked,
                    include_signature: document.getElementById('etIncSig').checked,
                    include_footer: document.getElementById('etIncFooter').checked,
                }),
            });
            document.getElementById('mkEmailTplForm').reset();
            document.getElementById('etId').value = '';
            document.getElementById('etIncHeader').checked = true;
            document.getElementById('etIncSig').checked = true;
            document.getElementById('etIncFooter').checked = true;
            toast(res.message);
            loadEmail();
        } catch (err) { toast(err.message); }
    });

    // Brand Logo Upload Form (multipart FormData via AJAX)
    document.getElementById('mkBrandForm')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const fd = new FormData();
        fd.append('name', document.getElementById('brName').value.trim());
        fd.append('website_url', document.getElementById('brUrl').value.trim());
        fd.append('sort_order', document.getElementById('brOrder').value || '0');
        fd.append('is_active', document.getElementById('brActive').checked ? '1' : '0');
        const f = document.getElementById('brFile').files?.[0];
        if (f) fd.append('logo', f);
        try {
            const res = await fetch('/api/admin/marketing/brands', {
                method: 'POST', credentials: 'same-origin', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf }, body: fd,
            });
            const data = await res.json();
            if (!res.ok) throw new Error(data.message || 'Upload failed');
            e.target.reset();
            toast(data.message);
            loadBrands();
        } catch (err) { toast(err.message); }
    });

    // Client Review Form (multipart FormData via AJAX)
    document.getElementById('rvClearBtn')?.addEventListener('click', () => { document.getElementById('mkReviewForm').reset(); document.getElementById('rvId').value = ''; });
    document.getElementById('mkReviewForm')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const fd = new FormData();
        const id = document.getElementById('rvId').value;
        if (id) fd.append('id', id);
        fd.append('client_name', document.getElementById('rvName').value.trim());
        fd.append('business_name', document.getElementById('rvBiz').value.trim());
        fd.append('industry', document.getElementById('rvInd').value);
        fd.append('rating', document.getElementById('rvRating').value);
        fd.append('review_text', document.getElementById('rvText').value.trim());
        fd.append('is_active', document.getElementById('rvActive').checked ? '1' : '0');
        const av = document.getElementById('rvAvatar').files?.[0];
        if (av) fd.append('avatar', av);
        try {
            const res = await fetch('/api/admin/marketing/reviews', {
                method: 'POST', credentials: 'same-origin', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf }, body: fd,
            });
            const data = await res.json();
            if (!res.ok) throw new Error(data.message || 'Save failed');
            e.target.reset();
            document.getElementById('rvId').value = '';
            toast(data.message);
            loadReviews();
        } catch (err) { toast(err.message); }
    });

    // Popup Modals (Settings & Config popups across WhatsApp, Email & OpenAI Chat Bot)
    document.addEventListener('click', (e) => {
        const openBtn = e.target.closest('[data-open-modal]');
        if (openBtn) {
            const dlg = document.getElementById(openBtn.dataset.openModal);
            if (dlg && typeof dlg.showModal === 'function') {
                if (openBtn.dataset.openModal === 'aiBotModal') loadAiBotConfig();
                if (openBtn.dataset.openModal === 'sysUpdateModal') loadSystemStatus();
                if (openBtn.dataset.openModal === 'adminProfileModal') loadAdminProfile();
                dlg.showModal();
            }
            return;
        }
        const closeBtn = e.target.closest('[data-close-modal]');
        if (closeBtn) {
            document.getElementById(closeBtn.dataset.closeModal)?.close();
            return;
        }
        if (e.target instanceof HTMLDialogElement && e.target.open) {
            const rect = e.target.getBoundingClientRect();
            const inside = e.clientX >= rect.left && e.clientX <= rect.right && e.clientY >= rect.top && e.clientY <= rect.bottom;
            if (!inside) e.target.close();
        }
    });

    // OpenAI 24/7 Website Chat Bot Config & Control File
    let aiDefaults = null;
    function applyAiBotConfigUI(cfg) {
        aiDefaults = cfg.defaults || aiDefaults;
        const badge = document.getElementById('aiBotStatusBadge');
        if (badge) {
            if (cfg.enabled && cfg.has_api_key) {
                badge.textContent = `24/7 AI Active (${cfg.model})`;
                badge.className = 'px-2.5 py-0.5 rounded-full bg-success/15 text-success text-[11px] font-semibold';
            } else if (cfg.has_api_key) {
                badge.textContent = 'Key Saved (Paused)';
                badge.className = 'px-2.5 py-0.5 rounded-full bg-warn/15 text-warn text-[11px] font-semibold';
            } else {
                badge.textContent = 'Not Configured';
                badge.className = 'px-2.5 py-0.5 rounded-full bg-lav text-mute text-[11px] font-semibold';
            }
        }
        const en = document.getElementById('aiEnabled');
        const keyTag = document.getElementById('aiKeySavedTag');
        const model = document.getElementById('aiModel');
        const temp = document.getElementById('aiTemp');
        const rules = document.getElementById('aiRules');
        const knowledge = document.getElementById('aiKnowledge');
        const fallback = document.getElementById('aiFallback');
        if (en) en.checked = !!cfg.enabled;
        if (keyTag) {
            if (cfg.has_api_key) {
                keyTag.textContent = `Key saved: ${cfg.masked_api_key}`;
                keyTag.classList.remove('hidden');
            } else {
                keyTag.classList.add('hidden');
            }
        }
        if (model && cfg.model) model.value = cfg.model;
        if (temp) temp.value = String(cfg.temperature ?? 0.2);
        if (rules) rules.value = cfg.rules || '';
        if (knowledge) knowledge.value = cfg.knowledge || '';
        if (fallback) fallback.value = cfg.fallback || '';
    }

    async function loadAiBotConfig() {
        try {
            const cfg = await api('/api/admin/ai-bot');
            applyAiBotConfigUI(cfg);
        } catch {}
    }

    document.getElementById('aiUploadFileBtn')?.addEventListener('click', () => {
        document.getElementById('aiKnowledgeFile')?.click();
    });

    document.getElementById('aiKnowledgeFile')?.addEventListener('change', async (e) => {
        const file = e.target.files?.[0];
        e.target.value = '';
        if (!file) return;
        const fd = new FormData();
        fd.append('file', file);
        try {
            toast('Uploading control file…');
            const res = await fetch('/api/admin/ai-bot/upload-knowledge', {
                method: 'POST', credentials: 'same-origin', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf }, body: fd,
            });
            const data = await res.json();
            if (!res.ok) throw new Error(data.message || 'Upload failed');
            const kEl = document.getElementById('aiKnowledge');
            if (kEl) kEl.value = data.knowledge || '';
            toast(data.message);
        } catch (err) { toast(err.message); }
    });

    document.getElementById('aiResetDefaultsBtn')?.addEventListener('click', () => {
        if (!aiDefaults) return;
        document.getElementById('aiRules').value = aiDefaults.rules || '';
        document.getElementById('aiKnowledge').value = aiDefaults.knowledge || '';
        document.getElementById('aiFallback').value = aiDefaults.fallback || '';
        toast('Default strict rules & knowledge restored — click Save to apply');
    });

    document.getElementById('formAiBot')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            const res = await api('/api/admin/ai-bot', {
                method: 'PUT',
                body: JSON.stringify({
                    enabled: document.getElementById('aiEnabled').checked,
                    api_key: document.getElementById('aiApiKey').value.trim() || null,
                    model: document.getElementById('aiModel').value,
                    temperature: Number(document.getElementById('aiTemp').value || 0.2),
                    rules: document.getElementById('aiRules').value.trim(),
                    knowledge: document.getElementById('aiKnowledge').value.trim(),
                    fallback: document.getElementById('aiFallback').value.trim(),
                }),
            });
            document.getElementById('aiApiKey').value = '';
            applyAiBotConfigUI(res.config);
            toast(res.message);
            document.getElementById('aiBotModal')?.close();
        } catch (err) { toast(err.message); }
    });

    // System DB/Git Update Check & Live Admin Terminal
    function applyTerminalVisibility(enabled) {
        document.querySelectorAll('.sys-terminal-btn').forEach((btn) => {
            btn.classList.toggle('hidden', !enabled);
        });
        const tog = document.getElementById('sysTerminalToggle');
        const lbl = document.getElementById('sysTermToggleLabel');
        if (tog) tog.checked = !!enabled;
        if (lbl) {
            lbl.textContent = enabled ? 'Enabled' : 'Disabled';
            lbl.className = enabled ? 'text-xs font-semibold text-success' : 'text-xs font-semibold text-mute';
        }
    }

    async function loadSystemStatus(silent = false) {
        try {
            const res = await api('/api/admin/system/status');
            applyTerminalVisibility(res.terminal_enabled);

            const db = res.db || {};
            const git = res.git || {};
            document.querySelectorAll('.sys-db-dot').forEach((dot) => {
                dot.className = `sys-db-dot absolute top-1.5 right-1.5 w-2 h-2 rounded-full ${db.up_to_date ? 'bg-success' : 'bg-warn animate-pulse'}`;
            });

            const checkedAt = document.getElementById('sysCheckedAt');
            if (checkedAt) checkedAt.textContent = `Last checked: ${res.checked_at || ''}`;
            const gBranch = document.getElementById('sysGitBranch');
            const gName = document.getElementById('sysGitCommitName');
            const gHash = document.getElementById('sysGitHash');
            const gDate = document.getElementById('sysGitDate');
            if (gBranch) gBranch.textContent = git.branch || '—';
            if (gName) gName.textContent = git.commit_name || 'No Git commit found';
            if (gHash) gHash.textContent = git.hash || '—';
            if (gDate) gDate.textContent = git.date || '—';

            const dbInfo = document.getElementById('sysDbInfo');
            const dbBadge = document.getElementById('sysDbBadge');
            const pendBox = document.getElementById('sysPendingList');
            const quickMig = document.getElementById('sysQuickMigrateBtn');
            const rtInfo = document.getElementById('sysRuntimeInfo');

            if (dbInfo) dbInfo.textContent = `${db.driver || 'db'} (${db.database || ''}) · ${db.ran_count || 0}/${db.total_migrations || 0} migrations ran`;
            if (dbBadge) {
                dbBadge.textContent = db.up_to_date ? 'DB Up to Date' : `${db.pending_count} Pending Update(s)`;
                dbBadge.className = db.up_to_date
                    ? 'px-3 py-1 rounded-full bg-success/15 text-success text-xs font-semibold'
                    : 'px-3 py-1 rounded-full bg-warn/15 text-warn text-xs font-semibold';
            }
            if (pendBox) {
                if ((db.pending || []).length > 0) {
                    pendBox.innerHTML = `<b class="block text-warn mb-1">Pending Migrations:</b>` + db.pending.map((m) => `<div>• ${esc(m)}</div>`).join('');
                    pendBox.classList.remove('hidden');
                } else {
                    pendBox.classList.add('hidden');
                }
            }
            if (quickMig) quickMig.classList.toggle('hidden', !!db.up_to_date);
            if (rtInfo) rtInfo.textContent = `PHP ${res.php_version || ''} · Laravel ${res.laravel_version || ''}`;
        } catch (err) {
            if (!silent) toast(err.message);
        }
    }

    async function executeTerminalCommand(payload) {
        const out = document.getElementById('sysTerminalOutput');
        const label = payload.preset ? payload.preset.replaceAll('_', ' ') : payload.command;
        if (out) {
            out.textContent += `\n\n$ running ${label}...\n`;
            out.scrollTop = out.scrollHeight;
        }
        try {
            const res = await api('/api/admin/system/terminal', {
                method: 'POST',
                body: JSON.stringify(payload),
            });
            if (out) {
                out.textContent += `[${res.ran_at}] $ ${res.command}\n${res.output}\n`;
                out.scrollTop = out.scrollHeight;
            }
            loadSystemStatus(true);
            toast(`Done: ${res.command}`);
        } catch (err) {
            if (out) {
                out.textContent += `ERROR: ${err.message}\n`;
                out.scrollTop = out.scrollHeight;
            }
            toast(err.message);
        }
    }

    document.getElementById('sysRefreshStatusBtn')?.addEventListener('click', () => {
        loadSystemStatus();
        toast('System & DB status refreshed');
    });

    document.getElementById('sysQuickMigrateBtn')?.addEventListener('click', async () => {
        await executeTerminalCommand({ preset: 'migrate_force' });
        await loadSystemStatus(true);
    });

    document.getElementById('sysTerminalToggle')?.addEventListener('change', async (e) => {
        const enabled = e.target.checked;
        try {
            const res = await api('/api/admin/system/terminal-toggle', {
                method: 'PUT',
                body: JSON.stringify({ enabled }),
            });
            applyTerminalVisibility(res.terminal_enabled);
            toast(res.message);
        } catch (err) {
            e.target.checked = !enabled;
            toast(err.message);
        }
    });

    document.querySelectorAll('[data-term-preset]').forEach((btn) => {
        btn.addEventListener('click', () => executeTerminalCommand({ preset: btn.dataset.termPreset }));
    });

    document.getElementById('sysTerminalForm')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const inp = document.getElementById('sysTerminalCmd');
        const cmd = inp?.value.trim() || '';
        if (!cmd) return;
        inp.value = '';
        await executeTerminalCommand({ command: cmd });
    });

    document.getElementById('sysTermClearBtn')?.addEventListener('click', () => {
        const out = document.getElementById('sysTerminalOutput');
        if (out) out.textContent = 'Console cleared. Ready for commands.';
    });

    document.getElementById('sysTermCopyBtn')?.addEventListener('click', async () => {
        const txt = document.getElementById('sysTerminalOutput')?.textContent || '';
        try { await navigator.clipboard.writeText(txt); toast('Console output copied!'); } catch {}
    });

    // Admin Profile (Photo, Details & Password)
    function applyAdminProfileUI(p) {
        if (!p) return;
        const init = (p.name || 'A').trim().charAt(0).toUpperCase();
        const avatarHtml = p.avatar_path
            ? `<img src="${esc(p.avatar_path)}" alt="${esc(p.name)}" class="w-full h-full object-contain">`
            : esc(init);
        const sideAv = document.getElementById('sideAdminAvatar');
        const sideNm = document.getElementById('sideAdminName');
        const sideRl = document.getElementById('sideAdminRole');
        const modAv = document.getElementById('profAvatarPreview');
        // A real photo keeps its own (transparent) background; the blue disc is only for the initial letter.
        [sideAv, document.getElementById('profAvatarPreview')].forEach((el) => {
            if (!el) return;
            ['bg-blue', 'text-blueink'].forEach((c) => el.classList.toggle(c, !p.avatar_path));
        });
        if (sideAv) sideAv.innerHTML = avatarHtml;
        if (sideNm) sideNm.textContent = p.name || 'Ambons Admin';
        if (sideRl) sideRl.textContent = p.role || 'Super Admin';
        if (modAv) modAv.innerHTML = avatarHtml;

        const set = (id, v) => { const el = document.getElementById(id); if (el) el.value = v || ''; };
        set('profName', p.name);
        set('profEmail', p.email);
        set('profPhone', p.phone);
        set('profRole', p.role);
        set('profBio', p.bio);
    }

    async function loadAdminProfile() {
        try {
            const res = await api('/api/admin/profile');
            applyAdminProfileUI(res.profile);
        } catch {}
    }

    document.getElementById('profUploadAvatarBtn')?.addEventListener('click', () => {
        document.getElementById('profAvatarFile')?.click();
    });

    document.getElementById('profAvatarFile')?.addEventListener('change', async (e) => {
        const f = e.target.files?.[0];
        e.target.value = '';
        if (!f) return;
        const fd = new FormData();
        fd.append('avatar', f);
        try {
            toast('Uploading profile photo…');
            const res = await fetch('/api/admin/profile/avatar', {
                method: 'POST', credentials: 'same-origin', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf }, body: fd,
            });
            const data = await res.json();
            if (!res.ok) throw new Error(data.message || 'Upload failed');
            applyAdminProfileUI(data.profile);
            toast(data.message);
        } catch (err) { toast(err.message); }
    });

    document.getElementById('formAdminProfile')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            const res = await api('/api/admin/profile', {
                method: 'PUT',
                body: JSON.stringify({
                    name: document.getElementById('profName').value.trim(),
                    email: document.getElementById('profEmail').value.trim(),
                    phone: document.getElementById('profPhone').value.trim(),
                    role: document.getElementById('profRole').value.trim(),
                    bio: document.getElementById('profBio').value.trim(),
                    current_password: document.getElementById('profCurPass').value || null,
                    new_password: document.getElementById('profNewPass').value || null,
                }),
            });
            document.getElementById('profCurPass').value = '';
            document.getElementById('profNewPass').value = '';
            applyAdminProfileUI(res.profile);
            toast(res.message);
            document.getElementById('adminProfileModal')?.close();
        } catch (err) { toast(err.message); }
    });

    if (window.__AMBONS_ADMIN__.authenticated) {
        loadAiBotConfig();
        loadSystemStatus(true);
        loadAdminProfile();
    }

    // Deep links + browser back/forward: the URL decides which tab is shown.
    function routeFromPath() {
        if (!window.__AMBONS_ADMIN__.authenticated) return;
        const path = window.location.pathname;
        const m = path.match(/^\/admin\/marketing(?:\/([a-z_]+))?/);
        const pm = path.match(/^\/admin\/partners(?:\/(\d+))?\/?$/);
        if (m) switchMainTab('marketing', m[1] || 'analytics', false);
        else if (pm) switchMainTab('partners', pm[1] || null, false);
        else if (/^\/admin\/plans\/?$/.test(path)) switchMainTab('plans', null, false);
        else if (/^\/admin\/(stores|help|builder|security|scaling)\/?$/.test(path)) switchMainTab(path.split('/')[2], null, false);
        else if (path.replace(/\/$/, '') === '/admin') switchMainTab('ambons', null, false);
    }
    routeFromPath();
    window.addEventListener('popstate', routeFromPath);
}

