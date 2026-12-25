<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A support employee. "technical" may also run the terminal commands. Not an admin: signs in at /support only. */
class SupportStaff extends Model
{
    public const TYPES = ['support', 'technical'];

    protected $table = 'support_staff';

    protected $guarded = [];

    protected $casts = ['is_active' => 'boolean'];
}
