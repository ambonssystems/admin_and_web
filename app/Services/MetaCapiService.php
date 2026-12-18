<?php

namespace App\Services;

use App\Models\MarketingSetting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MetaCapiService
{
    public static function sendEvent(string $eventName, array $userData = [], array $customData = [], ?string $eventSourceUrl = null): bool
    {
        $pixel = MarketingSetting::where('key', 'meta_pixel_id')->first();
        $token = MarketingSetting::where('key', 'meta_capi_token')->first();

        if (!$pixel || !$pixel->is_active || empty($pixel->value) || !$token || !$token->is_active || empty($token->value)) {
            return false;
        }

        try {
            $payload = [
                'data' => [[
                    'event_name' => $eventName,
                    'event_time' => time(),
                    'action_source' => 'website',
                    'event_source_url' => $eventSourceUrl ?? url('/'),
                    'user_data' => array_filter([
                        'client_ip_address' => $userData['ip'] ?? request()->ip(),
                        'client_user_agent' => $userData['ua'] ?? request()->userAgent(),
                    ]),
                    'custom_data' => $customData,
                ]],
            ];

            $res = Http::timeout(4)->post(
                "https://graph.facebook.com/v20.0/{$pixel->value}/events?access_token={$token->value}",
                $payload
            );

            return $res->successful();
        } catch (\Throwable $e) {
            Log::warning('Meta CAPI dispatch failed: ' . $e->getMessage());
            return false;
        }
    }
}

