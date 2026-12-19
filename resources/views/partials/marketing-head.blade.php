@php
    $mk = $marketing ?? \App\Models\MarketingSetting::getMap();
    $mkVal = fn (string $k) => (!empty($mk[$k]['is_active']) && !empty($mk[$k]['value'])) ? $mk[$k]['value'] : null;
    $gsc = $mkVal('google_verification_tag');
    $bing = $mkVal('bing_verification_tag');
    $metaPixel = $mkVal('meta_pixel_id');
    $ga4 = $mkVal('ga4_id');
    $gtm = $mkVal('gtm_id');
    $gads = $mkVal('gads_id');
    $clarity = $mkVal('clarity_id');

    $orgSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'Organization',
        'name' => 'Ambons Systems',
        'url' => url('/'),
        'email' => $site->contact_section['email'] ?? 'info@ambons.com',
        'telephone' => $site->contact_section['phone'] ?? '+91 88845 60800',
        'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'Bengaluru', 'addressRegion' => 'Karnataka', 'addressCountry' => 'IN'],
    ];
    $appSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'SoftwareApplication',
        'name' => 'Ambons Systems Business Suite',
        'applicationCategory' => 'BusinessApplication',
        'operatingSystem' => 'Web, Android, iOS',
        'url' => url('/'),
    ];

    $activeReviews = \App\Models\Review::where('is_active', true)->orderByDesc('created_at')->limit(12)->get();
    if ($activeReviews->isNotEmpty()) {
        $appSchema['aggregateRating'] = [
            '@type' => 'AggregateRating',
            'ratingValue' => round((float) $activeReviews->avg('rating'), 1),
            'reviewCount' => $activeReviews->count(),
            'bestRating' => 5,
            'worstRating' => 1,
        ];
        $appSchema['review'] = $activeReviews->map(fn ($r) => [
            '@type' => 'Review',
            'author' => ['@type' => 'Person', 'name' => $r->client_name],
            'reviewRating' => ['@type' => 'Rating', 'ratingValue' => $r->rating, 'bestRating' => 5],
            'reviewBody' => $r->review_text,
        ])->values()->all();
    }
@endphp

@if ($gsc)
    @if (str_contains($gsc, '<meta'))
        {!! $gsc !!}
    @else
        <meta name="google-site-verification" content="{{ $gsc }}">
    @endif
@endif

@if ($bing)
    @if (str_contains($bing, '<meta'))
        {!! $bing !!}
    @else
        <meta name="msvalidate.01" content="{{ $bing }}">
    @endif
@endif

<script type="application/ld+json">{!! json_encode($orgSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
<script type="application/ld+json">{!! json_encode($appSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>

@if ($gtm)
<script type="text/plain" data-cookie="all">(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','{{ e($gtm) }}');</script>
@endif

@if ($ga4 || $gads)
<script type="text/plain" data-cookie="all" data-src="https://www.googletagmanager.com/gtag/js?id={{ e($ga4 ?: $gads) }}"></script>
<script type="text/plain" data-cookie="all">window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());@if($ga4)gtag('config','{{ e($ga4) }}');@endif @if($gads)gtag('config','{{ e($gads) }}');@endif</script>
@endif

@if ($metaPixel)
<script type="text/plain" data-cookie="all">!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init','{{ e($metaPixel) }}');fbq('track','PageView');</script>
@endif

@if ($clarity)
<script type="text/plain" data-cookie="all">(function(c,l,a,r,i,t,y){c[a]=c[a]||function(){(c[a].q=c[a].q||[]).push(arguments)};t=l.createElement(r);t.async=1;t.src="https://www.clarity.ms/tag/"+i;y=l.getElementsByTagName(r)[0];y.parentNode.insertBefore(t,y);})(window,document,"clarity","script","{{ e($clarity) }}");</script>
@endif

{{-- First-Party Visitor Tracker: cookies/ids only after consent (DPDP); anonymous events otherwise --}}
<script>
(function(){
  var KEY = 'amb_consent';
  function getC(n) { var m = document.cookie.match('(?:^|; )' + n + '=([^;]*)'); return m ? decodeURIComponent(m[1]) : ''; }
  function setC(n, v, days) { document.cookie = n + '=' + encodeURIComponent(v) + ';path=/;max-age=' + (days * 86400) + ';SameSite=Lax'; }
  function rnd() { return (window.crypto && crypto.randomUUID) ? crypto.randomUUID() : 'v' + Math.random().toString(36).slice(2) + Date.now().toString(36); }
  var choice = localStorage.getItem(KEY);
  if (choice !== 'all' && choice !== 'default') choice = null;
  var consent = !!choice; // first-party analytics run for both choices; third-party scripts only for 'all'
  var vid = null, sid = 's_' + rnd().slice(0, 16);
  function ids() {
    if (!consent) { vid = null; return; }
    vid = getC('amb_vid') || rnd(); setC('amb_vid', vid, 365);
    sid = sessionStorage.getItem('amb_sid') || sid; sessionStorage.setItem('amb_sid', sid);
  }
  ids();
  var sp = new URLSearchParams(location.search);
  var utm = { utm_source: sp.get('utm_source') || '', utm_medium: sp.get('utm_medium') || '', utm_campaign: sp.get('utm_campaign') || '' };
  if (consent) {
    ['source', 'medium', 'campaign'].forEach(function (k) {
      var v = utm['utm_' + k]; if (v) sessionStorage.setItem('amb_u' + k[0], v); else utm['utm_' + k] = sessionStorage.getItem('amb_u' + k[0]) || '';
    });
  }
  var t0 = Date.now(), maxScroll = 0, exited = false, interacted = false;
  ['mousemove', 'pointerdown', 'touchstart', 'keydown', 'scroll', 'wheel'].forEach(function (ev) { addEventListener(ev, function () { interacted = true; }, { passive: true, once: true }); });
  function tz() { try { return Intl.DateTimeFormat().resolvedOptions().timeZone || ''; } catch (e) { return ''; } }
  /* automation signs (after consent only): used to keep bots out of the visitor and lead tables */
  function botSigns() {
    var b = [], ua = navigator.userAgent || '';
    if (navigator.webdriver) b.push('webdriver');
    if (/HeadlessChrome/i.test(ua)) b.push('headless');
    if (!navigator.languages || !navigator.languages.length) b.push('nolang');
    if (/Chrome\//.test(ua) && !/Android|iPhone|iPad|CriOS|Edg\//.test(ua) && !window.chrome) b.push('nochrome');
    if (!innerWidth || !screen.width) b.push('zerosize');
    if (window.callPhantom || window._phantom) b.push('phantom');
    if (window.__selenium_unwrapped || window._Selenium_IDE_Recorder || document.documentElement.getAttribute('webdriver')) b.push('selenium');
    return b;
  }

  /* Device fingerprint: runs only after the visitor accepted the cookie notice (DPDP). Repeat visits are counted per visitor. */
  function sha(str) {
    if (!(window.crypto && crypto.subtle && window.TextEncoder)) { var h = 5381; for (var i = 0; i < str.length; i++) h = ((h << 5) + h + str.charCodeAt(i)) | 0; return Promise.resolve((h >>> 0).toString(16)); }
    return crypto.subtle.digest('SHA-256', new TextEncoder().encode(str)).then(function (b) { return Array.prototype.map.call(new Uint8Array(b).slice(0, 5), function (x) { return ('0' + x.toString(16)).slice(-2); }).join(''); });
  }
  function mm(q) { try { return matchMedia(q).matches; } catch (e) { return false; } }
  function tryv(f, d) { try { var v = f(); return v === undefined || v === null || v === '' ? d : v; } catch (e) { return d; } }
  function canvasHash(draw) {
    try { var c = document.createElement('canvas'); c.width = 240; c.height = 60; draw(c.getContext('2d')); return sha(c.toDataURL()); } catch (e) { return Promise.resolve('n'); }
  }
  function webgl() {
    var o = { gpu: 'n', gl: 'n' };
    try {
      var g = document.createElement('canvas').getContext('webgl') || document.createElement('canvas').getContext('experimental-webgl');
      if (!g) return Promise.resolve(o);
      var x = g.getExtension('WEBGL_debug_renderer_info');
      o.gpu = x ? g.getParameter(x.UNMASKED_RENDERER_WEBGL) : g.getParameter(g.RENDERER);
      return sha([g.getParameter(g.VERSION), g.getParameter(g.VENDOR), g.getParameter(g.SHADING_LANGUAGE_VERSION), g.getParameter(g.MAX_TEXTURE_SIZE), g.getParameter(g.MAX_VERTEX_ATTRIBS), (g.getSupportedExtensions() || []).join(',')].join('|')).then(function (h) { o.gl = h; return o; });
    } catch (e) { return Promise.resolve(o); }
  }
  function audio() {
    return new Promise(function (res) {
      try {
        var A = window.OfflineAudioContext || window.webkitOfflineAudioContext; if (!A) return res('n');
        var c = new A(1, 4000, 44100), o = c.createOscillator(), k = c.createDynamicsCompressor();
        o.type = 'triangle'; o.frequency.value = 1000; o.connect(k); k.connect(c.destination); o.start(0);
        var done = false, t = setTimeout(function () { if (!done) res('t'); }, 1200);
        c.oncomplete = function (e) { done = true; clearTimeout(t); var d = e.renderedBuffer.getChannelData(0), s = 0; for (var i = 3500; i < 4000; i++) s += Math.abs(d[i]); sha(String(s)).then(res); };
        c.startRendering();
      } catch (e) { res('n'); }
    });
  }
  function fonts() {
    var list = ['Arial', 'Verdana', 'Times New Roman', 'Courier New', 'Georgia', 'Tahoma', 'Trebuchet MS', 'Impact', 'Comic Sans MS', 'Segoe UI', 'Calibri', 'Cambria', 'Consolas', 'Helvetica', 'Menlo', 'Monaco', 'Roboto', 'Ubuntu', 'Noto Sans', 'Lucida Console', 'Palatino', 'Garamond', 'Gill Sans', 'Nirmala UI', 'Mangal'], got = [];
    try {
      var c = document.createElement('canvas').getContext('2d'), t = 'mmmmmmmmmmlli', w = {};
      ['monospace', 'sans-serif', 'serif'].forEach(function (b) { c.font = '40px ' + b; w[b] = c.measureText(t).width; });
      list.forEach(function (f) { for (var b in w) { c.font = '40px "' + f + '",' + b; if (c.measureText(t).width !== w[b]) { got.push(f); return; } } });
    } catch (e) {}
    return got.length + ':' + got.map(function (f) { return f.charAt(0) + f.length; }).join('').slice(0, 40);
  }
  function collect() {
    var n = navigator, s = {};
    s.TZ = tz(); s.LANG = (n.languages && n.languages.length ? n.languages.join('|') : n.language) || '';
    var pl = []; for (var i = 0; n.plugins && i < n.plugins.length; i++) pl.push(n.plugins[i].name);
    s.DPR = window.devicePixelRatio || 1; s.CPU = n.hardwareConcurrency || 0; s.RAM = n.deviceMemory || 0; s.TOUCH = n.maxTouchPoints || 0;
    s.DNT = n.doNotTrack || window.doNotTrack || n.msDoNotTrack || '0';
    s.MATH = [Math.tan(-1e300), Math.sinh(1), Math.acos(0.5), Math.expm1(1), Math.cbrt(100), Math.atanh(0.5)].join(',');
    s.CODEC = ['video/mp4; codecs="avc1.42E01E"', 'video/webm; codecs="vp9"', 'video/mp4; codecs="av01.0.05M.08"', 'audio/mpeg', 'audio/ogg; codecs="opus"', 'audio/mp4; codecs="mp4a.40.2"'].map(function (t) { return tryv(function () { var v = document.createElement('video'); return v.canPlayType(t) ? '1' : '0'; }, '0'); }).join('');
    s.MOTION = mm('(prefers-reduced-motion: reduce)') ? 'reduce' : 'none'; s.COLORDEPTH = screen.colorDepth || 0;
    s.UA = (n.userAgent || '').slice(0, 250); s.PLAT = n.platform || ''; s.VEND = n.vendor || '';
    s.LS = tryv(function () { return localStorage ? 1 : 0; }, 0); s.SS = tryv(function () { return sessionStorage ? 1 : 0; }, 0); s.IDB = window.indexedDB ? 1 : 0;
    s.WRKR = typeof Worker !== 'undefined' ? 1 : 0; s.RTC = (window.RTCPeerConnection || window.webkitRTCPeerConnection) ? 1 : 0;
    s.HDR = mm('(dynamic-range: high)') ? 1 : 0;
    s.CONTRAST = mm('(prefers-contrast: more)') ? 'more' : mm('(prefers-contrast: less)') ? 'less' : mm('(prefers-contrast: custom)') ? 'custom' : 'none';
    s.INVR = mm('(inverted-colors: inverted)') ? 1 : 0; s.FORCED = mm('(forced-colors: active)') ? 1 : 0;
    s.PDF = n.pdfViewerEnabled === undefined ? 'n' : (n.pdfViewerEnabled ? 1 : 0);
    s.NET = tryv(function () { var c = n.connection; return c ? c.effectiveType + ':' + c.downlink : 'n'; }, 'n');
    s.FONT = fonts();
    var jobs = [
      sha(pl.length + ':' + pl.join(',')).then(function (h) { s.PLUG = pl.length + ':' + h; }),
      webgl().then(function (o) { s.GPU = String(o.gpu).slice(0, 150); s.WEBGL = o.gl; }),
      canvasHash(function (c) { c.textBaseline = 'top'; c.font = '16px Arial'; c.fillStyle = '#f60'; c.fillRect(10, 5, 90, 30); c.fillStyle = '#069'; c.fillText('Ambons fp 1.0 \u00e9\u00f1', 4, 20); c.strokeStyle = 'rgba(100,200,50,.7)'; c.arc(150, 30, 20, 0, 6.2); c.stroke(); }).then(function (h) { s.CANVAS = h; }),
      canvasHash(function (c) { c.font = '28px sans-serif'; c.fillText('\ud83d\ude00\ud83c\udf0d\ud83d\udc4d\ud83c\uddee\ud83c\uddf3', 4, 40); }).then(function (h) { s.EMOJI = h; }),
      audio().then(function (h) { s.AUDIO = h; }),
      Promise.resolve(tryv(function () { return n.mediaDevices.enumerateDevices(); }, [])).then(function (d) { var k = { audioinput: 0, videoinput: 0, audiooutput: 0 }; d.forEach(function (x) { if (k[x.kind] !== undefined) k[x.kind]++; }); s.MEDIA = 'a' + k.audioinput + 'v' + k.videoinput + 'o' + k.audiooutput; }, function () { s.MEDIA = 'n'; }),
      Promise.resolve(tryv(function () { return n.getBattery(); }, null)).then(function (b) { s.BATTERY = b ? 'y' + (b.charging ? 1 : 0) : 'n'; }, function () { s.BATTERY = 'n'; }),
      Promise.resolve(tryv(function () { return n.keyboard.getLayoutMap(); }, null)).then(function (m) { s.KBD = m ? m.size : 'n'; }, function () { s.KBD = 'n'; }),
      Promise.all(['notifications', 'geolocation', 'camera', 'microphone'].map(function (p) { return tryv(function () { return n.permissions.query({ name: p }).then(function (r) { return p.charAt(0) + ':' + r.state.charAt(0); }, function () { return p.charAt(0) + ':n'; }); }, Promise.resolve(p.charAt(0) + ':n')); })).then(function (a) { s.PERM = a.join(','); }),
      new Promise(function (res) { var ss = window.speechSynthesis, rec = (window.SpeechRecognition || window.webkitSpeechRecognition) ? 1 : 0; if (!ss) { s.SPCH = 'n'; return res(); } var done = function () { s.SPCH = 'v' + ss.getVoices().length + 'r' + rec; res(); }; if (ss.getVoices().length) done(); else setTimeout(done, 300); })
    ];
    return Promise.all(jobs).then(function () { return s; });
  }
  var fpRan = false;
  function runFp() {
    if (!consent || fpRan) return Promise.resolve();
    fpRan = true;
    return collect().then(function (sig) {
      return fetch('/api/track/fp', { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify({ consent: true, visitor_id: vid, signals: sig }) });
    }).then(function (r) { return r.ok ? r.json() : null; }).then(function (r) {
      if (r && r.visitor_id && r.visitor_id !== vid) { vid = r.visitor_id; setC('amb_vid', vid, 365); }
    }).catch(function () {});
  }

  function send(type, name, extra) {
    var o = {
      session_id: sid, visitor_id: vid, consent: consent, consent_level: choice, event_type: type, element_name: name || null,
      page_url: location.pathname + location.search,
      referrer: document.referrer || 'direct',
      utm_source: utm.utm_source || 'direct', utm_medium: utm.utm_medium || null, utm_campaign: utm.utm_campaign || null,
      screen: screen.width + 'x' + screen.height, language: navigator.language || ''
    };
    if (consent) { o.tz = tz(); if (type === 'pageview') o.bs = botSigns(); if (type === 'page_exit') o.interacted = interacted; }
    for (var k in (extra || {})) o[k] = extra[k];
    var payload = JSON.stringify(o);
    if (navigator.sendBeacon) navigator.sendBeacon('/api/track', new Blob([payload], { type: 'application/json' }));
    else fetch('/api/track', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: payload, keepalive: true }).catch(function(){});
  }
  if (consent) Promise.race([runFp(), new Promise(function (r) { setTimeout(r, 2500); })]).then(function () { send('pageview', null); });
  else send('pageview', null);

  /* scroll depth + time on page */
  function onScroll() {
    var h = document.documentElement, max = h.scrollHeight - innerHeight;
    var p = max > 0 ? Math.round(Math.min(100, (scrollY / max) * 100)) : 100;
    if (p > maxScroll) maxScroll = p;
  }
  addEventListener('scroll', onScroll, { passive: true }); onScroll();
  function exit() {
    if (exited) return; exited = true;
    send('page_exit', null, { duration: Math.round((Date.now() - t0) / 1000), scroll_depth: maxScroll });
  }
  addEventListener('pagehide', exit);
  document.addEventListener('visibilitychange', function () { if (document.visibilityState === 'hidden') exit(); else { exited = false; t0 = Date.now(); } });

  /* clicks on buttons / links */
  document.addEventListener('click', function (e) {
    var t = e.target.closest('a,button,summary,[data-track]');
    if (!t) return;
    var label = t.getAttribute('data-track') || t.getAttribute('aria-label') || (t.innerText || '').trim().replace(/\s+/g, ' ').slice(0, 60) || t.id || t.tagName.toLowerCase();
    send('click', label, { target: t.getAttribute('href') || t.id || null });
  }, { passive: true });

  /* form start / submit */
  var started = {};
  function fname(f) { return f.id || f.getAttribute('name') || f.getAttribute('action') || 'form'; }
  document.addEventListener('focusin', function (e) {
    var f = e.target.closest && e.target.closest('form'); if (!f) return;
    var n = fname(f); if (!started[n]) { started[n] = 1; send('form_start', n); }
  });
  document.addEventListener('submit', function (e) { send('form_submit', fname(e.target)); });

  /* section views */
  if ('IntersectionObserver' in window) {
    var seen = {};
    var io = new IntersectionObserver(function (en) {
      en.forEach(function (x) { if (x.isIntersecting && !seen[x.target.id]) { seen[x.target.id] = 1; send('section_view', x.target.id); } });
    }, { threshold: 0.4 });
    document.addEventListener('DOMContentLoaded', function () { document.querySelectorAll('main section[id]').forEach(function (s) { io.observe(s); }); });
  }

  /* third-party ad/analytics pixels: only after "Accept all cookies" */
  function loadThirdParty() {
    if (choice !== 'all' || window.__ambTP) return; window.__ambTP = 1;
    document.querySelectorAll('script[data-cookie="all"]').forEach(function (o) {
      var n = document.createElement('script');
      if (o.getAttribute('data-src')) { n.src = o.getAttribute('data-src'); n.async = true; } else n.text = o.text;
      document.head.appendChild(n);
    });
  }
  document.addEventListener('DOMContentLoaded', loadThirdParty);

  /* Cookie notice: small, non-blocking */
  document.addEventListener('DOMContentLoaded', function () {
    if (choice) return;
    var b = document.createElement('div');
    b.setAttribute('role', 'region'); b.setAttribute('aria-label', 'Cookie notice');
    b.className = 'fixed z-[60] inset-x-0 bottom-0 sm:inset-x-auto sm:bottom-4 sm:left-4 sm:w-[330px] bg-paper text-ink border-t border-line sm:border sm:rounded-2xl shadow-lg px-3 pt-2 pb-[max(0.5rem,env(safe-area-inset-bottom))] sm:p-3.5 text-[12px] leading-snug font-normal';
    b.innerHTML = '<p class="text-mute mb-2">We use cookies and a device fingerprint to count repeat visits. <span class="hidden sm:inline">Accept all also enables ad and analytics cookies.</span> <a href="/privacy-policy" class="text-bluetext underline">Privacy policy</a></p>'
      + '<div class="flex gap-2"><button type="button" data-consent="all" class="flex-1 whitespace-nowrap rounded-full bg-blue text-blueink font-display font-medium text-[12px] min-h-[32px] px-2.5 cursor-pointer">Accept all cookies</button>'
      + '<button type="button" data-consent="default" class="flex-1 whitespace-nowrap rounded-full border border-line bg-paper text-ink font-display font-medium text-[12px] min-h-[32px] px-2.5 cursor-pointer">Accept default</button></div>';
    document.body.appendChild(b);
    b.addEventListener('click', function (e) {
      var c = e.target.closest('[data-consent]'); if (!c) return;
      choice = c.getAttribute('data-consent'); localStorage.setItem(KEY, choice); consent = true;
      ids(); loadThirdParty(); runFp(); b.remove();
    });
  });
})();
</script>
