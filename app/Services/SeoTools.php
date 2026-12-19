<?php

namespace App\Services;

use App\Models\Blog;
use App\Models\CustomPage;
use App\Models\MarketingSetting;
use App\Models\PseoPage;
use App\Models\SeoPage;
use Database\Seeders\AmbonsCmsSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

/** Technical SEO + GEO helpers: entity/FAQ data, page audit, sitemap, IndexNow, llms.txt. */
class SeoTools
{
    public const AI_BOTS = ['GPTBot', 'OAI-SearchBot', 'ChatGPT-User', 'ClaudeBot', 'Claude-SearchBot', 'PerplexityBot', 'Google-Extended', 'Applebot-Extended', 'CCBot'];

    /* ---------- stored config (marketing_settings) ---------- */

    private static function json(string $key, array $default): array
    {
        $v = MarketingSetting::getValue($key);
        $d = $v ? json_decode($v, true) : null;

        return is_array($d) ? $d : $default;
    }

    public static function entity(): array
    {
        $site = AmbonsCmsSeeder::ensureSeeded();
        $c = $site->contact_section ?? [];

        return array_merge([
            'name' => 'Ambons Systems', 'legal_name' => 'Ambons Systems', 'type' => 'ProfessionalService',
            'description' => 'Software company in Bengaluru, India building websites, mobile apps, e-commerce platforms and custom business software.',
            'founded' => '', 'logo' => '', 'phone' => $c['phone'] ?? '+91 88845 60800', 'email' => $c['email'] ?? 'info@ambons.com',
            'street' => '', 'city' => 'Bengaluru', 'region' => 'Karnataka', 'postal' => '', 'country' => 'IN',
            'lat' => '', 'lng' => '', 'hours' => 'Mo-Sa 10:00-19:00', 'price_range' => '', 'area_served' => 'India',
            'gbp_url' => '', 'gbp_place_id' => '', 'same_as' => '', 'services' => "Websites & web platforms\nMobile apps (Android & iOS)\nCustom business software (ERP, CRM, billing, POS)",
            'local_schema' => true,
        ], self::json('seo_entity', []));
    }

    public static function faqs(): array
    {
        return array_values(array_filter(self::json('seo_faqs', []), fn ($f) => !empty($f['q']) && !empty($f['a'])));
    }

    public static function save(string $key, array $data): void
    {
        MarketingSetting::setVal($key, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), true, 'seo');
    }

    /* ---------- page inventory ---------- */

    public static function pages(): array
    {
        $pages = [['type' => 'home', 'id' => 0, 'label' => 'Home', 'path' => '/', 'slug_editable' => false],
            ['type' => 'blog_index', 'id' => 0, 'label' => 'Blog index', 'path' => '/blog', 'slug_editable' => false]];
        foreach (Blog::where('status', 'published')->orderByDesc('published_at')->get() as $b) {
            $pages[] = ['type' => 'blog', 'id' => $b->id, 'label' => $b->title, 'path' => '/blog/' . $b->slug, 'slug_editable' => true, 'slug' => $b->slug];
        }
        foreach (PseoPage::where('status', 'published')->get() as $p) {
            $pages[] = ['type' => 'pseo', 'id' => $p->id, 'label' => $p->headline, 'path' => '/' . $p->slug, 'slug_editable' => true, 'slug' => $p->slug];
        }
        foreach (CustomPage::where('is_active', true)->get() as $c) {
            $pages[] = ['type' => 'custom', 'id' => $c->id, 'label' => $c->title, 'path' => '/' . $c->slug, 'slug_editable' => true, 'slug' => $c->slug];
        }

        return $pages;
    }

    /* ---------- audit ---------- */

    public static function render(string $path): ?string
    {
        $orig = app('request');
        try {
            $resp = app(\Illuminate\Contracts\Http\Kernel::class)->handle(Request::create($path, 'GET'));

            return $resp->getStatusCode() === 200 ? (string) $resp->getContent() : null;
        } catch (\Throwable) {
            return null;
        } finally {
            app()->instance('request', $orig);
            \Illuminate\Support\Facades\Facade::clearResolvedInstance('request');
        }
    }

    public static function audit(string $path, ?string $keyword = null): array
    {
        $html = self::render($path);
        if ($html === null) return ['score' => 0, 'checks' => [], 'fixes' => ['Page could not be rendered (not published or not found).'], 'stats' => []];

        $dom = new \DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">' . $html);
        libxml_clear_errors();
        $x = new \DOMXPath($dom);
        $meta = fn ($q) => trim((string) $x->evaluate("string(//meta[$q]/@content)"));
        $title = trim((string) $x->evaluate('string(//title)'));
        $desc = $meta('@name="description"');
        $canon = trim((string) $x->evaluate('string(//link[@rel="canonical"]/@href)'));
        $h1s = $x->query('//h1');
        $h1 = $h1s->length ? trim($h1s->item(0)->textContent) : '';
        $levels = [];
        foreach ($x->query('//h1|//h2|//h3|//h4|//h5|//h6') as $h) $levels[] = (int) substr($h->nodeName, 1);
        $skips = 0;
        foreach ($levels as $i => $l) if ($i > 0 && $l > $levels[$i - 1] + 1) $skips++;
        $imgs = $x->query('//img');
        $noAlt = 0; $lazy = 0;
        foreach ($imgs as $im) {
            if (trim($im->getAttribute('alt')) === '') $noAlt++;
            if ($im->getAttribute('loading') === 'lazy') $lazy++;
        }
        $body = $x->query('//main')->length ? $x->query('//main')->item(0) : $dom->getElementsByTagName('body')->item(0);
        $text = $body ? preg_replace('/\s+/', ' ', trim($body->textContent)) : '';
        $words = $text === '' ? 0 : str_word_count(strip_tags($text));
        $host = parse_url(url('/'), PHP_URL_HOST);
        $internal = 0;
        foreach ($x->query('//a[@href]') as $a) {
            $h = $a->getAttribute('href');
            if (preg_match('#^(/(?!/)|\#)#', $h) || str_contains($h, (string) $host)) $internal++;
        }
        $robots = strtolower($meta('@name="robots"'));
        $kw = strtolower(trim((string) $keyword));
        $has = fn ($hay) => $kw !== '' && str_contains(strtolower($hay), $kw);

        $c = [];
        $add = function (string $id, int $w, bool $ok, string $fix) use (&$c) { $c[] = compact('id', 'w', 'ok', 'fix'); };
        $tl = mb_strlen($title); $dl = mb_strlen($desc);
        $add('title', 10, $tl >= 30 && $tl <= 60, "Title is $tl characters. Aim for 30 to 60.");
        $add('desc', 10, $dl >= 70 && $dl <= 160, "Meta description is $dl characters. Aim for 70 to 160.");
        $add('canonical', 5, $canon !== '', 'Add a canonical URL.');
        $add('og', 8, $meta('@property="og:title"') !== '' && $meta('@property="og:description"') !== '' && $meta('@property="og:image"') !== '', 'Add Open Graph title, description and image.');
        $add('twitter', 4, $meta('@name="twitter:card"') !== '', 'Add a Twitter card.');
        $add('h1', 8, $h1s->length === 1, 'Use exactly one H1 (found ' . $h1s->length . ').');
        $add('headings', 4, $skips === 0, 'Heading levels skip a step (for example H2 straight to H4).');
        $add('alt', 8, $noAlt === 0, "$noAlt of {$imgs->length} images have no alt text.");
        $add('lazy', 3, $imgs->length <= 1 || $lazy >= $imgs->length - 1, 'Below-the-fold images should use loading="lazy".');
        $add('words', 8, $words >= 300, "Only $words words. Add helpful content (300+).");
        $add('links', 6, $internal >= 3, "Only $internal internal links. Link to related pages.");
        $add('schema', 6, $x->query('//script[@type="application/ld+json"]')->length > 0, 'Add JSON-LD structured data.');
        $add('index', 2, !str_contains($robots, 'noindex'), 'Page is set to noindex.');
        if ($kw !== '') {
            $add('kw_title', 5, $has($title), 'Focus keyword is missing from the title.');
            $add('kw_desc', 3, $has($desc), 'Focus keyword is missing from the meta description.');
            $add('kw_h1', 4, $has($h1), 'Focus keyword is missing from the H1.');
            $add('kw_body', 4, $has($text), 'Focus keyword does not appear in the page text.');
        } else {
            $add('kw_set', 5, false, 'Set a focus keyword for this page.');
        }
        $max = array_sum(array_column($c, 'w'));
        $got = array_sum(array_map(fn ($i) => $i['ok'] ? $i['w'] : 0, $c));

        return [
            'score' => $max ? (int) round(100 * $got / $max) : 0,
            'checks' => $c,
            'fixes' => array_values(array_map(fn ($i) => $i['fix'], array_filter($c, fn ($i) => !$i['ok']))),
            'stats' => ['title' => $title, 'description' => $desc, 'canonical' => $canon, 'h1' => $h1, 'words' => $words, 'images' => $imgs->length, 'images_no_alt' => $noAlt, 'internal_links' => $internal],
        ];
    }

    /* ---------- sitemap + IndexNow ---------- */

    public static function noindexPaths(): array
    {
        return SeoPage::where('noindex', true)->pluck('page_path')->all();
    }

    public static function regenerateSitemap(): int
    {
        $xml = \App\Http\Controllers\PublicMarketingController::buildSitemapXml();
        @file_put_contents(public_path('sitemap.xml'), $xml);

        return substr_count($xml, '<url>');
    }

    public static function indexNowKey(): string
    {
        $k = MarketingSetting::getValue('seo_indexnow_key');
        if (!$k) {
            $k = bin2hex(random_bytes(16));
            MarketingSetting::setVal('seo_indexnow_key', $k, true, 'seo');
        }
        @file_put_contents(public_path($k . '.txt'), $k);

        return $k;
    }

    public static function indexNowEnabled(): bool
    {
        return MarketingSetting::getValue('seo_indexnow_on', '1') === '1';
    }

    /** Public-host check: never ping search engines about localhost/private hosts. */
    public static function isPublicHost(): bool
    {
        $h = (string) parse_url(url('/'), PHP_URL_HOST);

        return $h !== '' && !preg_match('/^(localhost|127\.|10\.|192\.168\.|\[::1\])/', $h) && !str_ends_with($h, '.test') && !str_ends_with($h, '.local');
    }

    public static function indexNow(array $urls): array
    {
        $urls = array_values(array_unique(array_filter($urls)));
        if (!$urls) return ['ok' => false, 'message' => 'No URLs to submit.'];
        if (!self::indexNowEnabled()) return ['ok' => false, 'message' => 'IndexNow is turned off.'];
        if (!self::isPublicHost()) return ['ok' => false, 'message' => 'Skipped: this site is running on a local/private host (' . parse_url(url('/'), PHP_URL_HOST) . '). IndexNow works once the site is live on its public domain.'];
        $key = self::indexNowKey();
        try {
            $r = Http::timeout(10)->post('https://api.indexnow.org/indexnow', [
                'host' => parse_url(url('/'), PHP_URL_HOST), 'key' => $key, 'keyLocation' => url('/' . $key . '.txt'), 'urlList' => $urls,
            ]);
            $res = ['ok' => $r->successful(), 'message' => $r->successful() ? count($urls) . ' URL(s) submitted to IndexNow (Bing, Yandex and partners).' : 'IndexNow responded with HTTP ' . $r->status() . '.'];
        } catch (\Throwable $e) {
            $res = ['ok' => false, 'message' => 'IndexNow request failed: ' . $e->getMessage()];
        }
        MarketingSetting::setVal('seo_indexnow_last', json_encode($res + ['at' => now()->toDateTimeString(), 'count' => count($urls)]), true, 'seo');

        return $res;
    }

    /** Called when published content changes: refresh sitemap file, notify IndexNow. */
    public static function contentChanged(?string $path = null): void
    {
        static $busy = false;
        if ($busy) return;
        $busy = true;
        try {
            self::regenerateSitemap();
            if ($path) self::indexNow([url($path)]);
        } finally {
            $busy = false;
        }
    }

    /* ---------- GEO ---------- */

    /** Paths that must never appear in anything public (robots.txt, llms.txt, sitemap). Access is protected by auth and noindex headers instead. */
    public const PRIVATE_PATH = '#^/?(admin|api|login|signup|partner|partners|store|become-a-partner|test|internal|storage)(/|$|\?|\*)#i';

    public static function isPrivatePath(string $path): bool
    {
        $path = parse_url($path, PHP_URL_PATH) ?: $path;

        return (bool) preg_match(self::PRIVATE_PATH, $path);
    }

    /** Drops Disallow/Allow rules and links that point at private areas, wherever the text came from. */
    public static function cleanPublicText(string $txt): string
    {
        $out = [];
        foreach (preg_split('/\R/', $txt) as $line) {
            if (preg_match('#^\s*(Disallow|Allow|Noindex)\s*:\s*(\S*)#i', $line, $m) && $m[2] !== '' && $m[2] !== '/' && self::isPrivatePath($m[2])) continue;
            if (preg_match('#https?://[^\s)>\]]+#i', $line, $m) && self::isPrivatePath((string) (parse_url($m[0], PHP_URL_PATH) ?: '/'))) continue;
            $out[] = $line;
        }

        return preg_replace("/\n{3,}/", "\n\n", implode("\n", $out));
    }

    public static function aiRobotsBlock(array $allow): string
    {
        $out = "# BEGIN AI-CRAWLERS\n";
        foreach (self::AI_BOTS as $bot) {
            $out .= "User-agent: $bot\n" . (in_array($bot, $allow, true) ? "Allow: /\n" : "Disallow: /\n") . "\n";
        }

        return $out . "# END AI-CRAWLERS\n";
    }

    public static function llms(): string
    {
        $e = self::entity();
        $site = AmbonsCmsSeeder::ensureSeeded();
        $out = "# {$e['name']}\n> {$e['description']}\n\n";
        $out .= "## About\n- Legal name: {$e['legal_name']}\n" . ($e['founded'] ? "- Founded: {$e['founded']}\n" : '')
            . "- Location: " . trim("{$e['street']}, {$e['city']}, {$e['region']} {$e['postal']}, {$e['country']}", ', ') . "\n- Area served: {$e['area_served']}\n"
            . "- Email: {$e['email']}\n- Phone: {$e['phone']}\n- Website: " . url('/') . "\n\n";
        $svc = array_filter(array_map('trim', preg_split('/\R/', (string) $e['services'])));
        if ($svc) $out .= "## Services\n" . implode("\n", array_map(fn ($s) => "- $s", $svc)) . "\n\n";
        $out .= "## Key pages\n- Home: " . url('/') . "\n- Blog: " . url('/blog') . "\n";
        foreach (Blog::where('status', 'published')->orderByDesc('published_at')->limit(15)->get() as $b) $out .= "- {$b->title}: " . url('/blog/' . $b->slug) . "\n";
        foreach (PseoPage::where('status', 'published')->limit(25)->get() as $p) $out .= "- {$p->headline}: " . url('/' . $p->slug) . "\n";
        $faqs = self::faqs();
        if ($faqs) {
            $out .= "\n## FAQ\n";
            foreach ($faqs as $f) $out .= "\n**{$f['q']}**\n{$f['a']}\n";
        }

        return self::cleanPublicText($out);
    }

    /* ---------- NAP consistency ---------- */

    public static function nap(): array
    {
        $e = self::entity();
        $site = AmbonsCmsSeeder::ensureSeeded();
        $c = $site->contact_section ?? [];
        $digits = fn ($s) => preg_replace('/\D/', '', (string) $s);
        $rows = [];
        $rows[] = ['field' => 'Phone', 'entity' => $e['phone'], 'site' => $c['phone'] ?? '', 'ok' => $digits($e['phone']) !== '' && $digits($e['phone']) === $digits($c['phone'] ?? '')];
        $rows[] = ['field' => 'Email', 'entity' => $e['email'], 'site' => $c['email'] ?? '', 'ok' => strtolower($e['email']) === strtolower($c['email'] ?? '')];
        $footer = json_encode($site->footer_section ?? []);
        $rows[] = ['field' => 'City in footer', 'entity' => $e['city'], 'site' => $e['city'] && stripos($footer, $e['city']) !== false ? 'found' : 'not found', 'ok' => $e['city'] !== '' && stripos($footer, $e['city']) !== false];
        $rows[] = ['field' => 'Business name', 'entity' => $e['name'], 'site' => ($site->brand['wordmark'] ?? '') . ' ' . ($site->brand['submark'] ?? ''), 'ok' => stripos(($site->brand['wordmark'] ?? '') . ' ' . ($site->brand['submark'] ?? ''), explode(' ', $e['name'])[0]) !== false];

        return $rows;
    }
}
