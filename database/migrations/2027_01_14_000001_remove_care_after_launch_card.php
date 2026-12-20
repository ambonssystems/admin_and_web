<?php

use App\Models\SiteContent;
use Illuminate\Database\Migrations\Migration;

/** Drops the "Care after launch" card from the stored "What we build" section (seeded defaults no longer have it). */
return new class extends Migration {
    public function up(): void
    {
        $row = SiteContent::where('slug', 'ambons')->first();
        if (!$row) return;

        $svc = $row->services_section ?? [];
        $svc['items'] = array_values(array_filter($svc['items'] ?? [], fn ($it) => ($it['key'] ?? '') !== 'care'));
        $row->services_section = $svc;
        $row->save();
    }

    public function down(): void
    {
    }
};
