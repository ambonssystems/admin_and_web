<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Partner extends Model
{
    protected $fillable = [
        'public_token', 'name', 'mobile', 'state', 'district', 'km_range',
        'id_type', 'id_file_path', 'id_original_name', 'dl_file_path', 'dl_original_name', 'aadhaar_back_path', 'dl_back_path', 'email', 'email_verified_at', 'seen_at', 'is_locked', 'lock_note', 'locked_at',
        'latitude', 'longitude', 'loc_accuracy', 'loc_at',
        'selfie_file_path', 'selfie_lat', 'selfie_lng', 'selfie_accuracy', 'selfie_at', 'status', 'admin_note', 'reviewed_at',
    ];

    protected $hidden = ['id_file_path', 'dl_file_path', 'selfie_file_path', 'aadhaar_back_path', 'dl_back_path'];

    protected $casts = ['reviewed_at' => 'datetime', 'loc_at' => 'datetime', 'selfie_at' => 'datetime', 'locked_at' => 'datetime', 'is_locked' => 'boolean'];

    public function idTypeLabel(): string
    {
        return $this->id_type === 'aadhaar' ? 'Aadhaar' : 'Driving Licence';
    }

    /** Public partner ID shown to the partner, e.g. AP-1023. */
    public function getCodeAttribute(): string
    {
        return 'AP-' . (1000 + $this->id);
    }
}
