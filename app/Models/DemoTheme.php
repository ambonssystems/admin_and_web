<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DemoTheme extends Model
{
    protected $guarded = [];

    protected $casts = ['palette' => 'array', 'palette_override' => 'array', 'is_enabled' => 'boolean', 'is_default' => 'boolean'];

    public function product(): BelongsTo
    {
        return $this->belongsTo(DemoProduct::class, 'demo_product_id');
    }

    /** Admin override if any, else the theme's own palette. */
    public function effectivePalette(): array
    {
        return array_merge($this->palette ?? [], $this->palette_override ?? []);
    }
}
