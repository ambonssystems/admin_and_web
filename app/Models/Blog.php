<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Blog extends Model
{
    protected $guarded = [];

    protected $casts = [
        'faq_json' => 'array',
        'published_at' => 'datetime',
    ];
}

