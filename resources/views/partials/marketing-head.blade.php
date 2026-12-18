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
<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','{{ e($gtm) }}');</script>
@endif

@if ($ga4 || $gads)
<script async src="https://www.googletagmanager.com/gtag/js?id={{ e($ga4 ?: $gads) }}"></script>
<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());@if($ga4)gtag('config','{{ e($ga4) }}');@endif @if($gads)gtag('config','{{ e($gads) }}');@endif</script>
@endif

@if ($metaPixel)
<script>!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init','{{ e($metaPixel) }}');fbq('track','PageView');</script>
@endif

@if ($clarity)
<script>(function(c,l,a,r,i,t,y){c[a]=c[a]||function(){(c[a].q=c[a].q||[]).push(arguments)};t=l.createElement(r);t.async=1;t.src="https://www.clarity.ms/tag/"+i;y=l.getElementsByTagName(r)[0];y.parentNode.insertBefore(t,y);})(window,document,"clarity","script","{{ e($clarity) }}");</script>
@endif

{{-- First-Party Zero-Click-Miss Tracker (navigator.sendBeacon) --}}
<script>
(function(){
  var sid = sessionStorage.getItem('amb_sid');
  if (!sid) { sid = 's_' + Math.random().toString(36).slice(2) + Date.now().toString(36); sessionStorage.setItem('amb_sid', sid); }
  var sp = new URLSearchParams(location.search);
  var utm = {
    utm_source: sp.get('utm_source') || sessionStorage.getItem('amb_us') || '',
    utm_medium: sp.get('utm_medium') || sessionStorage.getItem('amb_um') || '',
    utm_campaign: sp.get('utm_campaign') || sessionStorage.getItem('amb_uc') || ''
  };
  if (utm.utm_source) sessionStorage.setItem('amb_us', utm.utm_source);
  if (utm.utm_medium) sessionStorage.setItem('amb_um', utm.utm_medium);
  if (utm.utm_campaign) sessionStorage.setItem('amb_uc', utm.utm_campaign);

  function send(type, elName) {
    var payload = JSON.stringify({
      session_id: sid,
      event_type: type,
      element_name: elName || null,
      page_url: location.pathname + location.search,
      referrer: document.referrer || 'direct',
      utm_source: utm.utm_source || 'direct',
      utm_medium: utm.utm_medium || null,
      utm_campaign: utm.utm_campaign || null
    });
    if (navigator.sendBeacon) {
      navigator.sendBeacon('/api/track', new Blob([payload], { type: 'application/json' }));
    } else {
      fetch('/api/track', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: payload, keepalive: true }).catch(function(){});
    }
  }
  send('pageview', null);
  document.addEventListener('click', function(e) {
    var t = e.target.closest('[data-track]');
    if (t) send('click', t.getAttribute('data-track'));
  }, { passive: true });
})();
</script>

