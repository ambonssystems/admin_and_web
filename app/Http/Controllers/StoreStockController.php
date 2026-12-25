<?php

namespace App\Http\Controllers;

use App\Models\Store;
use App\Models\StoreProduct;
use App\Rules\Plain;
use App\Services\Entitlements;
use App\Services\StoreLifecycle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** The store's own panel for its stock. What can be done comes from the plan; nothing is ever deleted when a plan ends. */
class StoreStockController extends Controller
{
    private function store(Request $r): ?Store
    {
        $s = Store::find($r->session()->get('store_id'));
        if ($s) StoreLifecycle::expire($s);

        return $s;
    }

    public function show(Request $request): View|RedirectResponse
    {
        $s = $this->store($request);
        if (!$s) return redirect()->route('store.dashboard');
        $pick = fn (string $key, array $allowed) => in_array($request->query($key), $allowed, true) ? $request->query($key) : $allowed[0];
        $q = mb_substr(trim((string) $request->query('q', '')), 0, 60);
        $cat = mb_substr((string) $request->query('cat', ''), 0, 60);
        $show = $pick('show', ['all', 'low', 'out', 'expiry', 'rx', 'nobarcode']);
        $sort = $pick('sort', ['name', 'qty', 'expiry', 'mrp']);
        $all = StoreProduct::where('store_id', $s->id);
        $items = (clone $all)
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('name', 'like', "%$q%")->orWhere('salt', 'like', "%$q%")->orWhere('category', 'like', "%$q%")->orWhere('batch', 'like', "%$q%")->orWhere('barcode', $q)))
            ->when($cat !== '', fn ($w) => $w->where('category', $cat))
            ->when($show === 'low', fn ($w) => $w->where('status', 1))
            ->when($show === 'out', fn ($w) => $w->where('status', 2))
            ->when($show === 'expiry', fn ($w) => $w->expiring())
            ->when($show === 'rx', fn ($w) => $w->where('rx', true))
            ->when($show === 'nobarcode', fn ($w) => $w->whereNull('barcode'));
        match ($sort) {
            'qty' => $items->orderByRaw('qty IS NULL')->orderBy('qty'),
            'expiry' => $items->orderByRaw('expiry IS NULL')->orderBy('expiry'),
            'mrp' => $items->orderByDesc('mrp'),
            default => null,
        };

        return view('partner.store-stock', [
            'store' => $s, 'q' => $q, 'cat' => $cat, 'show' => $show, 'sort' => $sort,
            'canAdd' => Entitlements::can($s, 'stock_manual'), 'excel' => self::excel($s),
            'max' => Entitlements::limit($s, 'max_products'),
            'total' => (clone $all)->count(),
            'categories' => (clone $all)->selectRaw('category, count(*) as n')->groupBy('category')->orderBy('category')->pluck('n', 'category'),
            'edit' => $request->filled('edit') ? (clone $all)->find((int) $request->query('edit')) : null,
            'items' => $items->orderBy('name')->paginate(15)->withQueryString(),
        ]);
    }

    public static function excel(Store $s): bool
    {
        return Entitlements::can($s, 'stock_excel') || Entitlements::can($s, 'excel_all');
    }

    private static function rules(): array
    {
        return [
            'category' => ['required', 'string', 'max:60', new Plain('title')],
            'name' => ['required', 'string', 'max:120', new Plain('text')],
            'salt' => ['nullable', 'string', 'max:160', new Plain('text')],
            'pack' => ['nullable', 'string', 'max:60', new Plain('text')],
            'mrp' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'status' => ['nullable', 'in:0,1,2'],
            'rx' => ['nullable', 'boolean'],
            'qty' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'low_at' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'high_at' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'batch' => ['nullable', 'string', 'max:30', 'regex:#^[A-Za-z0-9 ./-]+$#'],
            'expiry' => ['nullable', 'date_format:Y-m'],
            'barcode' => ['nullable', 'regex:/^[A-Za-z0-9-]{4,20}$/'],
            'gst_rate' => ['nullable', 'in:' . implode(',', StoreProduct::GST)],
            'hsn' => ['nullable', 'regex:/^[0-9]{2,8}$/'],
        ];
    }

    /** Validated input to columns. Empty optional fields fall back to what a new medicine gets. */
    private static function values(array $d): array
    {
        foreach (['salt', 'pack', 'batch', 'barcode', 'hsn', 'qty', 'high_at'] as $k) $d[$k] = ($d[$k] ?? '') === '' ? null : $d[$k];
        $d['expiry'] = empty($d['expiry']) ? null : \Illuminate\Support\Carbon::createFromFormat('!Y-m', $d['expiry'])->endOfMonth()->toDateString();
        $d['status'] = (int) ($d['status'] ?? 0);
        $d['low_at'] = (int) ($d['low_at'] ?? 10);
        $d['gst_rate'] = (int) ($d['gst_rate'] ?? 5);
        $d['rx'] = !empty($d['rx']);

        return $d;
    }

    public function save(Request $request, ?int $product = null): RedirectResponse
    {
        $s = $this->store($request);
        abort_unless($s, 403);
        abort_unless(Entitlements::can($s, 'stock_manual'), 403, 'Your plan does not include adding stock.');
        $p = $product ? StoreProduct::where('store_id', $s->id)->findOrFail($product) : null;
        $d = $request->validate(self::rules() + ['photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048']], ['photo.max' => 'The photo must be under 2 MB.', 'mrp.required' => 'Enter the MRP.', '*.required' => 'This field is required.',
            'batch.regex' => 'Batch may use letters, numbers, dot, slash and dash.', 'barcode.regex' => 'Enter a barcode of 4 to 20 letters or numbers.', 'hsn.regex' => 'HSN is 2 to 8 digits.']);
        $this->withinPlan($s, $d['category'], $p);
        $values = self::values($d) + ['on_website' => $request->boolean('on_website', !$request->has('has_website_box'))];
        unset($values['photo']);
        if ($file = $request->file('photo')) $values['photo'] = \App\Services\Media::put($file, 'medicines', 'm-' . $s->id . '-' . bin2hex(random_bytes(8)) . '.' . $file->guessExtension());
        elseif ($request->boolean('remove_photo')) $values['photo'] = null;
        $p ? $p->update($values) : StoreProduct::create($values + ['store_id' => $s->id]);

        return redirect()->route('store.stock')->with('notice', $p ? 'Saved.' : 'Added to your stock.');
    }

    /** The plus and minus buttons, "+10" and "Return" on the stock, alerts and dashboard pages. */
    public function quantity(Request $request, int $product): RedirectResponse
    {
        $s = $this->store($request);
        abort_unless($s && Entitlements::can($s, 'stock_manual'), 403);
        $d = $request->validate(['delta' => ['nullable', 'integer', 'between:-1000,1000'], 'set' => ['nullable', 'integer', 'min:0', 'max:1000000']]);
        $p = StoreProduct::where('store_id', $s->id)->findOrFail($product);
        $qty = isset($d['delta']) ? (int) $p->qty + (int) $d['delta'] : ($d['set'] ?? null);
        if ($qty !== null) $p->update(['qty' => max(0, min(1000000, (int) $qty))]);

        return back()->with('notice', $p->name . ': ' . ($p->qty ?? 'not counted') . ($p->qty === null ? '.' : ' in stock.'));
    }

    /** Rows read from an Excel or CSV file in the browser. Each one is checked like a hand-typed medicine. */
    public function import(Request $request): \Illuminate\Http\JsonResponse
    {
        $s = $this->store($request);
        abort_unless($s && Entitlements::can($s, 'stock_manual') && self::excel($s), 403, 'Your plan does not include Excel upload.');
        $rows = $request->validate(['rows' => ['required', 'array', 'max:1000'], 'rows.*' => ['array']])['rows'];
        $added = $updated = 0;
        $problems = [];
        foreach (array_values($rows) as $i => $row) {
            $row = array_intersect_key($row, self::rules());   // nothing but the known columns gets in
            // an existing medicine is matched by barcode, else by name (and batch, when both have one)
            $mine = fn () => StoreProduct::where('store_id', $s->id);
            $old = null;
            if (is_string($code = $row['barcode'] ?? null) && $code !== '') $old = $mine()->where('barcode', $code)->first();
            if (!$old && is_string($name = $row['name'] ?? null)) $old = $mine()->where('name', $name)->get()->first(fn ($p) => !$p->batch || empty($row['batch']) || $p->batch === $row['batch']);
            // blank cells keep what the medicine already had
            $given = array_filter($row, fn ($v) => $v !== null && $v !== '');
            $row = $given + ($old ? ['expiry' => $old->expiry?->format('Y-m')] + $old->only(array_keys(self::rules())) : ['category' => 'Other']);
            $v = \Illuminate\Support\Facades\Validator::make($row, self::rules());
            if ($v->fails()) {
                $problems[] = 'Row ' . ($i + 1) . ': ' . $v->errors()->first();
                continue;
            }
            try {
                $this->withinPlan($s, $row['category'], $old);
            } catch (ValidationException $e) {
                $problems[] = 'Row ' . ($i + 1) . ': ' . $e->getMessage();
                continue;
            }
            $values = self::values($v->validated());
            $old ? $old->update($values) : StoreProduct::create($values + ['store_id' => $s->id]);
            $old ? $updated++ : $added++;
        }
        $done = "Import done: $added added, $updated updated" . ($problems ? ', ' . count($problems) . ' skipped. ' . implode(' ', array_slice($problems, 0, 3)) : '.');
        $request->session()->flash('notice', $done);

        return response()->json(['message' => $done]);
    }

    /** Plan limits: medicines in all, different categories, medicines in one category. */
    private function withinPlan(Store $s, string $category, ?StoreProduct $p): void
    {
        $others = StoreProduct::where('store_id', $s->id)->when($p, fn ($q) => $q->where('id', '!=', $p->id));
        $over = fn (string $key, int $now) => Entitlements::can($s, $key) && ($max = Entitlements::limit($s, $key)) !== null && $now >= $max ? $max : null;
        $fail = fn (string $field, string $m) => throw ValidationException::withMessages([$field => $m]);

        if (!$p && ($max = Entitlements::limit($s, 'max_products')) !== null && (clone $others)->count() >= $max) $fail('name', "Your plan allows $max medicines.");
        if (!(clone $others)->where('category', $category)->exists() && $p?->category !== $category
            && ($max = $over('max_categories', (clone $others)->distinct()->count('category'))) !== null) $fail('category', "Your plan allows $max categories.");
        if ($p?->category !== $category && ($max = $over('max_per_category', (clone $others)->where('category', $category)->count())) !== null) $fail('category', "Your plan allows $max medicines in one category.");
    }

    public function destroy(Request $request, int $product): RedirectResponse
    {
        $s = $this->store($request);
        abort_unless($s && !$s->isClosed(), 403);
        StoreProduct::where('store_id', $s->id)->findOrFail($product)->delete();
        // counted per day for the website's stock chip
        $today = now()->toDateString();
        $s->forceFill(['stock_removed' => substr((string) $s->stock_removed_on, 0, 10) === $today ? $s->stock_removed + 1 : 1, 'stock_removed_on' => $today])->save();

        return redirect()->route('store.stock')->with('notice', 'Removed.');
    }

    /** The owner's own stock as a file that opens in Excel. */
    public function export(\Illuminate\Http\Request $request)
    {
        $s = \App\Models\Store::find($request->session()->get('store_id'));
        abort_unless($s && self::excel($s), 403, 'Your plan does not include Excel download.');
        // a cell that starts like a formula would run in Excel
        $safe = fn ($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'" . $v : (string) $v;

        return response()->streamDownload(function () use ($s, $safe) {
            $f = fopen('php://output', 'w');
            fwrite($f, "\xEF\xBB\xBF");
            fputcsv($f, ['Medicine', 'Category', 'Salt', 'Pack', 'MRP', 'Availability', 'Prescription', 'Stock', 'Low stock alert', 'Batch', 'Expiry', 'Barcode', 'GST %', 'HSN'], ',', '"', '');
            foreach (\App\Models\StoreProduct::where('store_id', $s->id)->orderBy('name')->cursor() as $p) {
                fputcsv($f, [$safe($p->name), $safe($p->category), $safe($p->salt), $safe($p->pack), $p->mrp, \App\Models\StoreProduct::STATUS[$p->status] ?? '', $p->rx ? 'Yes' : 'No', $p->qty, $p->low_at, $safe($p->batch), $p->expiry?->format('Y-m'), $safe($p->barcode), $p->gst_rate, $safe($p->hsn)], ',', '"', '');
            }
            fclose($f);
        }, 'stock.csv', ['Content-Type' => 'text/csv; charset=utf-8']);
    }

    /** A print page: the browser's "Save as PDF" makes the PDF. */
    public function print(\Illuminate\Http\Request $request)
    {
        $s = \App\Models\Store::find($request->session()->get('store_id'));
        abort_unless($s, 403);

        return view('partner.store-stock-print', ['store' => $s, 'items' => \App\Models\StoreProduct::where('store_id', $s->id)->orderBy('name')->get()]);
    }
}
