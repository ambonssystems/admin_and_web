<?php

namespace App\Services;

use App\Models\MarketingSetting;

/** Public "User policy" page text: rich text written in the admin, sanitized on save and on output. */
class UserPolicy
{
    public const PLACEHOLDER = '<h2>Using Ambons</h2><p>The user policy will be added here.</p>';

    public static function html(): string
    {
        $h = MarketingSetting::getVal('user_policy_html');

        return HtmlSanitizer::clean($h ?: self::PLACEHOLDER);
    }

    public static function updatedAt(): ?string
    {
        return MarketingSetting::where('key', 'user_policy_html')->value('updated_at');
    }
}
