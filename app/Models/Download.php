<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A zip of a theme or code offered on the website. `downloads` is counted; `fake_downloads` is typed in the admin and never shown to visitors. */
class Download extends Model
{
    protected $guarded = [];

    protected $casts = ['is_enabled' => 'boolean', 'price' => 'float', 'downloads' => 'integer', 'fake_downloads' => 'integer'];
}
