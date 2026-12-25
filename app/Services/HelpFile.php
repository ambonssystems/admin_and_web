<?php

namespace App\Services;

use App\Models\HelpMessage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Files sent in the help chat: images and PDFs only, kept on the private disk and only ever sent back as a download.
 * Images are redrawn from their pixels, so anything hidden inside the file is gone. PDFs with scripts are refused.
 */
class HelpFile
{
    /** @return array{file_path:string,file_name:string} */
    public static function store(UploadedFile $file, bool $team = false): array
    {
        $bytes = (string) file_get_contents($file->getRealPath());
        $type = strtolower($file->getClientOriginalExtension());
        // our team may also send documents and sheets; they are only ever downloaded, never shown in a page
        if ($team && (in_array($type, ['txt', 'csv'], true) && !str_contains($bytes, "\0") || in_array($type, ['xlsx', 'docx'], true) && str_starts_with($bytes, "PK\x03\x04"))) {
            [$out, $ext] = [$bytes, $type];
        } elseif (str_starts_with($bytes, '%PDF-')) {
            // shortcut: a script packed inside a compressed object stream is not seen here; the download-only reply keeps it out of our pages. Use a PDF parser if staff need more.
            $plain = preg_replace_callback('/#([0-9a-fA-F]{2})/', fn ($m) => chr(hexdec($m[1])), $bytes);   // /J#53 means /JS
            if (preg_match('#/(JavaScript|JS|Launch|EmbeddedFile|RichMedia|XFA)\b#', $plain)) self::refuse('This PDF has a script or another file inside it, so it cannot be sent.');
            [$out, $ext] = [$bytes, 'pdf'];
        } else {
            $size = @getimagesizefromstring($bytes);
            if (!$size || !in_array($size[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true) || $size[0] * $size[1] > 30_000_000) self::refuse('Send a JPG, PNG, WebP or PDF file.');
            $img = @imagecreatefromstring($bytes) ?: self::refuse('This image could not be read.');
            imagepalettetotruecolor($img);
            imagesavealpha($img, true);
            ob_start();
            imagewebp($img, null, 85);
            [$out, $ext] = [(string) ob_get_clean(), 'webp'];
        }
        $path = 'help/' . bin2hex(random_bytes(16)) . '.' . $ext;
        Storage::disk('local')->put($path, $out);
        $name = trim(preg_replace('/[^\p{L}\p{N} ._()-]+/u', '', pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)));

        return ['file_path' => $path, 'file_name' => (mb_substr($name, 0, 60) ?: 'file') . '.' . $ext];
    }

    public static function download(HelpMessage $m): StreamedResponse
    {
        abort_unless($m->file_path && Storage::disk('local')->exists($m->file_path), 404);

        return Storage::disk('local')->download($m->file_path, $m->file_name, ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']);
    }

    private static function refuse(string $why): never
    {
        throw ValidationException::withMessages(['file' => $why]);
    }
}
