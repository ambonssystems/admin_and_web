<?php

use App\Services\DemoStore;
use App\Services\PlanTestUsers;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('stores', function (Blueprint $t) {
            $t->boolean('is_demo')->default(false);
            $t->string('store_photo', 190)->nullable();
        });
        Schema::table('test_users', function (Blueprint $t) {
            $t->foreignId('plan_id')->nullable();
        });
        PlanTestUsers::sync();
        DemoStore::sync();
    }

    public function down(): void
    {
        Schema::table('test_users', fn (Blueprint $t) => $t->dropColumn('plan_id'));
        Schema::table('stores', fn (Blueprint $t) => $t->dropColumn(['is_demo', 'store_photo']));
    }
};
