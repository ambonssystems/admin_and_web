<?php

namespace App\Services;

use App\Models\MarketingSetting;
use App\Models\WhatsappAutoReply;
use App\Models\WhatsappConversation;
use App\Models\WhatsappMessage;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class WhatsappCloudService
{
    public static function ensureDefaultsSeeded(): void
    {
        if (MarketingSetting::where('key', 'wa_bot_247_enabled')->doesntExist()) {
            MarketingSetting::setVal('wa_bot_247_enabled', '1', true, 'whatsapp');
        }
        if (MarketingSetting::where('key', 'wa_verify_token')->doesntExist()) {
            MarketingSetting::setVal('wa_verify_token', 'ambons_wa_247_verify', true, 'whatsapp');
        }

        if (WhatsappAutoReply::count() === 0) {
            $rules = [
                [
                    'keyword' => 'price,pricing,cost,rate,charge,fees',
                    'reply_text' => 'Hi! Thanks for contacting Ambons Systems. Websites start from ₹9,999 and custom web/mobile apps are quoted based on your scope. Share your business type and our team will send an exact estimate!',
                    'is_active' => true,
                    'sort_order' => 1,
                ],
                [
                    'keyword' => 'demo,sample,work,portfolio,medical,fsda',
                    'reply_text' => 'Sure! You can check our live demos at ' . url('/') . '. Tell us your city & business name and we will schedule a 10-minute walkthrough.',
                    'is_active' => true,
                    'sort_order' => 2,
                ],
                [
                    'keyword' => '*',
                    'reply_text' => 'Namaste! Welcome to Ambons Systems (24/7 Support). We have received your message — an engineer will reply shortly. Meanwhile, feel free to share your requirement or call +91 88845 60800.',
                    'is_active' => true,
                    'sort_order' => 99,
                ],
            ];
            foreach ($rules as $rule) {
                WhatsappAutoReply::create($rule);
            }
        }
    }

    public static function normalizePhone(string $raw): string
    {
        $digits = preg_replace('/\D+/', '', $raw) ?? '';
        if ($digits === '') {
            return '+910000000000';
        }
        if (strlen($digits) === 10) {
            $digits = '91' . $digits;
        }
        return '+' . $digits;
    }

    /**
     * Send an outbound WhatsApp message via Meta Cloud API (graceful fallback to local log when token is not yet configured).
     */
    public static function sendText(WhatsappConversation $conversation, string $body, string $senderType = 'admin'): WhatsappMessage
    {
        $phoneId = trim((string) MarketingSetting::getVal('wa_phone_number_id', ''));
        $token = trim((string) MarketingSetting::getVal('wa_access_token', ''));

        $waMsgId = null;
        $deliveryStatus = 'local';

        if ($phoneId !== '' && $token !== '') {
            try {
                $toDigits = preg_replace('/\D+/', '', $conversation->phone);
                $response = Http::withToken($token)
                    ->timeout(8)
                    ->post("https://graph.facebook.com/v20.0/{$phoneId}/messages", [
                        'messaging_product' => 'whatsapp',
                        'recipient_type' => 'individual',
                        'to' => $toDigits,
                        'type' => 'text',
                        'text' => ['preview_url' => true, 'body' => $body],
                    ]);

                if ($response->successful()) {
                    $waMsgId = $response->json('messages.0.id');
                    $deliveryStatus = 'sent';
                } else {
                    $deliveryStatus = 'failed';
                    Log::warning('WhatsApp Cloud API send failed', ['status' => $response->status(), 'body' => $response->body()]);
                }
            } catch (\Throwable $e) {
                $deliveryStatus = 'failed';
                Log::warning('WhatsApp Cloud API exception: ' . $e->getMessage());
            }
        }

        $msg = WhatsappMessage::create([
            'conversation_id' => $conversation->id,
            'direction' => 'outbound',
            'sender_type' => $senderType,
            'body' => $body,
            'wa_message_id' => $waMsgId,
            'delivery_status' => $deliveryStatus,
        ]);

        $conversation->update([
            'last_message_preview' => Str::limit($body, 140),
            'last_message_at' => now(),
            'unread_count' => $senderType === 'admin' ? 0 : $conversation->unread_count,
            'status' => $senderType === 'bot' ? 'bot_handled' : 'open',
        ]);

        return $msg;
    }

    /**
     * Record an inbound WhatsApp message and automatically fire the 24/7 Auto-Reply Bot if enabled.
     *
     * @return array{conversation: WhatsappConversation, inbound: WhatsappMessage, auto_reply: ?WhatsappMessage}
     */
    public static function handleInbound(string $phone, string $body, ?string $contactName = null, ?string $waMsgId = null): array
    {
        self::ensureDefaultsSeeded();

        $normalized = self::normalizePhone($phone);
        $conversation = WhatsappConversation::firstOrCreate(
            ['phone' => $normalized],
            ['contact_name' => $contactName ?: $normalized, 'status' => 'open', 'unread_count' => 0]
        );

        if ($contactName && ($conversation->contact_name === $normalized || $conversation->contact_name === 'WhatsApp Visitor')) {
            $conversation->contact_name = $contactName;
        }

        $inbound = WhatsappMessage::create([
            'conversation_id' => $conversation->id,
            'direction' => 'inbound',
            'sender_type' => 'customer',
            'body' => $body,
            'wa_message_id' => $waMsgId,
            'delivery_status' => 'delivered',
        ]);

        $conversation->unread_count = ($conversation->unread_count ?? 0) + 1;
        $conversation->last_message_preview = Str::limit($body, 140);
        $conversation->last_message_at = now();
        $conversation->status = 'open';
        $conversation->save();

        $autoReplyMsg = null;
        $botEnabled = MarketingSetting::getVal('wa_bot_247_enabled', '1') === '1';

        if ($botEnabled) {
            $replyText = self::matchAutoReply($body);
            if ($replyText !== null) {
                $autoReplyMsg = self::sendText($conversation, $replyText, 'bot');
            }
        }

        return [
            'conversation' => $conversation->fresh(),
            'inbound' => $inbound,
            'auto_reply' => $autoReplyMsg,
        ];
    }

    public static function matchAutoReply(string $incomingText): ?string
    {
        $text = mb_strtolower(trim($incomingText));
        $rules = WhatsappAutoReply::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get();
        $fallback = null;

        foreach ($rules as $rule) {
            $kw = trim($rule->keyword);
            if ($kw === '*' || mb_strtolower($kw) === 'default') {
                $fallback = $rule->reply_text;
                continue;
            }
            $parts = array_filter(array_map('trim', explode(',', mb_strtolower($kw))));
            foreach ($parts as $p) {
                if ($p !== '' && str_contains($text, $p)) {
                    return $rule->reply_text;
                }
            }
        }

        return $fallback;
    }
}

