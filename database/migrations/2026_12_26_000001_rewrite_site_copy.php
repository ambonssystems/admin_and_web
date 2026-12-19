<?php

use App\Models\SiteContent;
use Database\Seeders\AmbonsCmsSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * Moves the stored homepage copy to the agency wording, but only where a field still holds the old default
 * (anything an admin already edited is left alone).
 */
return new class extends Migration {
    public function up(): void
    {
        $row = SiteContent::where('slug', 'ambons')->first();
        if (!$row) return; // fresh installs seed the new defaults

        $new = AmbonsCmsSeeder::defaults();
        $old = [
            'seo.title' => 'Ambons Systems | Software company for websites, apps and custom software',
            'seo.description' => 'Ambons Systems is a software company building websites, web platforms, mobile apps and custom software for businesses in Uttar Pradesh, Bengaluru and across India.',
            'seo.keywords' => 'software company Bengaluru, software company in India, software company UP, software company Uttar Pradesh, software company Lucknow, website development Uttar Pradesh, mobile app development India, custom software development',
            'hero.headline' => 'Software, engineered for your business.',
            'hero.subtitle' => 'Websites, mobile apps and custom software for every kind of business: online stores, marketplaces, property, services and companies with many branches. One engineering team designs, builds and looks after all of it.',
            'hero.drawing_label' => 'your business',
            'hero.drawing_url' => 'app.yourbusiness.com',
            'contact_section.hindi_line' => 'हिंदी या English, जो आपको आसान लगे।',
            'chat_section.subtitle' => 'Hindi or English',
            'how_section.side_title' => 'Built the way engineers build',
            'how_section.side_body' => 'Ambons Systems was started in Bengaluru by a mechanical engineer who writes software. We treat a system like a machine: every part drawn first, sized for the job, and tested before it reaches you.',
        ];
        foreach (['seo', 'hero', 'contact_section', 'chat_section', 'how_section'] as $col) {
            $data = $row->{$col} ?? [];
            foreach ($old as $path => $was) {
                [$c, $key] = explode('.', $path);
                if ($c === $col && ($data[$key] ?? null) === $was) $data[$key] = $new[$col][$key];
            }
            $row->{$col} = $data;
        }

        $hero = $row->hero;
        if (($hero['highlights'][0]['text'] ?? '') === 'Based in Bengaluru, working across India') $hero['highlights'] = $new['hero']['highlights'];
        $hero['mock_price'] = $hero['mock_price'] ?? $new['hero']['mock_price'];
        $hero['mock_property_price'] = $hero['mock_property_price'] ?? $new['hero']['mock_property_price'];
        $row->hero = $hero;

        $how = $row->how_section;
        foreach (['media_url', 'media_label', 'cards'] as $k) $how[$k] = $how[$k] ?? $new['how_section'][$k];
        $s = $how['steps'] ?? [];
        $swap = [
            'We go through your business on a call or a visit, in Hindi or English, and write down exactly what the system must do.' => $new['how_section']['steps'][0]['description'],
            'You see the screens and click through a design before any code is written, so changes are quick and cheap.' => $new['how_section']['steps'][1]['description'],
        ];
        foreach ($s as $i => $st) if (isset($swap[$st['description'] ?? ''])) $s[$i]['description'] = $swap[$st['description']];
        $how['steps'] = $s;
        $row->how_section = $how;

        $svc = $row->services_section;
        foreach ($svc['items'] ?? [] as $i => $it) {
            $svc['items'][$i]['description'] = str_replace('Fast on every screen and built to be found on Google.', 'Fast on every screen, with clean structure that search engines can read well.', $it['description'] ?? '');
            $svc['items'][$i]['chips'] = array_map(fn ($c) => $c === 'Daily backups' ? 'Regular backups' : $c, $it['chips'] ?? []);
        }
        $row->services_section = $svc;

        $chat = $row->chat_section;
        $chat['quick_replies'] = array_map(fn ($q) => $q === 'Medical store website' ? 'Something else' : $q, $chat['quick_replies'] ?? []);
        $row->chat_section = $chat;

        $row->save();
    }

    public function down(): void
    {
    }
};
