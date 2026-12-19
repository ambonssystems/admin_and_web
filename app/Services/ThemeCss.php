<?php

namespace App\Services;

use Database\Seeders\AmbonsCmsSeeder;

/**
 * One place that turns the admin theme (Admin > UI & Font Colors) into CSS variables for every Ambons page
 * (website, admin, login and signup, cookie card). Light values come from the saved theme; the dark values are
 * derived from the same theme (night colour as ground, brand blue lightened for text), so dark follows the theme too.
 * Users' own store sites are separate and do not load this.
 */
class ThemeCss
{
    private const DEFAULT = ['blue' => '#2f3fe6', 'blue_ink' => '#ffffff', 'blue_text' => '#2f3fe6', 'paper' => '#ffffff', 'ink' => '#0d0f1a', 'mute' => '#474c62',
        'lav' => '#eef0fd', 'line' => '#d7daf1', 'grid' => '#eceefb', 'night' => '#0d0f1a', 'footer_ink' => '#ffffff'];

    public static function hex(?string $v, string $fallback): string
    {
        return is_string($v) && preg_match('/^#[0-9a-fA-F]{6}$/', $v) ? strtolower($v) : $fallback;
    }

    /** Mix colour $a with $b; $p = share of $b (0..1). */
    public static function mix(string $a, string $b, float $p): string
    {
        $x = sscanf($a, '#%02x%02x%02x'); $y = sscanf($b, '#%02x%02x%02x');

        return sprintf('#%02x%02x%02x', ...array_map(fn ($i) => (int) round($x[$i] * (1 - $p) + $y[$i] * $p), [0, 1, 2]));
    }

    /** @return array{light:array<string,string>,dark:array<string,string>} */
    public static function palettes(array $theme): array
    {
        $l = [];
        foreach (self::DEFAULT as $k => $d) $l[$k] = self::hex($theme[$k] ?? null, $d);
        $n = $l['night'];
        $d = $l;
        $d['paper'] = self::mix($n, '#000000', .35);
        $d['ink'] = self::mix('#ffffff', $l['blue'], .07);
        $d['mute'] = self::mix($d['ink'], $d['paper'], .4);
        $d['lav'] = self::mix($d['paper'], $l['blue'], .14);
        $d['line'] = self::mix($d['paper'], $l['blue'], .28);
        $d['grid'] = self::mix($d['paper'], $l['blue'], .09);
        $d['blue_text'] = self::mix($l['blue'], '#ffffff', .5);

        return ['light' => $l, 'dark' => $d];
    }

    public static function css(?array $theme = null): string
    {
        $theme ??= (AmbonsCmsSeeder::ensureSeeded()->theme ?? []);
        $p = self::palettes($theme);
        $o = '';
        foreach (['paper', 'ink', 'mute', 'lav', 'line', 'grid', 'blue_text'] as $k) {
            $o .= '--' . str_replace('_', '-', $k) . ":light-dark({$p['light'][$k]},{$p['dark'][$k]});";
        }
        foreach (['blue', 'blue_ink', 'night', 'footer_ink'] as $k) {
            $o .= '--' . str_replace('_', '-', $k) . ":{$p['light'][$k]};";
        }

        return ':root{' . $o . '}';
    }
}
