<?php

namespace App\Http\Controllers;

use App\Models\AdminUser;
use App\Models\Review;
use App\Models\Store;
use App\Services\Tenancy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * People's photos live on the private disk, not under public/. This route is the only way to see them, and only where they belong:
 * pharmacist photo = on the store's public site while it is open (FSDA), to its owner, and to admins; review photo = the public reviews
 * marquee; admin photo = signed-in admins. Anything else is a 404.
 */
class PersonPhotoController extends Controller
{
    public function show(Request $request, string $kind, int $id): Response
    {
        $admin = (bool) $request->session()->get('ambons_admin_logged_in', false);
        $path = match ($kind) {
            'pharmacist' => ($s = Store::find($id)) && ($admin || $request->session()->get('store_id') === $s->id || (!$s->isClosed() && in_array($s->site_status, Tenancy::OPEN, true) && !$s->data_deleted_at)) ? $s->getRawOriginal('pharmacist_photo') : null,
            'review' => ($r = Review::find($id)) && ($admin || $r->is_active) ? $r->getRawOriginal('avatar_path') : null,
            'admin' => $admin && ($a = AdminUser::find($id)) ? $a->getRawOriginal('avatar_path') : null,
            default => null,
        };
        abort_unless($path && !str_starts_with($path, '/') && !str_contains($path, '..') && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, [
            'X-Content-Type-Options' => 'nosniff', 'X-Robots-Tag' => 'noindex',
            'Cache-Control' => $kind === 'admin' ? 'private, no-store' : 'public, max-age=86400',
        ]);
    }
}
