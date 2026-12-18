<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PseoPage extends Model
{
    protected $guarded = [];

    protected $casts = [
        'highlights' => 'array',
    ];
}

