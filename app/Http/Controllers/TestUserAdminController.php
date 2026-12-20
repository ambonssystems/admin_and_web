<?php

namespace App\Http\Controllers;

use App\Models\TestUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Demo partner / store accounts for the Test OTP code. They live in their own table, so real partner lists and counts never include them. */
class TestUserAdminController extends Controller
{
    private function unauth(Request $r): ?JsonResponse
    {
        return $r->session()->get('ambons_admin_logged_in', false) ? null : response()->json(['message' => 'Unauthenticated'], 401);
    }

    private function rules(?TestUser $u = null): array
    {
        return [
            'name' => ['required', 'string', 'max:120', new \App\Rules\Plain('name')],
            'email' => ['nullable', 'email', 'max:190', Rule::unique('test_users', 'email')->ignore($u?->id), Rule::unique('partners', 'email')],
            'mobile' => ['nullable', 'regex:/^[6-9][0-9]{9}$/', Rule::unique('test_users', 'mobile')->ignore($u?->id), Rule::unique('partners', 'mobile')],
            'type' => ['required', 'in:partner,store'],
            'status' => ['required', 'in:approved,pending,rejected,locked'],
        ];
    }

    private function check(array $d): ?JsonResponse
    {
        return empty($d['email']) && empty($d['mobile']) ? response()->json(['message' => 'Enter an email or a mobile number.', 'errors' => ['email' => ['Enter an email or a mobile number.']]], 422) : null;
    }

    public function index(Request $request): JsonResponse
    {
        if ($r = $this->unauth($request)) return $r;
        \App\Services\PlanTestUsers::sync();

        return response()->json(['users' => \App\Services\PlanTestUsers::ordered()]);
    }

    public function store(Request $request): JsonResponse
    {
        if ($r = $this->unauth($request)) return $r;
        $d = $request->validate($this->rules(), ['mobile.regex' => 'Enter a valid 10-digit mobile number.', 'email.unique' => 'This email is already used.', 'mobile.unique' => 'This mobile is already used.']);
        if ($e = $this->check($d)) return $e;
        $d['email'] = isset($d['email']) ? strtolower($d['email']) : null;

        return response()->json(['user' => TestUser::create($d)], 201);
    }

    public function update(Request $request, TestUser $testUser): JsonResponse
    {
        if ($r = $this->unauth($request)) return $r;
        if ($request->has('is_enabled') && count($request->all()) === 1) {
            $testUser->update(['is_enabled' => $request->boolean('is_enabled')]);

            return response()->json(['user' => $testUser]);
        }
        $d = $request->validate($this->rules($testUser), ['mobile.regex' => 'Enter a valid 10-digit mobile number.']);
        if ($e = $this->check($d)) return $e;
        $d['email'] = isset($d['email']) ? strtolower($d['email']) : null;
        $testUser->update($d);

        return response()->json(['user' => $testUser]);
    }

    public function destroy(Request $request, TestUser $testUser): JsonResponse
    {
        if ($r = $this->unauth($request)) return $r;
        $testUser->delete();

        return response()->json(['ok' => true]);
    }
}
