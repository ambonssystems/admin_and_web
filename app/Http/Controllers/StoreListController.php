<?php

namespace App\Http\Controllers;

use App\Models\Store;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Admin > Stores: everyone who signed up, how far each one has got, and a store's own domain (routes are admin only). */
class StoreListController extends Controller
{
    public function index(): JsonResponse
    {
        $rows = Store::with(['plan', 'selectedPlan'])->where('is_demo', false)->latest('id')->limit(500)->get();

        return response()->json(['stores' => $rows->map(fn (Store $s) => [
            'id' => $s->id, 'code' => $s->code, 'store_name' => $s->store_name, 'owner_name' => $s->owner_name,
            'mobile' => $s->mobile, 'email' => $s->email, 'city' => $s->city, 'state' => $s->state, 'type' => $s->store_type,
            'status' => $s->site_status ?: 'none', 'plan' => $s->plan?->name ?? $s->selectedPlan?->name, 'subdomain' => $s->subdomain,
            'site' => $s->subdomain ? \App\Services\Tenancy::url($s) : null, 'domain' => $s->custom_domain,
            'joined' => $s->created_at?->toIso8601String(), 'setup' => $s->setup_done_at ? \Illuminate\Support\Carbon::parse($s->setup_done_at)->toIso8601String() : null,
            'last_login' => $s->last_login_at ? \Illuminate\Support\Carbon::parse($s->last_login_at)->toIso8601String() : null,
            'ends' => (($s->site_status === 'live' ? $s->plan_ends_at : $s->trial_ends_at) ? \Illuminate\Support\Carbon::parse($s->site_status === 'live' ? $s->plan_ends_at : $s->trial_ends_at)->toIso8601String() : null),
            'test' => str_ends_with((string) $s->email, '.test'), 'plan_id' => $s->plan_id,
        ]), 'users' => $this->users($rows), 'plans' => \App\Models\Plan::where('is_active', true)->orderBy('sort_order')->get(['id', 'name'])]);
    }

    /** Every person with an account and which of our products they use. One line per email. */
    private function users($stores): array
    {
        $people = $stores->map(fn (Store $s) => ['name' => $s->owner_name ?: $s->store_name, 'email' => strtolower((string) $s->email), 'mobile' => $s->mobile, 'id' => $s->code,
            'product' => 'Medical store' . ($s->plan ? ' · ' . $s->plan->name : ''), 'test' => str_ends_with((string) $s->email, '.test')])
            ->concat(\App\Models\Partner::latest('id')->limit(500)->get()->map(fn ($p) => ['name' => $p->name, 'email' => strtolower((string) $p->email), 'mobile' => $p->mobile,
                'id' => 'AP-' . (1000 + $p->id), 'product' => 'Partner program', 'test' => str_ends_with((string) $p->email, '.test')]));

        return $people->groupBy(fn ($u) => $u['email'] ?: $u['mobile'])->map(fn ($g) => ['id' => $g->pluck('id')->implode(', '), 'product' => $g->pluck('product')->unique()->implode(', ')] + $g->first())->values()->all();
    }

    /** Add or edit a store by hand. A plan switches its website on; no plan leaves it not started. */
    public function save(Request $request, ?Store $store = null): JsonResponse
    {
        abort_if($store?->is_demo, 404);
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);
        $d = $request->validate([
            'store_name' => ['required', 'string', 'max:120', new \App\Rules\Plain('title')],
            'owner_name' => ['nullable', 'string', 'max:120', new \App\Rules\Plain('name')],
            'mobile' => ['required', 'digits:10', Rule::unique('stores', 'mobile')->ignore($store?->id)],
            'email' => ['required', 'email', 'max:190', Rule::unique('stores', 'email')->ignore($store?->id)],
            'city' => ['nullable', 'string', 'max:80', new \App\Rules\Plain('title')],
            'plan_id' => ['nullable', 'integer', Rule::exists('plans', 'id')],
        ], ['mobile.digits' => 'Enter a 10 digit mobile number.', 'mobile.unique' => 'Another store has this mobile number.', 'email.unique' => 'Another store has this email.']);
        $plan = $d['plan_id'] ?? null;
        $values = ['store_name' => $d['store_name'], 'owner_name' => (string) ($d['owner_name'] ?? ''), 'mobile' => $d['mobile'], 'email' => $d['email'], 'city' => (string) ($d['city'] ?? '')];
        if (!$store) {
            $store = Store::create($values + ['status' => 'approved']);
            \App\Services\StoreLifecycle::assignSubdomain($store);
        } else {
            $store->update($values);
        }
        if ($plan && (int) $plan !== (int) $store->plan_id) $store->forceFill(['plan_id' => $plan, 'site_status' => 'live', 'paid_at' => now(), 'paused_at' => null, 'plan_ends_at' => null])->save();

        return response()->json(['message' => 'Store saved.'] + $this->index()->getData(true));
    }

    /** Permanent: the store and everything that belongs to it. The admin types the store ID to confirm. */
    public function destroy(Request $request, Store $store): JsonResponse
    {
        abort_if($store->is_demo, 404);
        if (strtoupper(trim((string) $request->input('confirm'))) !== $store->code) return response()->json(['message' => 'Type ' . $store->code . ' to delete this store.'], 422);
        \Illuminate\Support\Facades\DB::transaction(function () use ($store) {
            foreach (['store_products', 'store_bills', 'store_visits'] as $t) \Illuminate\Support\Facades\DB::table($t)->where('store_id', $store->id)->delete();
            $store->delete();   // chats, QR, payments and support records go with it
        });

        return response()->json(['message' => 'Store deleted.'] + $this->index()->getData(true));
    }

    /** Empty removes it. The domain must also be added to the hosting account and pointed here. */
    public function domain(Request $request, Store $store): JsonResponse
    {
        $request->merge(['domain' => preg_replace('#^(https?://)?(www\.)?|/.*$#', '', strtolower(trim((string) $request->input('domain')))) ?: null]);
        $base = \App\Services\Tenancy::baseDomain();
        $d = $request->validate(['domain' => ['nullable', 'string', 'max:120', 'regex:/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,24}$/',
            'not_regex:/(^|\.)' . preg_quote($base, '/') . '$/', Rule::unique('stores', 'custom_domain')->ignore($store->id)]],
            ['domain.regex' => 'Enter a domain like myshop.in', 'domain.not_regex' => 'This is an Ambons address.', 'domain.unique' => 'Another store already has this domain.']);
        if ($d['domain'] && !$store->can('custom_domain')) return response()->json(['message' => 'This store\'s plan has no custom domain.'], 422);
        $store->forceFill(['custom_domain' => $d['domain']])->save();

        return response()->json(['message' => $d['domain'] ? 'Domain saved.' : 'Domain removed.'] + $this->index()->getData(true));
    }
}
