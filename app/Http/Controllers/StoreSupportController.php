<?php

namespace App\Http\Controllers;

use App\Models\Store;
use App\Services\Support;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** The owner's side: allow or stop support access, see what was done, and the command buttons when Ambons turns them on. */
class StoreSupportController extends Controller
{
    private function store(Request $r): ?Store
    {
        return Store::find($r->session()->get('store_id'));
    }

    public function show(Request $request): View|RedirectResponse
    {
        $s = $this->store($request);
        if (!$s) return redirect()->route('store.dashboard');

        return view('partner.store-support', ['store' => $s, 'until' => Support::allowedUntil($s),
            'logs' => DB::table('support_logs')->where('store_id', $s->id)->latest('id')->limit(20)->get()]);
    }

    public function allow(Request $request): RedirectResponse
    {
        $s = $this->store($request);
        abort_unless($s, 403);
        $request->validate(['agree' => ['accepted']], ['agree.accepted' => 'Tick the box to give your permission.']);
        DB::table('support_grants')->insert(['store_id' => $s->id, 'consent' => Support::CONSENT, 'expires_at' => now()->addHours(Support::HOURS), 'created_at' => now(), 'updated_at' => now()]);
        Support::log($s, 'Store owner', 'Allowed support access for ' . Support::HOURS . ' hours');

        return back()->with('notice', 'Support can now open your panel for ' . Support::HOURS . ' hours.');
    }

    public function stop(Request $request): RedirectResponse
    {
        $s = $this->store($request);
        abort_unless($s, 403);
        DB::table('support_grants')->where('store_id', $s->id)->whereNull('revoked_at')->update(['revoked_at' => now(), 'updated_at' => now()]);
        Support::log($s, 'Store owner', 'Turned support access off');

        return back()->with('notice', 'Support access is off.');
    }

    public function run(Request $request): RedirectResponse
    {
        $s = $this->store($request);
        abort_unless($s && $s->terminal_on, 403);
        $command = $request->validate(['command' => ['required', 'string']])['command'];

        return back()->with('output', Support::run($s, $command, Support::who($request)));
    }
}
