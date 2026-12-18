<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteContent extends Model
{
    protected $guarded = [];

    protected $casts = [
        'seo' => 'array',
        'brand' => 'array',
        'theme' => 'array',
        'hero' => 'array',
        'marquee_fields' => 'array',
        'services_section' => 'array',
        'how_section' => 'array',
        'contact_section' => 'array',
        'footer_section' => 'array',
        'chat_section' => 'array',
    ];
}

