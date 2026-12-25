<?php

namespace App\Http\Controllers;

use App\Models\Store;
use App\Services\Support;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** The owner's side: the command buttons when Ambons turns them on, and what was done. Permission is asked and given in the help chat. */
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

        return view('partner.store-support', ['store' => $s,
            'logs' => DB::table('support_logs')->where('store_id', $s->id)->latest('id')->limit(20)->get()]);
    }

    public function run(Request $request): RedirectResponse
    {
        $s = $this->store($request);
        abort_unless($s && $s->terminal_on, 403);
        $command = $request->validate(['command' => ['required', 'string']])['command'];

        return back()->with('output', Support::run($s, $command, Support::who($request)));
    }
}
