<?php

namespace App\Http\Controllers;

use App\Models\Store;
use App\Services\Media;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** The owner's licence management: earlier or extra drug licences, and pharmacists besides the main one. Own store only. */
class StoreLicenceController extends Controller
{
    private function store(Request $r): Store
    {
        $s = Store::find($r->session()->get('store_id'));
        abort_unless($s, 403);

        return $s;
    }

    private function back(string $msg, string $key = 'notice'): RedirectResponse
    {
        return redirect()->to(route('store.setup') . '#licences')->with($key, $msg);
    }

    public function addLicence(Request $request): RedirectResponse
    {
        return $this->saveLicence($request, null);
    }

    public function updateLicence(Request $request, int $index): RedirectResponse
    {
        return $this->saveLicence($request, $index);
    }

    private function saveLicence(Request $request, ?int $index): RedirectResponse
    {
        $s = $this->store($request);
        $all = $s->licence_history ?? [];
        abort_unless($index === null || isset($all[$index]), 404);
        $v = Validator::make(['no' => strtoupper(preg_replace('/\s+/', '', (string) $request->input('no')))] + $request->all(), [
            'no' => ['required', 'string', 'min:5', 'max:40', 'regex:/' . Store::LICENCE_REGEX . '/'],
            'form' => ['required', 'in:20,21'],
            'holder' => ['required', 'string', 'max:120', new \App\Rules\Plain('title')],
            'from' => ['nullable', 'date_format:d/m/Y', 'before_or_equal:today'],
            'upto' => ['required', 'date_format:d/m/Y'],
        ]);
        if ($v->fails()) return $this->back($v->errors()->first(), 'error');
        $d = $this->dates($v->validated());
        if ($index === null && count($all) >= 20) return $this->back('You can keep up to 20 licences.', 'error');
        $row = ['no' => $d['form'] === '20' ? $d['no'] : null, 'no2' => $d['form'] === '21' ? $d['no'] : null, 'holder' => $d['holder'], 'from' => $d['from'] ?? null, 'upto' => $d['upto']];
        // a renewal entry can carry both numbers: the one not being edited stays
        if ($index !== null) $row[$d['form'] === '20' ? 'no2' : 'no'] = $all[$index][$d['form'] === '20' ? 'no2' : 'no'] ?? null;
        $all[$index ?? count($all)] = $row;
        $s->update(['licence_history' => array_values($all)]);

        return $this->back($index === null ? 'Licence added.' : 'Licence saved.');
    }

    public function removeLicence(Request $request, int $index): RedirectResponse
    {
        $s = $this->store($request);
        $all = $s->licence_history ?? [];
        abort_unless(isset($all[$index]), 404);
        unset($all[$index]);
        $s->update(['licence_history' => array_values($all)]);

        return $this->back('Licence removed.');
    }

    public function addPharmacist(Request $request): RedirectResponse
    {
        return $this->savePharmacist($request, null);
    }

    public function updatePharmacist(Request $request, string $id): RedirectResponse
    {
        return $this->savePharmacist($request, $id);
    }

    private function savePharmacist(Request $request, ?string $id): RedirectResponse
    {
        $s = $this->store($request);
        $all = $s->more_pharmacists ?? [];
        $at = $id === null ? null : collect($all)->search(fn ($p) => $p['id'] === $id);
        abort_if($at === false, 404);
        $old = $at === null ? [] : $all[$at];
        $img = ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'];
        $v = Validator::make(['reg_no' => strtoupper(preg_replace('/\s+/', '', (string) $request->input('reg_no')))] + $request->all(), [
            'name' => ['required', 'string', 'max:120', new \App\Rules\Plain('name')],
            'reg_no' => ['required', 'string', 'max:25', 'regex:/' . Store::PHARMACIST_REG_REGEX . '/'],
            'qualification' => ['nullable', Rule::in(Store::QUALIFICATIONS)],
            'reg_date' => ['nullable', 'date_format:d/m/Y', 'before_or_equal:today'],
            'valid_upto' => ['nullable', 'date_format:d/m/Y'],
            'photo' => [$at === null ? 'required' : 'nullable', ...$img],
            'certificate' => ['nullable', ...$img],
        ]);
        if ($v->fails()) return $this->back($v->errors()->first(), 'error');
        if ($at === null && count($all) >= 8) return $this->back('You can add up to 8 more pharmacists.', 'error');
        $d = $this->dates($v->validated());
        $row = ['id' => $old['id'] ?? strtolower(Str::random(8)), 'name' => $d['name'], 'reg_no' => $d['reg_no'], 'qualification' => $d['qualification'] ?? null, 'reg_date' => $d['reg_date'] ?? null,
            'valid_upto' => $d['valid_upto'] ?? null, 'photo' => $old['photo'] ?? null, 'certificate' => $old['certificate'] ?? null];
        foreach (['photo' => 'people/pharmacist', 'certificate' => 'licences/' . $s->id] as $k => $dir) {
            if (!$request->file($k)) continue;
            if ($row[$k]) Storage::disk('local')->delete($row[$k]);
            $row[$k] = Media::putPrivate($request->file($k), $dir);
        }
        $all[$at ?? count($all)] = $row;
        $s->update(['more_pharmacists' => array_values($all)]);

        return $this->back($at === null ? 'Pharmacist added.' : 'Pharmacist saved.');
    }

    private function dates(array $d): array
    {
        foreach (['from', 'upto', 'reg_date', 'valid_upto'] as $k) if (!empty($d[$k])) $d[$k] = Carbon::createFromFormat('d/m/Y', $d[$k])->toDateString();

        return $d;
    }

    public function removePharmacist(Request $request, string $id): RedirectResponse
    {
        $s = $this->store($request);
        $gone = collect($s->more_pharmacists ?? [])->firstWhere('id', $id);
        abort_unless($gone, 404);
        Storage::disk('local')->delete(array_filter([$gone['photo'] ?? null, $gone['certificate'] ?? null]));
        $s->update(['more_pharmacists' => collect($s->more_pharmacists)->where('id', '!=', $id)->values()->all()]);

        return $this->back('Pharmacist removed.');
    }

    /** The owner's own certificate, for the popup: drug, pharmacy, or p-<id>. */
    public function picture(Request $request, string $kind)
    {
        $path = \App\Services\LicencePicture::path($this->store($request), $kind);
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']);
    }
}
