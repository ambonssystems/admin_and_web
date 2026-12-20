<?php

namespace App\Http\Controllers;

use App\Models\Partner;
use App\Services\EmailGuard;
use App\Services\PartnerOtp;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Public "Become a partner" flow (step 1). */
class PartnerController extends Controller
{
    public function create(): View
    {
        return view('partner.apply', ['termsHtml' => \App\Services\PartnerTerms::html(), 'termsVersion' => \App\Services\PartnerTerms::version()]);
    }

    /** Text fields + anti-fake checks shared by "send code" and the final save. */
    private function identity(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', new \App\Rules\Plain('name')],
            'mobile' => ['required', 'regex:/^[6-9][0-9]{9}$/'],
            'email' => ['required', 'email:rfc', 'max:190'],
            'state' => ['required', 'string', 'max:80', new \App\Rules\Plain('title')],
            'district' => ['required', 'string', 'max:80', new \App\Rules\Plain('title')],
            'km_range' => ['required', 'integer', 'min:1', 'max:1000'],
        ], ['mobile.regex' => 'Enter a valid 10-digit Indian mobile number.', 'email.email' => 'Enter a valid email address.']);
        $data['email'] = strtolower(trim($data['email']));

        if (Partner::where('email', $data['email'])->orWhere('mobile', $data['mobile'])->exists()) {
            throw \Illuminate\Validation\ValidationException::withMessages(['email' => 'An application with this email or mobile already exists. Use Partner login to see its status.']);
        }
        if ($problem = EmailGuard::problem($data['email'])) {
            throw \Illuminate\Validation\ValidationException::withMessages(['email' => $problem]);
        }

        return $data;
    }

    /** Step 1: validate the details, then email a verification code. */
    public function requestOtp(Request $request): JsonResponse
    {
        $data = $this->identity($request);
        $r = PartnerOtp::issue('apply', $data['email'], $data['mobile'], $request->ip(), $data['name']);
        if (isset($r['error'])) return response()->json(['message' => $r['error'], 'retry_after' => $r['retry_after']], 429);

        return response()->json($r + ['email_masked' => PartnerOtp::mask($data['email'])]);
    }

    /** Step 2: check the code. */
    public function verifyOtp(Request $request): JsonResponse
    {
        $d = $request->validate(['token' => ['required', 'string', 'max:64'], 'code' => ['required', 'string', 'max:10']]);
        $r = PartnerOtp::verify($d['token'], 'apply', $d['code']);

        return $r['ok'] ? response()->json(['verified' => true]) : response()->json(['message' => $r['error']], 422);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $request->validate(['otp_token' => ['required', 'string', 'max:64']], ['otp_token.required' => 'Please verify your email first.']);
        $ident = $this->identity($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', new \App\Rules\Plain('name')],
            'mobile' => ['required', 'regex:/^[6-9][0-9]{9}$/'],
            'state' => ['required', 'string', 'max:80', new \App\Rules\Plain('title')],
            'district' => ['required', 'string', 'max:80', new \App\Rules\Plain('title')],
            'km_range' => ['required', 'integer', 'min:1', 'max:1000'],
            'email' => ['required', 'email'],
            'accept_terms' => ['accepted'],
            'aadhaar_file' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'aadhaar_back' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'dl_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'dl_back' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'selfie_file' => ['required', 'file', 'mimes:jpg,jpeg,png', 'max:5120'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'loc_accuracy' => ['nullable', 'numeric', 'min:0'],
            'loc_at' => ['nullable', 'date'],
            'selfie_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'selfie_lng' => ['nullable', 'numeric', 'between:-180,180'],
            'selfie_accuracy' => ['nullable', 'numeric', 'min:0'],
            'selfie_at' => ['nullable', 'date'],
        ], [
            'mobile.regex' => 'Enter a valid 10-digit Indian mobile number.',
            'accept_terms.accepted' => 'Please accept the Partner Terms and Conditions.',
            'aadhaar_back.required' => 'Aadhaar back side upload karna zaroori hai.',
            'aadhaar_file.max' => 'Aadhaar file must be 5 MB or smaller.',
            'aadhaar_file.mimes' => 'Aadhaar file must be JPG, PNG or PDF.',
            'selfie_file.required' => 'Please take a live selfie.',
            'dl_file.max' => 'Driving Licence file must be 5 MB or smaller.',
            'dl_file.mimes' => 'Driving Licence file must be JPG, PNG or PDF.',
        ]);

        if (!PartnerOtp::consume($request->input('otp_token'), $ident['email'])) {
            return response()->json(['message' => 'Email verification expired. Please verify again.', 'errors' => ['email' => ['Email verification expired. Please verify again.']]], 422);
        }

        // "local" disk = storage/app/private — not web-accessible.
        $file = $request->file('aadhaar_file');
        $path = \App\Services\Media::putPrivate($file, 'partner-ids');
        $dl = $request->file('dl_file');
        $dlPath = $dl ? \App\Services\Media::putPrivate($dl, 'partner-ids') : null;
        $aadhaarBack = \App\Services\Media::putPrivate($request->file('aadhaar_back'), 'partner-ids');
        $dlBack = ($b = $request->file('dl_back')) ? \App\Services\Media::putPrivate($b, 'partner-ids') : null;
        $selfiePath = \App\Services\Media::putPrivate($request->file('selfie_file'), 'partner-ids');

        $partner = \Illuminate\Support\Facades\DB::transaction(function () use ($request, $data, $ident, $path, $file, $selfiePath, $aadhaarBack, $dlBack, $dlPath, $dl) {
        $partner = Partner::create([
            'public_token' => Str::random(40),
            'name' => trim($data['name']),
            'mobile' => $data['mobile'],
            'email' => $ident['email'],
            'email_verified_at' => now(),
            'state' => trim($data['state']),
            'district' => trim($data['district']),
            'km_range' => (int) $data['km_range'],
            'id_type' => 'aadhaar',
            'id_file_path' => $path,
            'id_original_name' => Str::limit($file->getClientOriginalName(), 200, ''),
            'selfie_file_path' => $selfiePath,
            'aadhaar_back_path' => $aadhaarBack,
            'dl_back_path' => $dlBack,
            'latitude' => $data['latitude'] ?? null,
            'longitude' => $data['longitude'] ?? null,
            'loc_accuracy' => $data['loc_accuracy'] ?? null,
            'loc_at' => !empty($data['loc_at']) ? Carbon::parse($data['loc_at'])->timezone(config('app.timezone')) : null,
            'selfie_lat' => $data['selfie_lat'] ?? null,
            'selfie_lng' => $data['selfie_lng'] ?? null,
            'selfie_accuracy' => $data['selfie_accuracy'] ?? null,
            'selfie_at' => !empty($data['selfie_at']) ? Carbon::parse($data['selfie_at'])->timezone(config('app.timezone')) : null,
            'dl_file_path' => $dlPath,
            'dl_original_name' => $dl ? Str::limit($dl->getClientOriginalName(), 200, '') : null,
            'status' => 'pending',
        ]);
        \App\Services\PartnerTerms::record($partner, $request);   // same transaction: no consent record, no partner

        return $partner;
        });

        \App\Services\WelcomeMail::queuePartner($partner);
        \App\Models\PartnerLog::add($partner->id, $partner->name, 'created', 'Application submitted');
        \App\Services\VisitorTracker::linkLead('partner', $partner->id, 'Partner application: ' . $partner->name);

        $url = route('partner.login');

        return $request->expectsJson() ? response()->json(['submitted' => true, 'login_url' => $url]) : redirect($url);
    }

    public function status(string $token): View
    {
        $partner = Partner::where('public_token', $token)->firstOrFail();

        return view('partner.status', ['partner' => $partner]);
    }
}
