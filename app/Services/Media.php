<?php

namespace App\Services;

use App\Models\MarketingSetting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Public site/admin assets (logos, favicon, banners, blog images, QR...) go to Cloudinary, set up in Admin > Brand > Cloudinary
 * (cloud name, API key, API secret encrypted in the DB, folder). Without a complete setup, or if Cloudinary fails, they are saved under
 * public/uploads as before. Uploads are always the original file: nothing is compressed or resized when uploading. Size and format are
 * adjusted only when showing (f_auto, q_auto, srcset).
 * Private files (ID documents, people's own photos) must never use this class: they stay on our server.
 */
class Media
{
    private const GROUP = 'cloudinary';

    /** Saved setup, secret decrypted. */
    public static function settings(): array
    {
        $secret = (string) MarketingSetting::getVal('cld_secret', '');
        try { $secret = $secret === '' ? '' : Crypt::decryptString($secret); } catch (\Throwable) { $secret = ''; }

        return [
            'cloud' => (string) MarketingSetting::getVal('cld_cloud', ''),
            'key' => (string) MarketingSetting::getVal('cld_key', ''),
            'secret' => $secret,
            'folder' => trim((string) MarketingSetting::getVal('cld_folder', 'ambons'), '/ '),
        ];
    }

    /** Saves the setup; an empty secret keeps the stored one. */
    public static function save(array $d): void
    {
        MarketingSetting::setVal('cld_cloud', trim($d['cloud']), true, self::GROUP);
        MarketingSetting::setVal('cld_key', trim($d['key']), true, self::GROUP);
        MarketingSetting::setVal('cld_folder', trim($d['folder'], '/ '), true, self::GROUP);
        if (trim((string) ($d['secret'] ?? '')) !== '') MarketingSetting::setVal('cld_secret', Crypt::encryptString(trim($d['secret'])), true, self::GROUP);
    }

    public static function enabled(): bool
    {
        $s = self::settings();

        return $s['cloud'] !== '' && $s['key'] !== '' && $s['secret'] !== '';
    }

    /** Asks Cloudinary whether these credentials work. [bool ok, string message] */
    public static function test(array $s): array
    {
        if ($s['cloud'] === '' || $s['key'] === '' || $s['secret'] === '') return [false, 'Enter cloud name, API key and API secret first.'];
        try {
            $r = Http::timeout(15)->withBasicAuth($s['key'], $s['secret'])->get('https://api.cloudinary.com/v1_1/' . rawurlencode($s['cloud']) . '/ping');
        } catch (\Throwable $e) {
            return [false, 'Could not reach Cloudinary. Check the internet connection.'];
        }
        if ($r->successful() && $r->json('status') === 'ok') return [true, 'Connected to Cloudinary (' . $s['cloud'] . ').'];

        return [false, $r->json('error.message') ?: 'Cloudinary refused these keys (HTTP ' . $r->status() . ').'];
    }

    /** Stores the file as it is and returns the URL to save: an https Cloudinary URL (f_auto,q_auto when $auto), or a local /uploads/... path. */
    public static function put(UploadedFile $file, string $folder, string $name, bool $auto = true): string
    {
        if (self::enabled()) {
            try {
                return self::cloudinary($file, $folder, $name, $auto, self::settings());
            } catch (\Throwable $e) {
                Log::error('Cloudinary upload failed, saved locally instead: ' . $e->getMessage());
            }
        }

        $dir = public_path('uploads/' . $folder);
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        $file->move($dir, $name);

        return '/uploads/' . $folder . '/' . $name;
    }

    private static function cloudinary(UploadedFile $file, string $folder, string $name, bool $auto, array $s): string
    {
        // No transformation, eager or resize parameter: Cloudinary keeps the original file.
        $params = ['folder' => ($s['folder'] !== '' ? $s['folder'] . '/' : '') . $folder, 'public_id' => pathinfo($name, PATHINFO_FILENAME), 'timestamp' => time()];
        ksort($params);
        $sig = sha1(urldecode(http_build_query($params)) . $s['secret']);

        $res = Http::timeout(60)->attach('file', file_get_contents($file->getRealPath()), $file->getClientOriginalName())
            ->post('https://api.cloudinary.com/v1_1/' . rawurlencode($s['cloud']) . '/auto/upload', $params + ['api_key' => $s['key'], 'signature' => $sig]);
        $url = $res->json('secure_url');
        if (!$res->successful() || !$url) throw new \RuntimeException('HTTP ' . $res->status() . ' ' . $res->json('error.message'));

        return $auto ? self::tf($url, 'f_auto,q_auto') : $url;
    }

    /** WebP quality for private images. 88 keeps small print on ID cards readable at full size while still saving a lot of space. */
    private const WEBP_QUALITY = 88;

    /**
     * People's photos and ID files: private disk (storage/app/private), never Cloudinary, never public/. Returns the path to save.
     * JPG/PNG/WebP images are saved as WebP at full pixel size (only re-encoded, never resized); PDFs and anything else are saved as they are.
     */
    public static function putPrivate(UploadedFile $file, string $dir, ?string $name = null): string
    {
        $name = $name ?: bin2hex(random_bytes(10)) . '.' . ($file->guessExtension() ?: $file->getClientOriginalExtension());
        $webp = self::toWebp($file->getRealPath());
        if ($webp !== null) {
            $path = $dir . '/' . pathinfo($name, PATHINFO_FILENAME) . '.webp';
            \Illuminate\Support\Facades\Storage::disk('local')->put($path, $webp);

            return $path;
        }

        return $file->storeAs($dir, $name, 'local');
    }

    /** WebP bytes for a JPG/PNG/WebP file, or null (not such an image, GD cannot do WebP, or WebP would not be smaller). */
    public static function toWebp(string $file): ?string
    {
        if (!function_exists('imagewebp') || !($info = @getimagesize($file)) || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) return null;
        $img = match ($info[2]) { IMAGETYPE_JPEG => @imagecreatefromjpeg($file), IMAGETYPE_PNG => @imagecreatefrompng($file), default => @imagecreatefromwebp($file) };
        if (!$img) return null;
        if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data') && ($o = (@exif_read_data($file)['Orientation'] ?? 1)) > 1) {
            $img = match ($o) { 3 => imagerotate($img, 180, 0), 6 => imagerotate($img, -90, 0), 8 => imagerotate($img, 90, 0), default => $img };   // phone photos: keep them upright
        }
        imagepalettetotruecolor($img);
        imagealphablending($img, false);
        imagesavealpha($img, true);
        ob_start();
        imagewebp($img, null, self::WEBP_QUALITY);
        $out = (string) ob_get_clean();
        imagedestroy($img);

        return $out !== '' && strlen($out) < filesize($file) ? $out : null;
    }

    public static function isCloud(?string $url): bool
    {
        return is_string($url) && str_starts_with($url, 'https://res.cloudinary.com/') && str_contains($url, '/upload/');
    }

    /** Puts a transformation right after /upload/. */
    public static function tf(string $url, string $t): string
    {
        return preg_replace('#/upload/(?:(?:f_auto|q_auto)[^/]*/)?#', '/upload/' . $t . '/', $url, 1);
    }

    /** The original, untransformed delivery URL (for emails: Outlook and some clients cannot show avif/webp). */
    public static function plain(string $url): string
    {
        return self::isCloud($url) ? preg_replace('#/upload/f_auto,q_auto[^/]*/#', '/upload/', $url, 1) : $url;
    }

    /** srcset for an image shown at a fixed height: 1x, 2x, 3x (never upscaled). Empty for local files. */
    public static function srcset(?string $url, int $height): string
    {
        if (!self::isCloud($url)) return '';

        return implode(', ', array_map(fn ($d) => self::tf($url, 'f_auto,q_auto,c_limit,h_' . ($height * $d)) . " {$d}x", [1, 2, 3]));
    }

    /** ' srcset="..."' attribute text, or ''. */
    public static function srcsetAttr(?string $url, int $height): string
    {
        $s = self::srcset($url, $height);

        return $s === '' ? '' : ' srcset="' . e($s) . '"';
    }
}
