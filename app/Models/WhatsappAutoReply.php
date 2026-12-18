<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WhatsappAutoReply extends Model
{
    protected $fillable = [
        'keyword',
        'reply_text',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];
}

