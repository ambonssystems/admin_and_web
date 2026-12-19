<?php

namespace App\Http\Controllers;

use App\Models\HelpRequest;
use App\Models\HelpSlot;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Admin > Plans > Setup help: bookable visit slots and the requests stores make for them. */
class HelpAdminController extends Controller
{
    private function overview(string $message = ''): JsonResponse
    {
        $slots = HelpSlot::with('request')->where('slot_date', '>=', Carbon::now('Asia/Kolkata')->toDateString())->orderBy('slot_date')->orderBy('slot_time')->get()
            ->map(fn (HelpSlot $s) => ['id' => $s->id, 'label' => $s->label(), 'booked' => (bool) $s->request]);
        $requests = HelpRequest::with(['store', 'slot'])->orderByDesc('id')->limit(200)->get()->map(fn (HelpRequest $r) => [
            'id' => $r->id, 'status' => $r->status, 'assigned_to' => $r->assigned_to, 'note' => $r->note, 'slot' => $r->slot?->label(), 'requested_at' => $r->created_at->format('j M Y, g:i A'),
            'store' => $r->store ? $r->store->only(['store_name', 'owner_name', 'mobile', 'email', 'city', 'store_address', 'pincode', 'drug_licence_no', 'pharmacist_name', 'pharmacist_reg_no']) + ['code' => $r->store->code] : null,
        ]);

        return response()->json(['slots' => $slots, 'requests' => $requests, 'message' => $message]);
    }

    public function index(): JsonResponse
    {
        return $this->overview();
    }

    public function addSlots(Request $request): JsonResponse
    {
        $d = $request->validate(['date' => ['required', 'date_format:d/m/Y', 'after_or_equal:today'], 'times' => ['required', 'string', 'max:200']], [
            'date.date_format' => 'Enter the date as DD/MM/YYYY.', 'date.after_or_equal' => 'Choose today or a later date.', 'times.required' => 'Enter at least one time, like 10:00, 14:30.']);
        $date = Carbon::createFromFormat('d/m/Y', $d['date'])->toDateString();
        $added = 0;
        foreach (preg_split('/[\s,]+/', trim($d['times']), -1, PREG_SPLIT_NO_EMPTY) as $t) {
            if (!preg_match('/^([01]?\d|2[0-3]):([0-5]\d)$/', $t, $m)) {
                return response()->json(['message' => 'Invalid', 'errors' => ['times' => ["\"$t\" is not a valid time. Use 24-hour HH:MM, like 14:30."]]], 422);
            }
            $slot = HelpSlot::firstOrCreate(['slot_date' => $date, 'slot_time' => sprintf('%02d:%02d', $m[1], $m[2])]);
            $added += $slot->wasRecentlyCreated ? 1 : 0;
        }

        return $this->overview($added ? "$added slot" . ($added === 1 ? '' : 's') . ' added.' : 'Those slots already exist.');
    }

    public function deleteSlot(HelpSlot $slot): JsonResponse
    {
        if ($slot->request()->exists()) return response()->json(['message' => 'This slot is booked. Delete the request first.'], 422);
        $slot->delete();

        return $this->overview('Slot deleted.');
    }

    public function update(Request $request, HelpRequest $helpRequest): JsonResponse
    {
        $d = $request->validate(['status' => ['required', 'in:' . implode(',', HelpRequest::STATUSES)], 'assigned_to' => ['nullable', 'string', 'max:120'], 'note' => ['nullable', 'string', 'max:2000']]);
        $helpRequest->update(['status' => $d['status'], 'assigned_to' => $d['assigned_to'] ?? null, 'note' => $d['note'] ?? null]);

        return $this->overview('Request updated.');
    }

    public function destroy(HelpRequest $helpRequest): JsonResponse
    {
        $helpRequest->delete();   // frees the slot again

        return $this->overview('Request deleted.');
    }
}
