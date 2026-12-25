<?php

namespace App\Services;

use App\Models\Store;
use Illuminate\Support\Carbon;

/** The licence list and the registered pharmacist on a store's public site, from what the owner filled in. */
class StoreDisclosure
{
    public static function apply(string $html, Store $s): string
    {
        $section = self::section($s);
        $html = preg_replace('#<section id="pharmacist"[^>]*>.*?</section>#s', '', $html, 1);
        $html = preg_replace_callback('#<section id="licence"[^>]*>.*?</section>#s', fn () => $section, $html, 1, $found);
        // the QR download uses the same email popup, which a store without certificate pictures would not otherwise have
        if (str_contains($html, 'data-lic="qr"') && !str_contains($section, 'id="licView"')) $section .= self::viewer() . self::qrScript();
        if ($found || $section === '') return $html;

        return preg_match('#</body>#i', $html) ? preg_replace_callback('#</body>#i', fn () => $section . '</body>', $html, 1) : $html . $section;
    }

    private static function day(?string $d): string
    {
        return $d ? Carbon::parse($d)->format('j M Y') : '';
    }

    private static function badge(?string $upto, bool $verified = false): string
    {
        if (!$upto) return '';
        [$text, $style] = Carbon::parse($upto)->endOfDay()->isPast() ? ['Expired', 'background:#fde3e1;color:#a1201a'] : ['Valid', 'background:#d8f5e3;color:#0a6b35'];

        $tick = $text === 'Valid' ? '<svg role="img" aria-label="Verified" viewBox="0 0 24 24" width="18" height="18" style="vertical-align:middle;margin-left:6px"><circle cx="12" cy="12" r="11" fill="#12a150"/><path d="M7 12.5l3.2 3.2L17 9" fill="none" stroke="#fff" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg>' : '';

        return '<span style="display:inline-block;padding:2px 10px;border-radius:999px;font-size:12px;font-weight:600;' . $style . '">' . $text . '</span>' . ($tick && $verified ? $tick : '');
    }

    private static function picture(Store $s, string $kind, string $title): string
    {
        if (!LicencePicture::path($s, $kind)) return '';

        return '<button type="button" data-lic="' . $kind . '" data-title="' . ucfirst($title) . '" style="cursor:pointer;border:0;border-radius:999px;padding:7px 14px;background:rgba(109,40,217,.1);font:inherit;font-size:14px;font-weight:600;white-space:nowrap;color:var(--blue,#5b21b6)">View certificate</button>';
    }

    /** One popup: email, then the code, then the picture (fetched scrambled, opened in memory and painted, so there is no address to copy). */
    private static function viewer(): string
    {
        return <<<'HTML'
<dialog id="licView" style="border:0;border-radius:20px;padding:18px;width:min(560px,94vw);max-height:92vh;background:#fff;color:#111">
<div style="display:flex;justify-content:space-between;align-items:center;gap:16px;margin-bottom:12px"><strong id="licTitle"></strong><button type="button" id="licClose" style="cursor:pointer;border:0;border-radius:999px;padding:8px 16px;font:inherit">Close</button></div>
<form id="licForm" novalidate style="display:grid;gap:10px">
<p id="licHelp" style="margin:0;font-size:14px"></p>
<input id="licInput" autocomplete="email" maxlength="190" style="font:inherit;padding:11px 14px;border-radius:12px;border:1px solid #ccc;width:100%;box-sizing:border-box">
<button type="submit" id="licGo" style="cursor:pointer;border:0;border-radius:999px;padding:11px 18px;font:inherit;font-weight:600;background:#6d28d9;color:#fff"></button>
</form>
<p id="licMsg" role="status" style="margin:8px 0 0;font-size:14px;color:#a1201a"></p>
<canvas id="licCanvas" style="display:block;width:100%;height:auto"></canvas>
</dialog>
<script>
(function () {
  var $ = function (i) { return document.getElementById(i); }, d = $('licView'), c = $('licCanvas'), form = $('licForm'), input = $('licInput'), msg = $('licMsg');
  var items = null, token = '', want = '';
  var bytes = function (b) { return Uint8Array.from(atob(b), function (x) { return x.charCodeAt(0); }); };
  var post = function (url, body) {
    return fetch(url, { method: 'POST', headers: { 'X-View': '1', 'Content-Type': 'application/json' }, body: JSON.stringify(body) })
      .then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { if (!r.ok) throw new Error(j.message || 'Please try again.'); return j; }); });
  };
  function step(code) {
    form.style.display = 'grid'; input.value = '';
    input.type = code ? 'text' : 'email'; input.inputMode = code ? 'numeric' : 'email'; input.autocomplete = code ? 'one-time-code' : 'email';
    input.placeholder = code ? '6-digit code' : 'Your email address';
    $('licHelp').textContent = code ? 'Enter the code sent to your email.' : (want === 'qr' ? 'To download the QR code, verify your email address.' : 'To see this certificate, verify your email address.') + ' The store can see the email you verify.';
    $('licGo').textContent = code ? 'Verify and open' : 'Send code';
  }
  function download() {
    var q = qrcode(0, 'M'); q.addData(location.origin + location.pathname); q.make();
    var n = q.getModuleCount(), cell = 20, edge = 4 * cell;
    c.width = c.height = n * cell + edge * 2;
    var g = c.getContext('2d'); g.fillStyle = '#fff'; g.fillRect(0, 0, c.width, c.height); g.fillStyle = '#000';
    for (var y = 0; y < n; y++) for (var x = 0; x < n; x++) if (q.isDark(y, x)) g.fillRect(edge + x * cell, edge + y * cell, cell, cell);
    var a = document.createElement('a'); a.href = c.toDataURL('image/png'); a.download = 'store-qr.png'; d.appendChild(a); a.click(); a.remove();
    form.style.display = 'none'; msg.textContent = 'QR downloaded.';
  }
  function show() {
    if (want === 'qr' && items) return download();
    var it = items && items[want];
    if (!it) { msg.textContent = 'This picture is not available.'; return; }
    form.style.display = 'none'; msg.textContent = 'Opening...';
    fetch(it.url, { headers: { 'X-View': '1' }, cache: 'no-store' }).then(function (r) { if (!r.ok) throw 0; return r.arrayBuffer(); }).then(function (buf) {
      return crypto.subtle.importKey('raw', bytes(it.key), 'AES-GCM', false, ['decrypt']).then(function (k) { return crypto.subtle.decrypt({ name: 'AES-GCM', iv: buf.slice(0, 12) }, k, buf.slice(12)); });
    }).then(function (plain) { return createImageBitmap(new Blob([plain])); }).then(function (img) {
      c.width = img.width; c.height = img.height; c.getContext('2d').drawImage(img, 0, 0); msg.textContent = '';
    }).catch(function () { items = null; step(false); msg.textContent = 'This took too long. Verify your email again.'; });
  }
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-lic]'); if (!b) return;
    want = b.dataset.lic; c.width = c.height = 0; msg.textContent = ''; token = ''; $('licTitle').textContent = b.dataset.title;
    d.showModal(); if (items) show(); else step(false);
  });
  form.addEventListener('submit', function (e) {
    e.preventDefault(); msg.textContent = ''; var go = $('licGo'); go.disabled = true;
    (token ? post('/licence/verify', { token: token, code: input.value, want: want }).then(function (j) { items = j.items; token = ''; show(); })
           : post('/licence/code', { email: input.value }).then(function (j) { token = j.token; step(true); }))
      .catch(function (x) { msg.textContent = x.message; }).then(function () { go.disabled = false; });
  });
  var shut = function () { c.width = c.height = 0; d.close(); };
  $('licClose').addEventListener('click', shut);
  d.addEventListener('click', function (e) { if (e.target === d) shut(); });
  d.addEventListener('contextmenu', function (e) { e.preventDefault(); });
})();
</script>
HTML;
    }

    /** Draws each certificate QR, and opens the popup when the page was reached by scanning one (?cert=...). Needs the email code like the button. */
    private static function qrScript(): string
    {
        $lib = str_ireplace('</script', '<\\/script', (string) file_get_contents(resource_path('vendor/qrcode.js')));

        return '<script>' . $lib . "\n" . <<<'JS'
(function () {
  if (location.protocol.indexOf('http') !== 0) return;
  document.querySelectorAll('[data-certqr]').forEach(function (box) {
    var q = qrcode(0, 'M'); q.addData(location.origin + '/?cert=' + box.dataset.certqr); q.make();
    box.innerHTML = q.createSvgTag({ scalable: true });
  });
  var want = new URLSearchParams(location.search).get('cert');
  var button = want && Array.prototype.find.call(document.querySelectorAll('[data-lic]'), function (b) { return b.dataset.lic === want; });
  if (button) window.addEventListener('load', function () { button.scrollIntoView({ block: 'center' }); button.click(); });
})();
JS
            . '</script>';
    }

    /** One pharmacist. $p: name, reg_no, qualification, reg_date, valid_upto, photo (address or ''). */
    private static function card(Store $s, array $p, string $kind, string $extra): string
    {
        $photo = $p['photo'] ? '<img src="' . $p['photo'] . '" alt="' . e($p['name']) . '" width="88" height="104" style="width:88px;height:104px;object-fit:cover;border-radius:16px;flex:none">' : '';

        $qr = self::qr($s, $kind);

        return '<div class="card" style="min-width:0;' . $extra . '">' . self::head('Registered pharmacist', self::picture($s, $kind, 'certificate'), ';font-size:19px') . '<div style="display:flex;gap:14px;align-items:center;margin:14px 0">' . $photo
            . '<div style="min-width:0"><h3 style="margin:0">' . e($p['name']) . '</h3><div style="font-size:14px;opacity:.75">' . e((string) ($p['qualification'] ?? '')) . '</div>' . self::badge($p['valid_upto'] ?? null, true) . '</div></div><div style="display:flex;justify-content:space-between;align-items:flex-end;gap:14px"><div style="display:grid;gap:10px;min-width:0">'
            . self::pairs(['Registration no.' => $p['reg_no'] ?? '', 'Registered on' => self::day($p['reg_date'] ?? null), 'Valid until' => self::day($p['valid_upto'] ?? null)])
            . '</div>' . $qr . '</div></div>';
    }

    private static function qr(Store $s, string $kind): string
    {
        return LicencePicture::path($s, $kind) ? '<figure style="margin:0;flex:none;justify-self:start;text-align:center;font-size:12px;opacity:.9"><div data-certqr="' . $kind . '" style="width:112px;height:112px;background:#fff;border-radius:12px;padding:8px;box-sizing:border-box"></div><figcaption>Scan for certificate</figcaption></figure>' : '';
    }

    /** Card title with the certificate button at its top right. */
    private static function head(string $title, string $button, string $size = ''): string
    {
        return '<div style="display:flex;justify-content:space-between;align-items:flex-start;gap:10px"><h2 style="margin:0;min-width:0' . $size . '">' . $title . '</h2>' . $button . '</div>';
    }

    private static function pairs(array $rows): string
    {
        $out = '';
        foreach ($rows as $label => $value) {
            if ((string) $value !== '') $out .= '<div style="min-width:0"><div style="font-size:13px;opacity:.65">' . $label . '</div><div style="overflow-wrap:anywhere">' . e($value) . '</div></div>';
        }

        return $out;
    }

    private static function section(Store $s): string
    {
        $rows = '';
        $all = [...($s->licence_history ?? []), ['no' => $s->drug_licence_no, 'no2' => $s->drug_licence_no2, 'holder' => $s->licence_holder,
            'from' => substr((string) $s->licence_issued_on, 0, 10), 'upto' => substr((string) $s->licence_valid_upto, 0, 10)]];
        foreach (array_reverse($all) as $l) {   // newest first
            if (empty($l['no']) && empty($l['no2'])) continue;
            $cells = [e((string) ($l['no'] ?? '')), e((string) ($l['no2'] ?? '')), self::badge($l['upto'] ?? null), self::day($l['from'] ?? null), self::day($l['upto'] ?? null), e((string) ($l['holder'] ?? ''))];
            $rows .= '<tr>' . implode('', array_map(fn ($c) => '<td style="padding:9px 10px 9px 0;border-top:1px solid var(--bd,#ddd);vertical-align:top">' . $c . '</td>', $cells)) . '</tr>';
        }

        $licence = '';
        if ($rows !== '') {
            $head = implode('', array_map(fn ($h) => '<th style="text-align:left;padding:0 10px 8px 0;font-weight:600;font-size:13px;opacity:.65">' . $h . '</th>', ['Form 20 number', 'Form 21 number', 'Status', 'Valid from', 'Valid until', 'Licence holder']));
            $licence = '<div class="card" style="min-width:0">' . self::head('Drug licence', self::picture($s, 'drug', 'drug licence')) . '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;margin:14px 0">'
                . self::pairs(['Firm name' => $s->store_name, 'Licensed premises' => trim(($s->store_address ?: $s->city) . ($s->pincode ? ' ' . $s->pincode : '')), 'Constitution' => $s->constitution, 'Holder address' => $s->licence_address, 'Phone' => '+91 ' . $s->mobile])
                . self::qr($s, 'drug') . '</div><div style="overflow-x:auto"><table style="width:100%;border-collapse:collapse;font-size:14px;white-space:nowrap"><tr>' . $head . '</tr>' . $rows . '</table></div></div>';
        }

        $people = [];
        if ($s->pharmacist_name) {
            $people['pharmacy'] = ['name' => $s->pharmacist_name, 'reg_no' => $s->pharmacist_reg_no, 'qualification' => $s->pharmacist_qualification, 'reg_date' => $s->pharmacist_reg_date,
                'valid_upto' => $s->pharmacist_valid_upto, 'photo' => $s->getRawOriginal('pharmacist_photo') ? '/photo/pharmacist' : ''];
        }
        foreach ($s->more_pharmacists ?? [] as $p) $people['p-' . $p['id']] = ['photo' => !empty($p['photo']) ? '/photo/pharmacist?p=' . $p['id'] : ''] + $p;
        if ($licence === '' && !$people) return '';

        // one pharmacist sits beside the licence; more of them make a row below it, three across, that scrolls
        $one = count($people) === 1;
        $cards = '';
        foreach ($people as $kind => $p) $cards .= self::card($s, $p, $kind, $one ? '' : 'flex:0 0 max(270px,calc((100% - 48px)/3));scroll-snap-align:start');
        if ($people) $cards = $one ? '<div id="pharmacist" style="min-width:0;display:grid">' . $cards . '</div>' : '<div id="pharmacist" style="display:flex;gap:24px;align-items:stretch;overflow-x:auto;scroll-snap-type:x mandatory;padding-bottom:10px;min-width:0">' . $cards . '</div>';
        $cols = $one && $licence ? 'minmax(0,2fr) minmax(0,1.15fr)' : 'minmax(0,1fr)';

        return '<style>.sd{display:grid;grid-template-columns:' . $cols . ';gap:24px;align-items:stretch;max-width:1180px;margin:0 auto;padding:0 20px}@media(max-width:860px){.sd{grid-template-columns:minmax(0,1fr)}}@media print{#licView{display:none}}</style>'
            . '<section id="licence" style="padding:56px 0"><div class="sd">' . $licence . $cards . '</div></section>' . (str_contains($licence . $cards, 'data-lic') ? self::viewer() . self::qrScript() : '');
    }
}
