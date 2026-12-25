<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Every "delete one record" route in the admin really removes the record. A new such route is picked up by itself. */
class AdminDeleteTest extends TestCase
{
    use RefreshDatabase;

    /** A row with every required column filled. */
    private function row(string $table): int
    {
        $data = [];
        foreach (Schema::getColumns($table) as $c) {
            if ($c['auto_increment'] || $c['nullable'] || $c['default'] !== null) continue;
            $type = strtolower($c['type_name']);
            $data[$c['name']] = match (true) {
                str_contains($type, 'int') || str_contains($type, 'bool') || in_array($type, ['decimal', 'float', 'double', 'numeric']) => 1,
                str_contains($type, 'date') || str_contains($type, 'time') => now(),
                str_contains($type, 'json') => '[]',
                default => Str::random(8),
            };
        }

        return (int) DB::table($table)->insertGetId($data);
    }

    public function test_every_admin_delete_route_removes_its_record(): void
    {
        $checked = [];
        foreach (Route::getRoutes() as $route) {
            if (!in_array('DELETE', $route->methods()) || !str_starts_with($route->uri(), 'api/admin/')) continue;
            $params = array_values($route->signatureParameters(['subClass' => \Illuminate\Database\Eloquent\Model::class]));
            if (count($params) !== 1 || $route->uri() === 'api/admin/stores-list/{store}') continue;   // the store needs its ID typed: SupportDeskTest
            $class = $params[0]->getType()->getName();
            $model = new $class;
            $id = $this->row($model->getTable());
            $url = '/' . preg_replace('/\{[^}]+\}/', (string) $class::findOrFail($id)->getRouteKey(), $route->uri());
            $r = $this->withSession(['ambons_admin_logged_in' => true])->deleteJson($url);
            $this->assertSame(200, $r->status(), $route->uri() . ': ' . $r->getContent());
            $this->assertNull($class::find($id), $route->uri() . ' left the record behind');
            $checked[] = $route->uri();
        }
        $this->assertGreaterThan(15, count($checked));
    }
}
