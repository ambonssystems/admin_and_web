<?php

use App\Models\SeoPage;
use Illuminate\Database\Migrations\Migration;

/** The "home" SEO override still carried the old wording; update it only if it still holds the old default. */
return new class extends Migration {
    public function up(): void
    {
        $row = SeoPage::where('page_key', 'home')->first();
        if (!$row) return;
        if ($row->meta_title === 'Ambons Systems | Software company for websites, apps and custom software') {
            $row->meta_title = 'Ambons Systems | Digital agency for websites, apps and custom software';
        }
        if ($row->meta_description === 'Ambons Systems builds websites, mobile apps, e-commerce stores and custom business software across India.') {
            $row->meta_description = 'Ambons Systems is a digital agency in Bengaluru building websites, mobile apps and custom software for businesses across India. One team from strategy to launch and support.';
        }
        $row->save();
    }

    public function down(): void
    {
    }
};
