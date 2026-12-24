<?php

namespace App\Services;

use App\Models\Store;
use App\Models\StoreBill;
use App\Models\StorePayment;
use App\Models\StoreProduct;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

/**
 * A copy of a closed website, kept in private storage under deleted-websites/. It is a copy: the store keeps its own data and files,
 * so paying again brings the site back. Pictures on Cloudinary stay there; store.json holds their addresses.
 */
class SiteArchive
{
    public static function make(Store $s): ?string
    {
        $disk = Storage::disk('local');
        $disk->makeDirectory('deleted-websites');
        $rel = 'deleted-websites/' . preg_replace('/[^a-z0-9-]/', '', (string) $s->subdomain) . '-' . $s->id . '-' . now()->format('Y-m-d-His') . '.zip';
        $zip = new ZipArchive;
        if ($zip->open($disk->path($rel), ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) return null;

        $zip->addFromString('store.json', json_encode([
            'store' => $s->attributesToArray(), 'medicines' => StoreProduct::where('store_id', $s->id)->get(),
            'bills' => StoreBill::where('store_id', $s->id)->get(), 'payments' => StorePayment::where('store_id', $s->id)->get(),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        foreach (glob(public_path('uploads/stores/' . $s->id) . '/*') ?: [] as $f) if (is_file($f)) $zip->addFile($f, 'public/' . basename($f));
        $private = array_merge($disk->allFiles('licences/' . $s->id), $disk->allFiles('payments/' . $s->id),
            array_filter($disk->files('people/pharmacist'), fn ($f) => str_starts_with(basename($f), $s->id . '-')));
        // files the row itself points at, wherever they are
        $row = $s->getAttributes();
        array_walk_recursive($row, function ($v) use (&$private, $disk) {
            foreach (is_string($v) && str_starts_with($v, '[') ? (array) json_decode($v, true) : [$v] as $p) {
                foreach (is_array($p) ? $p : [$p] as $x) {
                    if (is_string($x) && preg_match('#^(licences|people)/[A-Za-z0-9_./-]+$#', $x) && !str_contains($x, '..') && $disk->exists($x)) $private[] = $x;
                }
            }
        });
        foreach (array_unique($private) as $f) $zip->addFile($disk->path($f), 'private/' . $f);

        return $zip->close() ? $rel : null;
    }
}
