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

    public static function apply(string $html, Store $s, bool $demo = false): string
    {
        $html = preg_replace_callback('#(<script id="store-data" type="application/json">)(.*?)(</script>)#s', function ($m) use ($s, $demo) {
            $d = json_decode($m[2], true);
            if (!is_array($d)) return $m[0];
            $own = self::details($s);
            if ($demo) {
                foreach (['en', 'hi'] as $l) $d[$l] = array_merge($d[$l] ?? [], array_filter($own[$l], fn ($v) => $v !== ''));
                $d['common'] = array_merge($d['common'] ?? [], array_filter($own['common'], fn ($v) => $v !== ''));
            } else {
                $rows = self::stock($s);
                $d = $own + ['stock' => $rows];
                if ($rows) $d['common']['stockDateShort'] = \App\Models\StoreProduct::where('store_id', $s->id)->max('updated_at') ? \Illuminate\Support\Carbon::parse(\App\Models\StoreProduct::where('store_id', $s->id)->max('updated_at'))->format('j M') : '';
                if ($day = $d['common']['stockDateShort'] ?? '') { $d['en']['stockUpdated'] = 'Updated ' . $day; $d['hi']['stockUpdated'] = $day . ' को अपडेट'; }
            }

            return $m[1] . json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) . $m[3];
        }, $html, 1) ?? $html;

        if (!$demo) $html = self::strip($html, $s);
        if ($icon = $s->favicon ?: $s->logo) {   // the store's own icon (else its square logo) is its site's tab icon
            $html = preg_replace('#<link\b[^<>]*\brel="(?:shortcut )?icon"[^<>]*>#i', '', $html);
            $html = preg_replace_callback('#</head>#i', fn () => '<link rel="icon" href="' . e($icon) . '"></head>', $html, 1);
        }

        return $demo ? $html : StoreDisclosure::apply($html, $s);
    }

    /** An uploaded theme gets the store's details two ways: {{store_name}}-style marks in its HTML, and the store-data block its scripts can read. */
    public static function theme(string $html, Store $s): string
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

        return preg_replace_callback('#<!--ambons-script-(\d+)-->#', fn ($m) => $scripts[(int) $m[1]] ?? '', self::apply($html, $s));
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
        ] + array_fill_keys(['hoursToday', 'sinceYear', 'sinceText', 'stockUpdated', 'stockNext', 'pharmacistQualification', 'pharmacyCouncil', 'pharmacistHours', 'timings', 'termsUpdated'], '') + ['terms' => []];
        $dl = (string) $s->drug_licence_no;

        return [
            'en' => $text + ['headline' => 'Your trusted neighbourhood chemist in ' . $s->city],
            'hi' => $text + ['headline' => $s->city . ' में आपका भरोसेमंद केमिस्ट'],
            'common' => ['dl20b' => $dl, 'dl21b' => (string) $s->drug_licence_no2, 'dlShort' => $dl, 'gstin' => '', 'stockDateShort' => '', 'showNameSuffix' => false,
                'phone' => '+91 ' . substr((string) $s->mobile, 0, 5) . ' ' . substr((string) $s->mobile, 5), 'pharmacistReg' => (string) $s->pharmacist_reg_no],
        ];
    }

    /** The sample text, photo and links written into the template itself. */
    private static function strip(string $html, Store $s): string
    {
        $name = e($s->store_name);
        // text the page script fills in later: leave nothing sample behind in the source
        $html = preg_replace('#(<[a-z0-9]+\b[^<>]*\sdata-f="[^"]*"[^<>]*>)[^<]*(</)#', '$1$2', $html);
        $html = preg_replace('#<title>.*?</title>#s', '<title>' . $name . '</title>', $html, 1);
        $html = preg_replace('#<meta name="claude:search"[^>]*>#', '', $html);
        $html = str_replace(['<span class="nb">Ambons</span><span class="ns"> Medical Store</span>', 'aria-label="Ambons Medical Store"'], ['<span class="nb">' . $name . '</span><span class="ns"></span>', 'aria-label="' . $name . '"'], $html);
        $html = preg_replace_callback('#(<span class="amark"[^>]*>)A(</span>)#', fn ($m) => $m[1] . e(mb_strtoupper(mb_substr((string) $s->store_name, 0, 1))) . $m[2], $html);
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
        $css = '<style>' . $css . '{display:none!important}#sign{font-size:' . min(80, (int) (1800 / max(1, mb_strlen((string) $s->store_name)))) . 'px}</style>';

        return preg_replace_callback('#</head>#i', fn () => $css . '</head>', $html, 1);
    }
}
