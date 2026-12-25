<?php

use App\Models\SiteContent;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Downloads table; the "Care after launch" card comes back; the reviews section is switched on (it shows once reviews exist). */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('downloads', function (Blueprint $t) {
            $t->id();
            $t->string('title', 120);
            $t->string('description', 300)->nullable();
            $t->string('file_path');
            $t->string('file_name', 200);
            $t->decimal('price', 10, 2)->default(0);
            $t->boolean('is_enabled')->default(true);
            $t->unsignedInteger('downloads')->default(0);
            $t->unsignedInteger('fake_downloads')->default(0);
            $t->timestamps();
        });

        $row = SiteContent::where('slug', 'ambons')->first();
        if (!$row) return;
        $svc = $row->services_section ?? [];
        if (!collect($svc['items'] ?? [])->contains('key', 'care')) {
            $svc['items'][] = ['key' => 'care', 'title' => 'Care after launch', 'description' => 'Hosting, backups, updates and fixes after go-live, so the system keeps running while you run the business.', 'chips' => ['Hosting', 'Daily backups', 'Updates']];
            $row->services_section = $svc;
        }
        $brand = $row->brand ?? [];
        $brand['sections'] = ['reviews' => true] + ($brand['sections'] ?? []);
        $row->brand = $brand;
        $row->save();
    }

    public function down(): void
    {
        Schema::dropIfExists('downloads');
    }
};
