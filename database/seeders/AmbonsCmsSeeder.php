<?php

namespace Database\Seeders;

use App\Models\ChatLead;
use App\Models\CustomPage;
use App\Models\SiteContent;
use Illuminate\Database\Seeder;

class AmbonsCmsSeeder extends Seeder
{
    public static function defaults(): array
    {
        return [
            'slug' => 'ambons',
            'seo' => [
                'title' => 'Ambons Systems | Digital products that grow your business',
                'description' => 'Ambons Systems is a digital agency in Bengaluru building websites, mobile apps and custom software for businesses across India. One team from strategy to launch and support.',
                'keywords' => 'digital agency Bengaluru, digital agency India, website development India, mobile app development India, custom software development, e-commerce development',
                'canonical_url' => 'https://ambons.com/',
            ],
            'brand' => [
                'wordmark' => 'AMBONS',
                'submark' => 'Systems',
                'logo_url' => '',
                'logo_height' => 36,
                'favicon_url' => '',
                'nav_highlight_label' => 'Medical store website',
                'nav_highlight_url' => '/store-demo/demo-store/',
                'nav_services_label' => 'What we build',
                'nav_how_label' => 'How we work',
                'nav_contact_label' => 'Contact us',
                'cta_label' => 'Start a project',
                'cta_url' => '#contact',
                'sections' => [
                    'hero' => true,
                    'marquee' => true,
                    'brands' => true,
                    'services' => true,
                    'how' => true,
                    'reviews' => true,
                    'contact' => true,
                    'chat' => true,
                ],
            ],
            'theme' => [
                'blue' => '#2f3fe6',
                'blue_ink' => '#ffffff',
                'blue_text' => '#2f3fe6',
                'paper' => '#ffffff',
                'ink' => '#0d0f1a',
                'mute' => '#474c62',
                'lav' => '#eef0fd',
                'line' => '#d7daf1',
                'grid' => '#eceefb',
                'night' => '#0d0f1a',
                'footer_ink' => '#ffffff',
            ],
            'hero' => [
                'headline' => 'Digital products that grow your business.',
                'subtitle' => 'Websites, mobile apps and custom software for growing businesses. One team takes you from idea to launch and beyond.',
                'primary_cta_label' => 'Start a project',
                'primary_cta_url' => '#contact',
                'secondary_cta_label' => 'See what we build',
                'secondary_cta_url' => '#services',
                'drawing_label' => 'Your brand',
                'drawing_url' => 'shop.greenleaf.in',
                'mock_price' => '₹2,499',
                'mock_property_price' => '₹72 L',
                'highlights' => [
                    ['icon' => 'clock', 'text' => 'On-time delivery'],
                    ['icon' => 'support', 'text' => '24/7 support'],
                    ['icon' => 'user', 'text' => 'Dedicated project manager'],
                    ['icon' => 'tag', 'text' => 'Transparent pricing'],
                ],
            ],
            'marquee_fields' => [
                ['icon' => 'ecommerce', 'label' => 'E-commerce'],
                ['icon' => 'medical', 'label' => 'Medical stores'],
                ['icon' => 'restaurants', 'label' => 'Restaurants'],
                ['icon' => 'realestate', 'label' => 'Real estate'],
                ['icon' => 'classifieds', 'label' => 'Classifieds'],
                ['icon' => 'schools', 'label' => 'Schools'],
                ['icon' => 'billing', 'label' => 'Billing and POS'],
                ['icon' => 'mobile', 'label' => 'Mobile apps'],
            ],
            'services_section' => [
                'heading' => 'What we build',
                'items' => [
                    [
                        'key' => 'websites',
                        'title' => 'Websites and web platforms',
                        'description' => 'Company websites, customer portals and full web platforms with logins, payments and an admin panel. Fast on every screen, with clean structure that search engines can read well.',
                        'chips' => ['Company websites', 'Web portals', 'Admin panels'],
                    ],
                    [
                        'key' => 'apps',
                        'title' => 'Mobile apps',
                        'description' => 'Android and iOS apps for your customers and your team, from ordering and booking to field work, or an app that is your whole product. We also put your app live on Google Play and handle every update after that.',
                        'chips' => ['Android', 'iOS', 'Customer and team apps', 'Google Play publishing'],
                    ],
                    [
                        'key' => 'systems',
                        'title' => 'Custom software',
                        'description' => 'Desktop and web software that runs the inside of your business: operations, people, records and reports, shaped around how you already work.',
                        'chips' => ['Desktop software', 'ERP and CRM', 'Dashboards and reports'],
                    ],
                    [
                        'key' => 'care',
                        'title' => 'Care after launch',
                        'description' => 'Hosting, backups, updates and fixes after go-live, so the system keeps running while you run the business.',
                        'chips' => ['Hosting', 'Regular backups', 'Updates'],
                    ],
                ],
            ],
            'how_section' => [
                'heading' => 'How a project goes',
                'intro' => 'From the first call to the day it goes live, you always know what is happening and what comes next.',
                'steps' => [
                    [
                        'icon' => 'listen',
                        'title' => 'We listen',
                        'description' => 'We go through your business on a call or a visit and write down exactly what the product must do.',
                    ],
                    [
                        'icon' => 'draw',
                        'title' => 'We draw it first',
                        'description' => 'You see the screens and click through a design before any code is written, so changes are easy to make early on.',
                    ],
                    [
                        'icon' => 'build',
                        'title' => 'We build in small parts',
                        'description' => 'The system comes together piece by piece, and you try each working part as it is ready.',
                    ],
                    [
                        'icon' => 'stay',
                        'title' => 'We stay after launch',
                        'description' => 'Updates, backups and fixes, from the same people who built it.',
                    ],
                ],
                'side_title' => 'See it before it ships',
                'side_body' => 'Every project comes with a live dashboard you can use from day one.',
                'media_url' => '',
                'media_label' => 'Your dashboard, live',
                'cards' => [
                    ['title' => 'Why teams choose Ambons', 'items' => ['Clear scope and milestone-based delivery', 'A dedicated project manager for your project', 'Transparent pricing with no hidden costs']],
                    ['title' => 'After launch', 'items' => ['Hosting, backups and updates from the same team', 'Support available 24/7']],
                ],
            ],
            'contact_section' => [
                'heading' => 'Tell us what your business needs.',
                'subtitle' => 'Send a few lines or give us a call, and we will take it from there.',
                'hindi_line' => 'Reach us by email, phone or chat, whichever suits you.',
                'chat_cta_label' => 'Ask us anything',
                'email_label' => 'Email',
                'email' => 'info@ambons.com',
                'phone_label' => 'Phone',
                'phone' => '+91 88845 60800',
                'support_label' => 'Already a client',
                'support_email' => 'support@ambons.com',
            ],
            'footer_section' => [
                'tagline' => 'Websites, mobile apps and business systems. Bengaluru, India.',
                'giant_wordmark' => 'AMBONS',
                'copyright' => '© 2026 Ambons Systems · Bengaluru, India',
            ],
            'chat_section' => [
                'title' => 'Chat with Ambons',
                'subtitle' => 'Talk to our team',
                'greeting' => 'Hi! What would you like to build?',
                'quick_replies' => [
                    'Website or web platform',
                    'Mobile app',
                    'Custom software',
                    'Online store',
                    'Something else',
                ],
                'auto_reply' => 'Thanks! Our team has received your message. You can also write to info@ambons.com or call +91 88845 60800.',
            ],
        ];
    }

    public static function ensureSeeded(): SiteContent
    {
        self::seedDefaultPages();
        return SiteContent::firstOrCreate(['slug' => 'ambons'], self::defaults());
    }

    public static function seedDefaultPages(): void
    {
        if (CustomPage::count() > 0) {
            return;
        }
        $defaults = [
            [
                'title' => 'Play Privacy Policy',
                'slug' => 'play-privacy',
                'footer_column' => 'legal',
                'sort_order' => 1,
                'meta_title' => 'Google Play App Privacy Policy | Ambons Systems',
                'meta_description' => 'Privacy policy and data deletion guidelines for Android applications published on Google Play by Ambons Systems.',
                'content' => "1. Scope (Android Apps Published by Ambons Systems)\nThis policy applies to all Android applications developed and published on Google Play by Ambons Systems for business owners, store staff, and customers.\n\n2. Camera & Barcode Scanning Permissions\nWhere an app includes barcode scanning or document upload, camera access is used strictly on-device when initiated by the user. No background recording or unauthorized media collection occurs.\n\n3. Account & Data Deletion Request\nUsers and store administrators can request complete account and data deletion by emailing support@ambons.com with their registered mobile number or store ID. Requests are processed within 7 working days.",
            ],
            [
                'title' => 'Privacy Policy',
                'slug' => 'privacy-policy',
                'footer_column' => 'legal',
                'sort_order' => 2,
                'meta_title' => 'Privacy Policy | Ambons Systems',
                'meta_description' => 'How Ambons Systems collects, uses, and protects your business contact information.',
                'content' => "1. Information We Collect\nWhen you contact Ambons Systems via our website, chat widget, phone, or email, we collect only the details you choose to share (such as your name, business name, phone number, email, and project inquiry).\n\n2. How We Use Information\nWe use your contact details solely to respond to project inquiries, deliver agreed software services, and provide ongoing technical support. We never sell or rent your data to third parties.\n\n3. Data Security & Retention\nAll client systems and inquiries are protected with industry-standard HTTPS encryption and secure backups. You may request deletion of your contact data at any time by writing to info@ambons.com.",
            ],
            [
                'title' => 'Terms of Service',
                'slug' => 'terms',
                'footer_column' => 'legal',
                'sort_order' => 3,
                'meta_title' => 'Terms of Service | Ambons Systems',
                'meta_description' => 'Terms governing software development, hosting, and support services provided by Ambons Systems.',
                'content' => "1. Software & Services\nAmbons Systems designs, engineers, and maintains websites, mobile apps, and custom business software according to the scope agreed in writing with each client.\n\n2. Client Responsibilities\nClients are responsible for the accuracy of business content, licences, pricing, and regulatory compliance published on their websites or applications.\n\n3. Support & Updates\nPost-launch hosting, backups, and maintenance are provided under the active care plan agreed for each project.",
            ],
            [
                'title' => 'Refund Policy',
                'slug' => 'refund-policy',
                'footer_column' => 'legal',
                'sort_order' => 4,
                'meta_title' => 'Refund & Cancellation Policy | Ambons Systems',
                'meta_description' => 'Milestone billing, cancellation, and refund terms for Ambons Systems projects.',
                'content' => "1. Milestone-Based Billing\nCustom software projects are billed in clear milestones (design approval, working build delivery, and launch). Completed and approved milestones are non-refundable.\n\n2. Subscription & Care Plans\nMonthly or annual hosting and care plans may be cancelled before the next billing cycle by writing to support@ambons.com.",
            ],
        ];
        foreach ($defaults as $p) {
            CustomPage::create(array_merge($p, ['show_in_footer' => true, 'is_active' => true]));
        }
    }

    public static function resetDefaults(): SiteContent
    {
        $content = SiteContent::updateOrCreate(['slug' => 'ambons'], self::defaults());
        return $content->fresh();
    }

    public function run(): void
    {
        self::resetDefaults();

        if (ChatLead::count() === 0) {
            ChatLead::create([
                'message' => 'Hi, we want an e-commerce website and Android app for our garment business in Lucknow.',
                'status' => 'new',
                'visitor_ip' => '127.0.0.1',
            ]);
            ChatLead::create([
                'message' => 'Looking for school management web platform with parent login.',
                'status' => 'read',
                'visitor_ip' => '127.0.0.1',
            ]);
        }
    }
}

