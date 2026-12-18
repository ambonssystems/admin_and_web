<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('email_templates', function (Blueprint $table) {
            if (!Schema::hasColumn('email_templates', 'include_header')) {
                $table->boolean('include_header')->default(true)->after('html_body');
            }
            if (!Schema::hasColumn('email_templates', 'include_signature')) {
                $table->boolean('include_signature')->default(true)->after('include_header');
            }
            if (!Schema::hasColumn('email_templates', 'include_footer')) {
                $table->boolean('include_footer')->default(true)->after('include_signature');
            }
        });
    }

    public function down(): void
    {
        Schema::table('email_templates', function (Blueprint $table) {
            $table->dropColumn(['include_header', 'include_signature', 'include_footer']);
        });
    }
};

