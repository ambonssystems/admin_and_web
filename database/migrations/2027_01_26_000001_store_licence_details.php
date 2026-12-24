<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const COLS = ['drug_licence_no2', 'licence_issued_on', 'constitution', 'licence_history', 'pharmacist_guardian', 'pharmacist_qualification', 'pharmacist_reg_date', 'pharmacist_valid_upto'];

    public function up(): void
    {
        Schema::table('stores', function (Blueprint $t) {
            $t->string('drug_licence_no2', 40)->nullable();          // Form 21
            $t->date('licence_issued_on')->nullable();
            $t->string('constitution', 30)->nullable();
            $t->text('licence_history')->nullable();                 // renewed licences, oldest first
            $t->string('pharmacist_guardian', 120)->nullable();      // kept for the check, never shown on the site
            $t->string('pharmacist_qualification', 20)->nullable();
            $t->date('pharmacist_reg_date')->nullable();
            $t->date('pharmacist_valid_upto')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('stores', fn (Blueprint $t) => $t->dropColumn(self::COLS));
    }
};
