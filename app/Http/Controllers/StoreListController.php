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
            'test' => str_ends_with((string) $s->email, '.test'),
        ])]);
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
