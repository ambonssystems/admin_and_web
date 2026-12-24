<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Plan names, a 1-week free trial, paid plans that end, store data never deleted, and the help chat. Nothing is removed. */
return new class extends Migration {
    private const NAMES = ['Plan 0' => 'Basic', 'Plan 1' => 'Starter', 'Plan 2' => 'Gold', 'Plan 3' => 'Platinum'];

    public function up(): void
    {
        // the old switched-off sample plans hold the name "Starter"
        foreach (['Starter', 'Pro'] as $old) DB::table('plans')->where('name', $old)->whereNull('level')->update(['name' => "$old (old)"]);
        foreach (self::NAMES as $from => $to) DB::table('plans')->where('name', $from)->update(['name' => $to]);
        DB::table('plans')->where('is_trial', true)->where('product', 'medical-store')->update(['trial_weeks' => 1, 'trial_days' => 0, 'trial_hours' => 0]);

        Schema::table('stores', fn (Blueprint $t) => $t->timestamp('plan_ends_at')->nullable());   // empty = no end date
        DB::table('stores')->update(['data_delete_at' => null, 'data_deleted_at' => null]);

        Schema::create('help_tickets', function (Blueprint $t) {
            $t->id();
            $t->foreignId('store_id')->constrained()->cascadeOnDelete();
            $t->string('status', 10)->default('open');   // open | closed
            $t->boolean('needs_reply')->default(true);
            $t->timestamp('replied_at')->nullable();
            $t->timestamps();
        });
        Schema::create('help_messages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('ticket_id')->constrained('help_tickets')->cascadeOnDelete();
            $t->string('sender', 10);   // user | admin
            $t->string('body', 1000);
            $t->timestamps();
        });

        // one test user per paid plan: the others are switched off, not deleted. Developer PCs only: never touch the live test users
        if (!app()->environment(['local', 'testing'])) return;
        $paid = DB::table('plans')->whereIn('name', array_values(self::NAMES))->pluck('id');
        DB::table('test_users')->whereNotNull('plan_id')->whereNotIn('plan_id', $paid)->update(['is_enabled' => false]);
        \App\Services\PlanTestUsers::sync();
    }

    public function down(): void
    {
        Schema::dropIfExists('help_messages');
        Schema::dropIfExists('help_tickets');
        Schema::table('stores', fn (Blueprint $t) => $t->dropColumn('plan_ends_at'));
        foreach (self::NAMES as $from => $to) DB::table('plans')->where('name', $to)->update(['name' => $from]);
    }
};
