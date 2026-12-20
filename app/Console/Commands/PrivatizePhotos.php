<?php

namespace App\Console\Commands;

use App\Models\AdminUser;
use App\Models\Review;
use App\Models\Store;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/** Moves people's photos from public/uploads to the private disk and fixes the database paths. Moves only, deletes nothing. Safe to run again. */
class PrivatizePhotos extends Command
{
    protected $signature = 'photos:privatize {--dry : only list what would move}';
    protected $description = "Move people's photos (pharmacist, reviewer, admin) out of public/uploads into private storage";

    private int $moved = 0;

    public function handle(): int
    {
        foreach ([[Store::class, 'pharmacist_photo', 'pharmacist'], [Review::class, 'avatar_path', 'reviews'], [AdminUser::class, 'avatar_path', 'admin']] as [$model, $col, $dir]) {
            foreach ($model::query()->get() as $row) {
                $raw = (string) $row->getRawOriginal($col);
                if ($raw === '' || !str_starts_with($raw, '/uploads/')) continue;
                $new = $this->move($raw, 'people/' . $dir);
                if ($new && !$this->option('dry')) $row->forceFill([$col => $new])->saveQuietly();
            }
        }
        // Files no row points to any more (older versions, test leftovers): moved too so nothing stays public, still not deleted.
        foreach (['admin' => 'admin', 'avatars' => 'reviews'] as $pub => $dir) {
            foreach (glob(public_path("uploads/$pub/*")) ?: [] as $f) $this->move('/uploads/' . $pub . '/' . basename($f), 'people/old-' . $dir);
        }
        foreach (glob(public_path('uploads/stores/*/pharmacist-*')) ?: [] as $f) $this->move(str_replace(public_path(), '', $f), 'people/old-pharmacist');
        $this->info(($this->option('dry') ? 'Would move ' : 'Moved ') . $this->moved . ' file(s).');

        return self::SUCCESS;
    }

    private function move(string $publicPath, string $dir): ?string
    {
        $src = public_path(ltrim(str_replace('\\', '/', $publicPath), '/'));
        if (!is_file($src)) return null;
        $name = basename($src);
        $dest = $dir . '/' . $name;
        if (Storage::disk('local')->exists($dest) && Storage::disk('local')->size($dest) !== filesize($src)) $dest = $dir . '/' . uniqid() . '-' . $name;
        $this->moved++;
        if ($this->option('dry')) return $dest;
        Storage::disk('local')->put($dest, file_get_contents($src));
        if (Storage::disk('local')->size($dest) !== filesize($src)) { $this->error("Copy check failed, left in place: $publicPath"); return null; }
        @unlink($src);   // only after the copy is verified (a move, not a delete)

        return $dest;
    }
}
