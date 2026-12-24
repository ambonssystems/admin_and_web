<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('help_messages', function (Blueprint $t) {
            $t->string('file_path', 190)->nullable();
            $t->string('file_name', 90)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('help_messages', fn (Blueprint $t) => $t->dropColumn(['file_path', 'file_name']));
    }
};
