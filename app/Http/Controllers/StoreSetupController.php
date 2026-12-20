<?php

namespace App\Http\Controllers;

use App\Models\HelpRequest;
use App\Models\HelpSlot;
use App\Models\Store;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** "Set up your medical store": the details FSDA needs, plus a bookable visit from our team. */
class StoreSetupController extends Controller
{
    private function store(Request $r): ?Store
    {
        return Store::find($r->session()->get('store_id'));
    }

    private function openRequest(Store $s): ?HelpRequest
    {
        return HelpRequest::with('slot')->where('store_id', $s->id)->where('status', '!=', 'done')->latest('id')->first();
    }

    public function show(Request $request): View|\Illuminate\Http\RedirectResponse
    {
        $s = $this->store($request);
        if (!$s) return redirect()->route('partner.login');

        return view('partner.store-setup', ['store' => $s, 'help' => $this->openRequest($s)]);
    }

    public function save(Request $request): JsonResponse
    {
        $s = $this->store($request);
        abort_unless($s, 403);
        $img = ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'];
        $d = $request->validate([
            'store_name' => ['required', 'string', 'max:120', new \App\Rules\Plain('title')],
            'drug_licence_no' => ['required', 'string', 'regex:/^[A-Za-z0-9\/\-. ]{5,40}$/'],
            'licence_holder' => ['required', 'string', 'max:120', new \App\Rules\Plain('title')],
            'licence_address' => ['required', 'string', 'max:300', new \App\Rules\Plain('address')],
            'licence_valid_upto' => ['required', 'date_format:d/m/Y', 'after:today'],
            'store_address' => ['required', 'string', 'max:300', new \App\Rules\Plain('address')],
            'pincode' => ['required', 'digits:6'],
            'pharmacist_name' => ['required', 'string', 'max:120', new \App\Rules\Plain('name')],
            'pharmacist_reg_no' => ['required', 'string', 'regex:/^[A-Za-z0-9\/\-. ]{2,40}$/'],
            'pharmacist_photo' => [$s->pharmacist_photo ? 'nullable' : 'required', ...$img],
            'logo' => [$s->logo ? 'nullable' : 'required', ...$img],
            'store_photo' => ['nullable', ...$img],
        ], [
            'drug_licence_no.regex' => 'Enter a valid drug licence number.',
            'licence_valid_upto.date_format' => 'Enter the date as DD/MM/YYYY.',
            'licence_valid_upto.after' => 'The licence must be valid beyond today.',
            'pincode.digits' => 'Enter a 6-digit pincode.',
            '*.max' => 'The file must be under 5 MB.',
            '*.image' => 'Upload an image (JPG, PNG or WebP).', '*.mimes' => 'Upload an image (JPG, PNG or WebP).',
            '*.required' => 'This field is required.',
        ]);
        $licence = strtoupper(preg_replace('/\s+/', '', $d['drug_licence_no']));
        if (Store::where('drug_licence_no', $licence)->where('id', '!=', $s->id)->exists()) {
            return response()->json(['message' => 'Invalid', 'errors' => ['drug_licence_no' => ['This drug licence number is already registered.']]], 422);
        }
        $paths = [];
        foreach (['pharmacist_photo' => 'pharmacist', 'logo' => 'logo', 'store_photo' => 'storefront'] as $field => $prefix) {
            if ($request->file($field) instanceof UploadedFile) $paths[$field] = $this->keep($request->file($field), $s, $prefix, $field !== 'pharmacist_photo');
        }
        $s->update($paths + [
            'store_name' => $d['store_name'], 'drug_licence_no' => $licence, 'licence_holder' => $d['licence_holder'], 'licence_address' => $d['licence_address'],
            'licence_valid_upto' => Carbon::createFromFormat('d/m/Y', $d['licence_valid_upto'])->toDateString(), 'store_address' => $d['store_address'], 'pincode' => $d['pincode'],
            'pharmacist_name' => $d['pharmacist_name'], 'pharmacist_reg_no' => $d['pharmacist_reg_no'], 'setup_done_at' => $s->setup_done_at ?? now(),
        ]);

        return response()->json(['redirect' => route('store.dashboard')]);
    }

    /** Store logo and storefront photo go to Cloudinary. The pharmacist's photo goes to the private disk, never Cloudinary. */
    private function keep(UploadedFile $f, Store $s, string $prefix, bool $cloud = false): string
    {
        if ($f && !$cloud && $prefix === 'pharmacist') return \App\Services\Media::putPrivate($f, 'people/pharmacist', $s->id . '-' . bin2hex(random_bytes(6)) . '.' . $f->guessExtension());   // private, shown only via the photo route
        if ($cloud) return \App\Services\Media::put($f, 'stores/' . $s->id, $prefix . '-' . bin2hex(random_bytes(6)) . '.' . $f->guessExtension());
        $dir = public_path('uploads/stores/' . $s->id);
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        $name = $prefix . '-' . bin2hex(random_bytes(6)) . '.' . $f->guessExtension();
        $f->move($dir, $name);

        return '/uploads/stores/' . $s->id . '/' . $name;
    }

    /** Free slots from now on, grouped by day. */
    public function slots(Request $request): JsonResponse
    {
        abort_unless($this->store($request), 403);
        $now = Carbon::now('Asia/Kolkata');
        $days = [];
        HelpSlot::whereDoesntHave('request')->where('slot_date', '>=', $now->toDateString())->orderBy('slot_date')->orderBy('slot_time')->get()
            ->filter(fn (HelpSlot $x) => $x->startsAt()->gt($now))
            ->each(function (HelpSlot $x) use (&$days) {
                $days[$x->slot_date->toDateString()]['label'] = $x->slot_date->format('D, j M Y');
                $days[$x->slot_date->toDateString()]['slots'][] = ['id' => $x->id, 'time' => date('g:i A', strtotime($x->slot_time))];
            });

        return response()->json(['days' => array_values($days)]);
    }

    public function help(Request $request): JsonResponse
    {
        $s = $this->store($request);
        abort_unless($s, 403);
        $d = $request->validate(['slot_id' => ['required', 'integer']], ['slot_id.required' => 'Choose a time slot.']);
        if ($this->openRequest($s)) {
            return response()->json(['message' => 'Invalid', 'errors' => ['slot_id' => ['You already have a visit request.']]], 422);
        }
        $r = DB::transaction(function () use ($s, $d) {
            $slot = HelpSlot::lockForUpdate()->find($d['slot_id']);
            if (!$slot || $slot->request()->exists() || !$slot->startsAt()->gt(Carbon::now('Asia/Kolkata'))) return null;

            return HelpRequest::create(['store_id' => $s->id, 'slot_id' => $slot->id])->load('slot');
        });
        if (!$r) return response()->json(['message' => 'Invalid', 'errors' => ['slot_id' => ['This slot is no longer available. Choose another.']]], 422);

        return response()->json(['message' => 'Our team member will visit on ' . $r->slot->label() . '.']);
    }
}
