<?php

namespace App\Http\Controllers;

use App\Models\SupportStaff;
use App\Services\PartnerOtp;
use App\Services\Support;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Support staff sign in at /support with an emailed code. Their list is kept by the admin in Customer Help. */
class SupportController extends Controller
{
    public function page(Request $request): View
    {
        return view('support.index', ['staff' => Support::staff($request), 'otp' => PartnerOtp::settings()]);
    }

    public function code(Request $request): JsonResponse
    {
        $email = strtolower(trim($request->validate(['email' => ['required', 'email', 'max:190']])['email']));
        $s = SupportStaff::where('email', $email)->where('is_active', true)->first();
        if (!$s) return response()->json(['message' => 'This email is not on the support team.'], 403);
        $r = PartnerOtp::issue('support', $s->email, 'staff:' . $s->id, $request->ip(), $s->name);
        if (isset($r['error'])) return response()->json(['message' => $r['error']], 429);

        return response()->json($r);
    }

    public function verify(Request $request): JsonResponse
    {
        $d = $request->validate(['token' => ['required', 'string', 'max:64'], 'code' => ['required', 'string', 'max:10']]);
        $r = PartnerOtp::verify($d['token'], 'support', $d['code']);
        if (!$r['ok']) return response()->json(['message' => $r['error']], 422);
        $s = SupportStaff::where('is_active', true)->find((int) substr((string) $r['mobile'], 6));
        if (!$s) return response()->json(['message' => 'This account is turned off.'], 403);
        DB::table('partner_otps')->where('token', $d['token'])->update(['consumed_at' => now()]);
        $request->session()->regenerate();
        $request->session()->forget(['partner_id', 'store_id', 'test_user_id', 'support_store']);
        $request->session()->put('staff_id', $s->id);

        return response()->json(['redirect' => '/support']);
    }

    public function logout(Request $request): RedirectResponse
    {
        if ($request->session()->has('support_store')) $request->session()->forget(['store_id', 'support_store']);
        $request->session()->forget('staff_id');

        return redirect('/support');
    }

    // --- the admin's list of support staff (routes are admin only) ---

    public function index(): JsonResponse
    {
        return response()->json(['staff' => SupportStaff::orderBy('name')->get(['id', 'name', 'email', 'type', 'is_active'])]);
    }

    public function save(Request $request, ?SupportStaff $staff = null): JsonResponse
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);
        $d = $request->validate([
            'name' => ['required', 'string', 'max:120', new \App\Rules\Plain('name')],
            'email' => ['required', 'email', 'max:190', \Illuminate\Validation\Rule::unique('support_staff', 'email')->ignore($staff?->id)],
            'type' => ['required', \Illuminate\Validation\Rule::in(SupportStaff::TYPES)],
            'is_active' => ['required', 'boolean'],
        ]);
        $staff ? $staff->update($d) : SupportStaff::create($d);

        return $this->index();
    }

    public function destroy(SupportStaff $staff): JsonResponse
    {
        $staff->delete();

        return $this->index();
    }
}
