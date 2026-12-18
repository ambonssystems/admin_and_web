<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomPage extends Model
{
    protected $guarded = [];

    protected $casts = [
        'show_in_footer' => 'boolean',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];
}

