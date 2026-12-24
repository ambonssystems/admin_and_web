<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** One printed QR (stand or A5 sheet) of a store. It points at /q/{code}, which counts the scan and sends the visitor to the store site. */
class StoreQr extends Model
{
    protected $guarded = [];

    protected $casts = ['is_active' => 'boolean', 'last_scan_at' => 'datetime'];

    public function store()
    {
        return $this->belongsTo(Store::class);
    }

    public static function make(Store $s): self
    {
        return self::create(['store_id' => $s->id, 'code' => strtolower(Str::random(10))]);
    }

    public function link(): string
    {
        return rtrim(config('app.url'), '/') . '/q/' . $this->code;
    }
}
