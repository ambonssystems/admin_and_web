<?php

namespace App\Services;

use App\Models\MarketingSetting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OpenAiChatService
{
    public static function defaultRules(): string
    {
        return <<<'TXT'
1. You are the official 24/7 AI Assistant for Ambons Systems.
2. ONLY answer questions using the Verified Company Knowledge & Control File below. Never invent prices, timelines, discounts, or features not listed in the control file.
3. Stay strictly on topic: websites, mobile apps, custom software, e-commerce, medical store (UP FSDA) websites, billing/POS, and Ambons Systems contact/support.
4. If the user asks about anything unrelated (politics, jokes, general coding homework, movies, personal advice, competitors, etc.), politely refuse in 1-2 short sentences and redirect them to Ambons Systems services.
5. Reply in the same language as the visitor (English, Hindi, or Hinglish). Keep every reply short, clear, polite, and helpful (2 to 4 sentences max).
6. When the visitor wants a quote, demo, or custom project, ask for their business type + phone/WhatsApp number or share +91 88845 60800 / info@ambons.com.
TXT;
    }

    public static function defaultKnowledge(): string
    {
        return <<<'TXT'
# Ambons Systems — Official Knowledge & Control File
Company Name: Ambons Systems
Location: Bengaluru, India (working with clients across India including Uttar Pradesh, Delhi NCR, Maharashtra, Karnataka)
Contact Phone / WhatsApp: +91 88845 60800
Email: info@ambons.com
Support Email: support@ambons.com
Languages Supported: Hindi, Hinglish, and English

## What We Build
- Business Websites & Web Platforms (fast, SEO-ready, mobile-first)
- Mobile Apps (Android & iOS)
- E-commerce & Online Stores
- Medical Store Websites & UP FSDA Compliant Pharmacy Portals
- Schools & Coaching Management Systems
- Billing & POS Software, Restaurants, Real Estate & Classifieds Portals
- Custom Business Software & Multi-branch Dashboards

## How We Work
- One dedicated engineering team from design to launch and ongoing support.
- Clear milestone-based delivery with direct communication in Hindi or English.
- Pricing depends on project scope; starter business websites start from ₹9,999 and custom web/mobile apps are quoted after a quick requirement call.
TXT;
    }

    public static function defaultFallback(): string
    {
        return 'Main sirf Ambons Systems ke websites, mobile apps aur custom software services ke baare mein help kar sakta hoon. Project discussion ke liye +91 88845 60800 par call/WhatsApp karein ya info@ambons.com par likhein.';
    }

    public static function ensureDefaultsSeeded(): void
    {
        if (MarketingSetting::where('key', 'openai_enabled')->doesntExist()) {
            MarketingSetting::setVal('openai_enabled', '0', false, 'openai');
        }
        if (MarketingSetting::where('key', 'openai_model')->doesntExist()) {
            MarketingSetting::setVal('openai_model', 'gpt-4o-mini', true, 'openai');
        }
        if (MarketingSetting::where('key', 'openai_temperature')->doesntExist()) {
            MarketingSetting::setVal('openai_temperature', '0.2', true, 'openai');
        }
        if (MarketingSetting::where('key', 'openai_rules')->doesntExist()) {
            MarketingSetting::setVal('openai_rules', self::defaultRules(), true, 'openai');
        }
        if (MarketingSetting::where('key', 'openai_knowledge')->doesntExist()) {
            MarketingSetting::setVal('openai_knowledge', self::defaultKnowledge(), true, 'openai');
        }
        if (MarketingSetting::where('key', 'openai_fallback')->doesntExist()) {
            MarketingSetting::setVal('openai_fallback', self::defaultFallback(), true, 'openai');
        }
    }

    public static function getConfigForAdmin(): array
    {
        self::ensureDefaultsSeeded();
        $rows = MarketingSetting::where('group', 'openai')->get()->keyBy('key');
        $rawKey = (string) ($rows->get('openai_api_key')?->value ?? '');
        $masked = $rawKey !== ''
            ? (substr($rawKey, 0, 7) . '••••••••' . substr($rawKey, -4))
            : '';

        return [
            'enabled' => ($rows->get('openai_enabled')?->value ?? '0') === '1',
            'has_api_key' => $rawKey !== '',
            'masked_api_key' => $masked,
            'model' => $rows->get('openai_model')?->value ?: 'gpt-4o-mini',
            'temperature' => (float) ($rows->get('openai_temperature')?->value ?? 0.2),
            'rules' => $rows->get('openai_rules')?->value ?: self::defaultRules(),
            'knowledge' => $rows->get('openai_knowledge')?->value ?: self::defaultKnowledge(),
            'fallback' => $rows->get('openai_fallback')?->value ?: self::defaultFallback(),
            'defaults' => [
                'rules' => self::defaultRules(),
                'knowledge' => self::defaultKnowledge(),
                'fallback' => self::defaultFallback(),
            ],
        ];
    }

    /**
     * Generate a strictly-controlled reply using OpenAI Chat Completions API.
     * Returns null if OpenAI is disabled, unconfigured, or unreachable (caller falls back cleanly).
     *
     * @param array<int, array{role: string, content: string}> $history
     */
    public static function reply(string $userMessage, array $history = [], ?string $system = null, int $maxTokens = 300, int $timeout = 18): ?string
    {
        self::ensureDefaultsSeeded();
        $rows = MarketingSetting::where('group', 'openai')->get()->keyBy('key');

        // $system: another bot (store help) with its own switch and notes, using the same key and model
        $enabled = $system !== null || ($rows->get('openai_enabled')?->value ?? '0') === '1';
        $apiKey = trim((string) ($rows->get('openai_api_key')?->value ?? ''));
        if (!$enabled || $apiKey === '') {
            return null;
        }

        $model = trim((string) ($rows->get('openai_model')?->value ?: 'gpt-4o-mini'));
        $temp = max(0.0, min(0.7, (float) ($rows->get('openai_temperature')?->value ?? 0.2)));
        $rules = trim((string) ($rows->get('openai_rules')?->value ?: self::defaultRules()));
        $knowledge = trim((string) ($rows->get('openai_knowledge')?->value ?: self::defaultKnowledge()));
        $fallback = trim((string) ($rows->get('openai_fallback')?->value ?: self::defaultFallback()));

        $systemPrompt = "=== STRICT RULES (NEVER BREAK THESE) ===\n{$rules}\n\n"
            . "=== OFF-TOPIC REFUSAL ===\nIf the visitor asks anything outside this company's scope or not covered by the Knowledge Control File, politely refuse and reply with:\n{$fallback}\n\n"
            . "=== VERIFIED COMPANY KNOWLEDGE & CONTROL FILE ===\n{$knowledge}";

        $messages = [
            ['role' => 'system', 'content' => $system ?? $systemPrompt],
        ];

        foreach (array_slice($history, -8) as $turn) {
            $role = ($turn['role'] ?? '') === 'assistant' ? 'assistant' : 'user';
            $content = trim((string) ($turn['content'] ?? ''));
            if ($content !== '') {
                $messages[] = ['role' => $role, 'content' => mb_substr($content, 0, 1000)];
            }
        }
        $messages[] = ['role' => 'user', 'content' => $userMessage];

        try {
            $res = Http::withToken($apiKey)
                ->timeout($timeout)
                ->post('https://api.openai.com/v1/chat/completions', [
                    'model' => $model,
                    'temperature' => $temp,
                    'max_tokens' => $maxTokens,
                    'messages' => $messages,
                ]);

            if ($res->successful()) {
                $text = trim((string) $res->json('choices.0.message.content', ''));
                return $text !== '' ? $text : null;
            }

            Log::warning('OpenAI Chat API error', ['status' => $res->status(), 'body' => $res->body()]);
        } catch (\Throwable $e) {
            Log::warning('OpenAI Chat API exception: ' . $e->getMessage());
        }

        return null;
    }
}

