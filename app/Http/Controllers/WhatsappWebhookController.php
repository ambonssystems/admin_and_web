<?php

namespace App\Http\Controllers;

use App\Models\MarketingSetting;
use App\Services\WhatsappCloudService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class WhatsappWebhookController extends Controller
{
    /**
     * GET /api/webhook/whatsapp — Meta WhatsApp Cloud API verification handshake.
     */
    public function verify(Request $request): Response
    {
        WhatsappCloudService::ensureDefaultsSeeded();

        $mode = $request->query('hub_mode', $request->query('hub.mode'));
        $token = $request->query('hub_verify_token', $request->query('hub.verify_token'));
        $challenge = $request->query('hub_challenge', $request->query('hub.challenge'));

        $expected = (string) config('services.whatsapp.verify_token');   // .env only; empty = handshake closed

        if ($expected !== '' && $mode === 'subscribe' && $token && hash_equals($expected, (string) $token)) {
            return response((string) $challenge, 200)->header('Content-Type', 'text/plain');
        }

        return response('Forbidden', 403);
    }

    /**
     * POST /api/webhook/whatsapp — 24/7 inbound WhatsApp message receiver & auto-responder.
     */
    public function receive(Request $request): JsonResponse
    {
        // Meta signs every delivery: X-Hub-Signature-256 = sha256 HMAC of the raw body with the app secret. No secret or a wrong signature = rejected.
        $secret = (string) config('services.whatsapp.app_secret');
        $given = (string) $request->header('X-Hub-Signature-256');
        if ($secret === '' || !hash_equals('sha256=' . hash_hmac('sha256', $request->getContent(), $secret), $given)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $payload = $request->all();
        $processed = 0;

        // Standard Meta Cloud API webhook payload
        foreach ($payload['entry'] ?? [] as $entry) {
            foreach ($entry['changes'] ?? [] as $change) {
                $val = $change['value'] ?? [];
                $contacts = collect($val['contacts'] ?? [])->keyBy('wa_id');

                foreach ($val['messages'] ?? [] as $msg) {
                    $from = (string) ($msg['from'] ?? '');
                    if ($from === '') continue;

                    $body = (string) ($msg['text']['body'] ?? $msg['button']['text'] ?? $msg['interactive']['button_reply']['title'] ?? '[Media message]');
                    $name = $contacts->get($from)['profile']['name'] ?? null;
                    $waId = $msg['id'] ?? null;

                    WhatsappCloudService::handleInbound($from, $body, $name, $waId);
                    $processed++;
                }
            }
        }

        // Direct JSON webhook fallback ({ phone, name, message }) for custom gateways/n8n/Zapier
        if ($processed === 0 && !empty($payload['phone']) && !empty($payload['message'])) {
            WhatsappCloudService::handleInbound(
                (string) $payload['phone'],
                (string) $payload['message'],
                $payload['name'] ?? null
            );
            $processed = 1;
        }

        return response()->json(['status' => 'ok', 'processed' => $processed]);
    }
}

