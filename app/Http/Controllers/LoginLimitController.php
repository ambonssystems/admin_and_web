<?php

namespace App\Http\Controllers;

use App\Models\MarketingSetting;
use App\Services\PartnerOtp;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Admin login settings: attempt limits for admin, store users and partners, each set on its own. */
class LoginLimitController extends Controller
{
    public function show(): JsonResponse
    {
        $s = PartnerOtp::settings();

        return response()->json(['admin' => $s['admin_max_attempts'], 'store' => $s['store_max_attempts'], 'partner' => $s['partner_max_attempts']]);
    }

    public function save(Request $request): JsonResponse
    {
        $d = $request->validate(['admin' => ['required', 'integer', 'min:1', 'max:10'], 'store' => ['required', 'integer', 'min:1', 'max:10'], 'partner' => ['required', 'integer', 'min:1', 'max:10']]);
        MarketingSetting::setVal('admin_max_attempts', (string) $d['admin'], true, 'partner_otp');
        MarketingSetting::setVal('store_max_attempts', (string) $d['store'], true, 'partner_otp');
        MarketingSetting::setVal('partner_max_attempts', (string) $d['partner'], true, 'partner_otp');

        return $this->show();
    }
}
