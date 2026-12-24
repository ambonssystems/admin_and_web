<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A UPI payment the store says it made. Nothing is unlocked until the admin has matched the UTR in the bank and approved it. */
class StorePayment extends Model
{
    protected $guarded = [];

    protected $hidden = ['screenshot'];

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public static function unlockedThemes(Store $s): array
    {
        return self::where(['store_id' => $s->id, 'kind' => 'theme', 'status' => 'approved'])->pluck('item_id')->map(fn ($id) => (int) $id)->all();
    }

    /** The latest submission for one item: its status decides what the store sees. */
    public static function latestFor(Store $s, string $kind, int $item): ?self
    {
        return self::where(['store_id' => $s->id, 'kind' => $kind, 'item_id' => $item])->latest('updated_at')->latest('id')->first();
    }
}
