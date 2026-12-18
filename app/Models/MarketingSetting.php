<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MarketingSetting extends Model
{
    protected $guarded = [];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public static function getValue(string $key, ?string $default = null): ?string
    {
        $row = static::where('key', $key)->first();
        return $row && $row->is_active ? $row->value : $default;
    }

    public static function getVal(string $key, ?string $default = null): ?string
    {
        return static::getValue($key, $default);
    }

    public static function setVal(string $key, ?string $value, bool $isActive = true, string $group = 'general'): self
    {
        return static::updateOrCreate(
            ['key' => $key],
            ['value' => $value, 'is_active' => $isActive, 'group' => $group]
        );
    }

    public static function getMap(): array
    {
        return static::all()->keyBy('key')->map(fn ($r) => [
            'value' => $r->value,
            'is_active' => $r->is_active,
            'group' => $r->group,
        ])->toArray();
    }
}

