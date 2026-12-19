<?php

namespace App\Services;

/** Settings of the small slogan shown with the logo (default "Systems"). Stored inside the site brand settings. */
class BrandSlogan
{
    public const LEGACY_SIZES = ['S' => 11, 'M' => 13];

    public static function config(array $brand): array
    {
        $px = $brand['slogan_px'] ?? self::LEGACY_SIZES[$brand['slogan_size'] ?? 'S'] ?? 11;

        return [
            'text' => trim((string) ($brand['slogan_text'] ?? ($brand['submark'] ?? 'Systems'))),
            'show' => ($brand['slogan_show'] ?? true) !== false && ($brand['slogan_show'] ?? true) !== 'false',
            'position' => ($brand['slogan_position'] ?? 'below') === 'above' ? 'above' : 'below',
            'align' => in_array($a = ($brand['slogan_align'] ?? 'left'), ['left', 'center', 'right'], true) ? $a : 'left',
            'size' => max(9, min(24, (int) $px)),
            'color' => 'var(--ink)',      // follows the site theme
            'spacing' => '0.06em',
        ];
    }
}
