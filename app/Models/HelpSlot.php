<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HelpSlot extends Model
{
    protected $guarded = [];

    protected $casts = ['slot_date' => 'date'];

    public function request()
    {
        return $this->hasOne(HelpRequest::class, 'slot_id');
    }

    /** shortcut: slots are India wall time, the app clock is UTC; fine until slots span other countries. */
    public function startsAt(): \Illuminate\Support\Carbon
    {
        return \Illuminate\Support\Carbon::parse($this->slot_date->format('Y-m-d') . ' ' . $this->slot_time, 'Asia/Kolkata');
    }

    public function label(): string
    {
        return $this->slot_date->format('D, j M Y') . ', ' . date('g:i A', strtotime($this->slot_time));
    }
}
