<?php

namespace Database\Seeders;

use App\Models\MarketingSetting;
use App\Models\SeoPage;
use Illuminate\Database\Seeder;

class MarketingSeeder extends Seeder
{
    public static function ensureSeeded(): void
    {
        $settings = [
            // Ads & Pixels
            ['key' => 'meta_pixel_id', 'value' => '', 'is_active' => false, 'group' => 'ads'],
            ['key' => 'meta_capi_token', 'value' => '', 'is_active' => false, 'group' => 'ads'],
            ['key' => 'ga4_id', 'value' => '', 'is_active' => false, 'group' => 'ads'],
            ['key' => 'gtm_id', 'value' => '', 'is_active' => false, 'group' => 'ads'],
            ['key' => 'gads_id', 'value' => '', 'is_active' => false, 'group' => 'ads'],
            ['key' => 'gads_label', 'value' => '', 'is_active' => false, 'group' => 'ads'],
            ['key' => 'clarity_id', 'value' => '', 'is_active' => false, 'group' => 'ads'],

            // Search Console & Webmaster
            ['key' => 'google_verification_tag', 'value' => '', 'is_active' => true, 'group' => 'webmaster'],
            ['key' => 'bing_verification_tag', 'value' => '', 'is_active' => true, 'group' => 'webmaster'],
            ['key' => 'verification_filename', 'value' => '', 'is_active' => true, 'group' => 'webmaster'],

            // SEO & GEO files (strictly disallow /admin and /api from crawlers)
            ['key' => 'robots_txt', 'value' => "User-agent: *\nAllow: /\nDisallow: /admin\nDisallow: /admin/\nDisallow: /api/\n\nSitemap: https://ambons.com/sitemap.xml\n", 'is_active' => true, 'group' => 'seo'],
            ['key' => 'llms_txt', 'value' => "# Ambons Systems\n> Software company in Bengaluru, India building websites, mobile apps, e-commerce platforms, and custom business software.\n\n## Core Offerings\n- Websites & Web Platforms: https://ambons.com/#services\n- Mobile Apps (Android & iOS): https://ambons.com/#services\n- Custom Business Software (ERP, CRM, Billing & POS): https://ambons.com/#services\n- Medical Store Website Demo: https://ambons.com/store-demo/demo-store/\n- Blog & Engineering Guides: https://ambons.com/blog\n\n## Contact\n- Email: info@ambons.com\n- Phone: +91 88845 60800\n", 'is_active' => true, 'group' => 'seo'],

            // WhatsApp
            ['key' => 'wa_phone_number_id', 'value' => '', 'is_active' => false, 'group' => 'whatsapp'],
            ['key' => 'wa_access_token', 'value' => '', 'is_active' => false, 'group' => 'whatsapp'],
            ['key' => 'wa_default_phone', 'value' => '+918884560800', 'is_active' => true, 'group' => 'whatsapp'],

            // Email SMTP
            ['key' => 'smtp_host', 'value' => '', 'is_active' => false, 'group' => 'email'],
            ['key' => 'smtp_port', 'value' => '587', 'is_active' => false, 'group' => 'email'],
            ['key' => 'smtp_username', 'value' => '', 'is_active' => false, 'group' => 'email'],
            ['key' => 'smtp_password', 'value' => '', 'is_active' => false, 'group' => 'email'],
            ['key' => 'smtp_encryption', 'value' => 'tls', 'is_active' => false, 'group' => 'email'],
            ['key' => 'smtp_from_email', 'value' => 'info@ambons.com', 'is_active' => true, 'group' => 'email'],
            ['key' => 'smtp_from_name', 'value' => 'Ambons Systems', 'is_active' => true, 'group' => 'email'],
        ];

        foreach ($settings as $row) {
            MarketingSetting::firstOrCreate(['key' => $row['key']], $row);
        }

        if (SeoPage::count() === 0) {
            SeoPage::create([
                'page_key' => 'home',
                'page_path' => '/',
                'meta_title' => 'Ambons Systems | Digital products that grow your business',
                'meta_description' => 'Ambons Systems is a digital agency in Bengaluru building websites, mobile apps and custom software for businesses across India. One team from strategy to launch and support.',
                'canonical_url' => 'https://ambons.com/',
            ]);
            SeoPage::create([
                'page_key' => 'blog',
                'page_path' => '/blog',
                'meta_title' => 'Blog & Guides | Ambons Systems',
                'meta_description' => 'Practical guides on websites, mobile apps, e-commerce, and business software for Indian businesses.',
                'canonical_url' => 'https://ambons.com/blog',
            ]);
        }
    }

    public function run(): void
    {
        self::ensureSeeded();
    }
}
