<?php

namespace App\Http\Controllers;

use App\Models\Feature;
use App\Models\Plan;
use App\Models\Store;
use App\Models\TestUser;
use App\Services\StoreLifecycle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The store owner's dashboard: free trial, build + preview, Go live (plan + payment), status. */
class StoreDashboardController extends Controller
{
    private function store(Request $r): ?Store
    {
        return Store::find($r->session()->get('store_id'));
    }

    public static function plansForView(): array
    {
        $features = Feature::orderBy('sort_order')->get();
        $plans = Plan::where('is_active', true)->where('product', 'medical-store')->orderBy('sort_order')->get();
        $maps = $plans->mapWithKeys(fn ($p) => [$p->id => $p->featureMap()])->all();

        return compact('plans', 'features', 'maps');
    }

    public function show(Request $request): View|RedirectResponse
    {
        $tu = TestUser::where('is_enabled', true)->where('type', 'store')->find($request->session()->get('test_user_id'));
        $s = $this->store($request);
        if (!$tu && !$s) return redirect()->route('partner.login');
        if (!$tu && !$s->setup_done_at) return redirect()->route('store.setup');   // every login lands here until the store is set up
        $p = $s ? $s->load(['plan', 'selectedPlan']) : null;

        return view('partner.store-dashboard', [
            'store' => $p, 'isTest' => (bool) $tu, 'testUser' => $tu, 'testPlan' => $tu?->plan_id ? Plan::find($tu->plan_id) : null,
            'name' => $tu ? $tu->name : $s->store_name, 'owner' => $tu ? $tu->name : $s->owner_name,
            'weeks' => $s ? StoreLifecycle::weeksLeft($s) : null,
            'pay' => StoreLifecycle::payInfo(),
            'trialPlan' => StoreLifecycle::trialPlan(),
            'domain' => config('app.store_domain', 'ambons.com'),
        ] + self::plansForView());
    }

    public function startTrial(Request $request): RedirectResponse
    {
        $s = $this->store($request);
        abort_unless($s, 403);
        $d = $request->validate(['drug_licence_no' => ['required', 'string', 'regex:/^[A-Za-z0-9\/\-. ]{5,40}$/'], 'subdomain' => ['required', 'string', 'regex:/^[a-z0-9](?:[a-z0-9-]{0,38}[a-z0-9])?$/i']]);
        $e = StoreLifecycle::startTrial($s, $d['drug_licence_no'], $d['subdomain']);

        return back()->with($e ? 'error' : 'notice', $e ?: 'Your free trial has started.')->withInput();
    }

    public function choosePlan(Request $request): RedirectResponse
    {
        $s = $this->store($request);
        abort_unless($s, 403);
        $plan = Plan::findOrFail((int) $request->input('plan_id'));
        $e = StoreLifecycle::choosePlan($s, $plan);

        return back()->with($e ? 'error' : 'notice', $e ?: 'Plan selected. Complete the payment below.');
    }
}
