<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const GROUPS = [
        'Website' => ['website_builder', 'preview', 'ambons_subdomain', 'custom_domain', 'subdomain_login', 'own_hosting', 'hindi_language', 'whatsapp_button', 'remove_branding', 'max_themes', 'max_photos'],
        'Stock' => ['max_products', 'max_categories', 'max_per_category', 'stock_manual', 'stock_qr_scan', 'stock_excel', 'excel_all'],
        'Billing' => ['bill_small', 'bill_print_formats', 'signature_seal', 'pos_app'],
        'Store panel' => ['store_admin', 'profile_manage', 'godown_login', 'max_logins', 'analytics'],
        'QR and print' => ['qr_stand', 'qr_tracking', 'qr_a5_prints', 'nfc_stand'],
    ];

    public function up(): void
    {
        Schema::table('features', fn (Blueprint $t) => $t->string('grp', 40)->nullable()->after('name'));
        Schema::table('plans', fn (Blueprint $t) => $t->unsignedInteger('notice_hours')->default(0)->after('trial_hours'));
        foreach (self::GROUPS as $group => $keys) DB::table('features')->whereIn('key', $keys)->update(['grp' => $group]);
        DB::table('plans')->where('is_trial', true)->update(['notice_hours' => 48]);
        DB::table('plans')->where('is_trial', false)->update(['notice_hours' => 168]);
    }

    public function down(): void
    {
        Schema::table('features', fn (Blueprint $t) => $t->dropColumn('grp'));
        Schema::table('plans', fn (Blueprint $t) => $t->dropColumn('notice_hours'));
    }
};
