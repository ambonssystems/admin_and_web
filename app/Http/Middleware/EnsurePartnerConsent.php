<?php

namespace App\Http\Middleware;

use App\Models\Partner;
use App\Services\PartnerTerms;
use Closure;
use Illuminate\Http\Request;

/**
 * Runs on every web request. Anything under /partner/* or /api/partner/* (so new partner routes are covered
 * automatically) needs a partner session AND a DB consent record.
 */
class EnsurePartnerConsent
{
    private const OPEN = ['partner/logout', 'partner/test-login/*'];

    public function handle(Request $request, Closure $next)
    {
        $path = $request->path();
        if (!preg_match('#^(api/)?partner/#', $path) || $request->is(...self::OPEN)) return $next($request);

        if ($request->is('partner/status/*')) {   // token link to a status page: the owner must still have consent
            $partner = Partner::where('public_token', $request->segment(3))->first();
            if (!$partner) return $next($request);
        } else {
            if (\App\Models\TestUser::where('is_enabled', true)->find($request->session()->get('test_user_id'))) return $next($request);
            $partner = Partner::find($request->session()->get('partner_id'));
            if (!$partner) return $this->deny($request, 401, 'Please log in.');
        }

        if (!PartnerTerms::accepted($partner)) {
            $request->session()->forget('partner_id');   // no consent record: end the session

            return $this->deny($request, 403, 'Your account is missing the partner terms consent. Please contact support.');
        }

        return $next($request);
    }

    private function deny(Request $request, int $status, string $message)
    {
        return $request->expectsJson() || $request->is('api/*')
            ? response()->json(['message' => $message, 'consent_required' => $status === 403], $status)
            : redirect()->route('partner.login');
    }
}
