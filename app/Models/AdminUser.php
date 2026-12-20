<?php

namespace App\Models;

use App\Models\Concerns\PrivatePhoto;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AdminUser extends Model
{
    use HasFactory, PrivatePhoto;

    protected function avatarPath(): Attribute
    {
        return Attribute::get(fn () => $this->photoUrl('avatar_path', 'admin'));
    }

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
}

