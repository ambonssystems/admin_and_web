<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('stores', function (Blueprint $t) {
            $t->string('licence_holder', 120)->nullable();
            $t->string('licence_address', 300)->nullable();
            $t->date('licence_valid_upto')->nullable();
            $t->string('store_address', 300)->nullable();
            $t->string('pincode', 10)->nullable();
            $t->string('pharmacist_name', 120)->nullable();
            $t->string('pharmacist_reg_no', 40)->nullable();
            $t->string('pharmacist_photo', 190)->nullable();
            $t->string('logo', 190)->nullable();
            $t->timestamp('setup_done_at')->nullable();
        });
        // Stores created before this page existed keep their access to the dashboard.
        \Illuminate\Support\Facades\DB::table('stores')->update(['setup_done_at' => now()]);

        Schema::create('help_slots', function (Blueprint $t) {
            $t->id();
            $t->date('slot_date');
            $t->string('slot_time', 5);   // 24h HH:MM, local (India) wall time
            $t->unique(['slot_date', 'slot_time']);
            $t->timestamps();
        });
        Schema::create('help_requests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('store_id')->constrained()->cascadeOnDelete();
            $t->foreignId('slot_id')->nullable()->constrained('help_slots')->nullOnDelete();
            $t->string('status', 20)->default('requested');   // requested | scheduled | done
            $t->string('assigned_to', 120)->nullable();
            $t->text('note')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('help_requests');
        Schema::dropIfExists('help_slots');
        Schema::table('stores', fn (Blueprint $t) => $t->dropColumn(['licence_holder', 'licence_address', 'licence_valid_upto', 'store_address', 'pincode', 'pharmacist_name', 'pharmacist_reg_no', 'pharmacist_photo', 'logo', 'setup_done_at']));
    }
};
