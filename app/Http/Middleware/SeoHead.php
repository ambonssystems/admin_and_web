<?php

namespace App\Http\Middleware;

use App\Models\MarketingSetting;
use App\Models\PseoPage;
use App\Models\SeoPage;
use App\Services\SeoTools;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Applies the admin SEO settings to public HTML pages: per-page title/description/canonical/OG/Twitter/noindex,
 * JSON-LD (LocalBusiness, WebSite, Breadcrumb, FAQ, Service), visible FAQ block on home, and page-speed basics.
 */
class SeoHead
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (!$request->isMethod('GET') || $response->getStatusCode() !== 200
            || $request->is('admin', 'admin/*', 'api/*', 'become-a-partner', 'partner/*', 'store-demo', 'store-demo/*', 'demo/*', 'demo-themes/*')
            || !str_contains((string) $response->headers->get('Content-Type'), 'text/html')) {
            return $response;
        }
        $html = (string) $response->getContent();
        if (!str_contains($html, '</head>')) return $response;

        $path = '/' . trim($request->path(), '/');
        $path = $path === '/' ? '/' : $path;
        $o = SeoPage::where('page_path', $path)->first();
        $e = SeoTools::entity();

        $get = fn ($re) => preg_match($re, $html, $m) ? html_entity_decode($m[1], ENT_QUOTES) : '';
        $title = $o->meta_title ?? ($get('#<title>(.*?)</title>#is'));
        $desc = ($o->meta_description ?? '') ?: $get('#<meta\s+name="description"\s+content="([^"]*)"#i');
        $canon = ($o->canonical_url ?? '') ?: ($get('#<link\s+rel="canonical"\s+href="([^"]*)"#i') ?: url($path));
        $image = ($o->og_image ?? '') ?: $get('#<meta\s+property="og:image"\s+content="([^"]*)"#i');
        $esc = fn ($s) => htmlspecialchars((string) $s, ENT_QUOTES);

        // Strip the tags we re-emit, then add one consistent set.
        $html = preg_replace('#<meta\s+(?:property="og:[^"]*"|name="twitter:[^"]*")[^>]*>\s*#i', '', $html);
        $html = preg_replace('#<link\s+rel="canonical"[^>]*>\s*#i', '', $html);
        if ($o) {
            if ($o->meta_title) $html = preg_replace('#<title>.*?</title>#is', '<title>' . $esc($o->meta_title) . '</title>', $html, 1);
            if ($o->meta_description) {
                $html = preg_replace('#<meta\s+name="description"[^>]*>\s*#i', '', $html);
                $html = str_replace('</head>', '<meta name="description" content="' . $esc($o->meta_description) . '">' . "\n</head>", $html);
            }
            if ($o->noindex) $html = str_replace('</head>', '<meta name="robots" content="noindex, follow">' . "\n</head>", $html);
        }
        $tags = '<link rel="canonical" href="' . $esc($canon) . '">' . "\n"
            . '<meta property="og:type" content="' . ($request->is('blog/*') ? 'article' : 'website') . '">' . "\n"
            . '<meta property="og:site_name" content="' . $esc($e['name']) . '">' . "\n"
            . '<meta property="og:title" content="' . $esc(($o->og_title ?? '') ?: $title) . '">' . "\n"
            . '<meta property="og:description" content="' . $esc(($o->og_description ?? '') ?: $desc) . '">' . "\n"
            . '<meta property="og:url" content="' . $esc($canon) . '">' . "\n"
            . ($image ? '<meta property="og:image" content="' . $esc(str_starts_with($image, 'http') ? $image : url($image)) . '">' . "\n" : '')
            . '<meta name="twitter:card" content="' . $esc(($o->twitter_card ?? '') ?: 'summary_large_image') . '">' . "\n"
            . '<meta name="twitter:title" content="' . $esc(($o->og_title ?? '') ?: $title) . '">' . "\n"
            . '<meta name="twitter:description" content="' . $esc(($o->og_description ?? '') ?: $desc) . '">' . "\n"
            . ($image ? '<meta name="twitter:image" content="' . $esc(str_starts_with($image, 'http') ? $image : url($image)) . '">' . "\n" : '');

        // JSON-LD
        $ld = [];
        $sameAs = array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $e['same_as']))));
        if ($e['gbp_url']) $sameAs[] = $e['gbp_url'];
        if ($path === '/') {
            $ld[] = ['@context' => 'https://schema.org', '@type' => 'WebSite', 'name' => $e['name'], 'url' => url('/')];
            if (!empty($e['local_schema'])) {
                $lb = ['@context' => 'https://schema.org', '@type' => $e['type'] ?: 'ProfessionalService', 'name' => $e['name'], 'legalName' => $e['legal_name'],
                    'description' => $e['description'], 'url' => url('/'), 'telephone' => $e['phone'], 'email' => $e['email'],
                    'address' => ['@type' => 'PostalAddress', 'streetAddress' => $e['street'], 'addressLocality' => $e['city'], 'addressRegion' => $e['region'], 'postalCode' => $e['postal'], 'addressCountry' => $e['country']],
                    'areaServed' => $e['area_served'], 'openingHours' => $e['hours']];
                if ($e['logo']) $lb['logo'] = str_starts_with($e['logo'], 'http') ? $e['logo'] : url($e['logo']);
                if ($e['price_range']) $lb['priceRange'] = $e['price_range'];
                if ($e['founded']) $lb['foundingDate'] = $e['founded'];
                if ($e['lat'] !== '' && $e['lng'] !== '') $lb['geo'] = ['@type' => 'GeoCoordinates', 'latitude' => (float) $e['lat'], 'longitude' => (float) $e['lng']];
                if ($sameAs) $lb['sameAs'] = $sameAs;
                $ld[] = $lb;
            }
            foreach (array_filter(array_map('trim', preg_split('/\R/', (string) $e['services']))) as $svc) {
                $ld[] = ['@context' => 'https://schema.org', '@type' => 'Service', 'name' => $svc, 'provider' => ['@type' => 'Organization', 'name' => $e['name']], 'areaServed' => $e['area_served']];
            }
            $faqs = SeoTools::faqs();
            if ($faqs) {
                $ld[] = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(fn ($f) => ['@type' => 'Question', 'name' => $f['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']]], $faqs)];
                $faqHtml = '<section id="faq" class="border-t border-line bg-paper"><div class="max-w-site mx-auto px-5 md:px-8 py-14"><h2 class="font-display font-extrabold text-[28px] md:text-[36px] tracking-tight">Frequently asked questions</h2><div class="mt-6 grid gap-3 max-w-3xl">'
                    . implode('', array_map(fn ($f) => '<details class="rounded-2xl border border-line bg-paper px-5 py-4"><summary class="cursor-pointer font-display font-semibold">' . $esc($f['q']) . '</summary><p class="mt-2 text-mute">' . $esc($f['a']) . '</p></details>', $faqs))
                    . '</div></div></section>';
                $html = preg_replace('#</main>#', $faqHtml . '</main>', $html, 1);
            }
        } else {
            $crumbs = [['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')]];
            $acc = '';
            foreach (array_values(array_filter(explode('/', $path))) as $i => $seg) {
                $acc .= '/' . $seg;
                $crumbs[] = ['@type' => 'ListItem', 'position' => $i + 2, 'name' => $i === count(array_filter(explode('/', $path))) - 1 ? ($title ?: $seg) : ucfirst($seg), 'item' => url($acc)];
            }
            $ld[] = ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $crumbs];
            $p = PseoPage::where('slug', ltrim($path, '/'))->where('status', 'published')->first();
            if ($p) {
                $ld[] = ['@context' => 'https://schema.org', '@type' => 'Service', 'name' => $p->industry . ' in ' . $p->city, 'description' => $desc, 'provider' => ['@type' => 'Organization', 'name' => $e['name'], 'telephone' => $e['phone']], 'areaServed' => ['@type' => 'City', 'name' => $p->city]];
            }
        }
        foreach ($ld as $j) $tags .= '<script type="application/ld+json">' . json_encode($j, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "</script>\n";
        $html = str_replace('</head>', $tags . '</head>', $html);

        // Page-speed basics: lazy-load images after the first, async decoding, preload the font stylesheet.
        $i = 0;
        $html = preg_replace_callback('#<img\b[^>]*>#i', function ($m) use (&$i) {
            $i++;
            $tag = $m[0];
            if ($i === 1 || stripos($tag, 'loading=') !== false) return $tag;

            return preg_replace('#<img\b#i', '<img loading="lazy" decoding="async"', $tag, 1);
        }, $html);
        $html = preg_replace('#(<link\s+href="(https://fonts\.googleapis\.com/css2[^"]*)"\s+rel="stylesheet">)#', '<link rel="preload" as="style" href="$2">$1', $html, 1);

        $response->setContent($html);
        $response->headers->remove('Content-Length');

        return $response;
    }
}
