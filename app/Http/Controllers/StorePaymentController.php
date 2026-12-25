<?php

namespace App\Http\Controllers;

use App\Models\DemoTheme;
use App\Models\Store;
use App\Models\StorePayment;
use App\Services\Media;
use App\Services\StoreLifecycle;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** The store owner sends the UTR of a UPI payment. The amount always comes from our own price, never from the form. */
class StorePaymentController extends Controller
{
    public function submit(Request $request): RedirectResponse
    {
        $s = Store::find($request->session()->get('store_id'));
        abort_unless($s, 403);
        $d = $request->validate([
            'kind' => ['required', 'in:plan,theme'], 'item_id' => ['required', 'integer'], 'utr' => ['required', 'regex:/^[0-9]{12}$/'],
            'screenshot' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], ['utr.regex' => 'The UTR number has 12 digits. You find it in your UPI app under this payment.']);
        if (StoreLifecycle::payInfo()['upi'] === '') return back()->with('error', 'Online payment is not set up yet.');

        $order = self::order($s, $d['kind'], (int) $d['item_id']);
        if (!$order) return back()->with('error', 'There is nothing to pay for here.');
        $last = StorePayment::latestFor($s, $d['kind'], (int) $d['item_id'])?->status;
        if ($last === 'pending' || ($last === 'approved' && $d['kind'] === 'theme')) {
            return back()->with('error', 'A payment for this is already with us.');
        }

        // a UTR the admin rejected may be sent again by the same store (for example after a mistaken reject)
        $row = StorePayment::where('utr', $d['utr'])->first();
        if ($row && ($row->store_id !== $s->id || $row->status !== 'rejected')) return back()->with('error', 'This UTR number is already used.');
        $data = ['store_id' => $s->id, 'kind' => $d['kind'], 'item_id' => (int) $d['item_id'], 'amount' => $order['amount'], 'ref' => $order['ref'], 'utr' => $d['utr'], 'status' => 'pending', 'note' => null];
        if ($request->hasFile('screenshot')) $data['screenshot'] = Media::putPrivate($request->file('screenshot'), 'payments/' . $s->id);
        try {
            $row ? $row->update($data) : StorePayment::create($data);
        } catch (UniqueConstraintViolationException) {
            return back()->with('error', 'This UTR number is already used.');
        }

        return back()->with('notice', 'Payment sent for checking. We match the UTR with our bank and unlock it, usually within one working day.');
    }

    /** What this store would pay for this item right now, or null. */
    public static function order(Store $s, string $kind, int $item): ?array
    {
        if ($kind === 'plan') {
            $p = $s->selectedPlan;
            if ($s->site_status !== 'payment_pending' || !$p || $p->id !== $item) return null;

            return ['amount' => (float) $p->price + (float) $p->setup_fee, 'ref' => (string) $s->payment_ref];
        }
        $t = DemoTheme::where('is_enabled', true)->where('source', 'upload')->find($item);

        return $t && !$t->is_free && $t->price > 0 ? ['amount' => (float) $t->price, 'ref' => 'AMBT' . $s->id . '-' . $t->id] : null;
    }
}
