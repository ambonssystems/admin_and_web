<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Demo partner / store accounts that sign in with the fixed Test OTP code. Kept apart from real partners so counts and lists stay clean. */
class TestUser extends Model
{
    protected $guarded = [];

    protected $casts = ['is_enabled' => 'boolean'];
}
