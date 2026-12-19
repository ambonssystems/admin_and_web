<?php

namespace App\Http\Controllers;

use App\Models\MarketingSetting;
use App\Services\PartnerTerms;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PartnerTermsController extends Controller
{
    /** Public by direct link only: not linked anywhere, not in the sitemap, noindex. */
    public function show()
    {
        return response()->view('partner.terms', ['html' => PartnerTerms::html(), 'version' => PartnerTerms::version()])
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function adminShow(Request $request): JsonResponse
    {
        if (!$request->session()->get('ambons_admin_logged_in', false)) return response()->json(['message' => 'Unauthenticated.'], 401);

        return response()->json(['html' => PartnerTerms::html(), 'version' => PartnerTerms::version()]);
    }

    public function adminSave(Request $request): JsonResponse
    {
        if (!$request->session()->get('ambons_admin_logged_in', false)) return response()->json(['message' => 'Unauthenticated.'], 401);
        $d = $request->validate(['html' => ['required', 'string', 'max:200000'], 'version' => ['required', 'string', 'max:40']]);
        $clean = \App\Services\HtmlSanitizer::clean($d['html']);
        if ($clean === '') return response()->json(['message' => 'Add some text first.', 'errors' => ['html' => ['Add some text first.']]], 422);
        MarketingSetting::setVal('partner_terms_html', $clean, true, 'partner_terms');
        MarketingSetting::setVal('partner_terms_version', trim($d['version']), true, 'partner_terms');

        return response()->json(['saved' => true, 'html' => $clean]);
    }
}
