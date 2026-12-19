<?php

namespace App\Http\Controllers;

use App\Models\Partner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Public "Become a partner" flow (step 1). */
class PartnerController extends Controller
{
    public function create(): View
    {
        return view('partner.apply');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'mobile' => ['required', 'regex:/^[6-9][0-9]{9}$/'],
            'state' => ['required', 'string', 'max:80'],
            'district' => ['required', 'string', 'max:80'],
            'km_range' => ['required', 'integer', 'min:1', 'max:1000'],
            'id_type' => ['required', 'in:aadhaar,driving_licence'],
            'id_file' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ], [
            'mobile.regex' => 'Enter a valid 10-digit Indian mobile number.',
            'id_file.max' => 'ID file must be 5 MB or smaller.',
            'id_file.mimes' => 'ID file must be JPG, PNG or PDF.',
        ]);

        $file = $request->file('id_file');
        // "local" disk = storage/app/private — not web-accessible.
        $path = $file->store('partner-ids', 'local');

        $partner = Partner::create([
            'public_token' => Str::random(40),
            'name' => trim($data['name']),
            'mobile' => $data['mobile'],
            'state' => trim($data['state']),
            'district' => trim($data['district']),
            'km_range' => (int) $data['km_range'],
            'id_type' => $data['id_type'],
            'id_file_path' => $path,
            'id_original_name' => Str::limit($file->getClientOriginalName(), 200, ''),
            'status' => 'pending',
        ]);

        return redirect()->route('partner.status', $partner->public_token);
    }

    public function status(string $token): View
    {
        $partner = Partner::where('public_token', $token)->firstOrFail();

        return view('partner.status', ['partner' => $partner]);
    }
}
