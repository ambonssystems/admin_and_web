<?php

namespace Database\Seeders;

use App\Models\Partner;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Demo partner applications for checking the admin Partners tab.
 * Run:    php artisan db:seed --class=PartnerDemoSeeder   (re-running replaces the demo rows)
 * Remove: php artisan tinker --execute="Database\Seeders\PartnerDemoSeeder::remove();"
 */
class PartnerDemoSeeder extends Seeder
{
    private const PREFIX = 'demo-';

    public function run(): void
    {
        self::remove();

        $rows = [
            ['Rahul Sharma', '9811234567', 'Delhi', 'New Delhi', 15, true, 'pending', null, 1],
            ['Priya Nair', '9847012345', 'Kerala', 'Ernakulam', 25, true, 'approved', 'Documents verified. Welcome aboard!', 9],
            ['Amit Patel', '9825098765', 'Gujarat', 'Ahmedabad', 30, false, 'pending', null, 3],
            ['Sneha Reddy', '9848123456', 'Telangana', 'Hyderabad', 20, true, 'approved', 'Good coverage area.', 14],
            ['Mohammed Irfan', '9886011223', 'Karnataka', 'Bengaluru Urban', 40, false, 'rejected', 'ID photo is blurry. Please reapply with a clear copy.', 6],
            ['Gurpreet Singh', '9876543210', 'Punjab', 'Ludhiana', 50, true, 'pending', null, 0],
            ['Anjali Deshmukh', '9922334455', 'Maharashtra', 'Pune', 35, false, 'rejected', 'Name on ID does not match the application.', 20],
            ['Vikram Chauhan', '9414055667', 'Rajasthan', 'Jaipur', 60, false, 'approved', null, 28],
        ];

        foreach ($rows as $i => [$name, $mobile, $state, $district, $km, $hasDl, $status, $note, $daysAgo]) {
            $token = self::PREFIX . ($i + 1);
            $path = "partner-ids/{$token}.png";
            Storage::disk('local')->put($path, $this->placeholder($name, 'AADHAAR'));
            $selfiePath = "partner-ids/{$token}-selfie.png";
            Storage::disk('local')->put($selfiePath, $this->placeholder($name, 'SELFIE'));
            $backPath = "partner-ids/{$token}-aadhaar-back.png";
            Storage::disk('local')->put($backPath, $this->placeholder($name, 'AADHAAR BACK'));
            $lat = 12.9 + $i * 1.7; $lng = 74.8 + $i * 0.9;
            $dlPath = null; $dlBack = null;
            if ($hasDl) {
                $dlBack = "partner-ids/{$token}-dl-back.png";
                Storage::disk('local')->put($dlBack, $this->placeholder($name, 'DRIVING LICENCE BACK'));
                $dlPath = "partner-ids/{$token}-dl.png";
                Storage::disk('local')->put($dlPath, $this->placeholder($name, 'DRIVING LICENCE'));
            }

            $applied = now()->subDays($daysAgo)->subMinutes($i * 37);
            $partner = Partner::create([
                'public_token' => $token,
                'name' => $name,
                'mobile' => $mobile,
                'email' => 'demo' . ($i + 1) . '@example.com',
                'email_verified_at' => now(),
                'state' => $state,
                'district' => $district,
                'km_range' => $km,
                'id_type' => 'aadhaar',
                'id_file_path' => $path,
                'id_original_name' => 'aadhaar.png',
                'selfie_file_path' => $selfiePath,
                'latitude' => $lat, 'longitude' => $lng, 'loc_accuracy' => 18 + $i * 7, 'loc_at' => $applied,
                'selfie_lat' => $lat + 0.0004, 'selfie_lng' => $lng - 0.0003, 'selfie_accuracy' => 12 + $i * 5, 'selfie_at' => $applied->copy()->addMinutes(2),
                'aadhaar_back_path' => $backPath,
                'dl_back_path' => $dlBack,
                'dl_file_path' => $dlPath,
                'dl_original_name' => $dlPath ? 'dl.png' : null,
                'status' => $status,
                'admin_note' => $note,
                'reviewed_at' => $status === 'pending' ? null : $applied->copy()->addHours(5),
            ]);
            $partner->forceFill(['created_at' => $applied, 'updated_at' => $applied])->save();
        }
    }

    public static function remove(): void
    {
        Partner::where('public_token', 'like', self::PREFIX . '%')->get()->each(function (Partner $p) {
            Storage::disk('local')->delete(array_filter([$p->id_file_path, $p->aadhaar_back_path, $p->dl_file_path, $p->dl_back_path, $p->selfie_file_path]));
            $p->delete();
        });
    }

    /** Soft grey placeholder with a simple icon and label (clean, no pixel font). */
    private function placeholder(string $name, string $label): string
    {
        if (!function_exists('imagecreatetruecolor')) {
            return base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
        }
        $w = 480; $h = 360;
        $img = imagecreatetruecolor($w, $h);
        imageantialias($img, true);
        $bg = imagecolorallocate($img, 238, 240, 245);
        $ic = imagecolorallocate($img, 176, 182, 198);
        $tx = imagecolorallocate($img, 96, 104, 126);
        imagefill($img, 0, 0, $bg);
        $cx = $w / 2; $cy = 140;
        if ($label === 'SELFIE') {
            imagefilledellipse($img, $cx, $cy - 20, 90, 90, $ic);           // head
            imagefilledellipse($img, $cx, $cy + 80, 190, 130, $ic);          // shoulders
        } else {
            imagefilledrectangle($img, $cx - 110, $cy - 60, $cx + 110, $cy + 60, $ic); // card
            imagefilledellipse($img, $cx - 62, $cy - 8, 44, 44, $bg);
            imagefilledrectangle($img, $cx - 10, $cy - 32, $cx + 90, $cy - 22, $bg);
            imagefilledrectangle($img, $cx - 10, $cy - 6, $cx + 90, $cy + 4, $bg);
            imagefilledrectangle($img, $cx - 10, $cy + 20, $cx + 60, $cy + 30, $bg);
        }
        $font = 'C:/Windows/Fonts/segoeui.ttf';
        $text = ucwords(strtolower($label)) . ' · ' . $name;
        if (is_file($font)) {
            $box = imagettfbbox(16, 0, $font, $text);
            imagettftext($img, 16, 0, (int) (($w - ($box[2] - $box[0])) / 2), 300, $tx, $font, $text);
        }
        ob_start();
        imagepng($img);

        return ob_get_clean();
    }
}
