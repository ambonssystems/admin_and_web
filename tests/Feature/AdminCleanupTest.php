<?php

namespace Tests\Feature;

use App\Models\Partner;
use App\Models\Store;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminCleanupTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_routes_need_an_admin(): void
    {
        $this->deleteJson('/api/admin/marketing/visitors?scope=all')->assertUnauthorized();
        $this->getJson('/api/admin/stores-list')->assertUnauthorized();
        $this->getJson('/api/admin/partners/test-applications')->assertUnauthorized();
        $this->deleteJson('/api/admin/partners/test-applications', ['ids' => [1]])->assertUnauthorized();
    }

    public function test_cleaning_own_visits_keeps_real_ones(): void
    {
        foreach (['aaaaaaaaaaaa' => true, 'bbbbbbbbbbbb' => false] as $vid => $own) {
            DB::table('visitors')->insert(['visitor_id' => $vid, 'is_own' => $own, 'first_seen' => now(), 'last_seen' => now(), 'visits' => 1, 'created_at' => now(), 'updated_at' => now()]);
        }
        $this->withSession(['ambons_admin_logged_in' => true])->deleteJson('/api/admin/marketing/visitors?scope=own')->assertOk();
        $this->assertSame(['bbbbbbbbbbbb'], DB::table('visitors')->pluck('visitor_id')->all());
    }

    public function test_only_test_applications_can_be_bulk_removed(): void
    {
        $make = fn (string $name, string $email, string $m) => Partner::create(['public_token' => str_repeat(substr($m, -1), 40), 'name' => $name, 'email' => $email, 'mobile' => $m, 'state' => 'Karnataka', 'district' => 'Bengaluru Urban', 'km_range' => 10, 'id_type' => 'aadhaar', 'status' => 'pending']);
        $test = $make('Rahul', 'demo42@example.com', '9765400001');
        $real = $make('Asha Verma', 'asha@gmail.com', '9765400002');
        $this->withSession(['ambons_admin_logged_in' => true])->deleteJson('/api/admin/partners/test-applications', ['ids' => [$test->id, $real->id]])->assertOk();
        $this->assertSame([$real->id], Partner::pluck('id')->all());
    }

    public function test_stores_list_marks_test_users(): void
    {
        Store::create(['store_name' => 'S', 'owner_name' => 'O', 'mobile' => '9765400003', 'email' => 'x@ambons.test', 'city' => 'Lucknow', 'status' => 'pending']);
        $this->withSession(['ambons_admin_logged_in' => true])->getJson('/api/admin/stores-list')->assertOk()->assertJsonPath('stores.0.test', true);
    }
}
