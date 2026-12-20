<?php

namespace App\Models;

use App\Models\Concerns\PrivatePhoto;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    use PrivatePhoto;

    protected $guarded = [];

    protected function avatarPath(): Attribute
    {
        return Attribute::get(fn () => $this->photoUrl('avatar_path', 'review'));
    }


    protected $casts = [
        'rating' => 'integer',
        'is_active' => 'boolean',
    ];
}

