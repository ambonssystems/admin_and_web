<?php

use App\Models\SiteContent;
use Illuminate\Database\Migrations\Migration;

/** Logo slogan: S/M size becomes a px value; colour and letter spacing options are gone (theme colour, fixed spacing). */
return new class extends Migration {
    public function up(): void
    {
        foreach (SiteContent::all() as $row) {
            $b = $row->brand;
            if (!is_array($b) || !array_intersect_key($b, array_flip(['slogan_size', 'slogan_color', 'slogan_spacing']))) continue;
            $b['slogan_px'] ??= ['S' => 11, 'M' => 13][$b['slogan_size'] ?? 'S'] ?? 11;
            unset($b['slogan_size'], $b['slogan_color'], $b['slogan_spacing']);
            $row->brand = $b;
            $row->save();
        }
    }

    public function down(): void
    {
    }
};
