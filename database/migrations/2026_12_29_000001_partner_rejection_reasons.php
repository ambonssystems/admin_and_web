<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('partner_rejection_reasons', function (Blueprint $table) {
            $table->id();
            $table->string('text', 200);
            $table->unsignedInteger('position')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $now = now();
        foreach ([
            'The Aadhaar photo is unclear. Please upload a sharp, full-size photo.',
            'The selfie does not match the ID.',
            'Some of your details are incomplete.',
            'Your area is not covered right now.',
            'We already have an application from you.',
        ] as $i => $text) {
            DB::table('partner_rejection_reasons')->insert(['text' => $text, 'position' => $i + 1, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('partner_rejection_reasons');
    }
};
