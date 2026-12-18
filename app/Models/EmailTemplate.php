<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmailTemplate extends Model
{
    protected $guarded = [];

    protected $casts = [
        'include_header' => 'boolean',
        'include_signature' => 'boolean',
        'include_footer' => 'boolean',
    ];
}

