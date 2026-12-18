<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WhatsappTemplate extends Model
{
    protected $guarded = [];

    protected $casts = [
        'click_count' => 'integer',
    ];
}

