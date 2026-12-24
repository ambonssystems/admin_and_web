<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One counter bill. */
class StoreBill extends Model
{
    public const PAY = ['Cash', 'UPI', 'Card'];

    protected $fillable = ['store_id', 'fy', 'seq', 'customer', 'mobile', 'doctor', 'pay', 'discount', 'total', 'lines'];

    protected $casts = ['lines' => 'array', 'total' => 'float', 'discount' => 'float', 'seq' => 'integer'];

    /** Indian financial year, April to March: "26-27". */
    public static function year(): string
    {
        $y = (int) now()->format('y') - (now()->month >= 4 ? 0 : 1);

        return sprintf('%02d-%02d', $y, $y + 1);
    }

    public function number(): string
    {
        return 'INV/' . $this->fy . '/' . str_pad((string) $this->seq, 4, '0', STR_PAD_LEFT);
    }
}
