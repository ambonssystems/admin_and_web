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
        if ($request->boolean('skip')) $request->session()->put('setup_skipped', true);   // Skip on First Time Setup: asked again at the next login
        if (!$tu && !$s->setup_done_at && !$request->session()->get('setup_skipped')) return redirect()->route('store.setup');   // every login lands here until the store is set up
        if ($s) StoreLifecycle::expire($s);
        $p = $s ? $s->load(['plan', 'selectedPlan']) : null;

        return view('partner.store-dashboard', [
            'pos' => $s && \App\Services\Entitlements::can($s, 'stock_manual') ? StorePosController::summary($s) : null,
            'store' => $p, 'isTest' => (bool) $tu, 'testUser' => $tu, 'testPlan' => $tu?->plan_id ? Plan::find($tu->plan_id) : null,
            'name' => $tu ? $tu->name : $s->store_name, 'owner' => $tu ? $tu->name : $s->owner_name,
            'weeks' => $s ? StoreLifecycle::weeksLeft($s) : null,
            'pay' => StoreLifecycle::payInfo(),
            'trialPlan' => StoreLifecycle::trialPlan(),
            'views' => $s ? \Illuminate\Support\Facades\DB::table('licence_views')->where('store_id', $s->id)->latest('id')->limit(50)->get() : collect(),
            'domain' => config('app.store_domain', 'ambons.com'),
        ] + self::plansForView());
    }

    public function startTrial(Request $request): RedirectResponse
    {
        $s = $this->store($request);
        abort_unless($s, 403);
        if (is_string($v = $request->input('drug_licence_no'))) $request->merge(['drug_licence_no' => strtoupper(preg_replace('/\s+/', '', $v))]);
        $d = $request->validate(['drug_licence_no' => ['required', 'string', 'min:5', 'max:40', 'regex:/' . \App\Models\Store::LICENCE_REGEX . '/'], 'subdomain' => ['required', 'string', 'regex:/^[a-z0-9](?:[a-z0-9-]{0,38}[a-z0-9])?$/i']]);
        $e = StoreLifecycle::startTrial($s, $d['drug_licence_no'], $d['subdomain']);

        return back()->with($e ? 'error' : 'notice', $e ?: 'Your free trial has started.')->withInput();
    }

    /** What the website's chip says, and whether it shows at all. */
    public function siteExtras(Request $request): RedirectResponse
    {
        $s = $this->store($request);
        abort_unless($s, 403);
        $d = $request->validate(['site_chip' => ['nullable', 'boolean'], 'inspected_on' => ['nullable', 'date', 'before_or_equal:today'],
            'inspected_by' => ['nullable', 'string', 'max:120', new \App\Rules\Plain('text')]],
            ['inspected_on.before_or_equal' => 'The inspection date cannot be in the future.']);
        $s->forceFill(['site_chip' => !empty($d['site_chip']), 'inspected_on' => $d['inspected_on'] ?? null, 'inspected_by' => $d['inspected_by'] ?? null])->save();

        return back()->with('notice', 'Website details saved.');
    }

    /** The owner's own word in place of "admin" in <store address>/admin. */
    public function adminAddress(Request $request): RedirectResponse
    {
        $s = $this->store($request);
        abort_unless($s, 403);
        $request->merge(['admin_slug' => strtolower(trim((string) $request->input('admin_slug')))]);
        $d = $request->validate(['admin_slug' => ['nullable', 'string', 'regex:/^[a-z0-9](?:[a-z0-9-]{1,28})[a-z0-9]$/', \Illuminate\Validation\Rule::notIn(Store::ADMIN_SLUG_TAKEN)]],
            ['admin_slug.regex' => 'Use 3 to 30 small letters, numbers or hyphens.', 'admin_slug.not_in' => 'That word is used by your website. Choose another.']);
        $s->update(['admin_slug' => ($d['admin_slug'] ?: null) === 'admin' ? null : ($d['admin_slug'] ?: null)]);

        return back()->with('notice', 'Your admin address is now ' . preg_replace('#^https?://#', '', $s->adminUrl()));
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
