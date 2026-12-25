<?php

namespace App\Http\Controllers;

use App\Models\Store;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/** "Set up your medical store": the details FSDA needs. */
class StoreSetupController extends Controller
{
    private function store(Request $r): ?Store
    {
        return Store::find($r->session()->get('store_id'));
    }

    public function show(Request $request): View|\Illuminate\Http\RedirectResponse
    {
        $s = $this->store($request);
        if (!$s) return redirect()->route('partner.login');

        return view('partner.store-setup', ['store' => $s]);
    }

    public function save(Request $request): JsonResponse
    {
        $s = $this->store($request);
        abort_unless($s, 403);
        $img = ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'];
        foreach (['drug_licence_no', 'pharmacist_reg_no'] as $k) {
            if (is_string($v = $request->input($k))) $request->merge([$k => strtoupper(preg_replace('/\s+/', '', $v))]);
        }
        $d = $request->validate([
            'store_name' => ['required', 'string', 'max:120', new \App\Rules\Plain('title')],
            'store_type' => ['required', 'in:retail,wholesale'],
            'state' => ['required', \Illuminate\Validation\Rule::in(array_keys(Store::districts()))],
            'city' => ['required', \Illuminate\Validation\Rule::in(Store::districts()[(string) $request->input('state')] ?? [])],
            'drug_licence_no' => ['required', 'string', 'min:5', 'max:40', 'regex:/' . Store::LICENCE_REGEX . '/'],
            'licence_holder' => ['required', 'string', 'max:120', new \App\Rules\Plain('title')],
            'licence_address' => ['required', 'string', 'max:300', new \App\Rules\Plain('address')],
            'licence_valid_upto' => ['required', 'date_format:d/m/Y', 'after:today'],
            'store_address' => ['required', 'string', 'min:20', 'max:300', new \App\Rules\Plain('address')],
            'pincode' => ['required', 'regex:/' . Store::PINCODE_REGEX . '/'],
            'pharmacist_name' => ['required', 'string', 'max:120', new \App\Rules\Plain('name')],
            'opens_at' => ['nullable', 'date_format:H:i', 'required_with:closes_at'],
            'closes_at' => ['nullable', 'date_format:H:i', 'required_with:opens_at'],
            'closed_day' => ['nullable', 'integer', 'between:0,6'],
            'pharmacist_reg_no' => ['nullable', 'required_if:store_type,retail', 'string', 'max:25', 'regex:/' . Store::PHARMACIST_REG_REGEX . '/'],
            'drug_licence_no2' => ['nullable', 'string', 'min:5', 'max:40', 'regex:/' . Store::LICENCE_REGEX . '/'],
            'gstin' => ['nullable', 'regex:/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][0-9A-Z]Z[0-9A-Z]$/i'],
            'constitution' => ['nullable', \Illuminate\Validation\Rule::in(Store::CONSTITUTIONS)],
            'licence_issued_on' => ['nullable', 'date_format:d/m/Y', 'before_or_equal:today'],
            'pharmacist_guardian' => ['nullable', 'string', 'max:120', new \App\Rules\Plain('name')],
            'pharmacist_qualification' => ['nullable', \Illuminate\Validation\Rule::in(Store::QUALIFICATIONS)],
            'pharmacist_reg_date' => ['nullable', 'date_format:d/m/Y', 'before_or_equal:today'],
            'pharmacist_valid_upto' => ['nullable', 'date_format:d/m/Y'],
            'pharmacist_photo' => [$s->pharmacist_photo ? 'nullable' : 'required', ...$img],
            'logo' => ['nullable', ...$img, 'dimensions:min_ratio=3/2'],
            'favicon' => ['nullable', ...$img, 'dimensions:ratio=1/1'],
            'store_photo' => ['nullable', ...$img],
            'drug_licence_doc' => ['nullable', ...$img], 'pharmacy_licence_doc' => ['nullable', ...$img],
            'remove_drug_licence_doc' => ['nullable', 'boolean'], 'remove_pharmacy_licence_doc' => ['nullable', 'boolean'],
        ], [
            'drug_licence_no.regex' => 'Enter a valid drug licence number.',
            'licence_valid_upto.date_format' => 'Enter the date as DD/MM/YYYY.',
            'licence_valid_upto.after' => 'The licence must be valid beyond today.',
            'drug_licence_no.min' => 'Enter a valid drug licence number.',
            'pharmacist_reg_no.regex' => 'Enter a valid registration number.',
            'store_address.min' => 'Enter the full address: shop number, street, area and city.',
            'pincode.regex' => 'Enter a valid 6-digit Indian pincode.',
            'logo.dimensions' => 'The logo must be horizontal (wider than tall), for example 600 x 200.', 'favicon.dimensions' => 'The icon must be square (1:1), for example 512 x 512.', 'favicon.max' => 'The icon must be under 2 MB.', 'pharmacist_photo.max' => 'The photo must be under 2 MB.', 'logo.max' => 'The logo must be under 2 MB.', 'store_photo.max' => 'The photo must be under 2 MB.',
            '*.uploaded' => 'The upload failed. The file must be under 2 MB.',
            '*.image' => 'Upload an image (JPG, PNG or WebP).', '*.mimes' => 'Upload an image (JPG, PNG or WebP).',
            'pharmacist_reg_no.required_if' => 'A retail store needs the pharmacist registration number.',
            '*.required' => 'This field is required.',
        ]);
        $licence = $d['drug_licence_no'];
        if (Store::where('drug_licence_no', $licence)->where('id', '!=', $s->id)->exists()) {
            return response()->json(['message' => 'Invalid', 'errors' => ['drug_licence_no' => ['This drug licence number is already registered.']]], 422);
        }
        $paths = [];
        foreach (['pharmacist_photo' => 'pharmacist', 'logo' => 'logo', 'favicon' => 'favicon', 'store_photo' => 'storefront'] as $field => $prefix) {
            if ($request->file($field) instanceof UploadedFile) $paths[$field] = $this->keep($request->file($field), $s, $prefix, $field !== 'pharmacist_photo');
        }
        foreach (['drug_licence_doc', 'pharmacy_licence_doc'] as $k) {
            $new = $request->file($k);
            if (!$new && !$request->boolean('remove_' . $k)) continue;
            $old = $s->$k;
            $paths[$k] = $new ? \App\Services\Media::putPrivate($new, 'licences/' . $s->id) : null;
            if ($old) \Illuminate\Support\Facades\Storage::disk('local')->delete($old);
        }
        $date = fn ($k) => empty($d[$k]) ? null : Carbon::createFromFormat('d/m/Y', $d[$k])->toDateString();
        $more = ['gstin' => strtoupper((string) ($d['gstin'] ?? '')) ?: null, 'drug_licence_no2' => strtoupper((string) ($d['drug_licence_no2'] ?? '')) ?: null, 'constitution' => $d['constitution'] ?? null, 'licence_issued_on' => $date('licence_issued_on'),
            'pharmacist_guardian' => $d['pharmacist_guardian'] ?? null, 'pharmacist_qualification' => $d['pharmacist_qualification'] ?? null,
            'pharmacist_reg_date' => $date('pharmacist_reg_date'), 'pharmacist_valid_upto' => $date('pharmacist_valid_upto'),
            'opens_at' => $d['opens_at'] ?? null, 'closes_at' => $d['closes_at'] ?? null, 'closed_day' => $d['closed_day'] ?? null];
        // a renewal (later validity) keeps the earlier licence in the list on the website
        if ($s->drug_licence_no && $s->licence_valid_upto && $date('licence_valid_upto') > substr((string) $s->licence_valid_upto, 0, 10)) {
            $more['licence_history'] = [...($s->licence_history ?? []), ['no' => $s->drug_licence_no, 'no2' => $s->drug_licence_no2, 'holder' => $s->licence_holder,
                'from' => substr((string) $s->licence_issued_on, 0, 10) ?: null, 'upto' => substr((string) $s->licence_valid_upto, 0, 10)]];
        }
        $s->update($paths + $more + [
            'store_name' => $d['store_name'], 'store_type' => $d['store_type'], 'state' => $d['state'], 'city' => $d['city'], 'drug_licence_no' => $licence, 'licence_holder' => $d['licence_holder'], 'licence_address' => $d['licence_address'],
            'licence_valid_upto' => Carbon::createFromFormat('d/m/Y', $d['licence_valid_upto'])->toDateString(), 'store_address' => $d['store_address'], 'pincode' => $d['pincode'],
            'pharmacist_name' => $d['pharmacist_name'], 'pharmacist_reg_no' => $d['pharmacist_reg_no'] ?? null, 'setup_done_at' => $s->setup_done_at ?? now(),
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
}
