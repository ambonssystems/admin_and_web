<?php

namespace App\Http\Controllers;

use App\Models\Blog;
use App\Models\CustomPage;
use App\Models\MarketingSetting;
use App\Models\PseoPage;
use App\Models\SeoPage;
use App\Services\SeoTools;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Marketing > SEO & GEO (advanced). All endpoints need the admin session. */
class SeoController extends Controller
{
    private function deny(Request $r): ?JsonResponse
    {
        return $r->session()->get('ambons_admin_logged_in', false) ? null : response()->json(['message' => 'Unauthenticated'], 401);
    }

    public function overview(Request $r): JsonResponse
    {
        if ($e = $this->deny($r)) return $e;
        $over = SeoPage::all()->keyBy('page_path');
        $last = MarketingSetting::getValue('seo_indexnow_last');

        return response()->json([
            'pages' => array_map(fn ($p) => $p + ['override' => $over[$p['path']] ?? null], SeoTools::pages()),
            'entity' => SeoTools::entity(),
            'faqs' => SeoTools::faqs(),
            'ai_bots' => SeoTools::AI_BOTS,
            'indexnow' => [
                'on' => SeoTools::indexNowEnabled(), 'key' => SeoTools::indexNowKey(), 'key_url' => url('/' . SeoTools::indexNowKey() . '.txt'),
                'public_host' => SeoTools::isPublicHost(), 'host' => parse_url(url('/'), PHP_URL_HOST), 'last' => $last ? json_decode($last, true) : null,
            ],
            'sitemap_url' => url('/sitemap.xml'),
            'site_url' => url('/'),
        ]);
    }

    public function audit(Request $r): JsonResponse
    {
        if ($e = $this->deny($r)) return $e;
        $d = $r->validate(['path' => ['required', 'string', 'max:300'], 'keyword' => ['nullable', 'string', 'max:120']]);

        return response()->json(SeoTools::audit($d['path'], $d['keyword'] ?? SeoPage::where('page_path', $d['path'])->value('focus_keyword')));
    }

    public function savePage(Request $r): JsonResponse
    {
        if ($e = $this->deny($r)) return $e;
        $d = $r->validate([
            'path' => ['required', 'string', 'max:255'], 'label' => ['nullable', 'string', 'max:120'],
            'meta_title' => ['nullable', 'string', 'max:255'], 'meta_description' => ['nullable', 'string', 'max:500'],
            'canonical_url' => ['nullable', 'url', 'max:500'], 'og_image' => ['nullable', 'string', 'max:500'],
            'og_title' => ['nullable', 'string', 'max:255'], 'og_description' => ['nullable', 'string', 'max:500'],
            'twitter_card' => ['nullable', 'in:summary,summary_large_image'], 'focus_keyword' => ['nullable', 'string', 'max:120'],
            'noindex' => ['nullable', 'boolean'],
        ]);
        $key = Str::slug($d['path'] === '/' ? 'home' : $d['path']);
        $page = SeoPage::firstOrNew(['page_path' => $d['path']]);
        $page->fill([
            'page_key' => $page->page_key ?: $key, 'page_path' => $d['path'],
            'meta_title' => $d['meta_title'] ?? '', 'meta_description' => $d['meta_description'] ?? null,
            'canonical_url' => $d['canonical_url'] ?? null, 'og_image' => $d['og_image'] ?? null,
            'og_title' => $d['og_title'] ?? null, 'og_description' => $d['og_description'] ?? null,
            'twitter_card' => $d['twitter_card'] ?? 'summary_large_image', 'focus_keyword' => $d['focus_keyword'] ?? null,
            'noindex' => (bool) ($d['noindex'] ?? false),
        ])->save();

        return response()->json(['message' => 'SEO settings saved', 'page' => $page]);
    }

    public function slug(Request $r): JsonResponse
    {
        if ($e = $this->deny($r)) return $e;
        $d = $r->validate(['type' => ['required', 'in:blog,pseo,custom'], 'id' => ['required', 'integer'], 'slug' => ['required', 'string', 'max:180']]);
        $slug = Str::slug($d['slug']);
        if ($slug === '' || preg_match('/^(admin|api|blog|become|partner|store-demo)/', $slug) && $d['type'] !== 'blog') {
            return response()->json(['message' => 'That slug is not allowed.'], 422);
        }
        $model = ['blog' => Blog::class, 'pseo' => PseoPage::class, 'custom' => CustomPage::class][$d['type']];
        $row = $model::findOrFail($d['id']);
        if ($model::where('slug', $slug)->where('id', '!=', $row->id)->exists()) return response()->json(['message' => 'Another page already uses this slug.'], 422);
        $old = ($d['type'] === 'blog' ? '/blog/' : '/') . $row->slug;
        $row->update(['slug' => $slug]);
        // keep an existing SEO override attached to the renamed page
        SeoPage::where('page_path', $old)->update(['page_path' => ($d['type'] === 'blog' ? '/blog/' : '/') . $slug]);

        return response()->json(['message' => 'Slug updated. Add a redirect if the old URL was already indexed.', 'path' => ($d['type'] === 'blog' ? '/blog/' : '/') . $slug]);
    }

    public function saveEntity(Request $r): JsonResponse
    {
        if ($e = $this->deny($r)) return $e;
        $d = $r->validate(['entity' => ['required', 'array']]);
        $allowed = array_keys(SeoTools::entity());
        $clean = [];
        foreach ($d['entity'] as $k => $v) if (in_array($k, $allowed, true)) $clean[$k] = is_bool($v) ? $v : (is_scalar($v) ? mb_substr((string) $v, 0, 2000) : '');
        SeoTools::save('seo_entity', $clean);

        return response()->json(['message' => 'Business and entity details saved', 'nap' => SeoTools::nap()]);
    }

    public function nap(Request $r): JsonResponse
    {
        if ($e = $this->deny($r)) return $e;

        return response()->json(['nap' => SeoTools::nap()]);
    }

    public function saveFaqs(Request $r): JsonResponse
    {
        if ($e = $this->deny($r)) return $e;
        $d = $r->validate(['faqs' => ['present', 'array', 'max:40'], 'faqs.*.q' => ['nullable', 'string', 'max:300'], 'faqs.*.a' => ['nullable', 'string', 'max:2000']]);
        SeoTools::save('seo_faqs', array_values(array_filter($d['faqs'], fn ($f) => !empty($f['q']) && !empty($f['a']))));

        return response()->json(['message' => 'FAQ blocks saved']);
    }

    public function llms(Request $r): JsonResponse
    {
        if ($e = $this->deny($r)) return $e;

        return response()->json(['text' => SeoTools::llms()]);
    }

    public function robotsAi(Request $r): JsonResponse
    {
        if ($e = $this->deny($r)) return $e;
        $d = $r->validate(['current' => ['nullable', 'string', 'max:20000'], 'allow' => ['nullable', 'array'], 'allow.*' => ['string']]);
        $text = preg_replace('/\n?# BEGIN AI-CRAWLERS.*?# END AI-CRAWLERS\n?/s', "\n", (string) ($d['current'] ?? ''));
        $text = rtrim($text) . "\n\n" . SeoTools::aiRobotsBlock($d['allow'] ?? []);
        if (!str_contains($text, 'Sitemap:')) $text .= "\nSitemap: " . url('/sitemap.xml') . "\n";

        return response()->json(['text' => $text]);
    }

    public function sitemap(Request $r): JsonResponse
    {
        if ($e = $this->deny($r)) return $e;

        return response()->json(['message' => 'Sitemap regenerated', 'urls_count' => SeoTools::regenerateSitemap()]);
    }

    public function indexNow(Request $r): JsonResponse
    {
        if ($e = $this->deny($r)) return $e;
        $d = $r->validate(['mode' => ['required', 'in:all,url,toggle'], 'url' => ['nullable', 'url'], 'on' => ['nullable', 'boolean']]);
        if ($d['mode'] === 'toggle') {
            MarketingSetting::setVal('seo_indexnow_on', !empty($d['on']) ? '1' : '0', true, 'seo');

            return response()->json(['message' => !empty($d['on']) ? 'IndexNow turned on' : 'IndexNow turned off']);
        }
        SeoTools::regenerateSitemap();
        $urls = $d['mode'] === 'url' ? [$d['url']] : array_map(fn ($p) => url($p['path']), SeoTools::pages());
        $res = SeoTools::indexNow($urls);

        return response()->json($res, $res['ok'] ? 200 : 422);
    }

    /** City x service landing page template (pSEO): creates one page per city. */
    public function bulkLocal(Request $r): JsonResponse
    {
        if ($e = $this->deny($r)) return $e;
        $d = $r->validate(['cities' => ['required', 'string', 'max:2000'], 'service' => ['required', 'string', 'max:120'], 'status' => ['required', 'in:draft,published']]);
        $made = 0; $skipped = 0;
        foreach (array_filter(array_map('trim', preg_split('/[,\n]+/', $d['cities']))) as $city) {
            $slug = Str::slug($d['service'] . '-' . $city);
            if (PseoPage::where('slug', $slug)->exists()) { $skipped++; continue; }
            $e = SeoTools::entity();
            PseoPage::create([
                'slug' => $slug, 'city' => $city, 'industry' => $d['service'],
                'headline' => "{$d['service']} in {$city}",
                'subheadline' => "{$e['name']} builds and supports {$d['service']} for businesses in {$city}. Talk to us on {$e['phone']}.",
                'meta_title' => "{$d['service']} in {$city} | {$e['name']}",
                'meta_description' => "{$d['service']} for businesses in {$city}. {$e['name']} designs, builds and supports it end to end. Call {$e['phone']}.",
                'highlights' => ['Local support', 'Clear pricing', 'Built for your business'], 'status' => $d['status'],
            ]);
            $made++;
        }

        return response()->json(['message' => "$made page(s) created" . ($skipped ? ", $skipped already existed" : '')]);
    }
}
