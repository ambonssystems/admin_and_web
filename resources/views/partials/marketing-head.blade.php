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
  var t0 = Date.now(), maxScroll = 0, exited = false;

  function send(type, name, extra) {
    var o = {
      session_id: sid, visitor_id: vid, consent: consent, consent_level: choice, event_type: type, element_name: name || null,
      page_url: location.pathname + location.search,
      referrer: document.referrer || 'direct',
      utm_source: utm.utm_source || 'direct', utm_medium: utm.utm_medium || null, utm_campaign: utm.utm_campaign || null,
      screen: screen.width + 'x' + screen.height, language: navigator.language || ''
    };
    for (var k in (extra || {})) o[k] = extra[k];
    var payload = JSON.stringify(o);
    if (navigator.sendBeacon) navigator.sendBeacon('/api/track', new Blob([payload], { type: 'application/json' }));
    else fetch('/api/track', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: payload, keepalive: true }).catch(function(){});
  }
  send('pageview', null);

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
    b.className = 'fixed z-[60] inset-x-0 top-0 sm:inset-x-auto sm:top-auto sm:bottom-4 sm:left-4 sm:w-[330px] bg-paper text-ink border-b border-line sm:border sm:rounded-2xl shadow-lg px-3 py-2 sm:p-3.5 text-[12px] leading-snug font-normal';
    b.innerHTML = '<p class="text-mute mb-2">We use cookies to improve this site. Accept all also enables ad and analytics cookies.</p>'
      + '<div class="flex gap-2"><button type="button" data-consent="all" class="flex-1 whitespace-nowrap rounded-full bg-blue text-blueink font-display font-medium text-[12px] min-h-[32px] px-2.5 cursor-pointer">Accept all cookies</button>'
      + '<button type="button" data-consent="default" class="flex-1 whitespace-nowrap rounded-full border border-line bg-paper text-ink font-display font-medium text-[12px] min-h-[32px] px-2.5 cursor-pointer">Accept default</button></div>';
    document.body.appendChild(b);
    b.addEventListener('click', function (e) {
      var c = e.target.closest('[data-consent]'); if (!c) return;
      choice = c.getAttribute('data-consent'); localStorage.setItem(KEY, choice); consent = true;
      ids(); loadThirdParty(); b.remove();
    });
  });
})();
</script>
