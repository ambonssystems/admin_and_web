<?php

namespace App\Http\Controllers;

use App\Models\Store;
use App\Models\StoreBill;
use App\Models\StoreProduct;
use App\Rules\Plain;
use App\Services\Entitlements;
use App\Services\StoreLifecycle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** The counter: billing, bills, stock alerts and the store app page. Every query is kept to the logged-in store. */
class StorePosController extends Controller
{
    private function store(Request $r): ?Store
    {
        $s = Store::find($r->session()->get('store_id'));
        if ($s) StoreLifecycle::expire($s);

        return $s;
    }

    public function billing(Request $request): View|RedirectResponse
    {
        $s = $this->store($request);
        if (!$s) {
            if (!$request->boolean('scan')) return redirect()->route('store.dashboard');
            $request->session()->put('login_scan', true);   // the phone goes back to the scanner after login

            return redirect()->route('partner.login');
        }
        $last = StoreBill::where('store_id', $s->id)->where('fy', StoreBill::year())->max('seq');

        return view('partner.store-billing', [
            'store' => $s, 'canBill' => Entitlements::can($s, 'stock_manual'),
            // managed in Edit store; a new name typed at the counter joins it
            'doctors' => $s->doctorList(),
            'next' => (new StoreBill(['fy' => StoreBill::year(), 'seq' => $last + 1]))->number(),
            // shortcut: the whole list goes to the page for instant search; page it over fetch when a store passes a few thousand medicines
            'items' => StoreProduct::where('store_id', $s->id)->orderBy('name')->get()->map(fn ($p) => [
                'id' => $p->id, 'n' => $p->name, 'g' => (string) $p->salt, 'p' => (string) $p->pack, 'gst' => (float) $p->gst_rate, 'b' => (string) $p->batch, 'bc' => (string) $p->barcode,
                'e' => $p->expiry?->format('M Y') ?? '', 'x' => $p->isExpired(), 'm' => $p->mrp, 'q' => $p->qty, 'out' => $p->status === 2, 'r' => $p->rx, 'ph' => $p->photo,
            ])->values(),
        ]);
    }

    public function save(Request $request): RedirectResponse
    {
        $s = $this->store($request);
        abort_unless($s && Entitlements::can($s, 'stock_manual'), 403);
        $d = $request->validate([
            'lines' => ['required', 'array', 'max:100'],
            'lines.*' => ['required', 'integer', 'min:1', 'max:10000'],
            'customer' => ['nullable', 'string', 'max:80', new Plain('name')],
            'mobile' => ['nullable', 'digits:10'],
            'doctor' => ['nullable', 'string', 'max:80', new Plain('name')],
            'pay' => ['required', Rule::in(StoreBill::PAY)],
            'discount' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ], ['lines.required' => 'Add a medicine to the bill first.', 'pay.required' => 'Choose how it was paid: Cash, UPI or Card. Not paid yet? Press Save draft.', 'mobile.digits' => 'Enter a 10 digit mobile number.']);

        $bill = DB::transaction(function () use ($s, $d) {
            Store::whereKey($s->id)->lockForUpdate()->first();   // one bill at a time per store, so numbers never repeat
            $items = StoreProduct::where('store_id', $s->id)->whereIn('id', array_keys($d['lines']))->lockForUpdate()->get()->keyBy('id');
            $fail = fn (string $m) => throw ValidationException::withMessages(['lines' => $m]);
            $discount = (float) ($d['discount'] ?? 0);
            $lines = [];
            foreach ($d['lines'] as $id => $qty) {
                $p = $items->get((int) $id) ?? $fail('A medicine on this bill is no longer in your stock.');
                $qty = (int) $qty;
                if ($p->isExpired()) $fail("{$p->name} has expired and cannot be sold.");
                if ($p->qty === null ? $p->status === 2 : $qty > $p->qty) $fail($p->qty ? "Only {$p->qty} of {$p->name} left." : "{$p->name} is out of stock.");
                if ($p->rx && empty($d['doctor'])) $fail("Enter the doctor's name: {$p->name} is a prescription medicine.");
                $rate = round($p->mrp * (1 - $discount / 100), 2);
                $amount = round($rate * $qty, 2);
                $lines[] = ['name' => $p->name, 'batch' => $p->batch, 'expiry' => $p->expiry?->format('m/y'), 'hsn' => $p->hsn, 'gst' => $p->gst_rate, 'mrp' => $p->mrp,
                    'rate' => $rate, 'qty' => $qty, 'amount' => $amount, 'tax' => round($amount - $amount / (1 + $p->gst_rate / 100), 2), 'rx' => $p->rx];
                if ($p->qty !== null) $p->update(['qty' => $p->qty - $qty]);
            }

            return StoreBill::create([
                'store_id' => $s->id, 'fy' => StoreBill::year(), 'seq' => StoreBill::where('store_id', $s->id)->where('fy', StoreBill::year())->max('seq') + 1,
                'customer' => $d['customer'] ?? null, 'mobile' => $d['mobile'] ?? null, 'doctor' => $d['doctor'] ?? null, 'pay' => $d['pay'],
                'discount' => $discount, 'total' => round(array_sum(array_column($lines, 'amount'))), 'lines' => $lines,   // MRP includes GST; rounded to a rupee
            ]);
        });

        if (!empty($d['doctor'])) $s->addDoctor($d['doctor']);

        return redirect()->route('store.billing')->with('notice', 'Bill ' . $bill->number() . ' saved.')->with('bill', $bill->id);
    }

    /** Edit store: add or remove a name in the doctor list. */
    public function doctors(Request $request): RedirectResponse
    {
        $s = $this->store($request);
        abort_unless($s, 403);
        $d = $request->validate(['degree' => ['nullable', 'string', 'max:80', new Plain('title')], 'address' => ['nullable', 'string', 'max:200', new Plain('address')], 'add' => ['nullable', 'string', 'max:80', new Plain('name')], 'remove' => ['nullable', 'string', 'max:80']],
            ['add.max' => 'Keep the name under 80 letters.']);
        if (!empty($d['remove'])) $s->forceFill(['doctors' => $s->doctorList()->reject(fn ($doc) => $doc['name'] === $d['remove'])->values()->all()])->save();
        if (!empty($d['add'])) $s->addDoctor($d['add'], $d['degree'] ?? null, $d['address'] ?? null);

        return redirect()->to(route('store.setup') . '#doctors')->with('notice', 'Doctor list saved.');
    }

    public function bills(Request $request): View|RedirectResponse
    {
        $s = $this->store($request);
        if (!$s) return redirect()->route('store.dashboard');
        $today = StoreBill::where('store_id', $s->id)->where('created_at', '>=', self::indiaToday()->utc());

        return view('partner.store-bills', [
            'bills' => StoreBill::where('store_id', $s->id)->latest('id')->paginate(10),
            'count' => (clone $today)->count(), 'sales' => (float) (clone $today)->sum('total'),
        ]);
    }

    public function bill(Request $request, int $bill): View|RedirectResponse
    {
        $s = $this->store($request);
        if (!$s) return redirect()->route('store.dashboard');

        return view('partner.store-bill', ['store' => $s, 'bill' => StoreBill::where('store_id', $s->id)->findOrFail($bill)]);
    }

    public function alerts(Request $request): View|RedirectResponse
    {
        $s = $this->store($request);
        if (!$s) return redirect()->route('store.dashboard');
        $mine = fn () => StoreProduct::where('store_id', $s->id);
        $queries = [
            'all' => fn () => $mine()->alerting(),
            'out' => fn () => $mine()->where('status', 2),
            'low' => fn () => $mine()->where('status', 1),
            'high' => fn () => $mine()->overstock(),
            'expiry' => fn () => $mine()->expiring(),
        ];
        $tab = array_key_exists((string) $request->query('tab'), $queries) ? $request->query('tab') : 'all';

        return view('partner.store-alerts', [
            'tab' => $tab, 'counts' => array_map(fn ($q) => $q()->count(), $queries), 'canEdit' => Entitlements::can($s, 'stock_manual'),
            'items' => $queries[$tab]()->orderByDesc('status')->orderBy('name')->paginate(10)->withQueryString(),
        ]);
    }

    public function app(Request $request): View|RedirectResponse
    {
        $s = $this->store($request);

        return $s && Entitlements::can($s, 'pos_app') ? view('partner.store-app') : redirect()->route('store.dashboard')->with('notice', 'The store app is not part of your plan.');
    }

    private static function indiaToday(): \Illuminate\Support\Carbon
    {
        return today('Asia/Kolkata');
    }

    /** The stock and sales cards on the dashboard. */
    public static function summary(Store $s): array
    {
        $mine = fn () => StoreProduct::where('store_id', $s->id);
        $week = StoreBill::where('store_id', $s->id)->where('created_at', '>=', self::indiaToday()->subDays(6)->utc())->get(['total', 'created_at']);
        $days = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = self::indiaToday()->subDays($i);
            $days[] = ['label' => $day->format('D'), 'sum' => (float) $week->filter(fn ($b) => $b->created_at->copy()->timezone('Asia/Kolkata')->isSameDay($day))->sum('total')];
        }
        $activity = StoreBill::where('store_id', $s->id)->latest('id')->limit(6)->get()
            ->map(fn ($b) => ['at' => $b->created_at, 'text' => 'Bill ' . $b->number() . ' saved, ' . count($b->lines) . ' ' . (count($b->lines) === 1 ? 'item' : 'items'), 'icon' => 'invoice-01'])
            ->concat($mine()->latest('updated_at')->limit(6)->get()->map(fn ($p) => ['at' => $p->updated_at, 'text' => $p->name . ($p->qty === null ? ' updated' : ', ' . $p->qty . ' in stock'), 'icon' => 'package']))
            ->sortByDesc('at')->take(6)->values();

        return [
            'today' => (float) $week->filter(fn ($b) => $b->created_at->copy()->timezone('Asia/Kolkata')->isSameDay(self::indiaToday()))->sum('total'),
            'billsToday' => $week->filter(fn ($b) => $b->created_at->copy()->timezone('Asia/Kolkata')->isSameDay(self::indiaToday()))->count(),
            'value' => (float) $mine()->sum(DB::raw('mrp * COALESCE(qty, 0)')),
            'medicines' => $mine()->count(),
            'low' => $mine()->where('status', 1)->count(), 'out' => $mine()->where('status', 2)->count(),
            'expiring' => $mine()->expiring()->count(), 'expired' => $mine()->expiring()->whereDate('expiry', '<', today())->count(),
            'days' => $days, 'activity' => $activity,
            'running' => $mine()->whereIn('status', [1, 2])->orderByDesc('status')->orderBy('qty')->limit(5)->get(),
            'soon' => $mine()->expiring()->orderBy('expiry')->limit(5)->get(),
            'updated' => ($u = $mine()->max('updated_at')) ? \Illuminate\Support\Carbon::parse($u) : null,
        ];
    }
}
