<?php

namespace App\Http\Controllers;

use App\Models\DemoProduct;
use App\Models\DemoTheme;
use App\Models\Store;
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
    private function serve(Request $request, ?string $root, string $path, ?DemoTheme $theme, bool $sandbox, ?Store $tenant = null): Response|BinaryFileResponse
    {
        abort_unless($root && is_dir($root), 404);
        $root = realpath($root);
        $isAdmin = !$tenant && (bool) $request->session()->get('ambons_admin_logged_in', false);   // a store site never reads the Ambons admin session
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
            if ($theme->source === 'legacy' && $theme->folder === 'demo-store') $html = $this->injectProfile($html, $tenant);
        }

        return response($html, 200, $headers + ['Content-Type' => 'text/html; charset=utf-8', 'Cache-Control' => 'no-store']);
    }

    /** The demo store runs on the top plan, so every feature is on. The page can read this and the store photo (null = keep the template's own demo photo). */
    private function injectProfile(string $html, ?Store $tenant = null): string
    {
        $s = $tenant ?? \App\Services\DemoStore::sync();
        $features = $s?->plan?->featureMap() ?? [];
        $json = json_encode(['plan' => $s?->plan?->name, 'features' => $features, 'photo' => $s?->store_photo, 'pharmacist' => $this->pharmacist($s)], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
        $tag = '<script id="store-profile" type="application/json">' . $json . '</script>';

        $html = preg_match('#</head>#i', $html) ? preg_replace('#</head>#i', $tag . '</head>', $html, 1) : $html;

        return preg_match('#</body>#i', $html) ? preg_replace_callback('#</body>#i', fn () => $this->pharmacistBlock($this->pharmacist($s)) . '</body>', $html, 1) : $html;
    }

    private function pharmacist(?Store $s): ?array
    {
        return $s && $s->pharmacist_name && $s->pharmacist_photo ? ['name' => $s->pharmacist_name, 'reg_no' => $s->pharmacist_reg_no, 'photo' => $s->pharmacist_photo] : null;
    }

    /** FSDA: the registered pharmacist's photo, name and registration number are shown on the store's public site. */
    private function pharmacistBlock(?array $p): string
    {
        if (!$p) return '';

        return '<section id="store-pharmacist" style="display:flex;align-items:center;justify-content:center;gap:14px;padding:18px 16px;font:14px/1.4 system-ui,sans-serif;color:inherit">'
            . '<img src="' . e($p['photo']) . '" alt="' . e($p['name']) . '" width="56" height="56" loading="lazy" style="width:56px;height:56px;border-radius:50%;object-fit:cover">'
            . '<span><span style="display:block;opacity:.65;font-size:12px">Registered pharmacist</span>' . e($p['name'])
            . ($p['reg_no'] ? '<span style="display:block;opacity:.65;font-size:12px">Reg. no. ' . e($p['reg_no']) . '</span>' : '') . '</span></section>';
    }

    private function legacyRoot(): ?string
    {
        foreach ([base_path('store-demo'), dirname(base_path()) . DIRECTORY_SEPARATOR . 'store-demo'] as $dir) {
            if (is_dir($dir)) return $dir;
        }

        return null;
    }

    /** A store's own site at <subdomain>.<base domain>: the store template with that store's plan and photo. */
    public function tenant(Request $request, Store $store, string $path = ''): Response|BinaryFileResponse
    {
        $root = $this->legacyRoot();
        $theme = DemoTheme::where('source', 'legacy')->where('folder', 'demo-store')->first();
        abort_unless($theme && $root, 404);

        return $this->serve($request, $root . DIRECTORY_SEPARATOR . 'demo-store', $path, $theme, false, $store);
    }

    public function legacy(Request $request, string $path = ''): Response|BinaryFileResponse
    {
        $root = $this->legacyRoot();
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
