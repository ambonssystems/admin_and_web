<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** One medicine in a store's stock list. */
class StoreProduct extends Model
{
    public const STATUS = [0 => 'Available', 1 => 'Limited stock', 2 => 'Out of stock'];
    public const CATEGORIES = ['Fever & pain', 'Antibiotics', 'Diabetes', 'BP & heart', 'Stomach', 'Cold & allergy', 'Vitamins', 'Skin', 'Baby & mother', 'First aid & devices', 'Eye & ear', 'Ayurvedic', 'Personal care'];
    public const GST = [0, 5, 12, 18];
    public const EXPIRY_DAYS = 90;

    protected $fillable = ['store_id', 'category', 'name', 'salt', 'pack', 'mrp', 'status', 'rx', 'qty', 'low_at', 'high_at', 'batch', 'expiry', 'barcode', 'gst_rate', 'hsn', 'on_website', 'photo'];

    protected $casts = ['mrp' => 'float', 'status' => 'integer', 'rx' => 'boolean', 'qty' => 'integer', 'low_at' => 'integer', 'high_at' => 'integer', 'expiry' => 'date', 'gst_rate' => 'integer', 'on_website' => 'boolean'];

    protected static function booted(): void
    {
        // a counted medicine's availability always follows its quantity
        static::saving(function (self $p) {
            if ($p->qty !== null) $p->status = $p->qty <= 0 ? 2 : ($p->qty <= ($p->low_at ?? 10) ? 1 : 0);
        });
    }

    /** In stock and expired, or expiring within EXPIRY_DAYS. */
    public function scopeExpiring(Builder $q): Builder
    {
        return $q->whereNotNull('expiry')->whereDate('expiry', '<=', today()->addDays(self::EXPIRY_DAYS))->where(fn ($w) => $w->whereNull('qty')->orWhere('qty', '>', 0));
    }

    /** More on the shelf than the owner wants. */
    public function scopeOverstock(Builder $q): Builder
    {
        return $q->whereNotNull('high_at')->whereNotNull('qty')->whereColumn('qty', '>', 'high_at');
    }

    /** Everything the Alerts page lists. */
    public function scopeAlerting(Builder $q): Builder
    {
        return $q->where(fn ($w) => $w->whereIn('status', [1, 2])->orWhere(fn ($x) => $x->expiring())->orWhere(fn ($x) => $x->overstock()));
    }

    public function isExpired(): bool
    {
        return $this->expiry !== null && $this->expiry->lt(today());
    }
}
