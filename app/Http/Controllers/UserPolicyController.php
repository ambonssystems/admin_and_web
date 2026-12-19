<?php

namespace App\Http\Controllers;

use App\Models\MarketingSetting;
use App\Services\HtmlSanitizer;
use App\Services\UserPolicy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class UserPolicyController extends Controller
{
    public function show()
    {
        $at = UserPolicy::updatedAt();

        return view('website.user-policy', ['html' => UserPolicy::html(), 'updated' => $at ? Carbon::parse($at)->format('j F Y') : null]);
    }

    public function adminShow(Request $request): JsonResponse
    {
        if (!$request->session()->get('ambons_admin_logged_in', false)) return response()->json(['message' => 'Unauthenticated.'], 401);

        return response()->json(['html' => UserPolicy::html()]);
    }

    public function adminSave(Request $request): JsonResponse
    {
        if (!$request->session()->get('ambons_admin_logged_in', false)) return response()->json(['message' => 'Unauthenticated.'], 401);
        $d = $request->validate(['html' => ['required', 'string', 'max:200000']]);
        $clean = HtmlSanitizer::clean($d['html']);
        if ($clean === '') return response()->json(['message' => 'Add some text first.', 'errors' => ['html' => ['Add some text first.']]], 422);
        MarketingSetting::setVal('user_policy_html', $clean, true, 'user_policy');

        return response()->json(['saved' => true, 'html' => $clean]);
    }
}
