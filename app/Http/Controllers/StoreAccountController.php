<?php

namespace App\Http\Controllers;

use App\Models\Store;
use App\Services\StoreAuth;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/** The owner's password, 2FA choice and mobile status. */
class StoreAccountController extends Controller
{
    private function store(Request $r): ?Store
    {
        return Store::find($r->session()->get('store_id'));
    }

    /** Logged in with an email code just now (first time or forgot password): the old password is not asked. */
    private function byCode(Request $r, Store $s): bool
    {
        return (int) $r->session()->get('otp_login') === $s->id;
    }

    public function show(Request $request): View|RedirectResponse
    {
        $s = $this->store($request);
        if (!$s) return redirect()->route('store.dashboard');

        return view('partner.store-account', ['store' => $s, 'askCurrent' => $s->password && !$this->byCode($request, $s)]);
    }

    public function password(Request $request): RedirectResponse
    {
        $s = $this->store($request);
        abort_unless($s, 403);
        $reset = $s->password && $this->byCode($request, $s);
        $request->validate([
            'current' => $s->password && !$reset ? ['required', fn ($a, $v, $fail) => Hash::check($v, $s->password) || $fail('The current password is wrong.')] : ['nullable'],
            'password' => ['required', 'confirmed', 'max:100', Password::min(8)->letters()->numbers()],
        ], ['current.required' => 'Enter your current password.', 'password.confirmed' => 'The two passwords do not match.']);
        $s->forceFill(['password' => Hash::make($request->input('password'))])->save();
        StoreAuth::log($request, $s->id, $reset ? 'reset' : 'password_set');
        $request->session()->forget('otp_login');

        return back()->with('notice', 'Password saved. Use it the next time you log in.');
    }

    public function twoFactor(Request $request): RedirectResponse
    {
        $s = $this->store($request);
        abort_unless($s && $s->password, 403);
        $s->forceFill(['two_factor' => $request->boolean('on')])->save();

        return back()->with('notice', $s->two_factor ? 'Two step login is on.' : 'Two step login is off.');
    }
}
