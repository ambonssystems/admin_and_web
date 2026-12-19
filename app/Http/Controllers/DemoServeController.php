<?php

namespace App\Http\Controllers;

use App\Models\DemoProduct;
use App\Models\DemoTheme;
use App\Services\DemoPalette;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Serves demo pages through Laravel so the admin palette is injected into index.html:
 *  - /store-demo/{folder}/...            legacy static demos kept in <repo>/store-demo (or ../store-demo)
 *  - /demo-themes/{product}/{theme}/...  zip-uploaded themes in storage/app/demo-themes
 *  - /demo/{product}                     redirects to that product's default theme
 */
class DemoServeController extends Controller
{
    private function serve(Request $request, ?string $root, string $path, ?DemoTheme $theme, bool $sandbox): Response|BinaryFileResponse
    {
        abort_unless($root && is_dir($root), 404);
        $root = realpath($root);
        $isAdmin = (bool) $request->session()->get('ambons_admin_logged_in', false);
        abort_if($theme && !$theme->is_enabled && !$isAdmin, 404);

        $path = trim($path, '/');
        if ($path === '' || !str_contains(basename($path), '.')) $path = ltrim($path . '/index.html', '/');
        $file = realpath($root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $path));
        abort_unless($file && str_starts_with($file, $root . DIRECTORY_SEPARATOR) && is_file($file), 404);
        abort_unless(in_array(strtolower(pathinfo($file, PATHINFO_EXTENSION)), ['html', 'htm', 'css', 'js', 'mjs', 'json', 'png', 'jpg', 'jpeg', 'webp', 'gif', 'svg', 'ico', 'woff', 'woff2', 'ttf', 'otf', 'txt', 'map', 'mp4', 'webm'], true), 404);

        $headers = $sandbox ? ['Content-Security-Policy' => 'sandbox allow-scripts allow-popups allow-forms'] : [];   // uploaded code must not reach the admin session
        if (!in_array(strtolower(pathinfo($file, PATHINFO_EXTENSION)), ['html', 'htm'], true)) return response()->file($file, $headers);

        $html = file_get_contents($file);
        if (basename($file) === 'index.html' && $theme) {
            $palette = $theme->effectivePalette();
            if ($isAdmin && $request->query('palette')) {   // unsaved preview from the admin editor
                $try = DemoPalette::clean((array) json_decode((string) $request->query('palette'), true));
                if (count($try) === count(DemoPalette::TOKENS)) $palette = $try;
            }
            $html = DemoPalette::inject($html, $palette);
            if ($theme->source === 'legacy' && $theme->folder === 'demo-store') $html = $this->injectProfile($html);
        }

        return response($html, 200, $headers + ['Content-Type' => 'text/html; charset=utf-8', 'Cache-Control' => 'no-store']);
    }

    /** The demo store runs on the top plan, so every feature is on. The page can read this and the store photo (null = keep the template's own demo photo). */
    private function injectProfile(string $html): string
    {
        $s = \App\Services\DemoStore::sync();
        $features = $s?->plan?->featureMap() ?? [];
        $json = json_encode(['plan' => $s?->plan?->name, 'features' => $features, 'photo' => $s?->store_photo], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
        $tag = '<script id="store-profile" type="application/json">' . $json . '</script>';

        return preg_match('#</head>#i', $html) ? preg_replace('#</head>#i', $tag . '</head>', $html, 1) : $html;
    }

    public function legacy(Request $request, string $path = ''): Response|BinaryFileResponse
    {
        $root = null;
        foreach ([base_path('store-demo'), dirname(base_path()) . DIRECTORY_SEPARATOR . 'store-demo'] as $dir) {
            if (is_dir($dir)) { $root = $dir; break; }
        }
        $folder = explode('/', trim($path, '/'))[0] ?: 'demo-store';
        $theme = DemoTheme::where('source', 'legacy')->where('folder', $folder)->first();
        abort_unless($theme, 404);   // only registered folders are served
        $rest = trim(substr(trim($path, '/'), strlen($folder)), '/');

        return $this->serve($request, $root ? $root . DIRECTORY_SEPARATOR . $folder : null, $rest, $theme, false);
    }

    public function theme(Request $request, string $product, string $theme, string $path = ''): Response|BinaryFileResponse
    {
        $p = DemoProduct::where('slug', $product)->firstOrFail();
        $t = $p->themes()->where('slug', $theme)->firstOrFail();
        abort_unless($t->source === 'upload', 404);

        return $this->serve($request, storage_path("app/demo-themes/{$p->slug}/{$t->folder}"), $path, $t, true);
    }

    public function product(string $product)
    {
        $p = DemoProduct::where('slug', $product)->where('is_active', true)->firstOrFail();
        $t = $p->themes()->where('is_default', true)->where('is_enabled', true)->first() ?: $p->themes()->where('is_enabled', true)->first();
        abort_unless($t, 404);

        return redirect($t->preview_url);
    }
}
