<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Partners created before the consent feature get a consent record automatically (source "backfill") so they can log in. */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('partner_term_acceptances', fn (Blueprint $t) => $t->string('source', 20)->default('signup')->after('version'));
        $version = DB::table('marketing_settings')->where('key', 'partner_terms_version')->where('is_active', true)->value('value') ?: '1';
        $now = now();
        $rows = DB::table('partners')->whereNotIn('id', DB::table('partner_term_acceptances')->select('partner_id'))->pluck('id')
            ->map(fn ($id) => ['partner_id' => $id, 'version' => $version, 'source' => 'backfill', 'accepted_at' => $now, 'ip' => null, 'user_agent' => null])->all();
        foreach (array_chunk($rows, 500) as $chunk) DB::table('partner_term_acceptances')->insert($chunk);
    }

    public function down(): void
    {
        DB::table('partner_term_acceptances')->where('source', 'backfill')->delete();
        Schema::table('partner_term_acceptances', fn (Blueprint $t) => $t->dropColumn('source'));
    }
};
