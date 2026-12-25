<?php

namespace App\Services;

use App\Models\DemoTheme;
use Illuminate\Support\Collection;

/** "Our products" on ambons.com: up to three store website designs that are switched on and have a picture. */
class Products
{
    private const TEXT = [
        'demo-store' => 'The classic store page: your shop photo and drug licence up front, then every medicine with its price.',
        'bento' => 'Everything at a glance in tiles: stock this week, your address and phone, and the store QR.',
        'counter' => 'Search comes first: a customer types a medicine or salt, sees if you have it, then calls or gets directions.',
    ];

    public static function all(): Collection
    {
        return DemoTheme::where('is_enabled', true)->orderByDesc('is_default')->orderBy('position')->orderBy('id')->get()
            ->filter(fn ($t) => is_file(public_path("theme-thumbs/{$t->folder}.webp")))->take(3)->values()
            ->map(fn ($t) => [
                'slug' => $t->folder,
                'name' => $t->is_default ? 'Ambons demo store' : $t->name . ' store website',
                'text' => self::TEXT[$t->folder] ?? 'A medical store website design with your licence, stock and contact details.',
                'image' => asset("theme-thumbs/{$t->folder}.webp"),
                'demo' => url($t->is_default ? '/demo/medical-store' : "/demo-themes/medical-store/{$t->folder}/"),
            ]);
    }
}
