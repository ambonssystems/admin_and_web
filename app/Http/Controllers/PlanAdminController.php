<?php

namespace App\Http\Controllers;

use App\Models\Feature;
use App\Models\MarketingSetting;
use App\Models\Plan;
use App\Models\PlanFeature;
use App\Models\Store;
use App\Services\StoreLifecycle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Admin > Plans: plans, the features registry, manual payment details and the store go-live queue. */
class PlanAdminController extends Controller
{
    private function overview(): array
    {
        \App\Services\PlanTestUsers::sync();
        \App\Services\DemoStore::sync();
        $features = Feature::orderBy('sort_order')->get();
        $plans = Plan::orderBy('sort_order')->orderBy('id')->get()->map(function (Plan $p) {
            $a = $p->toArray();
            $a['features'] = $p->featureMap();
            $a['stores'] = Store::where('is_demo', false)->where('plan_id', $p->id)->count();

            return $a;
        });
        $stores = Store::where('is_demo', false)->with(['plan:id,name,is_trial,price', 'selectedPlan:id,name,price,setup_fee,is_trial'])->orderByDesc('id')->limit(200)->get()->map(fn (Store $s) => $s->toArray() + [
            'code' => $s->code, 'product_name' => \Illuminate\Support\Facades\DB::table('demo_products')->where('slug', $s->product)->value('name'), 'weeks_left' => StoreLifecycle::weeksLeft($s),
        ]);

        $payments = \App\Models\StorePayment::with('store:id,store_name,mobile')->orderByRaw("status = 'pending' desc")->latest('updated_at')->limit(100)->get()->map(fn ($p) => $p->toArray() + [
            'item' => $p->kind === 'plan' ? Plan::find($p->item_id)?->name : \App\Models\DemoTheme::find($p->item_id)?->name, 'has_screenshot' => (bool) $p->screenshot,
        ]);

        return ['plans' => $plans, 'features' => $features, 'stores' => $stores, 'payments' => $payments,
            'payment' => ['upi' => MarketingSetting::getVal('pay_upi_id', ''), 'note' => MarketingSetting::getVal('pay_note', ''), 'qr' => MarketingSetting::getVal('pay_qr', '')]];
    }

    public function index(): JsonResponse
    {
        return response()->json($this->overview());
    }

    private function savePlan(Plan $plan, Request $request): void
    {
        $d = $request->validate([
            'name' => ['required', 'string', 'max:120', new \App\Rules\Plain('title')], 'product' => ['required', 'string', 'max:40', 'regex:/^[a-z0-9_-]+$/'],
            'price' => ['required', 'numeric', 'min:0', 'max:9999999'], 'billing' => ['required', 'in:monthly,yearly'],
            'setup_fee' => ['nullable', 'numeric', 'min:0', 'max:9999999'], 'trial_weeks' => ['nullable', 'integer', 'min:0', 'max:52'], 'trial_days' => ['nullable', 'integer', 'min:0', 'max:30'], 'trial_hours' => ['nullable', 'integer', 'min:0', 'max:23'],
            'is_trial' => ['boolean'], 'is_active' => ['boolean'], 'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'], 'badge' => ['nullable', 'string', 'max:40', new \App\Rules\Plain('title')],
            'level' => ['nullable', 'integer', 'min:0', 'max:9'], 'notice_hours' => ['nullable', 'integer', 'min:0', 'max:8784'], 'contact_only' => ['boolean'],
            'features' => ['array'], 'features.*.enabled' => ['boolean'], 'features.*.limit' => ['nullable', 'integer', 'min:0', 'max:100000000'],
        ]);
        $isTrial = (bool) ($d['is_trial'] ?? false);
        if ($isTrial && !(int) ($d['trial_weeks'] ?? 0) && !(int) ($d['trial_days'] ?? 0) && !(int) ($d['trial_hours'] ?? 0)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['trial_weeks' => 'A free trial must last at least 1 hour.']);
        }
        $contact = !$isTrial && (bool) ($d['contact_only'] ?? false);   // custom plan: no price
        // The notice cannot start before the plan itself does.
        $length = $isTrial ? (int) ($d['trial_weeks'] ?? 0) * 168 + (int) ($d['trial_days'] ?? 0) * 24 + (int) ($d['trial_hours'] ?? 0) : ($d['billing'] === 'monthly' ? 28 * 24 : 365 * 24);
        $notice = (int) ($d['notice_hours'] ?? $plan->notice_hours ?? ($isTrial ? min(48, $length) : 168));
        if ($notice > $length) {
            throw \Illuminate\Validation\ValidationException::withMessages(['notice_hours' => 'The expiry notice cannot be longer than the plan itself (' . Plan::lengthLabel($length) . ').']);
        }
        $plan->fill([
            'name' => $d['name'], 'product' => $d['product'], 'price' => $isTrial || $contact ? 0 : $d['price'], 'billing' => $d['billing'], 'setup_fee' => $isTrial || $contact ? 0 : ($d['setup_fee'] ?? 0),
            'trial_weeks' => $isTrial ? (int) ($d['trial_weeks'] ?? 0) : 0, 'trial_days' => $isTrial ? (int) ($d['trial_days'] ?? 0) : 0, 'trial_hours' => $isTrial ? (int) ($d['trial_hours'] ?? 0) : 0, 'notice_hours' => $notice, 'is_trial' => $isTrial, 'contact_only' => $contact, 'level' => $d['level'] ?? null, 'is_active' => (bool) ($d['is_active'] ?? true),
            'sort_order' => $d['sort_order'] ?? 0, 'badge' => ($d['badge'] ?? '') ?: ($isTrial ? 'Free trial' : null),
        ])->save();
        if (!isset($d['features'])) return;   // the plan form leaves features to the grid
        foreach (Feature::all() as $f) {
            $in = $d['features'][$f->key] ?? [];
            PlanFeature::updateOrCreate(['plan_id' => $plan->id, 'feature_id' => $f->id], [
                'enabled' => (bool) ($in['enabled'] ?? false),
                'limit_value' => $f->type === 'limit' && isset($in['limit']) && $in['limit'] !== '' ? (int) $in['limit'] : null,
            ]);
        }
    }

    public function store(Request $request): JsonResponse
    {
        DB::transaction(fn () => $this->savePlan(new Plan(), $request));

        return response()->json(['message' => 'Plan saved.'] + $this->overview(), 201);
    }

    public function update(Request $request, Plan $plan): JsonResponse
    {
        DB::transaction(fn () => $this->savePlan($plan, $request));

        return response()->json(['message' => 'Plan saved.'] + $this->overview());
    }

    /** One cell of the feature-by-plan grid. */
    public function setFeature(Request $request, Plan $plan, Feature $feature): JsonResponse
    {
        $d = $request->validate(['enabled' => ['required', 'boolean'], 'limit' => ['nullable', 'integer', 'min:0', 'max:100000000']]);
        PlanFeature::updateOrCreate(['plan_id' => $plan->id, 'feature_id' => $feature->id], ['enabled' => $d['enabled'], 'limit_value' => $feature->type === 'limit' ? ($d['limit'] ?? null) : null]);

        return response()->json(['message' => 'Saved.'] + $this->overview());
    }

    /** Switch a plan on or off without opening the editor. Stores already on it keep their features. */
    public function setActive(Request $request, Plan $plan): JsonResponse
    {
        $plan->update(['is_active' => $request->validate(['is_active' => ['required', 'boolean']])['is_active']]);

        return response()->json(['message' => $plan->is_active ? 'Plan is active.' : 'Plan is off. New stores cannot pick it.'] + $this->overview());
    }

    public function duplicate(Plan $plan): JsonResponse
    {
        DB::transaction(function () use ($plan) {
            $copy = $plan->replicate();
            $copy->name = $plan->name . ' (copy)';
            $copy->is_active = false;
            $copy->save();
            foreach ($plan->planFeatures as $pf) $copy->planFeatures()->create($pf->only(['feature_id', 'enabled', 'limit_value']));
        });

        return response()->json(['message' => 'Plan duplicated. The copy is inactive.'] + $this->overview(), 201);
    }

    public function destroy(Plan $plan): JsonResponse
    {
        if (Store::where('is_demo', false)->where(fn ($q) => $q->where('plan_id', $plan->id)->orWhere('selected_plan_id', $plan->id))->exists()) {
            return response()->json(['message' => 'Stores are using this plan. Make it inactive instead.'], 422);
        }
        \App\Models\TestUser::where('plan_id', $plan->id)->delete();
        $plan->delete();

        return response()->json(['message' => 'Plan deleted.'] + $this->overview());
    }

    public function addFeature(Request $request): JsonResponse
    {
        $d = $request->validate(['name' => ['required', 'string', 'max:120', new \App\Rules\Plain('title')], 'key' => ['nullable', 'regex:/^[a-z][a-z0-9_]{1,59}$/', 'unique:features,key'],
            'grp' => ['nullable', 'string', 'max:40', new \App\Rules\Plain('title')], 'description' => ['nullable', 'string', 'max:300', new \App\Rules\Plain('text')], 'type' => ['required', 'in:bool,limit'], 'unit' => ['nullable', 'string', 'max:30', new \App\Rules\Plain('title')]]);
        Feature::create(['key' => $d['key'] ?? Str::slug($d['name'], '_'), 'name' => $d['name'], 'grp' => $d['grp'] ?? null, 'description' => $d['description'] ?? null, 'type' => $d['type'],
            'unit' => $d['type'] === 'limit' ? ($d['unit'] ?? null) : null, 'sort_order' => (int) Feature::max('sort_order') + 1]);

        return response()->json(['message' => 'Feature added. It now appears in every plan.'] + $this->overview(), 201);
    }

    public function updateFeature(Request $request, Feature $feature): JsonResponse
    {
        $d = $request->validate(['name' => ['required', 'string', 'max:120', new \App\Rules\Plain('title')], 'description' => ['nullable', 'string', 'max:300', new \App\Rules\Plain('text')], 'unit' => ['nullable', 'string', 'max:30', new \App\Rules\Plain('title')]]);
        $feature->update($d);

        return response()->json(['message' => 'Feature saved.'] + $this->overview());
    }

    public function deleteFeature(Feature $feature): JsonResponse
    {
        $feature->delete();

        return response()->json(['message' => 'Feature deleted.'] + $this->overview());
    }

    public function savePayment(Request $request): JsonResponse
    {
        $d = $request->validate(['upi' => ['nullable', 'string', 'max:80', 'regex:/^[A-Za-z0-9._-]{2,}@[A-Za-z0-9]{2,}$/'], 'note' => ['nullable', 'string', 'max:600', new \App\Rules\Plain('text')], 'qr' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:1024']]);
        MarketingSetting::setVal('pay_upi_id', trim($d['upi'] ?? ''), true, 'payments');
        MarketingSetting::setVal('pay_note', trim($d['note'] ?? ''), true, 'payments');
        if ($request->hasFile('qr')) {
            $url = \App\Services\Media::put($request->file('qr'), 'pay', 'qr-' . time() . '.' . $request->file('qr')->extension());   // Cloudinary
            MarketingSetting::setVal('pay_qr', $url, true, 'payments');
        } elseif ($request->boolean('remove_qr')) {
            MarketingSetting::setVal('pay_qr', '', true, 'payments');
        }

        return response()->json(['message' => 'Payment details saved.'] + $this->overview());
    }

    /** Approve only after the UTR is seen in the bank; only an approval unlocks anything. */
    public function paymentAction(Request $request, \App\Models\StorePayment $payment, string $action): JsonResponse
    {
        $note = $request->validate(['note' => ['nullable', 'string', 'max:300', new \App\Rules\Plain('text')]])['note'] ?? null;
        $e = \Illuminate\Support\Facades\DB::transaction(function () use ($payment, $action, $note) {
            $p = \App\Models\StorePayment::lockForUpdate()->find($payment->id);
            if ($p->status !== 'pending') return 'This payment is already decided.';
            if ($action === 'approve' && $p->kind === 'plan') {
                $s = $p->store;
                if ($s->site_status !== 'payment_pending') return 'This store is not waiting for payment.';
                $s->update(['selected_plan_id' => $p->item_id]);   // what was paid for, even if the choice changed since
                if ($e = StoreLifecycle::markPaid($s)) return $e;
            }
            $p->update(['status' => $action === 'approve' ? 'approved' : 'rejected', 'note' => $action === 'reject' ? $note : null]);

            return null;
        });

        return $e ? response()->json(['message' => $e], 422) : response()->json(['message' => $action === 'approve' ? 'Payment approved.' : 'Payment rejected.'] + $this->overview());
    }

    public function screenshot(\App\Models\StorePayment $payment)
    {
        abort_unless($payment->screenshot && \Illuminate\Support\Facades\Storage::disk('local')->exists($payment->screenshot), 404);

        return response()->file(\Illuminate\Support\Facades\Storage::disk('local')->path($payment->screenshot), ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'no-store']);
    }

    public function storeAction(Request $request, Store $store, string $action): JsonResponse
    {
        $e = match ($action) {
            'paid' => StoreLifecycle::markPaid($store),
            'approve' => StoreLifecycle::approve($store),
            'reject' => StoreLifecycle::reject($store, trim((string) $request->input('note'))),
        };

        return $e ? response()->json(['message' => $e], 422) : response()->json(['message' => 'Store updated.'] + $this->overview());
    }
}
