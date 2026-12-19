<?php

use App\Models\SeoPage;
use App\Models\SiteContent;
use Illuminate\Database\Migrations\Migration;

/** Home title wording, clean nav links (no #hash saved) and the new header labels. */
return new class extends Migration {
    private const OLD = 'Ambons Systems | Digital agency for websites, apps and custom software';
    private const NEW = 'Ambons Systems | Digital products that grow your business';

    public function up(): void
    {
        if ($row = SeoPage::where('page_key', 'home')->first()) {
            if ($row->meta_title === self::OLD) { $row->meta_title = self::NEW; $row->save(); }
        }
        if ($s = SiteContent::first()) {
            $seo = $s->seo ?? [];
            if (($seo['title'] ?? '') === self::OLD) { $seo['title'] = self::NEW; $s->seo = $seo; }
            $b = $s->brand ?? [];
            foreach (['nav_highlight_url', 'cta_url'] as $k) if (isset($b[$k]) && str_starts_with($b[$k], '#')) $b[$k] = '/' . $b[$k];
            $b += ['nav_partner_label' => 'Become a partner', 'nav_login_label' => 'Partner login'];
            $s->brand = $b;
            $s->save();
        }
    }

    public function down(): void
    {
    }
};
