<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Basic offers three designs (the Ambons one and two more); no bigger plan offers fewer. Still editable in Ambons admin > Plans. */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('plan_features')
            ->whereIn('plan_id', DB::table('plans')->whereIn('name', ['Basic', 'Starter', 'Gold', 'Platinum'])->pluck('id'))
            ->whereIn('feature_id', DB::table('features')->where('key', 'max_themes')->pluck('id'))
            ->where('limit_value', '<', 3)->update(['limit_value' => 3]);
    }

    public function down(): void {}
};
