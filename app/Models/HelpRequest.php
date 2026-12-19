<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HelpRequest extends Model
{
    protected $guarded = [];

    public const STATUSES = ['requested', 'scheduled', 'done'];

    public function store()
    {
        return $this->belongsTo(Store::class);
    }

    public function slot()
    {
        return $this->belongsTo(HelpSlot::class, 'slot_id');
    }
}
