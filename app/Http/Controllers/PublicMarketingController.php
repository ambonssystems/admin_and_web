<?php

namespace App\Http\Controllers;

use App\Models\Blog;
use App\Models\CustomPage;
use App\Models\MarketingSetting;
use App\Models\PseoPage;
use Database\Seeders\AmbonsCmsSeeder;
use Database\Seeders\MarketingSeeder;
use Illuminate\Http\Response;
use Illuminate\View\View;

class PublicMarketingController extends Controller
{
    public function robots(): Response
    {
        MarketingSeeder::ensureSeeded();
        $txt = \App\Services\SeoTools::cleanPublicText((string) MarketingSetting::getValue('robots_txt', "User-agent: *\nAllow: /\n"));
        return response($txt, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function llms(): Response
    {
        MarketingSeeder::ensureSeeded();
        $txt = \App\Services\SeoTools::cleanPublicText((string) MarketingSetting::getValue('llms_txt', "# Ambons Systems\n"));
        return response($txt, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function sitemap(): Response
    {
        MarketingSeeder::ensureSeeded();
        return response(self::buildSitemapXml(), 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public static function buildSitemapXml(): string
    {
        $urls = [
            ['loc' => url('/'), 'priority' => '1.0', 'mod' => now()],
            ['loc' => url('/store-demo/demo-store/'), 'priority' => '0.9', 'mod' => now()],
            ['loc' => url('/user-policy'), 'priority' => '0.4', 'mod' => \App\Services\UserPolicy::updatedAt() ?: now()],
            ['loc' => url('/blog'), 'priority' => '0.8', 'mod' => Blog::max('updated_at') ?: now()],
        ];

        foreach (Blog::where('status', 'published')->orderByDesc('published_at')->get() as $blog) {
            $urls[] = ['loc' => url('/blog/' . $blog->slug), 'priority' => '0.7', 'mod' => $blog->updated_at];
        }

        foreach (PseoPage::where('status', 'published')->get() as $p) {
            if (\App\Services\SeoTools::isPrivatePath('/' . $p->slug)) continue;
            $urls[] = ['loc' => url('/' . $p->slug), 'priority' => '0.8', 'mod' => $p->updated_at];
        }

        foreach (CustomPage::where('is_active', true)->get() as $cp) {
            if (\App\Services\SeoTools::isPrivatePath('/' . $cp->slug)) continue;
            $urls[] = ['loc' => url('/' . $cp->slug), 'priority' => '0.5', 'mod' => $cp->updated_at];
        }

        $noindex = array_map(fn ($p) => url($p), \App\Services\SeoTools::noindexPaths());
        $urls = array_values(array_filter($urls, fn ($u) => !in_array($u['loc'], $noindex, true)));

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as $u) {
            $xml .= "  <url>\n";
            $xml .= '    <loc>' . htmlspecialchars($u['loc'], ENT_XML1) . "</loc>\n";
            $xml .= '    <lastmod>' . \Illuminate\Support\Carbon::parse($u['mod'] ?? now())->toDateString() . "</lastmod>\n";
            $xml .= '    <priority>' . $u['priority'] . "</priority>\n";
            $xml .= "  </url>\n";
        }
        $xml .= "</urlset>\n";
        return $xml;
    }

    public function blogIndex(): View
    {
        MarketingSeeder::ensureSeeded();
        $site = AmbonsCmsSeeder::ensureSeeded();
        $blogs = Blog::where('status', 'published')->orderByDesc('published_at')->get();
        return view('website.blog-index', ['site' => $site, 'blogs' => $blogs, 'marketing' => MarketingSetting::getMap()]);
    }

    public function blogShow(string $slug): View
    {
        MarketingSeeder::ensureSeeded();
        $site = AmbonsCmsSeeder::ensureSeeded();
        $blog = Blog::where('slug', $slug)->where('status', 'published')->firstOrFail();
        return view('website.blog-show', ['site' => $site, 'blog' => $blog, 'marketing' => MarketingSetting::getMap()]);
    }

    public function pseoShow(string $slug): View
    {
        MarketingSeeder::ensureSeeded();
        $site = AmbonsCmsSeeder::ensureSeeded();

        // Check Admin-managed Policy / Custom Pages first
        $custom = CustomPage::where('slug', $slug)->where('is_active', true)->first();
        if ($custom) {
            return view('website.legal-page', [
                'site' => $site,
                'customPage' => $custom,
                'marketing' => MarketingSetting::getMap(),
            ]);
        }

        $page = PseoPage::where('slug', $slug)->where('status', 'published')->firstOrFail();
        return view('website.pseo-show', ['site' => $site, 'page' => $page, 'marketing' => MarketingSetting::getMap()]);
    }

    public function legalPage(string $page): View
    {
        MarketingSeeder::ensureSeeded();
        $site = AmbonsCmsSeeder::ensureSeeded();

        $pages = [
            'privacy-policy' => [
                'title' => 'Privacy Policy',
                'updated' => 'December 2026',
                'sections' => [
                    ['h' => '1. Information We Collect', 'p' => 'When you contact Ambons Systems via our website, chat widget, phone, or email, we collect only the details you choose to share (such as your name, business name, phone number, email, and project inquiry).'],
                    ['h' => '2. How We Use Information', 'p' => 'We use your contact details solely to respond to project inquiries, deliver agreed software services, and provide ongoing technical support. We never sell or rent your data to third parties.'],
                    ['h' => '3. Data Security & Retention', 'p' => 'All client systems and inquiries are protected with industry-standard HTTPS encryption and secure backups. You may request deletion of your contact data at any time by writing to info@ambons.com.'],
                ],
            ],
            'play-privacy' => [
                'title' => 'Google Play App Privacy Policy',
                'updated' => 'December 2026',
                'sections' => [
                    ['h' => '1. Scope (Android Apps Published by Ambons Systems)', 'p' => 'This policy applies to all Android applications developed and published on Google Play by Ambons Systems for business owners, store staff, and customers.'],
                    ['h' => '2. Camera & Barcode Scanning Permissions', 'p' => 'Where an app includes barcode scanning or document upload, camera access is used strictly on-device when initiated by the user. No background recording or unauthorized media collection occurs.'],
                    ['h' => '3. Account & Data Deletion Request', 'p' => 'Users and store administrators can request complete account and data deletion by emailing support@ambons.com with their registered mobile number or store ID. Requests are processed within 7 working days.'],
                ],
            ],
            'terms' => [
                'title' => 'Terms of Service',
                'updated' => 'December 2026',
                'sections' => [
                    ['h' => '1. Software & Services', 'p' => 'Ambons Systems designs, engineers, and maintains websites, mobile apps, and custom business software according to the scope agreed in writing with each client.'],
                    ['h' => '2. Client Responsibilities', 'p' => 'Clients are responsible for the accuracy of business content, licences, pricing, and regulatory compliance published on their websites or applications.'],
                    ['h' => '3. Support & Updates', 'p' => 'Post-launch hosting, backups, and maintenance are provided under the active care plan agreed for each project.'],
                ],
            ],
            'refund-policy' => [
                'title' => 'Refund & Cancellation Policy',
                'updated' => 'December 2026',
                'sections' => [
                    ['h' => '1. Milestone-Based Billing', 'p' => 'Custom software projects are billed in clear milestones (design approval, working build delivery, and launch). Completed and approved milestones are non-refundable.'],
                    ['h' => '2. Subscription & Care Plans', 'p' => 'Monthly or annual hosting and care plans may be cancelled before the next billing cycle by writing to support@ambons.com.'],
                ],
            ],
        ];

        abort_unless(isset($pages[$page]), 404);

        return view('website.legal-page', [
            'site' => $site,
            'doc' => $pages[$page],
            'marketing' => MarketingSetting::getMap(),
        ]);
    }
}

