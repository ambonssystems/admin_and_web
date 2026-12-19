<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Partner extends Model
{
    protected $fillable = [
        'public_token', 'name', 'mobile', 'state', 'district', 'km_range',
        'id_type', 'id_file_path', 'id_original_name', 'status', 'admin_note', 'reviewed_at',
    ];

    protected $hidden = ['id_file_path'];

    protected $casts = ['reviewed_at' => 'datetime'];

    public function idTypeLabel(): string
    {
        return $this->id_type === 'aadhaar' ? 'Aadhaar' : 'Driving Licence';
    }
}
