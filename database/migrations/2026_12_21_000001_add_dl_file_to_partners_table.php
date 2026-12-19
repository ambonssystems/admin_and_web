<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('partners', function (Blueprint $table) {
            $table->string('dl_file_path', 500)->nullable()->after('id_original_name'); // private, optional
            $table->string('dl_original_name', 255)->nullable()->after('dl_file_path');
            $table->string('id_file_path', 500)->nullable()->change(); // = Aadhaar file; null for legacy DL-only rows
        });

        // Legacy rows that uploaded only a driving licence: move that file to the DL column.
        DB::table('partners')->where('id_type', 'driving_licence')->update([
            'dl_file_path' => DB::raw('id_file_path'),
            'dl_original_name' => DB::raw('id_original_name'),
            'id_file_path' => null,
            'id_original_name' => null,
        ]);
    }

    public function down(): void
    {
        DB::table('partners')->whereNull('id_file_path')->update([
            'id_file_path' => DB::raw('dl_file_path'),
            'id_original_name' => DB::raw('dl_original_name'),
        ]);

        Schema::table('partners', function (Blueprint $table) {
            $table->dropColumn(['dl_file_path', 'dl_original_name']);
        });
    }
};
