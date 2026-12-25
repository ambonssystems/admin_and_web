<?php

namespace App\Http\Controllers;

use App\Models\DemoTheme;
use App\Models\Store;
use App\Models\StorePayment;
use App\Services\DemoStore;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The store owner picks the design of their website. */
class StoreThemeController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        $s = Store::find($request->session()->get('store_id'));
        if (!$s) return redirect()->route('store.dashboard');

        return view('partner.store-themes', [
            'store' => $s, 'themes' => self::themes(), 'allOpen' => DemoStore::is($s),
            'owned' => StorePayment::unlockedThemes($s), 'pay' => \App\Services\StoreLifecycle::payInfo(),
        ]);
    }

    private static function themes(): Collection
    {
        return DemoTheme::where('is_enabled', true)->where('source', 'upload')->whereHas('product', fn ($q) => $q->where('slug', 'medical-store'))->orderBy('position')->orderBy('id')->get();
    }

    public function apply(Request $request): RedirectResponse
    {
        $s = Store::find($request->session()->get('store_id'));
        abort_unless($s, 403);
        $id = $request->validate(['theme_id' => ['nullable', 'integer']])['theme_id'] ?? null;
        $t = $id ? (self::themes()->firstWhere('id', (int) $id) ?? abort(404)) : null;   // null = the Ambons design, open to all
        // unlocked only by an admin-approved payment (the demo store has every theme)
        if ($t && !$t->is_free && !DemoStore::is($s) && !in_array($t->id, StorePayment::unlockedThemes($s), true)) return back()->with('error', 'This theme is locked. Buy it first.');
        $s->update(['theme_id' => $t?->id]);

        return back()->with('notice', 'Design applied to your website.');
    }
}
