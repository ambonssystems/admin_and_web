<?php

namespace App\Services;

use App\Models\Store;

/**
 * Fills the store template with a store's own details. A real store's site shows only what the owner filled in: every sample value,
 * sample photo and sample stock is taken out. Only the Ambons demo ($demo) keeps the sample content around its details.
 * The stock section shows the store's own medicines, and is hidden while it has none.
 */
class StoreSiteData
{
    // Template rows whose value is empty are not shown; nor is anything that only makes sense with stock.
    private const HIDE = '#tlink,#slog,.facts,[data-f]:empty,dt:has(+dd[data-f]:empty),dt:has(+dd>[data-f]:empty),dd:has(>[data-f]:empty),p:has(>[data-f]:empty),small:has(>[data-f]:empty),.tag:has(>[data-f]:empty),#visit div:has(>p[data-f]:empty)';

    public static function apply(string $html, Store $s, bool $demo = false, array $extra = []): string
    {
        $html = preg_replace_callback('#(<script id="store-data" type="application/json">)(.*?)(</script>)#s', function ($m) use ($s, $demo, $extra) {
            $d = json_decode($m[2], true);
            if (!is_array($d)) return $m[0];
            $own = self::details($s);
            if ($demo) {
                foreach (['en', 'hi'] as $l) $d[$l] = array_merge($d[$l] ?? [], array_filter($own[$l], fn ($v) => $v !== ''));
                $d['common'] = array_merge($d['common'] ?? [], array_filter($own['common'], fn ($v) => $v !== ''));
            } else {
                $rows = self::stock($s);
                $d = $own + ['stock' => $rows];
                $d['common'] = $extra + $d['common'];
                if ($rows) $d['common']['stockDateShort'] = \App\Models\StoreProduct::where('store_id', $s->id)->max('updated_at') ? \Illuminate\Support\Carbon::parse(\App\Models\StoreProduct::where('store_id', $s->id)->max('updated_at'))->format('j M') : '';
                if ($day = $d['common']['stockDateShort'] ?? '') { $d['en']['stockUpdated'] = 'Updated ' . $day; $d['hi']['stockUpdated'] = $day . ' को अपडेट'; }
            }

            return $m[1] . json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) . $m[3];
        }, $html, 1) ?? $html;

        if (!$demo) $html = self::strip($html, $s);
        if (!$demo || $s->favicon) {   // the store's own icon, else a square with its first letter; the logo is for the navbar
            $html = preg_replace('#<link\b[^<>]*\brel="(?:shortcut )?icon"[^<>]*>#i', '', $html);
            $html = preg_replace_callback('#</head>#i', fn () => '<link rel="icon" href="' . e($s->favicon ?: self::letterIcon($s)) . '"></head>', $html, 1);
        }

        return $demo ? $html : StoreDisclosure::apply($html, $s);
    }

    /** An uploaded theme gets the store's details two ways: {{store_name}}-style marks in its HTML, and the store-data block its scripts can read. */
    public static function theme(string $html, Store $s, string $base = ''): string
    {
        $values = ['store_name' => $s->store_name, 'owner_name' => $s->owner_name, 'city' => $s->city, 'state' => $s->state, 'pincode' => $s->pincode,
            'address' => $s->store_address ?: $s->city, 'phone' => '+91 ' . $s->mobile, 'licence_no' => $s->drug_licence_no, 'pharmacist_name' => $s->pharmacist_name, 'photo' => $s->store_photo, 'logo' => $s->logo];
        $html = preg_replace_callback('/\{\{\s*([a-z_]+)\s*\}\}/', fn ($m) => array_key_exists($m[1], $values) ? e((string) $values[$m[1]]) : $m[0], $html);
        if (!str_contains($html, 'id="store-data"')) $html = preg_replace_callback('#</head>#i', fn () => '<script id="store-data" type="application/json">{}</script></head>', $html, 1);

        // a theme's own scripts often hold markup in strings; the server's text replacements must never reach into them
        $scripts = [];
        $html = preg_replace_callback('#<script(?![^>]*id="store-data")[^>]*>.*?</script>#is', function ($m) use (&$scripts) {
            $scripts[] = $m[0];

            return '<!--ambons-script-' . (count($scripts) - 1) . '-->';
        }, $html) ?? $html;

        // every theme shows a shopfront: the owner's photo, else the sample one with the store's name on its signboard
        $photo = $s->store_photo ?: self::signboard($s, $base);
        $html = self::apply($html, $s, false, $photo ? ['photo' => $photo] : []);
        $html = preg_replace_callback('#<!--ambons-script-(\d+)-->#', fn ($m) => $scripts[(int) $m[1]] ?? '', $html);
        $own = json_encode(['logo' => (string) $s->logo, 'photo' => $photo, 'name' => (string) $s->store_name], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
        $tag = self::NO_SHADOW . '<script>(' . self::BRAND_JS . ')(' . $own . ')</script>';

        return preg_match('#</body>#i', $html) ? preg_replace_callback('#</body>(?![\s\S]*</body>)#i', fn () => $tag . '</body>', $html, 1) : $html . $tag;
    }

    private const NO_SHADOW = '<style>*:not(#a#b):not(:focus-visible),*:not(#a#b)::before,*:not(#a#b)::after{box-shadow:none!important}</style>';

    // Themes draw their page with their own scripts, so the navbar and photo are put right after each drawing:
    // the logo (or just the name) with no icon beside it, and a shopfront photo even in a theme that has none.
    private const BRAND_JS = <<<'JS'
function (own) {
  var app = document.getElementById('app') || document.body;
  function img(src, alt, css) { var i = document.createElement('img'); i.src = src; i.alt = alt; i.style.cssText = css; return i; }
  function fix() {
    var head = app.querySelector('header') || app.querySelector('.top'); if (!head) return;
    head.querySelectorAll('.mark').forEach(function (e) { e.remove(); });
    var brand = head.querySelector('.brand, .logo, .nm');
    if (brand) Array.prototype.slice.call(brand.children).forEach(function (c) { if (c.tagName !== 'IMG' && !c.textContent.trim()) c.remove(); });
    if (own.logo && !head.querySelector('img[data-logo]')) {
      var logo = img(own.logo, own.name, 'display:block;height:40px;width:auto;max-width:180px;object-fit:contain');
      logo.setAttribute('data-logo', '');
      if (brand) { brand.textContent = ''; brand.appendChild(logo); } else (head.querySelector('.top') || head).prepend(logo);
    }
    if (!own.logo && !brand && !head.querySelector('[data-name]') && head.textContent.indexOf(own.name) < 0) {
      var name = document.createElement('b'); name.setAttribute('data-name', ''); name.textContent = own.name; (head.querySelector('.top') || head).prepend(name);
    }
    if (own.photo && !app.querySelector('img[data-shop], img[src$="storefront-photo.webp"]') && !Array.prototype.some.call(app.querySelectorAll('img'), function (i) { return i.getAttribute('src') === own.photo; })) {
      var shop = img(own.photo, own.name, 'display:block;width:calc(100% - 40px);max-width:1140px;height:auto;margin:20px auto;border-radius:24px');
      shop.setAttribute('data-shop', '');
      head.after(shop);
    }
  }
  var css = document.createElement('style');   // a theme that crops the picture keeps the signboard in view
  css.textContent = 'img[src^="data:image/svg+xml"]{object-position:center top!important}@media(max-width:700px){img[src^="data:image/svg+xml"]{object-position:82% top!important}}';
  document.head.appendChild(css);
  new MutationObserver(fix).observe(app, { childList: true, subtree: true });
  fix();
}
JS;

    private static function letterIcon(Store $s): string
    {
        $letter = htmlspecialchars(mb_strtoupper(mb_substr((string) $s->store_name, 0, 1)), ENT_XML1);

        return 'data:image/svg+xml;base64,' . base64_encode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" rx="16" fill="#157f5b"/><text x="32" y="44" text-anchor="middle" font-family="sans-serif" font-size="34" font-weight="700" fill="#fff">' . $letter . '</text></svg>');
    }

    /** The sample shopfront with the store's name painted on its empty signboard, as one picture, so any theme can crop it. */
    private static function signboard(Store $s, string $base): string
    {
        $file = base_path('store-demo/demo-store/assets/storefront-photo.webp');
        if (!is_file($file)) $file = dirname(base_path()) . '/store-demo/demo-store/assets/storefront-photo.webp';
        if (!is_file($file)) return $base . 'assets/storefront-photo.webp';
        $name = htmlspecialchars((string) $s->store_name, ENT_XML1);
        $size = min(80, (int) (1400 / max(1, mb_strlen((string) $s->store_name))));

        // shortcut: the photo travels inside each page (about 250 KB); give it its own cached address if pages feel slow
        return 'data:image/svg+xml;base64,' . base64_encode('<svg xmlns="http://www.w3.org/2000/svg" width="1536" height="1024" viewBox="0 0 1536 1024"><image width="1536" height="1024" href="data:image/webp;base64,'
            . base64_encode(file_get_contents($file)) . '"/><text x="1370" y="' . (146 + (int) ($size / 3)) . '" text-anchor="end" font-family="sans-serif" font-weight="600" font-size="' . $size . '" fill="#fff">' . $name . '</text></svg>');
    }

    private const EXTRA_CSS = '.vgrid2{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:24px;align-items:stretch;margin-top:20px}.vcard{border:1px solid var(--line,#ddd);border-radius:24px;padding:28px;display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:24px;align-content:center}.vcard:has(.vtime p:empty){grid-template-columns:minmax(0,1fr)}.vtime:has(p:empty){display:none}.vcol{display:grid;gap:20px;align-content:start}@media(max-width:560px){.vcard{grid-template-columns:minmax(0,1fr)}}.vcard h3{margin:0 0 4px}.vcard p{margin:0;overflow-wrap:anywhere}.vmap{border:1px solid var(--line,#ddd);border-radius:24px;width:100%;height:100%;min-height:300px}'
        . '#qr .qrw{max-width:1140px;margin:0 auto;border:1px solid var(--line,#ddd);border-radius:24px;width:calc(100% - 40px);padding:32px;grid-template-columns:auto minmax(0,520px);justify-content:space-between}#qr .poster{width:min(360px,100%);max-width:none;justify-self:center}#qr #qrc{width:100%;height:auto;max-width:300px;aspect-ratio:1;margin-left:auto;margin-right:auto}#qr #qrc img,#qr #qrc canvas{width:100%!important;height:auto!important}.qdl{margin-top:20px}'
        . '.flogo{display:block;height:44px;width:auto;max-width:200px;object-fit:contain;margin-bottom:6px}'
        . '.schip{display:inline-flex;align-items:center;overflow:hidden;max-width:min(420px,100%);border:1px solid var(--line,#ddd);border-radius:999px;padding:9px 0;font-size:13px;white-space:nowrap}.schip-t{display:inline-flex;flex:none;width:max-content;animation:schip 24s linear infinite}.schip-t span{flex:none;padding:0 24px}.schip:hover .schip-t{animation-play-state:paused}@keyframes schip{to{transform:translateX(-50%)}}@media(prefers-reduced-motion:reduce){.schip{white-space:normal}.schip-t{animation:none;display:grid;gap:2px}.schip-t span[aria-hidden]{display:none}}'
        . '@media(max-width:860px){.vgrid2,#qr .qrw{grid-template-columns:minmax(0,1fr)}#qr .qrw{padding:20px}}';

    /** The hero chip the owner can switch on: today's state of the stock, then the last inspection, scrolling one after the other. */
    private static function chip(Store $s): string
    {
        if (!$s->site_chip) return '';
        $items = [];
        $mine = \App\Models\StoreProduct::where('store_id', $s->id);
        $removedOn = $s->stock_removed_on ? substr((string) $s->stock_removed_on, 0, 10) : '';
        $day = max(substr((string) (clone $mine)->max('updated_at'), 0, 10), $removedOn);
        if ($day !== '') {
            $added = (clone $mine)->whereDate('created_at', $day)->count();
            $removed = $removedOn === $day ? (int) $s->stock_removed : 0;
            $expired = (clone $mine)->whereDate('expiry', '<', today())->count();
            $items[] = 'Stock updated ' . \Illuminate\Support\Carbon::parse($day)->format('j M Y') . ": $added added, $removed removed, $expired expired";
        }
        if ($s->inspected_on) $items[] = 'Last inspection ' . \Illuminate\Support\Carbon::parse($s->inspected_on)->format('j M Y') . ($s->inspected_by ? ' by ' . $s->inspected_by : '');
        if (!$items) return '';
        $row = fn (string $hidden) => implode('', array_map(fn ($t) => "<span$hidden>" . e($t) . '</span>', $items));

        return '<span class="schip" role="note"><span class="schip-t">' . $row('') . $row(' aria-hidden="true"') . '</span></span>';
    }

    private static function stock(Store $s): array
    {
        return \App\Models\StoreProduct::where('store_id', $s->id)->where('on_website', true)->orderBy('category')->orderBy('name')->get()
            ->map(fn ($p) => ['category' => $p->category, 'brand' => $p->name, 'salt' => (string) $p->salt, 'pack' => (string) $p->pack, 'mrp' => $p->mrp, 'status' => $p->status, 'rx' => $p->rx])->all();
    }

    private static function details(Store $s): array
    {
        $area = trim($s->city . ($s->pincode ? ' ' . $s->pincode : ''));
        $text = [
            'name' => (string) $s->store_name, 'brandName' => (string) $s->store_name, 'nameSuffix' => '', 'area' => (string) $s->city,
            'holderName' => (string) $s->licence_holder, 'holderAddress' => (string) $s->licence_address, 'storeAddress' => $s->store_address ?: $area,
            'pharmacistName' => (string) $s->pharmacist_name,
            'licenceValidTill' => $s->licence_valid_upto ? \Illuminate\Support\Carbon::parse($s->licence_valid_upto)->format('j F Y') : '',
        ] + array_fill_keys(['hoursToday', 'sinceYear', 'sinceText', 'stockUpdated', 'stockNext', 'pharmacistQualification', 'pharmacyCouncil', 'pharmacistHours', 'termsUpdated'], '') + ['terms' => []];
        $dl = (string) $s->drug_licence_no;

        return [
            'en' => $text + ['headline' => 'Your trusted neighbourhood chemist in ' . $s->city, 'timings' => self::timings($s, false)],
            'hi' => $text + ['headline' => $s->city . ' में आपका भरोसेमंद केमिस्ट', 'timings' => self::timings($s, true)],
            'common' => ['dl20b' => $dl, 'dl21b' => (string) $s->drug_licence_no2, 'dlShort' => $dl, 'gstin' => '', 'stockDateShort' => '', 'showNameSuffix' => false,
                'phone' => '+91 ' . substr((string) $s->mobile, 0, 5) . ' ' . substr((string) $s->mobile, 5), 'pharmacistReg' => (string) $s->pharmacist_reg_no],
        ];
    }

    private static function timings(Store $s, bool $hindi): string
    {
        if (!$s->opens_at || !$s->closes_at) return '';
        $at = fn (string $t) => \Illuminate\Support\Carbon::createFromFormat('H:i', $t)->format('g:i A');
        $text = $s->opens_at === $s->closes_at ? ($hindi ? '24 घंटे खुला' : 'Open 24 hours') : $at($s->opens_at) . ($hindi ? ' से ' : ' to ') . $at($s->closes_at);
        if ($s->closed_day === null) return $text;
        $day = ($hindi ? ['रविवार', 'सोमवार', 'मंगलवार', 'बुधवार', 'गुरुवार', 'शुक्रवार', 'शनिवार'] : ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'])[(int) $s->closed_day];

        return $text . ($hindi ? "। $day को बंद।" : ". Closed on $day.");
    }

    // menu links scroll to their section and leave the address bar as it was
    public const NO_HASH_JS = <<<'JS'
(function () {
  if (window.noHash) return; window.noHash = 1;
  if (location.hash) history.replaceState(history.state, '', location.pathname + location.search);
  document.addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest('a[href^="#"]'); if (!a || e.defaultPrevented) return;
    var id = a.getAttribute('href').slice(1), to = id && document.getElementById(id);
    e.preventDefault();   // under /s/<name> a <base> would turn "#x" into another page
    if (!to) { if (!id || id === 'top') window.scrollTo(0, 0); return; }
    to.scrollIntoView({ block: 'start' });
    to.setAttribute('tabindex', '-1'); to.focus({ preventScroll: true });
  });
})();
JS;

    // Open or closed by the store's own hours in India time, whatever the visitor's clock zone; rechecked every half minute.
    private const BOARD_JS = <<<'JS'
function (h) {
  function isOpen(day, now) {
    var from = mins(h.from), to = mins(h.to), off = h.off, prev = (day + 6) % 7;
    if (from === to) return day !== off;
    if (from < to) return day !== off && now >= from && now < to;
    return (day !== off && now >= from) || (prev !== off && now < to);   // runs past midnight
  }
  function mins(t) { var p = t.split(':'); return p[0] * 60 + +p[1]; }
  function box() {
    var art = document.querySelector('.art'); if (art) return art;
    var img = Array.prototype.find.call(document.querySelectorAll('img'), function (i) { var src = i.getAttribute('src') || ''; return !i.hasAttribute('data-logo') && (src.indexOf('data:image/svg+xml') === 0 || (h.photo && src === h.photo)); });
    return img && img.parentElement;
  }
  function add(to, cls, after) { var d = document.createElement('div'); d.className = cls; if (after) after.after(d); else to.appendChild(d); return d; }
  function draw() {
    var ist = new Date(Date.now() + 19800000), open = isOpen(ist.getUTCDay(), ist.getUTCHours() * 60 + ist.getUTCMinutes());
    var art = box(); if (!art) return;
    if (!art.querySelector(':scope > .oboard')) {
      if (getComputedStyle(art).position === 'static') art.style.position = 'relative';
      art.classList.add('shopbox');
      var img = art.querySelector(':scope > img');
      var shut = add(art, 'shut' + (h.photo ? '' : ' drawn'), img); shut.setAttribute('aria-hidden', 'true');
      var board = add(art, 'oboard'); board.setAttribute('role', 'status'); board.appendChild(document.createElement('b'));
    }
    art.classList.toggle('closed', !open);
    var word = art.querySelector(':scope > .oboard b'), now = open ? 'Open' : 'Closed';
    if (word.textContent !== now) word.textContent = now;
  }
  draw(); setInterval(draw, 30000);
  new MutationObserver(draw).observe(document.body, { childList: true, subtree: true });
}
JS;

    private const BOARD_CSS = '.shopbox .shut{display:none;position:absolute;left:0;right:0;top:0;bottom:0;pointer-events:none;background:repeating-linear-gradient(180deg,rgba(20,24,28,.62) 0 9px,rgba(120,128,136,.5) 9px 11px,rgba(20,24,28,.62) 11px 18px)}.shopbox .shut.drawn{top:24%}.shopbox.closed .shut{display:block}'
        . '.shopbox .oboard{position:absolute;right:4%;bottom:5%;z-index:2;background:#fff;color:#12603f;border:3px solid currentColor;border-radius:10px;padding:6px 14px;text-align:center;font-size:clamp(13px,2vw,20px);line-height:1.2}.shopbox .oboard::after{content:"";position:absolute;left:18%;right:18%;top:100%;height:12px;margin-top:3px;border-left:3px solid currentColor;border-right:3px solid currentColor}.shopbox .oboard b{text-transform:uppercase;letter-spacing:.06em}.shopbox.closed .oboard{color:#a3241b}';

    /** The sample text, photo and links written into the template itself. */
    private static function strip(string $html, Store $s): string
    {
        $name = e($s->store_name);
        // text the page script fills in later: leave nothing sample behind in the source
        $html = preg_replace('#(<[a-z0-9]+\b[^<>]*\sdata-f="[^"]*"[^<>]*>)[^<]*(</)#', '$1$2', $html);
        $html = preg_replace('#<title>.*?</title>#s', '<title>' . $name . '</title>', $html, 1);
        $html = preg_replace('#<meta name="claude:search"[^>]*>#', '', $html);
        $html = str_replace(['<span class="nb">Ambons</span><span class="ns"> Medical Store</span>', 'aria-label="Ambons Medical Store"'], ['<span class="nb">' . $name . '</span><span class="ns"></span>', 'aria-label="' . $name . '"'], $html);
        // the navbar shows the logo, else the name; never an icon
        $html = preg_replace('#<span class="amark"[^>]*>A</span>#', '', $html);
        if ($s->logo) $html = preg_replace_callback('#<span class="bname[^"]*"[^>]*>\s*<span class="nb">.*?</span>\s*<span class="ns">.*?</span>\s*</span>#s',
            fn () => '<img src="' . e($s->logo) . '" alt="' . $name . '" style="display:block;height:40px;width:auto;max-width:180px;object-fit:contain">', $html, 1);
        // one licence number is collected, so one row, not separate 20B and 21B rows
        $html = preg_replace(['#<dt data-i="l3">.*?</dd>#s', '#<p>DL 21B:.*?</p>#s'], '', $html);
        $html = str_replace(['<p>DL 20B: ', 'DL 20B &amp; 21B · '], ['<p>Drug licence: ', 'DL · '], $html);
        // the shopfront: the store's own photo, else the drawn one with the store's name on its signboard
        if ($s->store_photo) {
            $photo = '<img class="photo" src="' . e($s->store_photo) . '" alt="' . $name . '">';
            $html = preg_replace_callback('#(<div class="art">)\s*<img class="photo".*?</svg>(\s*<div class="lic">.*?</div>)(\s*</div>)#s', fn ($m) => $m[1] . $photo . $m[2] . $m[3], $html, 1);
        } else {
            $html = preg_replace_callback('#(<tspan class="nb"[^>]*>)Ambons(</tspan><tspan class="ns"[^>]*>) Medical Store(</tspan>)#', fn ($m) => $m[1] . $name . $m[2] . $m[3], $html, 1);
        }
        // the name sits at the right end of the signboard
        $html = preg_replace('#(<text id="sign") x="870" y="158" text-anchor="middle"#', '$1 x="1420" y="158" text-anchor="end"', $html, 1);
        $timed = $s->opens_at && $s->closes_at;
        $js = self::NO_HASH_JS . ($timed ? '(' . self::BOARD_JS . ')(' . json_encode(['from' => $s->opens_at, 'to' => $s->closes_at, 'off' => $s->closed_day === null ? -1 : (int) $s->closed_day, 'photo' => (string) $s->store_photo], JSON_HEX_TAG | JSON_UNESCAPED_SLASHES) . ')' : '');
        $html = preg_replace_callback('#</body>(?![\s\S]*</body>)#i', fn () => '<script>' . $js . '</script></body>', $html, 1);
        $html = preg_replace('#(<text id="signsub") x="1250"#', '$1 x="1420"', $html, 1);
        // address, timings and phone in one card, with the map beside it
        $where = trim(($s->store_address ?: $s->city) . ($s->pincode && !str_contains((string) $s->store_address, (string) $s->pincode) ? ' ' . $s->pincode : ''));
        $map = 'https://www.google.com/maps?q=' . rawurlencode($s->store_name . ', ' . $where) . '&output=embed';
        $html = preg_replace_callback('#<div class="visit">\s*<div>.*?</p></div>\s*</div>#s', fn () => '<div class="vgrid2"><div class="vcard"><div class="vcol"><div><h3 data-i="v1">Address</h3><p data-f="storeAddress"></p></div><div><h3 data-i="v3">Call</h3><p data-f="phone"></p></div></div><div class="vcol vtime"><div><h3 data-i="v2">Timings</h3><p data-f="timings"></p></div></div></div>'
            . '<iframe class="vmap" title="Map to ' . $name . '" src="' . e($map) . '" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe></div>', $html, 1);
        if ($s->logo) $html = preg_replace_callback('#<span class="n2" data-n2><span class="nb">.*?</span><span class="ns">.*?</span></span>#s',
            fn () => '<img class="flogo" src="' . e($s->logo) . '" alt="' . $name . '">', $html, 1);
        // the billing counter QR: one card, a bigger code, and a download behind the email code
        $html = preg_replace('#(<section id="qr">.*?<ol class="steps">.*?</ol>)#s', '$1<button type="button" class="btn p qdl" data-lic="qr" data-title="Download our QR code">Download QR</button>', $html, 1);
        if ($chip = self::chip($s)) $html = preg_replace_callback('#<a class="btn" href="\#visit" data-i="b2">[^<]*</a>#', fn ($m) => $m[0] . $chip, $html, 1);
        // headings and help text that spoke of stock or a particular state
        $by = $s->state ? ', ' . e($s->state) : '';
        $wholesale = $s->store_type === 'wholesale';
        foreach ([
            'lead' => ['Check our licence and find out how to reach us before you come in.', 'आने से पहले हमारा लाइसेंस देखें और हम तक पहुँचने का तरीक़ा जानें।'],
            'qk' => ['Scan to see our licence', 'लाइसेंस देखने के लिए स्कैन करें'],
            'qS' => ['Scan it with your phone camera to open this page.', 'फ़ोन के कैमरे से स्कैन करें और यह पेज खुल जाएगा।'],
            'q3' => ['Check our licence and contact details.', 'हमारा लाइसेंस और संपर्क देखें।'],
            'lS' => ['Issued by the Drugs Licensing Authority' . $by . '.', 'औषधि लाइसेंसिंग प्राधिकारी द्वारा जारी।'],
            'l2' => ['Drug licence number', 'ड्रग लाइसेंस नंबर'],
            'licT' => [$wholesale ? 'Licensed wholesale pharmacy' : 'Licensed retail pharmacy', $wholesale ? 'लाइसेंस वाली थोक फार्मेसी' : 'लाइसेंस वाली रिटेल फार्मेसी'],
        ] as $key => [$en, $hi]) {
            $html = preg_replace_callback('#(\sdata-i="' . $key . '"[^<>]*>)[^<]*(</)#', fn ($m) => $m[1] . $en . $m[2], $html);
            $html = preg_replace_callback('#(?<=[{,\s])' . $key . ':"[^"]*"#', fn () => $key . ':' . json_encode($hi, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG), $html, 1);
        }
        // the QR code opens this store's own site, not the template's
        $html = preg_replace("#const url='https://claude\\.ai/[^']*';#", "const url=location.origin+'/';", $html);
        $html = preg_replace('#<a\b[^<>]*\sid="slog"[^<>]*>.*?</a>#s', '', $html);

        $css = self::HIDE . (\App\Models\StoreProduct::where('store_id', $s->id)->where('on_website', true)->exists() ? '' : ',#stock,a[href="#stock"]') . ($s->pharmacist_name ? '' : ',#pharmacist,a[href="#pharmacist"]');
        if (!$s->can('hindi_language')) $css .= ',.lang';   // only what the plan switches on
        if (!$s->drug_licence_no && !$s->pharmacist_reg_no) $css .= ',footer div:has(>h3[data-i="fL"])';
        // a long name is drawn smaller so it stays on the signboard
        $css = self::NO_SHADOW . '<style>' . self::EXTRA_CSS . self::BOARD_CSS . $css . '{display:none!important}#sign{font-size:' . min(80, (int) (1800 / max(1, mb_strlen((string) $s->store_name)))) . 'px}</style>';

        return preg_replace_callback('#</head>#i', fn () => $css . '</head>', $html, 1);
    }
}
