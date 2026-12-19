<?php

namespace App\Services;

/** Where a visit came from: a readable name (Facebook, ChatGPT, ...) and one of the admin groups. */
class TrafficSource
{
    public const GROUPS = ['Facebook', 'Google', 'Other social', 'AI tools', 'Referral sites', 'Direct'];

    /** key (utm value or referrer host label) => [name, group]. Order matters: AI before Google (gemini.google.com). */
    private const KNOWN = [
        'chatgpt' => ['ChatGPT', 'AI tools'], 'openai' => ['ChatGPT', 'AI tools'], 'perplexity' => ['Perplexity', 'AI tools'],
        'gemini' => ['Gemini', 'AI tools'], 'bard' => ['Gemini', 'AI tools'], 'claude' => ['Claude', 'AI tools'],
        'copilot' => ['Copilot', 'AI tools'], 'deepseek' => ['DeepSeek', 'AI tools'], 'grok' => ['Grok', 'AI tools'],
        'meta.ai' => ['Meta AI', 'AI tools'], 'you.com' => ['You.com', 'AI tools'], 'phind' => ['Phind', 'AI tools'],
        'poe.com' => ['Poe', 'AI tools'], 'mistral' => ['Mistral', 'AI tools'], 'kimi' => ['Kimi', 'AI tools'],
        'google' => ['Google Search', 'Google'],
        'facebook' => ['Facebook', 'Facebook'], 'fb' => ['Facebook', 'Facebook'],
        'instagram' => ['Instagram', 'Other social'], 'whatsapp' => ['WhatsApp', 'Other social'], 'wa.me' => ['WhatsApp', 'Other social'],
        'linkedin' => ['LinkedIn', 'Other social'], 'lnkd.in' => ['LinkedIn', 'Other social'], 'youtube' => ['YouTube', 'Other social'], 'youtu.be' => ['YouTube', 'Other social'],
        'twitter' => ['X (Twitter)', 'Other social'], 't.co' => ['X (Twitter)', 'Other social'], 't' => ['X (Twitter)', 'Other social'], 'x' => ['X (Twitter)', 'Other social'],
        'telegram' => ['Telegram', 'Other social'], 'reddit' => ['Reddit', 'Other social'], 'pinterest' => ['Pinterest', 'Other social'],
        'snapchat' => ['Snapchat', 'Other social'], 'threads' => ['Threads', 'Other social'], 'quora' => ['Quora', 'Other social'],
        'bing' => ['Bing', 'Referral sites'], 'duckduckgo' => ['DuckDuckGo', 'Referral sites'], 'yahoo' => ['Yahoo', 'Referral sites'],
        'newsletter' => ['Email', 'Referral sites'], 'email' => ['Email', 'Referral sites'],
    ];

    private static function pick(string $raw): ?array
    {
        $raw = strtolower(trim($raw));
        foreach (self::KNOWN as $k => $v) {
            if ($raw === $k || preg_match('/(^|\.)' . preg_quote($k, '/') . '(\.|$)/', $raw)) return $v;
        }

        return null;
    }

    /** Human name: utm_source first, then the referrer host; own site or no referrer = Direct. */
    public static function label(?string $utm, ?string $referrer, string $ownHost = ''): string
    {
        if ($utm && strtolower($utm) !== 'direct') return self::pick($utm)[0] ?? 'UTM campaigns';
        $host = preg_replace('/^www\./', '', $referrer ? strtolower((string) parse_url($referrer, PHP_URL_HOST)) : '');
        $own = preg_replace('/^www\./', '', strtolower($ownHost));
        if ($host === '' || $host === $own || in_array($host, ['localhost', '127.0.0.1'], true)) return 'Direct';

        return self::pick($host)[0] ?? 'Referral sites';
    }

    public static function group(string $label): string
    {
        foreach (self::KNOWN as $v) if ($v[0] === $label) return $v[1];

        return $label === 'Direct' ? 'Direct' : 'Referral sites';
    }
}
