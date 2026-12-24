<?php

namespace App\Http\Controllers;

use App\Models\Store;
use App\Models\StoreQr;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

/** Public /q/{code}: counts the scan, then opens the store site. Admin: list QRs, switch them on or off. */
class StoreQrController extends Controller
{
    public function scan(Request $request, string $code)
    {
        $qr = StoreQr::where('code', $code)->with('store')->first();
        $s = $qr?->store;
        if (!$qr || !$qr->is_active || !$s || !$s->subdomain || $s->is_demo) {
            return response('This QR code is not active.', 404);   // same answer for unknown and switched-off codes
        }
        DB::transaction(function () use ($qr, $request) {
            $qr->increment('scans');
            $qr->update(['last_scan_at' => now()]);
            DB::table('store_qr_scans')->insert(['store_qr_id' => $qr->id, 'visitor' => substr(hash_hmac('sha256', $request->ip() . '|' . $request->userAgent(), (string) config('app.key')), 0, 16), 'created_at' => now()]);
        });

        return redirect()->away(\App\Services\Tenancy::url($s) . '?utm_source=qr&utm_medium=stand&utm_campaign=' . $qr->code);
    }

    public function index(): JsonResponse
    {
        return response()->json(['qrs' => $this->rows()]);
    }

    public function create(Request $request): JsonResponse
    {
        $d = $request->validate(['store_id' => ['required', 'integer', 'exists:stores,id']]);
        $s = Store::where('is_demo', false)->findOrFail($d['store_id']);
        abort_unless($s->plan_id && $s->can('qr_tracking'), 422, 'This store\'s plan has no QR.');
        StoreQr::make($s);

        return response()->json(['message' => 'QR added.', 'qrs' => $this->rows()], 201);
    }

    public function setActive(Request $request, StoreQr $qr): JsonResponse
    {
        $qr->update(['is_active' => $request->validate(['is_active' => ['required', 'boolean']])['is_active']]);

        return response()->json(['message' => $qr->is_active ? 'QR is active.' : 'QR is off. Scans now show "not active".', 'qrs' => $this->rows()]);
    }

    private function rows()
    {
        $week = DB::table('store_qr_scans')->where('created_at', '>=', now()->subDays(7))->selectRaw('store_qr_id, count(*) c')->groupBy('store_qr_id')->pluck('c', 'store_qr_id');

        return StoreQr::with('store:id,store_name,subdomain')->whereHas('store', fn ($q) => $q->where('is_demo', false))->orderByDesc('id')->limit(300)->get()->map(fn (StoreQr $q) => [
            'id' => $q->id, 'store' => $q->store->store_name, 'subdomain' => $q->store->subdomain, 'code' => $q->code, 'link' => $q->link(),
            'is_active' => $q->is_active, 'scans' => $q->scans, 'scans_7d' => (int) ($week[$q->id] ?? 0), 'last_scan_at' => $q->last_scan_at?->toIso8601String(),
        ]);
    }
}
