<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;

class AdminUser extends Model
{
    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'role',
        'bio',
        'avatar_path',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
    ];

    protected $casts = [
        'last_login_at' => 'datetime',
    ];

    public static function ensureDefaultAdmin(): self
    {
        $existing = static::first();
        if ($existing) {
            return $existing;
        }

        return static::create([
            'name' => 'Ambons Admin',
            'email' => 'admin@ambos.com',
            'password' => Hash::make('password12345'),
            'phone' => '+91 88845 60800',
            'role' => 'Super Admin',
            'bio' => 'Ambons Systems Administrator',
        ]);
    }
}

