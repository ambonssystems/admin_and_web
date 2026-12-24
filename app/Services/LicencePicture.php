<?php

namespace App\Services;

use App\Models\Store;
use Illuminate\Support\Facades\Storage;

/** Licence pictures a store chose to show: always watermarked, never the original file. No website can stop screenshots; the mark is the protection. */
class LicencePicture
{
    public const KINDS = ['drug' => ['drug_licence_doc', 'Drug licence'], 'pharmacy' => ['pharmacy_licence_doc', 'Pharmacist certificate']];

    /** The saved file for 'drug', 'pharmacy' (main pharmacist) or 'p-<id>' (another pharmacist). */
    public static function path(Store $s, string $kind): ?string
    {
        if (isset(self::KINDS[$kind])) return $s->{self::KINDS[$kind][0]};
        $p = collect($s->more_pharmacists ?? [])->firstWhere('id', substr($kind, 2));

        return $p['certificate'] ?? null;
    }

    public static function watermarked(Store $s, string $kind): ?string
    {
        $path = self::path($s, $kind);
        if (!$path || !Storage::disk('local')->exists($path) || !($img = @imagecreatefromstring(Storage::disk('local')->get($path)))) return null;
        if (imagesx($img) > 1200) $img = imagescale($img, 1200);
        imagepalettetotruecolor($img);
        imagealphablending($img, true);
        [$w, $h] = [imagesx($img), imagesy($img)];

        $text = 'Only for ' . (preg_replace('/[^\x20-\x7E]/', '', $s->store_name) ?: 'this store') . ' website';
        $mark = imagecreatetruecolor(strlen($text) * 9 + 8, 18);
        imagealphablending($mark, false);
        imagesavealpha($mark, true);
        imagefill($mark, 0, 0, imagecolorallocatealpha($mark, 0, 0, 0, 127));
        imagestring($mark, 5, 5, 2, $text, imagecolorallocatealpha($mark, 255, 255, 255, 60));
        imagestring($mark, 5, 4, 1, $text, imagecolorallocatealpha($mark, 120, 0, 0, 60));
        $mw = (int) ($w * 0.7);
        $mh = max(14, (int) ($mw * 18 / imagesx($mark)));
        for ($y = (int) ($mh / 2), $i = 0; $y < $h; $y += $mh * 3, $i++) {
            imagecopyresampled($img, $mark, $i % 2 ? $w - $mw : 0, $y, 0, 0, $mw, $mh, imagesx($mark), 18);
        }
        ob_start();
        imagejpeg($img, null, 80);

        return (string) ob_get_clean();
    }

    private static function sign(Store $s, string $kind, int $exp, string $what): string
    {
        return hash_hmac('sha256', $what . '|' . $s->id . '|' . $kind . '|' . $exp, (string) config('app.key'), true);
    }

    /** [ticket, key] for one picture, good for 15 minutes; both are written into the store page. */
    public static function ticket(Store $s, string $kind): array
    {
        $exp = now()->addMinutes(15)->timestamp;

        return [$exp . '.' . bin2hex(self::sign($s, $kind, $exp, 'ticket')), base64_encode(self::sign($s, $kind, $exp, 'key'))];
    }

    /** The picture scrambled (AES-GCM) so a copied link or a bot gets no image; null when the ticket is wrong or old. */
    public static function sealed(Store $s, string $kind, string $ticket): ?string
    {
        [$exp, $sig] = array_pad(explode('.', $ticket, 2), 2, '');
        $exp = (int) $exp;
        if ($exp < now()->timestamp || !hash_equals(bin2hex(self::sign($s, $kind, $exp, 'ticket')), $sig) || !($jpg = self::watermarked($s, $kind))) return null;
        $iv = random_bytes(12);
        $out = openssl_encrypt($jpg, 'aes-256-gcm', self::sign($s, $kind, $exp, 'key'), OPENSSL_RAW_DATA, $iv, $tag);

        return $iv . $out . $tag;
    }
}
