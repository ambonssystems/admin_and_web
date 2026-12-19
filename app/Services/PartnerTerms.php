<?php

namespace App\Services;

use App\Models\MarketingSetting;
use App\Models\Partner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Partner Terms and Conditions: editable text (markdown) + version, and the per-partner acceptance log. */
class PartnerTerms
{
    public const PLACEHOLDER = "## 1. Placeholder\n\nThis is placeholder text. The final Partner Terms and Conditions will be added here.\n\n## 2. Placeholder\n\nThis is placeholder text for the second section.";

    public static function version(): string
    {
        return MarketingSetting::getVal('partner_terms_version') ?: '1';
    }

    public static function markdown(): string
    {
        return MarketingSetting::getVal('partner_terms_md') ?: self::PLACEHOLDER;
    }

    /** Rich text saved from the admin editor (sanitized on save and again on output), else the older markdown text. */
    public static function html(): string
    {
        $stored = MarketingSetting::getVal('partner_terms_html');
        if ($stored) return HtmlSanitizer::clean($stored);

        return Str::markdown(self::markdown(), ['html_input' => 'strip', 'allow_unsafe_links' => false]);
    }

    public static function record(Partner $p, Request $r): void
    {
        DB::table('partner_term_acceptances')->insert([
            'partner_id' => $p->id, 'version' => self::version(), 'source' => 'signup', 'accepted_at' => now(),
            'ip' => $r->ip(), 'user_agent' => Str::limit((string) $r->userAgent(), 400, ''),
        ]);
    }

    public static function last(Partner $p): ?object
    {
        return DB::table('partner_term_acceptances')->where('partner_id', $p->id)->orderByDesc('id')->first();
    }

    /** Consent is taken once, at signup. Re-accepting on a new version is on hold, so any record counts. */
    public static function accepted(Partner $p): bool
    {
        return DB::table('partner_term_acceptances')->where('partner_id', $p->id)->exists();
    }
}
