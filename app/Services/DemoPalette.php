<?php

namespace App\Services;

/** Universal palette tokens (same set as Ambons UI & Font Colors) -> a demo page, plus contrast helpers. */
class DemoPalette
{
    public const TOKENS = ['blue', 'blue_ink', 'blue_text', 'paper', 'ink', 'mute', 'lav', 'line', 'night', 'footer_ink'];

    public static function clean(array $in): array
    {
        $out = [];
        foreach (self::TOKENS as $k) {
            if (isset($in[$k]) && is_string($in[$k]) && preg_match('/^#[0-9a-fA-F]{6}$/', $in[$k])) $out[$k] = strtolower($in[$k]);
        }

        return $out;
    }

    private static function rgb(string $h): array
    {
        return sscanf($h, '#%02x%02x%02x');
    }

    public static function mix(string $a, string $b, float $w): string
    {
        [$r1, $g1, $b1] = self::rgb($a);
        [$r2, $g2, $b2] = self::rgb($b);

        return sprintf('#%02x%02x%02x', (int) round($r1 * (1 - $w) + $r2 * $w), (int) round($g1 * (1 - $w) + $g2 * $w), (int) round($b1 * (1 - $w) + $b2 * $w));
    }

    public static function lum(string $h): float
    {
        $c = array_map(fn ($v) => ($v /= 255) <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4, self::rgb($h));

        return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
    }

    public static function ratio(string $a, string $b): float
    {
        [$l1, $l2] = [self::lum($a), self::lum($b)];

        return (max($l1, $l2) + 0.05) / (min($l1, $l2) + 0.05);
    }

    /** Palette -> the medical store demo's #store-theme keys (light and a derived dark mode). */
    public static function medicalTheme(array $p): array
    {
        $dark = '#0d171b';
        $dp = self::mix($p['blue'], '#ffffff', .45);
        $darkSoft = self::mix($p['blue'], $dark, .82);
        $light = [
            'primary' => $p['blue'], 'primaryInk' => $p['blue_ink'], 'icon' => $p['blue_text'], 'iconBg' => $p['lav'], 'soft' => $p['lav'],
            'line' => $p['line'], 'text' => $p['ink'], 'muted' => $p['mute'], 'bg' => $p['paper'], 'card' => $p['paper'], 'page' => $p['lav'],
            'footer' => $p['night'], 'footerText' => $p['footer_ink'], 'banner' => $p['night'], 'bannerText' => $p['footer_ink'],
            'nameMain' => $p['ink'], 'nameSoft' => $p['blue_text'], 'signText' => $p['blue_ink'], 'signSub' => $p['blue_ink'],
        ];
        $darkKeys = [
            'primary' => $dp, 'primaryInk' => self::lum($dp) > .4 ? '#0b1c22' : '#ffffff', 'icon' => $dp, 'iconBg' => $darkSoft, 'soft' => $darkSoft,
            'line' => self::mix($p['blue'], $dark, .65), 'nameSoft' => $dp,
        ];

        return ['light' => $light, 'dark' => $darkKeys];
    }

    /** Inject the palette into a demo page: the #store-theme JSON (medical format) and :root CSS variables for any other template. */
    public static function inject(string $html, array $palette): string
    {
        $p = self::clean($palette);
        if (count($p) < count(self::TOKENS)) return $html;

        if (preg_match('#(<script id="store-theme" type="application/json">)(.*?)(</script>)#s', $html, $m)) {
            $theme = json_decode($m[2], true) ?: [];
            foreach (self::medicalTheme($p) as $mode => $keys) $theme[$mode] = array_merge($theme[$mode] ?? [], $keys);
            $html = str_replace($m[0], $m[1] . json_encode($theme, JSON_UNESCAPED_SLASHES) . $m[3], $html);
        }
        $css = ':root{' . implode('', array_map(fn ($k) => '--ambons-' . str_replace('_', '-', $k) . ':' . $p[$k] . ';', self::TOKENS)) . '}';

        return preg_match('#</head>#i', $html) ? preg_replace('#</head>#i', '<style id="ambons-palette">' . $css . '</style></head>', $html, 1) : $html;
    }
}
