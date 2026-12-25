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
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        // Guessing from content calls CSS and JS "text/plain", which browsers refuse under nosniff.
        $type = ['css' => 'text/css', 'js' => 'text/javascript', 'mjs' => 'text/javascript', 'json' => 'application/json', 'svg' => 'image/svg+xml'][$ext] ?? null;
        if (!in_array($ext, ['html', 'htm'], true)) {
            abort_if($theme?->source === 'upload' && !$isAdmin && in_array($ext, ['js', 'mjs', 'json', 'txt', 'map'], true), 404);

            return response()->file($file, $headers + ($type ? ['Content-Type' => $type] : []));
        }

        // uploaded theme code is never handed out as a file: its scripts travel inside the page
        $upload = $theme?->source === 'upload';
        abort_if($upload && !$isAdmin && $path !== 'index.html', 404);
        $html = file_get_contents($file);
        if ($tenant && $upload) {   // the store's chosen theme, filled with its own details
            $html = $this->inline(\App\Services\StoreSiteData::theme($html, $tenant), $root);
        } elseif (basename($file) === 'index.html' && $theme) {
            $palette = $theme->effectivePalette();
            if ($isAdmin && $request->query('palette')) {   // unsaved preview from the admin editor
                $try = DemoPalette::clean((array) json_decode((string) $request->query('palette'), true));
                if (count($try) === count(DemoPalette::TOKENS)) $palette = $try;
            }
            $html = DemoPalette::inject($html, $palette);
            if ($theme->source === 'legacy' && $theme->folder === 'demo-store') {
                $html = $this->injectProfile($html, $tenant);
                if ($tenant) $html = \App\Services\StoreSiteData::apply($html, $tenant);
                // the "sample website" banner belongs to our demo only, never on a store's own site (the empty box stays: the page script looks for it)
                if ($tenant && $tenant->subdomain !== \App\Services\DemoStore::SUBDOMAIN) $html = preg_replace('#<div class="demo" id="notice"[^>]*>.*?</div>#s', '<div id="notice" hidden></div>', $html, 1);
            }
        }

        if ($upload && !$tenant) $html = $this->inline($html, $root);

        return response($html, 200, $headers + ['Content-Type' => 'text/html; charset=utf-8', 'Cache-Control' => 'no-store']);
    }

    private function inline(string $html, string $root, string $base = ''): string
    {
        $root = realpath($root) . DIRECTORY_SEPARATOR;

        return preg_replace_callback('#<script src="(?:' . preg_quote($base, '#') . ')?([A-Za-z0-9_-][A-Za-z0-9_./-]*\.js)"></script>#', function ($m) use ($root) {
            $f = realpath($root . $m[1]);

            return $f && str_starts_with($f, $root) ? '<script>' . str_ireplace('</script', '<\/script', file_get_contents($f)) . '</script>' : $m[0];
        }, $html);
    }

    /** The demo store runs on the top plan, so every feature is on. The page can read this and the store photo (null = keep the template's own demo photo). */
    private function injectProfile(string $html, ?Store $tenant = null): string
    {
        $s = $tenant ?? \App\Services\DemoStore::sync();
        // Only what this site needs to draw itself: switched-on features and their limits. No plan name, no list of what other plans have.
        $features = collect($s?->plan?->featureMap() ?? [])->filter(fn ($f) => $f['enabled'])->map(fn ($f) => ['enabled' => true, 'limit' => $f['limit']])->all();
        $json = json_encode(['features' => $features, 'photo' => $s?->store_photo, 'pharmacist' => $this->pharmacist($s)], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
        $tag = '<script id="store-profile" type="application/json">' . $json . '</script>';

        $html = preg_match('#</head>#i', $html) ? preg_replace('#</head>#i', $tag . '</head>', $html, 1) : $html;

        return preg_match('#</body>#i', $html) ? preg_replace_callback('#</body>#i', fn () => ($tenant ? '' : $this->pharmacistBlock($this->pharmacist($s))) . $this->ownerLoginLink($tenant) . '</body>', $html, 1) : $html;
    }

    /** Plans with subdomain_login: a small login link at the bottom of the store's own site. The login there accepts only this store's owner. */
    private function ownerLoginLink(?Store $s): string
    {
        if (!$s || !$s->subdomain || $s->admin_slug || !$s->can('subdomain_login')) return '';   // a renamed admin address is not linked

        return '<p id="store-owner-login" style="text-align:center;padding:10px 16px 18px;font:13px/1.4 system-ui,sans-serif;opacity:.7"><a href="' . e($s->adminUrl()) . '" rel="nofollow" style="color:inherit">Store owner login</a></p>';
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
    public function tenant(Request $request, Store $store, string $path = ''): Response|BinaryFileResponse|\Illuminate\Http\JsonResponse
    {
        $res = $this->tenantFile($request, $store, $path);
        $prefix = (string) $request->attributes->get('store_prefix', '');
        if ($prefix !== '' && $res instanceof Response && str_starts_with((string) $res->headers->get('Content-Type'), 'text/html')) {
            $res->setContent($this->underPath($res->getContent(), $prefix));
        }

        return $res;
    }

    /** The page was written for the root of its own host; under /s/<name> its addresses get that prefix. */
    private function underPath(string $html, string $prefix): string
    {
        $html = str_replace(
            ['src="/photo/pharmacist', '"/photo/pharmacist', "'/licence/", "location.origin + '/?cert='", "const url=location.origin+'/';"],
            ['src="' . $prefix . '/photo/pharmacist', '"' . $prefix . '/photo/pharmacist', "'" . $prefix . '/licence/', "location.origin + '" . $prefix . "?cert='", "const url=location.origin+'" . $prefix . "';"],
            $html);
        // relative files resolve against <base>; "#section" links must still stay on this page
        $head = '<base href="' . $prefix . '/"><script>document.addEventListener("click",function(e){var a=e.target.closest&&e.target.closest(\'a[href^="#"]\');if(a&&!e.defaultPrevented){e.preventDefault();location.hash=a.getAttribute("href")}})</script>';

        return preg_replace_callback('#<head[^>]*>#i', fn ($m) => $m[0] . $head, $html, 1);
    }

    private function tenantFile(Request $request, Store $store, string $path): Response|BinaryFileResponse|\Illuminate\Http\JsonResponse
    {
        if (trim($path, '/') === '' && $request->isMethod('GET') && !$request->headers->has('X-Load-Test') && \App\Services\TrafficGuard::check($request, [])['kind'] === 'human') {
            $row = ['store_id' => $store->id, 'day' => now()->toDateString()];
            \Illuminate\Support\Facades\DB::table('store_visits')->insertOrIgnore($row + ['views' => 0]);
            \Illuminate\Support\Facades\DB::table('store_visits')->where($row)->increment('views');
        }
        if ($request->isMethod('POST')) return \App\Services\LicenceGate::handle($request, $store, basename($path));
        if (trim($path, '/') === 'photo/pharmacist') {   // FSDA: shown on the store's public site
            $raw = (string) ($request->query('p') === null ? $store->getRawOriginal('pharmacist_photo')
                : (collect($store->more_pharmacists ?? [])->firstWhere('id', (string) $request->query('p'))['photo'] ?? ''));
            abort_unless($raw !== '' && !str_contains($raw, '..') && \Illuminate\Support\Facades\Storage::disk('local')->exists($raw), 404);

            return response()->file(\Illuminate\Support\Facades\Storage::disk('local')->path($raw), ['Content-Type' => ['png' => 'image/png', 'webp' => 'image/webp'][strtolower(pathinfo($raw, PATHINFO_EXTENSION))] ?? 'image/jpeg',
                'X-Content-Type-Options' => 'nosniff', 'X-Robots-Tag' => 'noindex', 'Cache-Control' => 'no-store']);
        }
        if (preg_match('#^licence/(drug|pharmacy|p-[a-z0-9]+)$#', trim($path, '/'), $m)) {
            // only the store page's own script gets the picture, and only scrambled; anything else is noted for the admin
            $own = $request->headers->get('X-View') === '1' && $request->headers->get('Sec-Fetch-Dest', 'empty') === 'empty' && $request->headers->get('Sec-Fetch-Site', 'same-origin') === 'same-origin';
            $data = $own ? \App\Services\LicencePicture::sealed($store, $m[1], (string) $request->query('t')) : null;
            if (!$data) {
                \App\Services\Security::log($request, 'licence_download', $store->id);
                abort(404);
            }

            return response($data, 200, ['Content-Type' => 'application/octet-stream', 'Cache-Control' => 'no-store', 'Cross-Origin-Resource-Policy' => 'same-origin', 'X-Robots-Tag' => 'noindex']);
        }
        if ($store->theme_id && ($chosen = DemoTheme::where('is_enabled', true)->where('source', 'upload')->find($store->theme_id))) {
            return $this->serve($request, $this->uploadRoot($chosen), $path, $chosen, false, $store);
        }
        $root = $this->legacyRoot();
        $theme = DemoTheme::where('source', 'legacy')->where('folder', 'demo-store')->first();
        abort_unless($theme && $root, 404);

        return $this->serve($request, $root . DIRECTORY_SEPARATOR . 'demo-store', $path, $theme, false, $store);
    }

    private function uploadRoot(DemoTheme $t): string
    {
        return storage_path("app/demo-themes/{$t->product->slug}/{$t->folder}");
    }

    /** A store owner's live preview of a theme with their own details, before applying it. Sandboxed: theme code never gets the session. */
    public function preview(Request $request, ?int $theme = null): Response
    {
        $s = Store::find($request->session()->get('store_id'));
        abort_unless($s, 403);
        $t = $theme ? DemoTheme::where('is_enabled', true)->where('source', 'upload')->findOrFail($theme) : null;
        $file = $t ? $this->uploadRoot($t) . '/index.html' : $this->legacyRoot() . '/demo-store/index.html';
        abort_unless(is_file($file), 404);
        $html = file_get_contents($file);
        $html = $t ? \App\Services\StoreSiteData::theme($html, $s, $t->preview_url) : \App\Services\StoreSiteData::apply($this->injectProfile($html, $s), $s);
        // as visitors see it: no sample banner; the frame cannot ask for private files, so the photo travels inside the page
        $html = preg_replace('#<div class="demo" id="notice"[^>]*>.*?</div>#s', '<div id="notice" hidden></div>', $html, 1);
        // the frame cannot send the email code, so say where these open
        $html = str_replace(' data-lic="', ' disabled title="Opens on your live website" data-nolic="', $html);
        $raw = (string) $s->getRawOriginal('pharmacist_photo');
        if ($raw !== '' && !str_contains($raw, '..') && \Illuminate\Support\Facades\Storage::disk('local')->exists($raw)) {
            $type = strtolower(pathinfo($raw, PATHINFO_EXTENSION)) === 'png' ? 'png' : (str_ends_with($raw, '.webp') ? 'webp' : 'jpeg');
            $html = str_replace('src="/photo/pharmacist"', 'src="data:image/' . $type . ';base64,' . base64_encode(\Illuminate\Support\Facades\Storage::disk('local')->get($raw)) . '"', $html);
        }
        // the theme's own relative files are served from its public folder
        $base = $t ? $t->preview_url : '/store-demo/demo-store/';
        $html = preg_replace_callback('#\b(src|href|poster)="(?![a-z][a-z0-9+.-]*:|//|/|\#|\{)([^"]+)"#i', fn ($m) => $m[1] . '="' . $base . $m[2] . '"', $html);

        if ($t) $html = $this->inline($html, $this->uploadRoot($t), $base);   // last, so the rewrite above never reaches into the scripts

        return response($html, 200, ['Content-Type' => 'text/html; charset=utf-8', 'Cache-Control' => 'no-store', 'Content-Security-Policy' => 'sandbox allow-scripts allow-popups']);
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
        // only the public demo's default theme is open; every other theme is for the Ambons admin (images aside, for store previews)
        $asset = preg_match('/\.(css|png|jpe?g|webp|gif|svg|ico|woff2?|ttf|otf|mp4|webm)$/i', $path);
        abort_unless($asset || $t->is_default || $request->session()->get('ambons_admin_logged_in', false), 404);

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
