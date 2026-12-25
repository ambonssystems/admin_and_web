<?php

namespace App\Http\Controllers;

use App\Jobs\SendMarketingCampaignJob;
use App\Models\AnalyticsEvent;
use App\Models\Blog;
use App\Models\BrandLogo;
use App\Models\EmailMessage;
use App\Models\EmailSubscriber;
use App\Models\EmailTemplate;
use App\Models\MarketingSetting;
use App\Models\PseoPage;
use App\Models\Review;
use App\Models\SeoPage;
use App\Models\SiteContent;
use App\Models\WhatsappAutoReply;
use App\Models\WhatsappConversation;
use App\Models\WhatsappTemplate;
use App\Services\EmailBuilderService;
use App\Services\MetaCapiService;
use App\Services\OpenAiChatService;
use App\Services\WhatsappCloudService;
use Database\Seeders\MarketingSeeder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class MarketingApiController extends Controller
{
    private function requireAuth(Request $request): ?JsonResponse
    {
        if (!$request->session()->get('ambons_admin_logged_in', false)) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }
        return null;
    }

    /**
     * Public Zero-Click-Miss Beacon Endpoint: POST /api/track
     */
    public function track(Request $request): JsonResponse
    {
        $raw = $request->getContent();
        $data = is_array($request->all()) && !empty($request->all())
            ? $request->all()
            : (json_decode($raw, true) ?: []);

        $ua = (string) $request->userAgent();
        $ev = \App\Services\VisitorTracker::record($request, $data);
        if (!$ev) return response()->json(['ok' => true, 'duplicate' => true]);
        $eventType = $ev->event_type;

        // Fire server-side Meta CAPI on high-intent CTA clicks if active
        if ($eventType === 'click' && in_array($ev->element_name, ['whatsapp_btn', 'call_btn', 'demo_btn', 'chat_open'], true)) {
            MetaCapiService::sendEvent('Contact', ['ip' => $request->ip(), 'ua' => $ua], ['element' => $ev->element_name], url($ev->page_url));
        }

        return response()->json(['ok' => true, 'id' => $ev->id], 201);
    }

    /** Visitor list + live count (consented visitors) for Marketing > Live Clicks. */
    public function visitors(Request $request): JsonResponse
    {
        if ($err = $this->requireAuth($request)) return $err;

        $days = max(1, min(365, (int) $request->query('days', 7)));
        $q = \Illuminate\Support\Facades\DB::table('visitors')->where('last_seen', '>=', now()->subDays($days)->startOfDay());
        foreach (['city' => 'city', 'source' => 'utm_source', 'device' => 'device_type'] as $param => $col) {
            $v = trim((string) $request->query($param, ''));
            if ($v !== '' && $v !== 'all') $q->where($col, $v);
        }
        $lead = $request->query('lead');
        if ($lead === 'yes') $q->where('has_lead', true);
        if ($lead === 'no') $q->where('has_lead', false);
        if (in_array($request->query('who'), ['real', 'own'], true)) $q->where('is_own', $request->query('who') === 'own');

        $base = \Illuminate\Support\Facades\DB::table('visitors');
        $host = request()->getHost();
        $rows = $q->orderByDesc('last_seen')->limit(200)->get();
        $ids = $rows->pluck('visitor_id');
        $fps = \Illuminate\Support\Facades\DB::table('visitor_fingerprints')->whereIn('visitor_id', $ids)->pluck('fp_hash', 'visitor_id');
        $mix = AnalyticsEvent::whereIn('visitor_id', $ids)->orderBy('id')->get(['visitor_id', 'session_id', 'utm_source', 'referrer'])
            ->unique(fn ($e) => $e->visitor_id . '|' . $e->session_id)->groupBy('visitor_id')
            ->map(fn ($g) => $g->map(fn ($e) => self::sourceLabel($e->utm_source, $e->referrer, $host))->countBy()->sortDesc());
        $rows = $rows->map(function ($v) use ($fps, $mix) {
            $v->fp = isset($fps[$v->visitor_id]) ? substr($fps[$v->visitor_id], 0, 8) : null;
            $v->source_mix = $mix[$v->visitor_id] ?? [];
            $v->pageviews = AnalyticsEvent::where('visitor_id', $v->visitor_id)->where('event_type', 'pageview')->count();
            $v->clicks = AnalyticsEvent::where('visitor_id', $v->visitor_id)->where('event_type', 'click')->count();
            $v->returning = $v->visits > 1;
            $v->source_label = self::sourceLabel($v->utm_source, $v->first_referrer, request()->getHost());
            return $v;
        });

        return response()->json([
            'live' => AnalyticsEvent::where('created_at', '>=', now()->subMinutes(5))->selectRaw('COUNT(DISTINCT COALESCE(visitor_id, session_id)) c')->value('c'),
            'anonymous_today' => AnalyticsEvent::where('consent', false)->where('event_type', 'pageview')->where('created_at', '>=', now()->startOfDay())->count(),
            'cities' => (clone $base)->whereNotNull('city')->distinct()->pluck('city'),
            'sources' => (clone $base)->whereNotNull('utm_source')->distinct()->pluck('utm_source'),
            'visitors' => $rows,
            'geo_ready' => \App\Services\VisitorTracker::geoReady(),
        ]);
    }

    /** Delete tracking data: our own and test visits, or everything. */
    public function visitorsClean(Request $request): JsonResponse
    {
        if ($err = $this->requireAuth($request)) return $err;
        $all = $request->validate(['scope' => ['required', 'in:own,all']])['scope'] === 'all';
        $db = fn (string $t) => \Illuminate\Support\Facades\DB::table($t);
        $ids = $all ? null : $db('visitors')->where('is_own', true)->pluck('visitor_id')->all();
        $n = $all ? $db('visitors')->count() : count($ids);
        foreach (['visitor_fingerprints', 'visitor_leads', 'visitors'] as $t) $db($t)->when(!$all, fn ($q) => $q->whereIn('visitor_id', $ids))->delete();
        AnalyticsEvent::query()->when(!$all, fn ($q) => $q->where(fn ($w) => $w->whereIn('visitor_id', $ids)->orWhere('city', 'Local')))->delete();

        return response()->json(['message' => "Removed $n visitor" . ($n === 1 ? '' : 's') . ' and their activity.']);
    }

    public function visitorShow(Request $request, string $visitorId): JsonResponse
    {
        if ($err = $this->requireAuth($request)) return $err;
        $v = \Illuminate\Support\Facades\DB::table('visitors')->where('visitor_id', $visitorId)->first();
        abort_unless($v, 404);
        $v->source_label = self::sourceLabel($v->utm_source, $v->first_referrer, $request->getHost());
        $v->own_host = $request->getHost();

        $evs = AnalyticsEvent::where('visitor_id', $visitorId)->orderBy('id')->get(['session_id', 'utm_source', 'utm_medium', 'utm_campaign', 'referrer', 'page_url', 'created_at'])->unique('session_id')->values();
        $visits = $evs->map(function ($e) use ($request) {
            $l = self::sourceLabel($e->utm_source, $e->referrer, $request->getHost());

            return ['at' => $e->created_at, 'source' => $l, 'group' => \App\Services\TrafficSource::group($l), 'campaign' => $e->utm_campaign, 'medium' => $e->utm_medium, 'landing' => $e->page_url];
        });
        $fp = \Illuminate\Support\Facades\DB::table('visitor_fingerprints')->where('visitor_id', $visitorId)->first();

        return response()->json([
            'visits' => $visits,
            'source_mix' => $visits->countBy('source')->sortDesc(),
            'fingerprint' => $fp ? ['hash' => $fp->fp_hash, 'signals' => json_decode($fp->signals, true), 'updated_at' => $fp->updated_at] : null,
            'visitor' => $v,
            'leads' => \Illuminate\Support\Facades\DB::table('visitor_leads')->where('visitor_id', $visitorId)->orderBy('created_at')->get(),
            'events' => AnalyticsEvent::where('visitor_id', $visitorId)->orderBy('created_at')->orderBy('id')->limit(1000)
                ->get(['session_id', 'event_type', 'element_name', 'target', 'page_url', 'duration', 'scroll_depth', 'created_at']),
        ]);
    }

    /** Traffic sources popup/card data: visits (sessions), share, leads and change vs the previous period. */
    public function trafficSources(Request $request): JsonResponse
    {
        if ($err = $this->requireAuth($request)) return $err;
        $days = in_array((int) $request->query('days', 7), [1, 7, 30], true) ? (int) $request->query('days', 7) : 7;
        $host = $request->getHost();
        $start = $days === 1 ? now()->startOfDay() : now()->subDays($days - 1)->startOfDay();
        $prevStart = (clone $start)->subDays($days);

        $sessions = fn ($from, $to) => AnalyticsEvent::where('created_at', '>=', $from)->where('created_at', '<', $to)->orderBy('id')
            ->get(['session_id', 'utm_source', 'utm_medium', 'utm_campaign', 'referrer', 'created_at'])->unique('session_id')
            ->each(fn ($e) => $e->label = self::sourceLabel($e->utm_source, $e->referrer, $host));
        $cur = $sessions($start, now()->addMinute());
        $prev = $sessions($prevStart, $start)->countBy('label');
        $counts = $cur->countBy('label');

        $leads = [];
        foreach (\Illuminate\Support\Facades\DB::table('visitor_leads')->where('created_at', '>=', $start)->pluck('visitor_id') as $vid) {
            $v = \Illuminate\Support\Facades\DB::table('visitors')->where('visitor_id', $vid)->first();
            $l = $v ? self::sourceLabel($v->utm_source, $v->first_referrer, $host) : 'Direct';
            $leads[$l] = ($leads[$l] ?? 0) + 1;
        }

        $names = collect(['Direct', 'Google Search', 'Bing', 'Instagram', 'Facebook', 'WhatsApp', 'YouTube', 'Referral sites', 'UTM campaigns'])
            ->merge($counts->keys())->unique()->values();
        $total = max(1, $counts->sum());
        $rows = $names->map(function ($n) use ($counts, $prev, $leads, $total) {
            $c = (int) ($counts[$n] ?? 0); $p = (int) ($prev[$n] ?? 0);
            return ['name' => $n, 'visits' => $c, 'pct' => round($c * 100 / $total, 1), 'leads' => $leads[$n] ?? 0, 'prev' => $p,
                'change' => $p > 0 ? (int) round(($c - $p) * 100 / $p) : null];
        })->sortByDesc('visits')->values();

        $fmt = $days === 1 ? 'H' : 'Y-m-d';
        $daily = $cur->groupBy(fn ($e) => $e->created_at->format($fmt))->map->count();
        $trend = [];
        if ($days === 1) { for ($h = 0; $h <= (int) now()->format('H'); $h++) { $k = sprintf('%02d', $h); $trend[] = ['label' => $k . ':00', 'visits' => $daily[$k] ?? 0]; } }
        else { for ($i = 0; $i < $days; $i++) { $d = (clone $start)->addDays($i); $trend[] = ['label' => $d->format('j M'), 'visits' => $daily[$d->format('Y-m-d')] ?? 0]; } }

        $groupCounts = $cur->countBy(fn ($e) => \App\Services\TrafficSource::group($e->label));
        $groups = collect(\App\Services\TrafficSource::GROUPS)->map(fn ($g) => ['name' => $g, 'visits' => (int) ($groupCounts[$g] ?? 0), 'pct' => round(($groupCounts[$g] ?? 0) * 100 / $total, 1)])->values();
        $campaigns = $cur->filter(fn ($e) => $e->utm_campaign)->groupBy(fn ($e) => $e->utm_campaign . '|' . $e->utm_source . '|' . $e->utm_medium)
            ->map(fn ($g) => ['campaign' => $g[0]->utm_campaign, 'source' => $g[0]->utm_source, 'medium' => $g[0]->utm_medium, 'visits' => $g->count()])->sortByDesc('visits')->values()->take(20);

        return response()->json(['days' => $days, 'total' => $counts->sum(), 'prev_total' => $prev->sum(), 'sources' => $rows, 'groups' => $groups, 'campaigns' => $campaigns, 'trend' => $trend]);
    }

    /** Human / bot / VPN counts (visit sessions) and the waste_leads list. */
    public function trafficQuality(Request $request): JsonResponse
    {
        if ($err = $this->requireAuth($request)) return $err;
        $days = in_array((int) $request->query('days', 7), [1, 7, 30, 90], true) ? (int) $request->query('days', 7) : 7;
        $since = $days === 1 ? now()->startOfDay() : now()->subDays($days - 1)->startOfDay();
        $db = \Illuminate\Support\Facades\DB::table('waste_leads')->where('created_at', '>=', $since);
        $waste = fn (string $kind) => (clone $db)->where('kind', $kind)->selectRaw('COUNT(DISTINCT COALESCE(session_id, id)) c')->value('c');

        return response()->json([
            'days' => $days,
            'human' => AnalyticsEvent::where('created_at', '>=', $since)->selectRaw('COUNT(DISTINCT session_id) c')->value('c'),
            'bot' => (int) $waste('bot'), 'vpn' => (int) $waste('vpn'),
            'chat_waste' => (clone $db)->where('source_type', 'chat_lead')->count(),
            'rows' => (clone $db)->orderByDesc('id')->limit(100)->get(['id', 'source_type', 'kind', 'reasons', 'page_url', 'user_agent', 'ip_address', 'country', 'message', 'created_at']),
        ]);
    }

    /** POST /api/track/fp: after consent only. Stores the device fingerprint and returns the visitor id to use (a cleared cookie maps back to the old id). */
    public function fingerprint(Request $request): JsonResponse
    {
        $d = $request->validate(['consent' => ['required', 'accepted'], 'visitor_id' => ['nullable', 'string', 'max:64'], 'signals' => ['required', 'array', 'min:8', 'max:60']]);
        $sig = [];
        foreach (\App\Services\Fingerprint::CODES as $c) {
            if (isset($d['signals'][$c]) && is_scalar($d['signals'][$c])) $sig[$c] = substr((string) $d['signals'][$c], 0, 300);
        }
        abort_if(count($sig) < 8, 422);
        $vid = \App\Services\Fingerprint::resolve(\App\Services\VisitorTracker::cleanId($d['visitor_id'] ?? null), $sig);

        return response()->json(['visitor_id' => $vid]);
    }

    /** Human name for a traffic source (utm first, then referrer host; own site or empty = Direct visit). */
    public static function sourceLabel(?string $utm, ?string $referrer, string $ownHost = ''): string
    {
        return \App\Services\TrafficSource::label($utm, $referrer, $ownHost);
    }

    /**
     * A. Live Analytics Dashboard Data
     */
    public function analytics(Request $request): JsonResponse
    {
        if ($err = $this->requireAuth($request)) return $err;
        MarketingSeeder::ensureSeeded();

        $days = max(1, min(90, (int) $request->query('days', 7)));
        $source = trim((string) $request->query('source', 'all'));
        $type = trim((string) $request->query('type', 'all'));
        $since = now()->subDays($days)->startOfDay();

        $today = now()->startOfDay();
        $todayVisitors = AnalyticsEvent::where('created_at', '>=', $today)->distinct('session_id')->count('session_id');
        $totalClicks = AnalyticsEvent::where('created_at', '>=', $since)->where('event_type', 'click')->count();
        $waCallClicks = AnalyticsEvent::where('created_at', '>=', $since)
            ->where('event_type', 'click')
            ->whereIn('element_name', ['whatsapp_btn', 'call_btn', 'whatsapp_click', 'call_click'])
            ->count();

        // Traffic sources: one count per session (its first event), with a readable name.
        $bySession = AnalyticsEvent::where('created_at', '>=', $since)->orderBy('id')
            ->get(['session_id', 'utm_source', 'referrer'])->unique('session_id');
        $srcCounts = $bySession->map(fn ($e) => self::sourceLabel($e->utm_source, $e->referrer, $request->getHost()))
            ->countBy()->sortDesc();
        $srcTotal = max(1, $srcCounts->sum());
        $topSources = $srcCounts->take(3)->map(fn ($n, $name) => ['name' => $name, 'count' => $n, 'pct' => (int) round($n * 100 / $srcTotal)])->values();

        $types = ['main' => ['pageview', 'click', 'form_start', 'form_submit'], 'form' => ['form_start', 'form_submit']];
        $q = AnalyticsEvent::where('analytics_events.created_at', '>=', $since)->orderByDesc('analytics_events.id')
            ->leftJoin('visitors', 'visitors.visitor_id', '=', 'analytics_events.visitor_id')
            ->select('analytics_events.*', 'visitors.has_lead as has_lead', 'visitors.consent_level as visitor_consent', 'visitors.city as visitor_city', 'visitors.region as visitor_region');
        if ($type === '' || $type === 'main') {
            $q->whereIn('analytics_events.event_type', $types['main']);
        } elseif (isset($types[$type])) {
            $q->whereIn('analytics_events.event_type', $types[$type]);
        } elseif ($type !== 'all') {
            $q->where('analytics_events.event_type', $type);
        }

        $host = $request->getHost();
        $rows = $q->limit(600)->get();
        $labels = $rows->map(fn ($e) => $e->source_label = self::sourceLabel($e->utm_source, $e->referrer, $host));
        $sources = $labels->unique()->sort()->values();
        if ($source !== '' && $source !== 'all') {
            $rows = $rows->filter(fn ($e) => $e->source_label === $source);
        }
        // Same visitor + same page opened again within 30s (reload / double fire) is one row.
        $seen = [];
        $events = $rows->filter(function ($e) use (&$seen) {
            if ($e->event_type !== 'pageview') return true;
            $k = ($e->visitor_id ?: $e->session_id) . '|' . $e->page_url;
            $t = $e->created_at->timestamp;
            if (isset($seen[$k]) && $seen[$k] - $t < 30) { $seen[$k] = $t; return false; }
            $seen[$k] = $t;
            return true;
        })->take(80)->values()->map(function ($e) {
            $e->city = $e->visitor_city ?: $e->city;
            $e->has_lead = (bool) $e->has_lead;
            $e->consent_level = $e->visitor_consent ?: $e->consent_level;
            return $e->only(['id', 'created_at', 'event_type', 'element_name', 'target', 'page_url', 'visitor_id', 'consent_level', 'city', 'region', 'visitor_region', 'device', 'os', 'browser', 'has_lead', 'source_label', 'utm_campaign', 'duration', 'scroll_depth']);
        });

        return response()->json([
            'kpis' => [
                'today_visitors' => $todayVisitors,
                'total_clicks' => $totalClicks,
                'wa_call_clicks' => $waCallClicks,
                'top_source' => $topSources->first()['name'] ?? 'Direct',
                'top_sources' => $topSources,
            ],
            'sources' => $sources,
            'events' => $events,
        ]);
    }

    /**
     * B + C + D: Get all marketing_settings + SEO pages + pSEO pages
     */
    public function settings(Request $request): JsonResponse
    {
        if ($err = $this->requireAuth($request)) return $err;
        MarketingSeeder::ensureSeeded();

        return response()->json([
            'settings' => MarketingSetting::getMap(),
            'seo_pages' => SeoPage::orderBy('page_key')->get(),
            'pseo_pages' => PseoPage::orderByDesc('created_at')->get(),
            'sitemap_url' => url('/sitemap.xml'),
            'robots_url' => url('/robots.txt'),
            'llms_url' => url('/llms.txt'),
        ]);
    }

    public function saveSettings(Request $request): JsonResponse
    {
        if ($err = $this->requireAuth($request)) return $err;
        $items = $request->input('settings', []);
        if (!is_array($items)) {
            return response()->json(['message' => 'Invalid settings payload'], 422);
        }

        foreach ($items as $key => $cfg) {
            MarketingSetting::updateOrCreate(
                ['key' => $key],
                [
                    'value' => $cfg['value'] ?? '',
                    'is_active' => array_key_exists('is_active', $cfg) ? (bool) $cfg['is_active'] : true,
                    'group' => $cfg['group'] ?? 'general',
                ]
            );
        }

        return response()->json([
            'message' => 'Marketing settings saved',
            'settings' => MarketingSetting::getMap(),
        ]);
    }

    public function uploadVerificationFile(Request $request): JsonResponse
    {
        if ($err = $this->requireAuth($request)) return $err;
        $request->validate([
            'file' => ['required', 'file', 'max:512', 'mimes:html,htm,txt,xml'],
        ]);

        $file = $request->file('file');
        $ext = strtolower($file->getClientOriginalExtension());
        if (!in_array($ext, ['html', 'htm', 'txt', 'xml'], true)) {
            return response()->json(['message' => 'Only .html, .htm, .txt or .xml verification files are allowed.'], 422);
        }
        $base = preg_replace('/[^a-zA-Z0-9_-]/', '', pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME));
        if ($base === '' || in_array(strtolower($base), ['index', 'robots', 'sitemap'], true)) {
            $base = 'verify-' . time();
        }
        $safeName = $base . '.' . $ext;
        $file->move(public_path(), $safeName);

        MarketingSetting::updateOrCreate(
            ['key' => 'verification_filename'],
            ['value' => $safeName, 'is_active' => true, 'group' => 'webmaster']
        );

        return response()->json([
            'message' => "Verification file uploaded: /{$safeName}",
            'filename' => $safeName,
            'url' => url('/' . $safeName),
        ]);
    }

    public function saveSeoPage(Request $request): JsonResponse
    {
        if ($err = $this->requireAuth($request)) return $err;
        $data = $request->validate([
            'id' => ['nullable', 'integer'],
            'page_key' => ['required', 'string', 'max:80', 'regex:/^[A-Za-z0-9_-]+$/'],
            'page_path' => ['required', 'string', 'max:255', 'regex:#^/[A-Za-z0-9._~/%-]*$#'],
            'meta_title' => ['required', 'string', 'max:255', new \App\Rules\Plain('text')],
            'meta_description' => ['nullable', 'string', 'max:500', new \App\Rules\Plain('text')],
            'og_image' => ['nullable', 'string', 'max:500', 'regex:#^(https?://|/)[^\s"\'<>]*$#'],
            'canonical_url' => ['nullable', 'url', 'max:500'],
        ]);

        $page = !empty($data['id'])
            ? SeoPage::findOrFail($data['id'])
            : SeoPage::firstOrNew(['page_key' => $data['page_key']]);

        $page->fill(collect($data)->except('id')->toArray())->save();

        return response()->json(['message' => 'SEO page saved', 'data' => $page]);
    }

    public function deleteSeoPage(Request $request, SeoPage $seoPage): JsonResponse
    {
        if ($err = $this->requireAuth($request)) return $err;
        $seoPage->delete();
        return response()->json(['message' => 'SEO page deleted']);
    }

    public function savePseoPage(Request $request): JsonResponse
    {
        if ($err = $this->requireAuth($request)) return $err;
        $data = $request->validate([
            'id' => ['nullable', 'integer'],
            'city' => ['required', 'string', 'max:100', new \App\Rules\Plain('title')],
            'industry' => ['required', 'string', 'max:120', new \App\Rules\Plain('title')],
            'slug' => ['nullable', 'string', 'max:180'],
            'headline' => ['required', 'string', 'max:255', new \App\Rules\Plain('text')],
            'subheadline' => ['nullable', 'string', 'max:1000', new \App\Rules\Plain('text')],
            'meta_title' => ['nullable', 'string', 'max:255', new \App\Rules\Plain('text')],
            'meta_description' => ['nullable', 'string', 'max:500', new \App\Rules\Plain('text')],
            'highlights' => ['nullable', 'array'],
            'status' => ['nullable', 'in:draft,published'],
        ]);

        $slug = Str::slug(($data['slug'] ?? '') ?: ($data['industry'] . '-' . $data['city']));
        $payload = [
            'slug' => $slug,
            'city' => $data['city'],
            'industry' => $data['industry'],
            'headline' => $data['headline'],
            'subheadline' => $data['subheadline'] ?? '',
            'meta_title' => ($data['meta_title'] ?? '') ?: ($data['headline'] . ' | Ambons Systems'),
            'meta_description' => ($data['meta_description'] ?? '') ?: ($data['subheadline'] ?? ''),
            'highlights' => $data['highlights'] ?? [],
            'status' => $data['status'] ?? 'published',
        ];

        $page = !empty($data['id']) ? PseoPage::findOrFail($data['id']) : new PseoPage();
        $page->fill($payload)->save();

        return response()->json(['message' => "pSEO page saved: /{$page->slug}", 'data' => $page]);
    }

    public function deletePseoPage(Request $request, PseoPage $pseoPage): JsonResponse
    {
        if ($err = $this->requireAuth($request)) return $err;
        $pseoPage->delete();
        return response()->json(['message' => 'pSEO page removed']);
    }

    public function generateSitemap(Request $request): JsonResponse
    {
        if ($err = $this->requireAuth($request)) return $err;
        $xml = PublicMarketingController::buildSitemapXml();
        file_put_contents(public_path('sitemap.xml'), $xml);

        return response()->json([
            'message' => 'XML Sitemap generated successfully',
            'url' => url('/sitemap.xml'),
            'urls_count' => substr_count($xml, '<url>'),
        ]);
    }

    /**
     * E. Blogs & Content CMS
     */
    public function blogs(Request $request): JsonResponse
    {
        if ($err = $this->requireAuth($request)) return $err;
        MarketingSeeder::ensureSeeded();
        return response()->json(['data' => Blog::orderByDesc('created_at')->get()]);
    }

    public function saveBlog(Request $request): JsonResponse
    {
        if ($err = $this->requireAuth($request)) return $err;
        $data = $request->validate([
            'id' => ['nullable', 'integer'],
            'title' => ['required', 'string', 'max:255', new \App\Rules\Plain('text')],
            'slug' => ['nullable', 'string', 'max:180'],
            'category' => ['nullable', 'string', 'max:80', new \App\Rules\Plain('title')],
            'excerpt' => ['nullable', 'string', 'max:1000', new \App\Rules\Plain('text')],
            'content' => ['required', 'string'],
            'featured_image' => ['nullable', 'string', 'max:500', 'regex:#^(https?://|/)[^\s"\'<>]*$#'],
            'meta_title' => ['nullable', 'string', 'max:255', new \App\Rules\Plain('text')],
            'meta_description' => ['nullable', 'string', 'max:500', new \App\Rules\Plain('text')],
            'faq_json' => ['nullable', 'array'],
            'status' => ['required', 'in:draft,published'],
        ]);

        $blog = !empty($data['id']) ? Blog::findOrFail($data['id']) : new Blog();
        $slug = Str::slug(($data['slug'] ?? '') ?: $data['title']);
        $cleanHtml = \App\Services\HtmlSanitizer::clean($data['content'], true);   // allow-list: no scripts, no event handlers, safe links and images only
        $blog->fill([
            'title' => $data['title'],
            'slug' => $slug,
            'category' => ($data['category'] ?? '') ?: 'Engineering',
            'excerpt' => ($data['excerpt'] ?? '') ?: Str::limit(strip_tags($cleanHtml), 160),
            'content' => $cleanHtml,
            'featured_image' => array_key_exists('featured_image', $data) ? $data['featured_image'] : $blog->featured_image,
            'meta_title' => ($data['meta_title'] ?? '') ?: $data['title'],
            'meta_description' => ($data['meta_description'] ?? '') ?: ($data['excerpt'] ?? ''),
            'faq_json' => $data['faq_json'] ?? [],
            'status' => $data['status'],
            'published_at' => $data['status'] === 'published' ? ($blog->published_at ?? now()) : null,
        ])->save();

        return response()->json(['message' => 'Blog post saved', 'data' => $blog]);
    }

    /** A first draft written by the model, with the same OpenAI key as the website bot. Nothing is saved. */
    public function aiBlogDraft(Request $request): JsonResponse
    {
        if ($err = $this->requireAuth($request)) return $err;
        $topic = $request->validate(['topic' => ['required', 'string', 'max:300', new \App\Rules\Plain('text')]])['topic'];
        if (!OpenAiChatService::getConfigForAdmin()['has_api_key']) return response()->json(['message' => 'Add your OpenAI key in the AI bot settings first.'], 422);
        $system = 'You write blog posts for Ambons Systems, a software company in Bengaluru, India. Write in simple English, about 500 words. '
            . 'Never invent prices, statistics, customers or features. Reply with only a JSON object: {"title": "...", "excerpt": "one or two sentences", "content": "HTML using only h2, h3, p, ul, ol, li, strong, em"}.';
        $reply = (string) OpenAiChatService::reply('Topic: ' . $topic, [], $system, 2000, 80);
        $d = json_decode((string) preg_replace('/^\s*```(?:json)?|```\s*$/', '', $reply), true);
        if (!is_array($d) || empty($d['title']) || empty($d['content'])) return response()->json(['message' => 'The AI did not send a draft. Please try again.'], 502);

        return response()->json([
            'title' => Str::limit(strip_tags((string) $d['title']), 200, ''), 'excerpt' => Str::limit(strip_tags((string) ($d['excerpt'] ?? '')), 300, ''),
            'content' => \App\Services\HtmlSanitizer::clean((string) $d['content']),
        ]);
    }

    public function deleteBlog(Request $request, Blog $blog): JsonResponse
    {
        if ($err = $this->requireAuth($request)) return $err;
        $blog->delete();
        return response()->json(['message' => 'Blog post deleted']);
    }

    public function uploadBlogImage(Request $request): JsonResponse
    {
        if ($err = $this->requireAuth($request)) return $err;

        $request->validate([
            'image' => ['required', 'file', 'max:5120', 'mimes:png,jpg,jpeg,webp,gif'],
        ]);

        $file = $request->file('image');
        $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
        $url = \App\Services\Media::put($file, 'blogs', 'blog-' . time() . '-' . Str::random(5) . '.' . $ext);   // Cloudinary

        return response()->json([
            'url' => $url,
            'message' => 'Image uploaded',
        ]);
    }

    /**
     * F. WhatsApp Marketing
     */
    public function whatsapp(Request $request): JsonResponse
    {
        if ($err = $this->requireAuth($request)) return $err;
        MarketingSeeder::ensureSeeded();

        return response()->json([
            'settings' => MarketingSetting::where('group', 'whatsapp')->get()->keyBy('key'),
            'templates' => WhatsappTemplate::orderByDesc('created_at')->get(),
            'leads' => EmailSubscriber::orderByDesc('created_at')->limit(50)->get(),
        ]);
    }

    public function saveWhatsappTemplate(Request $request): JsonResponse
    {
        if ($err = $this->requireAuth($request)) return $err;
        $data = $request->validate([
            'id' => ['nullable', 'integer'],
            'name' => ['required', 'string', 'max:120', new \App\Rules\Plain('title')],
            'category' => ['nullable', 'string', 'max:60', new \App\Rules\Plain('title')],
            'body' => ['required', 'string'],
        ]);

        $tpl = !empty($data['id']) ? WhatsappTemplate::findOrFail($data['id']) : new WhatsappTemplate();
        $tpl->fill([
            'name' => $data['name'],
            'category' => ($data['category'] ?? '') ?: 'Outreach',
            'body' => $data['body'],
        ])->save();

        return response()->json(['message' => 'WhatsApp template saved', 'data' => $tpl]);
    }

    public function deleteWhatsappTemplate(Request $request, WhatsappTemplate $template): JsonResponse
    {
        if ($err = $this->requireAuth($request)) return $err;
        $template->delete();
        return response()->json(['message' => 'WhatsApp template deleted']);
    }

    public function logWhatsappClick(Request $request, WhatsappTemplate $template): JsonResponse
    {
        if ($err = $this->requireAuth($request)) return $err;
        $template->increment('click_count');
        return response()->json(['click_count' => $template->click_count]);
    }

    /**
     * F2. WhatsApp Live Inbox & 24/7 Auto-Responder
     */
    public function whatsappInbox(Request $request): JsonResponse
    {
        if ($err = $this->requireAuth($request)) return $err;
        WhatsappCloudService::ensureDefaultsSeeded();

        $conversations = WhatsappConversation::orderByDesc('last_message_at')
            ->orderByDesc('id')
            ->limit(60)
            ->get();

        $autoReplies = WhatsappAutoReply::orderBy('sort_order')->orderBy('id')->get();
        $botEnabled = MarketingSetting::getVal('wa_bot_247_enabled', '1') === '1';
        $verifyToken = (string) config('services.whatsapp.verify_token');   // set in .env (WHATSAPP_VERIFY_TOKEN)
        $cloudConnected = trim((string) MarketingSetting::getVal('wa_phone_number_id', '')) !== ''
            && trim((string) MarketingSetting::getVal('wa_access_token', '')) !== '';

        return response()->json([
            'conversations' => $conversations,
            'unread_total' => (int) $conversations->sum('unread_count'),
            'auto_replies' => $autoReplies,
            'bot_247_enabled' => $botEnabled,
            'webhook_url' => url('/api/webhook/whatsapp'),
            'verify_token' => $verifyToken,
            'cloud_connected' => $cloudConnected,
        ]);
    }

    public function whatsappMessages(Request $request, WhatsappConversation $conversation): JsonResponse
    {
        if ($err = $this->requireAuth($request)) return $err;
        if ($conversation->unread_count > 0) {
            $conversation->update(['unread_count' => 0]);
        }

        return response()->json([
            'conversation' => $conversation->fresh(),
            'messages' => $conversation->messages()->get(),
        ]);
    }

    public function whatsappReply(Request $request, WhatsappConversation $conversation): JsonResponse
    {
        if ($err = $this->requireAuth($request)) return $err;
        $data = $request->validate([
            'body' => ['required', 'string', 'max:2000', new \App\Rules\Plain('text')],
        ]);

        $msg = WhatsappCloudService::sendText($conversation, trim($data['body']), 'admin');

        return response()->json([
            'message' => $msg->delivery_status === 'sent' ? 'Reply sent via WhatsApp Cloud API' : 'Reply saved in live chat',
            'data' => $msg,
            'conversation' => $conversation->fresh(),
        ]);
    }

    public function whatsappStartChat(Request $request): JsonResponse
    {
        if ($err = $this->requireAuth($request)) return $err;
        $data = $request->validate([
            'phone' => ['required', 'string', 'regex:/^[0-9+() -]{6,32}$/'],
            'contact_name' => ['nullable', 'string', 'max:160', new \App\Rules\Plain('name')],
            'message' => ['nullable', 'string', 'max:2000', new \App\Rules\Plain('text')],
        ]);

        $phone = WhatsappCloudService::normalizePhone($data['phone']);
        $conv = WhatsappConversation::firstOrCreate(
            ['phone' => $phone],
            [
                'contact_name' => trim((string) ($data['contact_name'] ?? '')) ?: $phone,
                'status' => 'open',
                'unread_count' => 0,
                'last_message_at' => now(),
            ]
        );

        if (!empty($data['message'])) {
            WhatsappCloudService::sendText($conv, trim($data['message']), 'admin');
        }

        return response()->json([
            'message' => 'Chat ready',
            'conversation' => $conv->fresh(),
        ]);
    }

    public function getAiBotConfig(Request $request): JsonResponse
    {
        if ($err = $this->requireAuth($request)) return $err;
        return response()->json(OpenAiChatService::getConfigForAdmin());
    }

    public function saveAiBotConfig(Request $request): JsonResponse
    {
        if ($err = $this->requireAuth($request)) return $err;
        $data = $request->validate([
            'enabled' => ['required', 'boolean'],
            'api_key' => ['nullable', 'string', 'max:255'],
            'clear_api_key' => ['nullable', 'boolean'],
            'model' => ['required', 'string', 'max:60'],
            'temperature' => ['required', 'numeric', 'min:0', 'max:0.7'],
            'rules' => ['required', 'string', 'max:10000'],
            'knowledge' => ['required', 'string', 'max:40000'],
            'fallback' => ['required', 'string', 'max:1000'],
        ]);

        MarketingSetting::setVal('openai_enabled', $data['enabled'] ? '1' : '0', $data['enabled'], 'openai');
        MarketingSetting::setVal('openai_model', trim($data['model']), true, 'openai');
        MarketingSetting::setVal('openai_temperature', (string) $data['temperature'], true, 'openai');
        MarketingSetting::setVal('openai_rules', trim($data['rules']), true, 'openai');
        MarketingSetting::setVal('openai_knowledge', trim($data['knowledge']), true, 'openai');
        MarketingSetting::setVal('openai_fallback', trim($data['fallback']), true, 'openai');

        if (!empty($data['clear_api_key'])) {
            MarketingSetting::setVal('openai_api_key', '', false, 'openai');
        } elseif (!empty($data['api_key'])) {
            MarketingSetting::setVal('openai_api_key', trim($data['api_key']), true, 'openai');
        }

        return response()->json([
            'message' => 'OpenAI 24/7 Bot config & control rules saved!',
            'config' => OpenAiChatService::getConfigForAdmin(),
        ]);
    }

    public function uploadAiKnowledgeFile(Request $request): JsonResponse
    {
        if ($err = $this->requireAuth($request)) return $err;
        $request->validate([
            'file' => ['required', 'file', 'max:2048'],
        ]);

        $file = $request->file('file');
        $ext = strtolower($file->getClientOriginalExtension());
        if (!in_array($ext, ['txt', 'md', 'csv', 'json'], true)) {
            return response()->json(['message' => 'Only .txt, .md, .csv or .json control files are allowed.'], 422);
        }

        $content = trim((string) file_get_contents($file->getRealPath()));
        if ($content === '') {
            return response()->json(['message' => 'Uploaded control file is empty.'], 422);
        }

        $content = mb_substr($content, 0, 40000);
        MarketingSetting::setVal('openai_knowledge', $content, true, 'openai');

        return response()->json([
            'message' => 'Control file loaded into AI Knowledge Base!',
            'knowledge' => $content,
        ]);
    }

    public function saveWhatsappAutoReply(Request $request): JsonResponse
    {
        if ($err = $this->requireAuth($request)) return $err;
        $data = $request->validate([
            'keyword' => ['required', 'string', 'max:160', new \App\Rules\Plain('text')],
            'reply_text' => ['required', 'string', 'max:2000', new \App\Rules\Plain('text')],
        ]);

        $rule = WhatsappAutoReply::create([
            'keyword' => trim($data['keyword']),
            'reply_text' => trim($data['reply_text']),
            'is_active' => true,
            'sort_order' => trim($data['keyword']) === '*' ? 99 : 10,
        ]);

        return response()->json(['message' => '24/7 Auto-reply rule added', 'data' => $rule]);
    }

    public function toggleWhatsappAutoReply(Request $request, WhatsappAutoReply $autoReply): JsonResponse
    {
        if ($err = $this->requireAuth($request)) return $err;
        $autoReply->update(['is_active' => !$autoReply->is_active]);
        return response()->json(['message' => 'Rule updated', 'data' => $autoReply]);
    }

    public function deleteWhatsappAutoReply(Request $request, WhatsappAutoReply $autoReply): JsonResponse
    {
        if ($err = $this->requireAuth($request)) return $err;
        $autoReply->delete();
        return response()->json(['message' => 'Rule deleted']);
    }

    /**
     * G. Email Marketing
     */
    public function email(Request $request): JsonResponse
    {
        if ($err = $this->requireAuth($request)) return $err;
        MarketingSeeder::ensureSeeded();
        EmailBuilderService::ensureDefaultsSeeded();

        $site = SiteContent::first();
        $niches = collect($site?->marquee_fields ?? [])
            ->map(fn ($item) => is_array($item) ? trim((string) ($item['label'] ?? '')) : trim((string) $item))
            ->filter()
            ->unique()
            ->values()
            ->all();
        if (empty($niches)) {
            $niches = ['Medical stores', 'E-commerce', 'Schools', 'Restaurants', 'Real estate', 'Billing and POS', 'Mobile apps'];
        }
        if (!in_array('Other / General', $niches, true)) {
            $niches[] = 'Other / General';
        }

        return response()->json([
            'settings' => MarketingSetting::where('group', 'email')->get()->keyBy('key'),
            'templates' => EmailTemplate::orderByDesc('created_at')->get(),
            'subscribers' => EmailSubscriber::orderByDesc('created_at')->get(),
            'niches' => $niches,
            'site_logo_url' => $site?->brand['footer_logo_url'] ?? $site?->brand['logo_url'] ?? '',
            'defaults' => [
                'header_html' => EmailBuilderService::defaultHeaderHtml(),
                'signature_html' => EmailBuilderService::defaultSignatureHtml(),
                'footer_html' => EmailBuilderService::defaultFooterHtml(),
            ],
        ]);
    }

    public function uploadEmailLogo(Request $request): JsonResponse
    {
        if ($err = $this->requireAuth($request)) return $err;
        $request->validate([
            'logo' => ['required', 'file', 'mimes:png,jpg,jpeg,webp', 'max:3072'],
        ]);

        $file = $request->file('logo');
        $ext = strtolower($file->getClientOriginalExtension());
        $url = \App\Services\Media::put($file, 'email', 'email-logo-' . time() . '-' . Str::random(4) . '.' . $ext);   // Cloudinary

        MarketingSetting::setVal('email_logo_url', $url, true, 'email');

        return response()->json([
            'message' => 'Email logo uploaded!',
            'url' => $url,
        ]);
    }

    /**
     * G2. Real Email Inbox (Receive via IMAP / Webhook, Read, Direct Reply & Compose)
     */
    public function emailInbox(Request $request): JsonResponse
    {
        if ($err = $this->requireAuth($request)) return $err;
        EmailBuilderService::ensureDefaultsSeeded();

        $folder = $request->query('folder', 'all');
        $q = EmailMessage::query()->orderByDesc('received_at')->orderByDesc('id');
        if (in_array($folder, ['inbox', 'sent'], true)) {
            $q->where('folder', $folder);
        }

        return response()->json([
            'messages' => $q->limit(200)->get(),
            'unread_count' => EmailMessage::where('folder', 'inbox')->where('is_read', false)->count(),
            'inbound_webhook_url' => url('/api/webhook/email'),
            'imap_available' => function_exists('imap_open'),
        ]);
    }

    public function sendDirectEmail(Request $request): JsonResponse
    {
        if ($err = $this->requireAuth($request)) return $err;
        $data = $request->validate([
            'to_email' => ['required', 'email', 'max:190'],
            'subject' => ['required', 'string', 'max:255', new \App\Rules\Plain('text')],
            'body_html' => ['required', 'string'],
            'include_header' => ['nullable', 'boolean'],
            'include_signature' => ['nullable', 'boolean'],
            'include_footer' => ['nullable', 'boolean'],
        ]);

        $tempTpl = new EmailTemplate([
            'subject' => $data['subject'],
            'html_body' => $data['body_html'],
            'include_header' => array_key_exists('include_header', $data) ? (bool) $data['include_header'] : true,
            'include_signature' => array_key_exists('include_signature', $data) ? (bool) $data['include_signature'] : true,
            'include_footer' => array_key_exists('include_footer', $data) ? (bool) $data['include_footer'] : true,
        ]);

        $assembled = EmailBuilderService::assembleHtml($tempTpl, null, $data['to_email']);
        $fromEmail = MarketingSetting::getValue('smtp_from_email', 'info@ambons.com');
        $fromName = MarketingSetting::getValue('smtp_from_name', 'Ambons Systems');

        $sentViaMail = false;
        try {
            \Illuminate\Support\Facades\Mail::html($assembled, function ($m) use ($data, $fromEmail, $fromName) {
                $m->to($data['to_email'])->from($fromEmail, $fromName)->subject($data['subject']);
            });
            $sentViaMail = true;
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Direct email send fallback: ' . $e->getMessage());
        }

        $saved = EmailMessage::create([
            'folder' => 'sent',
            'from_name' => $fromName,
            'from_email' => $fromEmail,
            'to_email' => $data['to_email'],
            'subject' => $data['subject'],
            'body_html' => $assembled,
            'is_read' => true,
            'received_at' => now(),
        ]);

        return response()->json([
            'message' => $sentViaMail ? 'Email sent & saved in Sent folder!' : 'Email logged in Sent folder (configure SMTP to deliver externally).',
            'data' => $saved,
        ], 201);
    }

    public function markEmailRead(Request $request, EmailMessage $emailMessage): JsonResponse
    {
        if ($err = $this->requireAuth($request)) return $err;
        $emailMessage->update(['is_read' => true]);
        return response()->json(['data' => $emailMessage]);
    }

    public function deleteEmailMessage(Request $request, EmailMessage $emailMessage): JsonResponse
    {
        if ($err = $this->requireAuth($request)) return $err;
        $emailMessage->delete();
        return response()->json(['message' => 'Email deleted']);
    }

    public function syncImapInbox(Request $request): JsonResponse
    {
        if ($err = $this->requireAuth($request)) return $err;
        if (!function_exists('imap_open')) {
            return response()->json([
                'message' => 'PHP IMAP extension is not installed on this server. Use the 24/7 Inbound Email Webhook URL instead.',
            ], 422);
        }

        $host = trim((string) MarketingSetting::getVal('imap_host', ''));
        $port = trim((string) MarketingSetting::getVal('imap_port', '993'));
        $user = trim((string) MarketingSetting::getVal('imap_username', ''));
        $pass = (string) MarketingSetting::getVal('imap_password', '');

        if ($host === '' || $user === '' || $pass === '') {
            return response()->json(['message' => 'Configure IMAP Host, Username & Password in Email Settings first.'], 422);
        }

        $mailbox = "{{$host}:{$port}/imap/ssl}INBOX";
        $inbox = @imap_open($mailbox, $user, $pass);
        if (!$inbox) {
            return response()->json(['message' => 'IMAP connection failed: ' . (imap_last_error() ?: 'check credentials')], 422);
        }

        $imported = 0;
        $nums = @imap_search($inbox, 'ALL') ?: [];
        foreach (array_slice(array_reverse($nums), 0, 20) as $num) {
            $ov = @imap_fetch_overview($inbox, (string) $num, 0);
            $meta = $ov[0] ?? null;
            if (!$meta) continue;
            $uid = (string) ($meta->message_id ?? "imap-{$num}");
            if (EmailMessage::where('message_uid', $uid)->exists()) continue;

            $body = (string) (@imap_fetchbody($inbox, $num, '1.2') ?: @imap_fetchbody($inbox, $num, '1'));
            $fromRaw = (string) ($meta->from ?? 'unknown@sender.com');
            preg_match('/<([^>]+)>/', $fromRaw, $m);
            $fromEmail = $m[1] ?? trim($fromRaw);
            $fromName = trim(preg_replace('/<[^>]+>/', '', $fromRaw)) ?: $fromEmail;

            EmailMessage::create([
                'folder' => 'inbox',
                'from_name' => $fromName,
                'from_email' => $fromEmail,
                'to_email' => $user,
                'subject' => (string) ($meta->subject ?? '(No subject)'),
                'body_html' => nl2br(e(trim($body))),
                'is_read' => !empty($meta->seen),
                'message_uid' => $uid,
                'received_at' => !empty($meta->date) ? date('Y-m-d H:i:s', strtotime($meta->date)) : now(),
            ]);
            $imported++;
        }
        @imap_close($inbox);

        return response()->json(['message' => "IMAP synced: {$imported} new email(s) imported.", 'imported' => $imported]);
    }

    /**
     * POST /api/webhook/email — 24/7 Inbound Email Webhook (Mailgun / Postmark / Resend / Cloudflare).
     */
    public function receiveInboundEmailWebhook(Request $request): JsonResponse
    {
        // Shared secret (setting "inbound_email_secret"; auto-created on first call). Send it as ?secret=... or X-Webhook-Secret.
        $secret = MarketingSetting::getVal('inbound_email_secret');
        if (!$secret) {
            MarketingSetting::setVal('inbound_email_secret', bin2hex(random_bytes(16)), true, 'email');
            return response()->json(['message' => 'Webhook secret created. Read it from marketing_settings (inbound_email_secret) and send it with each request.'], 403);
        }
        $given = (string) ($request->header('X-Webhook-Secret') ?: $request->query('secret'));
        if (!hash_equals($secret, $given)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }
        $fromEmail = (string) ($request->input('from_email') ?: $request->input('sender') ?: $request->input('From') ?: '');
        if ($fromEmail === '' && $request->filled('from')) {
            $raw = (string) $request->input('from');
            preg_match('/<([^>]+)>/', $raw, $m);
            $fromEmail = $m[1] ?? trim($raw);
        }
        if ($fromEmail === '') {
            return response()->json(['message' => 'Missing sender email'], 422);
        }

        $fromName = (string) ($request->input('from_name') ?: $request->input('FromName') ?: $fromEmail);
        $subject = (string) ($request->input('subject') ?: $request->input('Subject') ?: '(No subject)');
        $body = (string) ($request->input('body_html') ?: $request->input('html') ?: $request->input('HtmlBody') ?: nl2br(e((string) ($request->input('text') ?: $request->input('TextBody') ?: ''))));

        $msg = EmailMessage::create([
            'folder' => 'inbox',
            'from_name' => $fromName,
            'from_email' => $fromEmail,
            'to_email' => (string) ($request->input('to') ?: $request->input('To') ?: MarketingSetting::getVal('smtp_from_email', 'info@ambons.com')),
            'subject' => $subject,
            'body_html' => $body ?: '<p>(Empty email)</p>',
            'is_read' => false,
            'received_at' => now(),
        ]);

        return response()->json(['status' => 'ok', 'id' => $msg->id], 201);
    }

    public function saveEmailTemplate(Request $request): JsonResponse
    {
        if ($err = $this->requireAuth($request)) return $err;
        $data = $request->validate([
            'id' => ['nullable', 'integer'],
            'name' => ['required', 'string', 'max:120', new \App\Rules\Plain('title')],
            'category' => ['nullable', 'string', 'max:60', new \App\Rules\Plain('title')],
            'subject' => ['required', 'string', 'max:255', new \App\Rules\Plain('text')],
            'html_body' => ['required', 'string'],
            'include_header' => ['nullable', 'boolean'],
            'include_signature' => ['nullable', 'boolean'],
            'include_footer' => ['nullable', 'boolean'],
        ]);

        $tpl = !empty($data['id']) ? EmailTemplate::findOrFail($data['id']) : new EmailTemplate();
        $tpl->fill([
            'name' => $data['name'],
            'category' => trim((string) ($data['category'] ?? '')) ?: 'General',
            'subject' => $data['subject'],
            'html_body' => $data['html_body'],
            'include_header' => array_key_exists('include_header', $data) ? (bool) $data['include_header'] : true,
            'include_signature' => array_key_exists('include_signature', $data) ? (bool) $data['include_signature'] : true,
            'include_footer' => array_key_exists('include_footer', $data) ? (bool) $data['include_footer'] : true,
        ])->save();

        return response()->json(['message' => 'HTML Email template saved', 'data' => $tpl]);
    }

    public function deleteEmailTemplate(Request $request, EmailTemplate $template): JsonResponse
    {
        if ($err = $this->requireAuth($request)) return $err;
        $template->delete();
        return response()->json(['message' => 'Email template deleted']);
    }

    public function addSubscriber(Request $request): JsonResponse
    {
        if ($err = $this->requireAuth($request)) return $err;
        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:120', new \App\Rules\Plain('name')],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'regex:/^[0-9+() -]{6,30}$/'],
        ]);

        $sub = EmailSubscriber::updateOrCreate(
            ['email' => strtolower(trim($data['email']))],
            ['name' => $data['name'] ?? '', 'phone' => $data['phone'] ?? '', 'source' => 'manual', 'status' => 'active']
        );

        return response()->json(['message' => 'Subscriber added', 'data' => $sub], 201);
    }

    public function deleteSubscriber(Request $request, EmailSubscriber $subscriber): JsonResponse
    {
        if ($err = $this->requireAuth($request)) return $err;
        $subscriber->delete();
        return response()->json(['message' => 'Subscriber removed']);
    }

    public function sendCampaign(Request $request): JsonResponse
    {
        if ($err = $this->requireAuth($request)) return $err;
        $data = $request->validate([
            'template_id' => ['required', 'integer', 'exists:email_templates,id'],
        ]);

        $count = EmailSubscriber::where('status', 'active')->count();
        if ($count === 0) {
            return response()->json(['message' => 'No active subscribers to send to.'], 422);
        }

        SendMarketingCampaignJob::dispatch((int) $data['template_id']);

        return response()->json([
            'message' => "Email campaign queued for {$count} active subscriber" . ($count === 1 ? '' : 's'),
            'queued_count' => $count,
        ]);
    }

    /**
     * H. Brand / Client Logo Marquee CRUD
     */
    public function brands(Request $request): JsonResponse
    {
        if ($err = $this->requireAuth($request)) return $err;
        MarketingSeeder::ensureSeeded();

        return response()->json([
            'data' => BrandLogo::orderBy('sort_order')->orderBy('id')->get(),
        ]);
    }

    public function saveBrand(Request $request): JsonResponse
    {
        if ($err = $this->requireAuth($request)) return $err;

        $data = $request->validate([
            'id' => ['nullable', 'integer'],
            'name' => ['required', 'string', 'max:120', new \App\Rules\Plain('title')],
            'website_url' => ['nullable', 'url', 'max:500'],
            'sort_order' => ['nullable', 'integer'],
            'is_active' => ['nullable'],
            'logo' => ['nullable', 'file', 'max:4096', 'mimes:png,jpg,jpeg,webp'],
        ]);

        $brand = !empty($data['id']) ? BrandLogo::findOrFail($data['id']) : new BrandLogo();
        $logoPath = $brand->logo_path ?? '';

        if ($request->hasFile('logo')) {
            $file = $request->file('logo');
            $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
            $logoPath = \App\Services\Media::put($file, 'brands', Str::slug($data['name']) . '-' . time() . '.' . $ext);   // Cloudinary
        } elseif ($logoPath === '') {
            // Generate clean SVG badge if user added brand without uploading file
            $dir = public_path('uploads/brands');
            if (!is_dir($dir)) mkdir($dir, 0755, true);
            $file = Str::slug($data['name']) . '-' . time() . '.svg';
            $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="200" height="56" viewBox="0 0 200 56">'
                . '<rect x="2" y="8" width="40" height="40" rx="12" fill="#2f3fe6"/>'
                . '<text x="22" y="34" text-anchor="middle" font-family="Plus Jakarta Sans,Inter,sans-serif" font-weight="800" font-size="18" fill="#ffffff">' . strtoupper(substr($data['name'], 0, 2)) . '</text>'
                . '<text x="52" y="34" font-family="Plus Jakarta Sans,Inter,sans-serif" font-weight="800" font-size="15" fill="#0d0f1a">' . htmlspecialchars($data['name'], ENT_XML1) . '</text>'
                . '</svg>';
            file_put_contents($dir . DIRECTORY_SEPARATOR . $file, $svg);
            $logoPath = '/uploads/brands/' . $file;
        }

        $brand->fill([
            'name' => $data['name'],
            'logo_path' => $logoPath,
            'website_url' => ($data['website_url'] ?? '') ?: null,
            'sort_order' => isset($data['sort_order']) ? (int) $data['sort_order'] : ($brand->exists ? $brand->sort_order : (BrandLogo::max('sort_order') + 1)),
            'is_active' => array_key_exists('is_active', $data) ? filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN) : ($brand->exists ? $brand->is_active : true),
        ])->save();

        return response()->json(['message' => 'Brand logo saved', 'data' => $brand]);
    }

    public function updateBrand(Request $request, BrandLogo $brandLogo): JsonResponse
    {
        if ($err = $this->requireAuth($request)) return $err;
        $updates = [];
        if ($request->has('is_active')) $updates['is_active'] = (bool) $request->input('is_active');
        if ($request->has('sort_order')) $updates['sort_order'] = (int) $request->input('sort_order');
        $brandLogo->update($updates);

        return response()->json(['message' => 'Brand updated', 'data' => $brandLogo->fresh()]);
    }

    public function deleteBrand(Request $request, BrandLogo $brandLogo): JsonResponse
    {
        if ($err = $this->requireAuth($request)) return $err;
        $brandLogo->delete();
        return response()->json(['message' => 'Brand logo deleted']);
    }

    /**
     * I. Client Reviews Marquee CRUD
     */
    public function reviews(Request $request): JsonResponse
    {
        if ($err = $this->requireAuth($request)) return $err;
        MarketingSeeder::ensureSeeded();

        return response()->json([
            'data' => Review::orderByDesc('created_at')->get(),
        ]);
    }

    public function saveReview(Request $request): JsonResponse
    {
        if ($err = $this->requireAuth($request)) return $err;

        $data = $request->validate([
            'id' => ['nullable', 'integer'],
            'client_name' => ['required', 'string', 'max:120', new \App\Rules\Plain('name')],
            'business_name' => ['required', 'string', 'max:180', new \App\Rules\Plain('title')],
            'industry' => ['required', 'string', 'max:80', new \App\Rules\Plain('title')],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'review_text' => ['required', 'string', 'max:1000', new \App\Rules\Plain('text')],
            'is_active' => ['nullable'],
            'avatar' => ['nullable', 'file', 'max:2048', 'mimes:png,jpg,jpeg,webp'],
        ]);

        $review = !empty($data['id']) ? Review::findOrFail($data['id']) : new Review();
        $avatarPath = $review->getRawOriginal('avatar_path');

        if ($request->hasFile('avatar')) {
            $file = $request->file('avatar');
            $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
            $avatarPath = \App\Services\Media::putPrivate($file, 'people/reviews', Str::slug($data['client_name']) . '-' . time() . '.' . $ext);   // private, not Cloudinary
        }

        $review->fill([
            'client_name' => $data['client_name'],
            'business_name' => $data['business_name'],
            'industry' => $data['industry'],
            'rating' => (int) $data['rating'],
            'review_text' => $data['review_text'],
            'avatar_path' => $avatarPath,
            'is_active' => array_key_exists('is_active', $data) ? filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN) : ($review->exists ? $review->is_active : true),
        ])->save();

        return response()->json(['message' => 'Client review saved', 'data' => $review]);
    }

    public function updateReview(Request $request, Review $review): JsonResponse
    {
        if ($err = $this->requireAuth($request)) return $err;
        if ($request->has('is_active')) {
            $review->update(['is_active' => (bool) $request->input('is_active')]);
        }
        return response()->json(['message' => 'Review updated', 'data' => $review->fresh()]);
    }

    public function deleteReview(Request $request, Review $review): JsonResponse
    {
        if ($err = $this->requireAuth($request)) return $err;
        $review->delete();
        return response()->json(['message' => 'Client review deleted']);
    }
}
