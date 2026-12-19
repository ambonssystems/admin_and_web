<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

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
        'two_factor_secret',
        'two_factor_recovery_codes',
        'two_factor_last_step',
    ];

    protected $casts = [
        'last_login_at' => 'datetime',
        'two_factor_confirmed_at' => 'datetime',
        'two_factor_enabled' => 'boolean',
        'two_factor_secret' => 'encrypted',
        'two_factor_recovery_codes' => 'encrypted:array',
    ];

    protected $appends = ['two_factor_configured'];

    public function getTwoFactorConfiguredAttribute(): bool
    {
        return $this->two_factor_secret !== null && $this->two_factor_confirmed_at !== null;
    }

    /** True when the login must ask for a code: switched on AND a confirmed secret exists. */
    public function requiresTwoFactor(): bool
    {
        return $this->two_factor_enabled && $this->two_factor_configured;
    }

    public static function ensureDefaultAdmin(): self
    {
        $existing = static::first();
        if ($existing) {
            return $existing;
        }

        return static::create([
            'name' => 'Ambons Admin',
            'email' => 'admin@ambos.com',
            'password' => Hash::make(config('app.admin_default_password') ?: Str::random(32)), // from .env ADMIN_DEFAULT_PASSWORD, else random (reset it via the DB/tinker)
            'phone' => '+91 88845 60800',
            'role' => 'Super Admin',
            'bio' => 'Ambons Systems Administrator',
        ]);
    }
}

