<?php

use App\Models\MarketingSetting;
use App\Services\SeoTools;
use Illuminate\Database\Migrations\Migration;

/** Removes private paths from the stored robots.txt / llms.txt text (they are also filtered when served). */
return new class extends Migration {
    public function up(): void
    {
        foreach (['robots_txt', 'llms_txt'] as $key) {
            $row = MarketingSetting::where('key', $key)->first();
            if ($row && is_string($row->value)) $row->update(['value' => SeoTools::cleanPublicText($row->value)]);
        }
    }

    public function down(): void {}
};
