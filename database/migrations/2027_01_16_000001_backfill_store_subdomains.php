<?php

use App\Models\Store;
use App\Services\StoreLifecycle;
use Illuminate\Database\Migrations\Migration;

/** Stores that signed up before addresses were automatic get one now, so their sample site opens. */
return new class extends Migration {
    public function up(): void
    {
        Store::where('is_demo', false)->whereNull('subdomain')->orderBy('id')->each(fn (Store $s) => StoreLifecycle::assignSubdomain($s));
    }

    public function down(): void
    {
    }
};
