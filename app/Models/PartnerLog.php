<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PartnerLog extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['created_at' => 'datetime'];

    public static function add(int $partnerId, ?string $name, string $action, ?string $note = null): void
    {
        $admin = \App\Models\AdminUser::find(session('ambons_admin_id'));
        static::create(['partner_id' => $partnerId, 'partner_name' => $name, 'action' => $action, 'note' => $note ?: null, 'admin_name' => $admin?->name ?? 'System', 'created_at' => now()]);
    }
}
