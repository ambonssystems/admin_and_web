<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmailMessage extends Model
{
    protected $fillable = [
        'folder',
        'from_name',
        'from_email',
        'to_email',
        'subject',
        'body_html',
        'is_read',
        'message_uid',
        'received_at',
    ];

    protected $casts = [
        'is_read' => 'boolean',
        'received_at' => 'datetime',
    ];
}

