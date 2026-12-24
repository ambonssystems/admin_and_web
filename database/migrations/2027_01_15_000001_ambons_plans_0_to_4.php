<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Plans 0-4 and the features behind them. Prices are not decided (0 = "not decided"); the admin edits them in Admin > Plans. */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $t) {
            $t->unsignedTinyInteger('level')->nullable();          // 0-4, orders the plans
            $t->boolean('contact_only')->default(false);           // enterprise: no price, "Contact our team"
        });

        $now = now();
        // key => [name, description, type, unit]
        $new = [
            'qr_stand' => ['Plastic L-shape QR stand', 'Plastic L-shape QR stand with the store name on it.', 'bool', null],
            'qr_tracking' => ['QR tracking', 'Every QR is listed in Ambons admin (admin can deactivate it). Scan count and traffic from the QR are tracked.', 'bool', null],
            'store_admin' => ['Own admin panel', 'The store gets its own admin panel.', 'bool', null],
            'own_hosting' => ['Own hosting', 'The store runs on its own hosting.', 'bool', null],
            'profile_manage' => ['Manage from profile', 'Licences, logo, photos and address are managed from the owner profile.', 'bool', null],
            'subdomain_login' => ['Login from the store address', 'The owner can log in from a link at the bottom of the store site on its Ambons subdomain.', 'bool', null],
            'max_themes' => ['Themes', 'How many website themes the store can choose from.', 'limit', 'themes'],
            'max_categories' => ['Categories', 'How many product categories the store can have.', 'limit', 'categories'],
            'max_per_category' => ['Stock per category', 'How many items each category can hold.', 'limit', 'items'],
            'stock_manual' => ['Add stock by hand', 'Type stock in one item at a time.', 'bool', null],
            'stock_qr_scan' => ['Add stock by QR scan', 'Scan a code to add or find stock.', 'bool', null],
            'stock_excel' => ['Excel stock upload', 'Upload stock from an Excel sheet.', 'bool', null],
            'excel_all' => ['All Excel options', 'Every Excel import and export.', 'bool', null],
            'bill_small' => ['Small bill', 'A small on-screen bill (no PDF).', 'bool', null],
            'bill_print_formats' => ['Thermal, A4 and A5 bills', 'Print or save bills in thermal, A4 and A5 sizes.', 'bool', null],
            'signature_seal' => ['Signature and seal', 'Upload a signature and a seal to print on bills.', 'bool', null],
            'pos_app' => ['Play Store POS app', 'The Ambons app on Google Play with full POS billing.', 'bool', null],
            'godown_login' => ['Godown login', 'A godown login with a barcode scanner or mobile scan.', 'bool', null],
            'max_logins' => ['Staff logins', 'How many staff logins (the main admin is extra).', 'limit', 'logins'],
            'qr_a5_prints' => ['A5 printed QR', 'How many A5 printed QR sheets come with the plan.', 'limit', 'prints'],
            'nfc_stand' => ['NFC stand', 'An NFC stand for the counter.', 'bool', null],
        ];
        $order = (int) DB::table('features')->max('sort_order');
        foreach ($new as $key => [$name, $desc, $type, $unit]) {
            DB::table('features')->insert(['key' => $key, 'name' => $name, 'description' => $desc, 'type' => $type, 'unit' => $unit, 'sort_order' => ++$order, 'created_at' => $now, 'updated_at' => $now]);
        }

        // sample plans Starter and Pro are replaced; stores already on them keep working, they just stop being offered
        DB::table('plans')->whereIn('name', ['Starter', 'Pro'])->update(['is_active' => false]);

        $all = DB::table('features')->pluck('id', 'key');
        $common = ['website_builder' => 1, 'ambons_subdomain' => 1, 'qr_stand' => 1, 'qr_tracking' => 1];
        $site = $common + ['preview' => 1, 'profile_manage' => 1, 'subdomain_login' => 1, 'max_photos' => [1, 20], 'stock_manual' => 1];
        $own = $common + ['preview' => 1, 'store_admin' => 1, 'own_hosting' => 1, 'custom_domain' => 1, 'max_photos' => [1, null], 'max_themes' => [1, 2], 'max_categories' => [1, 5], 'max_per_category' => [1, 100],
            'max_products' => [1, 500], 'stock_manual' => 1, 'stock_qr_scan' => 1, 'stock_excel' => 1, 'bill_small' => 1, 'max_logins' => [1, 3], 'qr_a5_prints' => [1, 2], 'nfc_stand' => 1];
        $plans = [
            [0, 'Plan 0', false, $site + ['max_themes' => [1, 1], 'max_products' => [1, 50]]],
            [1, 'Plan 1', false, $site + ['max_themes' => [1, 2], 'max_categories' => [1, 2], 'max_per_category' => [1, 100], 'max_products' => [1, 200]]],
            [2, 'Plan 2', false, $own],
            [3, 'Plan 3', false, array_merge($own, ['pos_app' => 1, 'godown_login' => 1, 'bill_print_formats' => 1, 'signature_seal' => 1, 'excel_all' => 1, 'max_logins' => [1, 5], 'qr_a5_prints' => [1, 3]])],
            [4, 'Enterprise', true, array_fill_keys(array_keys($all->all()), 1)],   // custom: everything on, the admin trims it per deal
        ];
        foreach ($plans as [$level, $name, $contact, $feat]) {
            $pid = DB::table('plans')->insertGetId(['product' => 'medical-store', 'name' => $name, 'price' => 0, 'billing' => 'yearly', 'setup_fee' => 0, 'trial_weeks' => 0, 'is_trial' => false,
                'is_active' => true, 'sort_order' => 10 + $level, 'badge' => null, 'level' => $level, 'contact_only' => $contact, 'created_at' => $now, 'updated_at' => $now]);
            foreach ($all as $key => $id) {
                $v = $feat[$key] ?? 0;
                DB::table('plan_features')->insert(['plan_id' => $pid, 'feature_id' => $id, 'enabled' => (bool) $v, 'limit_value' => is_array($v) ? $v[1] : null]);
            }
        }
    }

    public function down(): void
    {
        DB::table('plans')->whereIn('name', ['Plan 0', 'Plan 1', 'Plan 2', 'Plan 3', 'Enterprise'])->delete();
        DB::table('features')->whereIn('key', ['qr_stand', 'qr_tracking', 'store_admin', 'own_hosting', 'profile_manage', 'subdomain_login', 'max_themes', 'max_categories', 'max_per_category', 'stock_manual', 'stock_qr_scan', 'stock_excel', 'excel_all', 'bill_small', 'bill_print_formats', 'signature_seal', 'pos_app', 'godown_login', 'max_logins', 'qr_a5_prints', 'nfc_stand'])->delete();
        DB::table('plans')->whereIn('name', ['Starter', 'Pro'])->update(['is_active' => true]);
        Schema::table('plans', fn (Blueprint $t) => $t->dropColumn(['level', 'contact_only']));
    }
};
