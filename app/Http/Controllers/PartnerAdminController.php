<?php

namespace App\Http\Controllers;

use App\Models\AdminUser;
use App\Models\Partner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Admin review of partner applications. Uses the existing admin session flag. */
class PartnerAdminController extends Controller
{
    private function guard(Request $request): ?RedirectResponse
    {
        return $request->session()->get('ambons_admin_logged_in', false)
            ? null
            : redirect('/admin');
    }

    public function index(Request $request)
    {
        if ($r = $this->guard($request)) return $r;

        $status = in_array($request->query('status'), ['pending', 'approved', 'rejected'], true)
            ? $request->query('status') : null;

        $partners = Partner::query()
            ->when($status, fn ($q) => $q->where('status', $status))
            ->latest()->paginate(20)->withQueryString();

        return view('admin.partners.index', [
            'partners' => $partners,
            'status' => $status,
            'counts' => Partner::selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status'),
            'adminUser' => AdminUser::find($request->session()->get('ambons_admin_id')),
        ]);
    }

    public function show(Request $request, Partner $partner)
    {
        if ($r = $this->guard($request)) return $r;

        return view('admin.partners.show', ['partner' => $partner]);
    }

    public function idFile(Request $request, Partner $partner): StreamedResponse|RedirectResponse
    {
        if ($r = $this->guard($request)) return $r;

        $disk = Storage::disk('local');
        abort_unless($disk->exists($partner->id_file_path), 404);

        $ext = strtolower(pathinfo($partner->id_file_path, PATHINFO_EXTENSION));
        $mime = ['pdf' => 'application/pdf', 'png' => 'image/png'][$ext] ?? 'image/jpeg';

        return $disk->response($partner->id_file_path, 'partner-' . $partner->id . '.' . $ext, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="partner-' . $partner->id . '.' . $ext . '"',
            'Cache-Control' => 'private, no-store',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }

    public function decide(Request $request, Partner $partner, string $decision): RedirectResponse
    {
        if ($r = $this->guard($request)) return $r;
        abort_unless(in_array($decision, ['approve', 'reject'], true), 404);

        $data = $request->validate(['admin_note' => ['nullable', 'string', 'max:1000']]);

        $partner->update([
            'status' => $decision === 'approve' ? 'approved' : 'rejected',
            'admin_note' => trim((string) ($data['admin_note'] ?? '')) ?: null,
            'reviewed_at' => now(),
        ]);

        return redirect()->route('admin.partners.show', $partner)
            ->with('flash', 'Application ' . $partner->status . '.');
    }
}
