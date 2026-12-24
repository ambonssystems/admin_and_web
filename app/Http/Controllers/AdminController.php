<?php

namespace App\Http\Controllers;

use App\Models\AdminUser;
use App\Models\ChatLead;
use App\Models\CustomPage;
use Database\Seeders\AmbonsCmsSeeder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminController extends Controller
{
    private function requireAuth(Request $request): ?JsonResponse
    {
        if (!$request->session()->get('ambons_admin_logged_in', false)) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }
        return null;
    }

    public function index(Request $request): View
    {
        $site = AmbonsCmsSeeder::ensureSeeded();
        $admin = $request->session()->get('ambons_admin_logged_in', false) ? AdminUser::find($request->session()->get('ambons_admin_id')) : null;
        $authenticated = (bool) $admin;   // a signed-in session whose admin no longer exists is signed out
        if ($authenticated) {   // this browser is ours: keep its visits out of the real-visitor numbers
            \Illuminate\Support\Facades\Cookie::queue('amb_team', '1', 525600);
            if ($vid = \App\Services\VisitorTracker::cookieId()) \Illuminate\Support\Facades\DB::table('visitors')->where('visitor_id', $vid)->update(['is_own' => true]);
        }

        return view('admin.index', [
            'site' => $site,
            'authenticated' => $authenticated,
            'adminUser' => $admin,
        ]);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:180'],
            'password' => ['required', 'string', 'min:6', 'max:120'],
        ]);

        $email = strtolower(trim($data['email']));
        $lock = 'admin-login:' . $email;   // per account (not per IP): spreading guesses over many IPs does not help
        $admin = AdminUser::where('email', $email)->first();
        $limited = !$admin?->requiresTwoFactor();   // two-factor on: the code is the protection, no attempt limit
        if ($limited && RateLimiter::tooManyAttempts($lock, \App\Services\PartnerOtp::settings()['admin_max_attempts'])) {
            return response()->json(['message' => 'Too many wrong sign-in attempts. Try again in ' . max(1, (int) ceil(RateLimiter::availableIn($lock) / 60)) . ' minute(s).'], 429);
        }

        if (!$admin || !Hash::check($data['password'], $admin->password)) {
            if ($limited) RateLimiter::hit($lock, 900);   // unknown emails count too
            return response()->json(['message' => 'Invalid admin email or password.'], 401);
        }
        RateLimiter::clear($lock);

        if ($admin->requiresTwoFactor() && !AdminTwoFactorController::deviceTrusted($request, $admin)) {
            AdminTwoFactorController::beginChallenge($request, $admin);
            return response()->json(['two_factor' => true]);
        }

        return $this->completeLogin($request, $admin);
    }

    public function completeLogin(Request $request, AdminUser $admin): JsonResponse
    {
        $request->session()->regenerate();
        $request->session()->put('ambons_admin_logged_in', true);
        $request->session()->put('ambons_admin_id', $admin->id);
        $admin->update(['last_login_at' => now()]);

        return response()->json([
            'authenticated' => true,
            'site' => AmbonsCmsSeeder::ensureSeeded(),
            'profile' => $admin->fresh(),
            'csrf_token' => csrf_token(),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->session()->forget(['ambons_admin_logged_in', 'ambons_admin_id']);
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return response()->json([
            'authenticated' => false,
            'csrf_token' => csrf_token(),
        ]);
    }

    public function getProfile(Request $request): JsonResponse
    {
        if ($err = $this->requireAuth($request)) return $err;
        $admin = AdminUser::find($request->session()->get('ambons_admin_id'));
        if (!$admin) return response()->json(['message' => 'Please sign in again.'], 401);
        return response()->json(['profile' => $admin]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        if ($err = $this->requireAuth($request)) return $err;
        $admin = AdminUser::find($request->session()->get('ambons_admin_id'));
        if (!$admin) return response()->json(['message' => 'Please sign in again.'], 401);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', new \App\Rules\Plain('name')],
            'email' => ['required', 'email', 'max:180', 'unique:admin_users,email,' . $admin->id],
            'phone' => ['nullable', 'string', 'regex:/^[0-9+() -]{6,20}$/'],
            'role' => ['nullable', 'string', 'max:80', new \App\Rules\Plain('title')],
            'bio' => ['nullable', 'string', 'max:1000', new \App\Rules\Plain('text')],
            'current_password' => ['nullable', 'string', 'max:120'],
            'new_password' => ['nullable', 'string', 'min:8', 'max:120'],
        ]);

        $admin->name = trim($data['name']);
        $admin->email = strtolower(trim($data['email']));
        $admin->phone = trim((string) ($data['phone'] ?? '')) ?: null;
        $admin->role = trim((string) ($data['role'] ?? '')) ?: 'Super Admin';
        $admin->bio = trim((string) ($data['bio'] ?? '')) ?: null;

        if (!empty($data['new_password'])) {
            if (empty($data['current_password']) || !Hash::check($data['current_password'], $admin->password)) {
                return response()->json(['message' => 'Current password is incorrect.'], 422);
            }
            $admin->password = Hash::make($data['new_password']);
        }

        $admin->save();

        return response()->json([
            'message' => 'Admin profile updated successfully!',
            'profile' => $admin->fresh(),
        ]);
    }

    public function uploadAvatar(Request $request): JsonResponse
    {
        if ($err = $this->requireAuth($request)) return $err;
        $request->validate([
            'avatar' => ['required', 'file', 'mimes:png,jpg,jpeg,webp', 'max:3072'],
        ]);

        $admin = AdminUser::find($request->session()->get('ambons_admin_id'));
        if (!$admin) return response()->json(['message' => 'Please sign in again.'], 401);
        $file = $request->file('avatar');
        $ext = strtolower($file->getClientOriginalExtension());
        $old = $admin->getRawOriginal('avatar_path');
        $path = \App\Services\Media::putPrivate($file, 'people/admin', 'avatar-' . $admin->id . '-' . time() . '.' . $ext);   // private, not Cloudinary
        $admin->update(['avatar_path' => $path]);
        if ($old && str_starts_with($old, 'people/')) \Illuminate\Support\Facades\Storage::disk('local')->delete($old);   // the photo this one replaces
        elseif ($old && str_starts_with($old, '/uploads/admin/') && is_file($f = public_path(ltrim($old, '/')))) @unlink($f);

        return response()->json([
            'message' => 'Profile photo updated!',
            'avatar_path' => $admin->avatar_path,
            'profile' => $admin->fresh(),
        ]);
    }

    public function getContent(Request $request): JsonResponse
    {
        if ($err = $this->requireAuth($request)) {
            return $err;
        }

        $site = AmbonsCmsSeeder::ensureSeeded();
        $leads = ChatLead::orderByDesc('created_at')->limit(50)->get();

        return response()->json([
            'site' => $site,
            'leads' => $leads,
            'pages' => CustomPage::orderBy('sort_order')->orderBy('id')->get(),
            'new_leads_count' => ChatLead::where('status', 'new')->count(),
        ]);
    }

    public function updateSection(Request $request, string $section): JsonResponse
    {
        if ($err = $this->requireAuth($request)) {
            return $err;
        }

        $allowed = [
            'seo',
            'brand',
            'theme',
            'hero',
            'marquee_fields',
            'services_section',
            'how_section',
            'contact_section',
            'footer_section',
            'chat_section',
        ];

        if (!in_array($section, $allowed, true)) {
            return response()->json(['message' => 'Invalid section'], 422);
        }

        $payload = $request->input('data');
        if (!is_array($payload)) {
            return response()->json(['message' => 'Invalid section payload'], 422);
        }
        if ($problem = \App\Services\SectionValidator::error($section, $payload)) {
            return response()->json(['message' => $problem, 'errors' => ['data' => [$problem]]], 422);
        }

        $site = AmbonsCmsSeeder::ensureSeeded();
        $site->update([$section => $payload]);

        return response()->json([
            'message' => 'Saved & published to Ambons website',
            'site' => $site->fresh(),
        ]);
    }

    public function resetContent(Request $request): JsonResponse
    {
        if ($err = $this->requireAuth($request)) {
            return $err;
        }

        $site = AmbonsCmsSeeder::resetDefaults();

        return response()->json([
            'message' => 'Ambons website content reset to defaults',
            'site' => $site,
        ]);
    }

    public function updateLeadStatus(Request $request, ChatLead $lead): JsonResponse
    {
        if ($err = $this->requireAuth($request)) {
            return $err;
        }

        $status = in_array($request->input('status'), ['new', 'read', 'replied'], true)
            ? $request->input('status')
            : 'read';

        $lead->update(['status' => $status]);

        return response()->json([
            'message' => 'Lead status updated',
            'lead' => $lead->fresh(),
            'new_leads_count' => ChatLead::where('status', 'new')->count(),
        ]);
    }

    public function destroyLead(Request $request, ChatLead $lead): JsonResponse
    {
        if ($err = $this->requireAuth($request)) {
            return $err;
        }

        $lead->delete();

        return response()->json([
            'message' => 'Lead deleted',
            'new_leads_count' => ChatLead::where('status', 'new')->count(),
        ]);
    }

    public function uploadMedia(Request $request): JsonResponse
    {
        if ($err = $this->requireAuth($request)) {
            return $err;
        }

        $type = in_array($request->input('type'), ['logo', 'footer_logo', 'login_logo', 'favicon'], true)
            ? $request->input('type')
            : 'logo';

        $request->validate([
            'file' => ['required', 'file', 'max:4096', 'mimes:png,jpg,jpeg,webp,ico'],
        ]);

        $file = $request->file('file');
        $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
        $url = \App\Services\Media::put($file, 'brand', $type . '-' . time() . '.' . $ext, $type !== 'favicon');   // Cloudinary

        $site = AmbonsCmsSeeder::ensureSeeded();
        $brand = $site->brand ?? [];
        $key = match ($type) {
            'favicon' => 'favicon_url',
            'footer_logo' => 'footer_logo_url',
            'login_logo' => 'login_logo_url',
            default => 'logo_url',
        };
        $brand[$key] = $url;
        $site->update(['brand' => $brand]);

        $msg = match ($type) {
            'favicon' => 'Favicon uploaded & applied',
            'footer_logo' => 'Footer logo uploaded & applied',
            'login_logo' => 'Login page logo uploaded & applied',
            default => 'Brand logo uploaded & applied to website and admin',
        };

        return response()->json([
            'message' => $msg,
            'url' => $url,
            'site' => $site->fresh(),
        ]);
    }

    public function deleteMedia(Request $request, string $type): JsonResponse
    {
        if ($err = $this->requireAuth($request)) {
            return $err;
        }

        $key = match ($type) {
            'favicon' => 'favicon_url',
            'footer_logo' => 'footer_logo_url',
            'login_logo' => 'login_logo_url',
            default => 'logo_url',
        };
        $site = AmbonsCmsSeeder::ensureSeeded();
        $brand = $site->brand ?? [];
        $brand[$key] = '';
        $site->update(['brand' => $brand]);

        return response()->json([
            'message' => match ($type) {
                'favicon' => 'Favicon removed',
                'footer_logo' => 'Footer logo removed',
                'login_logo' => 'Login page logo removed (using text)',
                default => 'Logo removed (using text wordmark)',
            },
            'site' => $site->fresh(),
        ]);
    }

    public function savePage(Request $request): JsonResponse
    {
        if ($err = $this->requireAuth($request)) {
            return $err;
        }

        $data = $request->validate([
            'id' => ['nullable', 'integer'],
            'title' => ['required', 'string', 'max:200', new \App\Rules\Plain('title')],
            'slug' => ['nullable', 'string', 'max:180', 'regex:/^[A-Za-z0-9 _-]*$/'],
            'footer_column' => ['nullable', 'in:legal,company'],
            'content' => ['required', 'string', 'max:100000'],
            'meta_title' => ['nullable', 'string', 'max:255', new \App\Rules\Plain('text')],
            'meta_description' => ['nullable', 'string', 'max:500', new \App\Rules\Plain('text')],
            'show_in_footer' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer'],
        ]);

        $page = !empty($data['id']) ? CustomPage::findOrFail($data['id']) : new CustomPage();
        $slug = Str::slug(($data['slug'] ?? '') ?: $data['title']);

        $page->fill([
            'title' => $data['title'],
            'slug' => $slug,
            'footer_column' => $data['footer_column'] ?? 'legal',
            'content' => trim(strip_tags($data['content'])),   // custom pages are plain text (blank line = new paragraph)
            'meta_title' => ($data['meta_title'] ?? '') ?: ($data['title'] . ' | Ambons Systems'),
            'meta_description' => $data['meta_description'] ?? '',
            'show_in_footer' => array_key_exists('show_in_footer', $data) ? (bool) $data['show_in_footer'] : true,
            'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true,
            'sort_order' => isset($data['sort_order']) ? (int) $data['sort_order'] : ($page->exists ? $page->sort_order : (CustomPage::max('sort_order') + 1)),
        ])->save();

        return response()->json([
            'message' => "Page saved: /{$page->slug}",
            'data' => $page,
            'pages' => CustomPage::orderBy('sort_order')->orderBy('id')->get(),
        ]);
    }

    public function togglePage(Request $request, CustomPage $customPage): JsonResponse
    {
        if ($err = $this->requireAuth($request)) {
            return $err;
        }
        $updates = [];
        if ($request->has('is_active')) $updates['is_active'] = (bool) $request->input('is_active');
        if ($request->has('show_in_footer')) $updates['show_in_footer'] = (bool) $request->input('show_in_footer');
        $customPage->update($updates);

        return response()->json([
            'message' => 'Page updated',
            'pages' => CustomPage::orderBy('sort_order')->orderBy('id')->get(),
        ]);
    }

    public function destroyPage(Request $request, CustomPage $customPage): JsonResponse
    {
        if ($err = $this->requireAuth($request)) {
            return $err;
        }
        $customPage->delete();
        return response()->json([
            'message' => 'Page deleted',
            'pages' => CustomPage::orderBy('sort_order')->orderBy('id')->get(),
        ]);
    }
}

