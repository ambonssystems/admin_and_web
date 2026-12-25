<?php

namespace App\Http\Controllers;

use App\Models\DemoProduct;
use App\Models\DemoTheme;
use App\Services\DemoPalette;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/** Admin API for demo products (one tab each in UI & Font Colors) and their themes. */
class DemoAdminController extends Controller
{
    private const ALLOWED_EXT = ['html', 'htm', 'css', 'js', 'mjs', 'json', 'png', 'jpg', 'jpeg', 'webp', 'gif', 'svg', 'ico', 'woff', 'woff2', 'ttf', 'otf', 'txt', 'map', 'mp4', 'webm'];

    private function unauth(Request $r): ?JsonResponse
    {
        return $r->session()->get('ambons_admin_logged_in', false) ? null : response()->json(['message' => 'Unauthenticated'], 401);
    }

    private function themeRow(DemoTheme $t): array
    {
        return [
            'id' => $t->id, 'slug' => $t->slug, 'name' => $t->name, 'source' => $t->source, 'preview_url' => $t->preview_url, 'thumbnail' => $t->thumbnail ?: (is_file(public_path("theme-thumbs/{$t->slug}.webp")) ? "/theme-thumbs/{$t->slug}.webp" : null),
            'is_enabled' => $t->is_enabled, 'price' => (float) $t->price, 'is_free' => (bool) $t->is_free, 'is_default' => $t->is_default, 'palette' => $t->palette, 'palette_override' => $t->palette_override,
            'effective' => $t->effectivePalette(),
        ];
    }

    public function index(Request $request): JsonResponse
    {
        if ($r = $this->unauth($request)) return $r;

        return response()->json(['products' => DemoProduct::where('is_active', true)->orderBy('position')->orderBy('id')->with('themes')->get()->map(fn ($p) => [
            'id' => $p->id, 'slug' => $p->slug, 'name' => $p->name, 'themes' => $p->themes->map(fn ($t) => $this->themeRow($t))->values(),
        ])->values(), 'usage' => self::usage()]);
    }

    /** Which design each store's website uses. */
    private static function usage(): array
    {
        $names = DemoTheme::pluck('name', 'id');
        $bought = \App\Models\StorePayment::where(['kind' => 'theme', 'status' => 'approved'])->get(['store_id', 'item_id'])->groupBy('store_id');

        return \App\Models\Store::orderBy('store_name')->get()->map(fn ($s) => [
            'store' => $s->store_name, 'code' => $s->code, 'site' => $s->subdomain ? \App\Services\Tenancy::url($s) : null, 'theme' => $names[$s->theme_id] ?? 'Ambons design',
            'bought' => ($bought[$s->id] ?? collect())->map(fn ($b) => $names[$b->item_id] ?? null)->filter()->unique()->implode(', '),
        ])->all();
    }

    public function addProduct(Request $request): JsonResponse
    {
        if ($r = $this->unauth($request)) return $r;
        $d = $request->validate(['name' => ['required', 'string', 'max:80']]);
        $slug = Str::slug($d['name']) ?: 'product';
        for ($i = 2; DemoProduct::where('slug', $slug)->exists(); $i++) $slug = Str::slug($d['name']) . '-' . $i;
        $p = DemoProduct::create(['slug' => $slug, 'name' => trim($d['name']), 'position' => (int) DemoProduct::max('position') + 1]);

        return response()->json(['product' => ['id' => $p->id, 'slug' => $p->slug, 'name' => $p->name, 'themes' => []]], 201);
    }

    public function updateProduct(Request $request, DemoProduct $product): JsonResponse
    {
        if ($r = $this->unauth($request)) return $r;
        $d = $request->validate(['name' => ['sometimes', 'required', 'string', 'max:80'], 'is_active' => ['sometimes', 'boolean']]);
        $product->update($d);

        return response()->json(['ok' => true]);
    }

    /** Add a theme: a zip upload (extracted to storage) and/or a preview URL of an existing page. */
    public function addTheme(Request $request, DemoProduct $product): JsonResponse
    {
        if ($r = $this->unauth($request)) return $r;
        $d = $request->validate([
            'name' => ['required', 'string', 'max:80', new \App\Rules\Plain('title')],
            'preview_url' => ['nullable', 'string', 'max:300', 'regex:#^(/[A-Za-z0-9._~/%-]*|https://[^\s]+)$#'],
            'zip' => ['nullable', 'file', 'mimes:zip', 'max:30720'],
            'price' => ['nullable', 'numeric', 'min:0', 'max:1000000'], 'is_free' => ['sometimes', 'boolean'],
        ], ['preview_url.regex' => 'Preview URL must start with / or https://.']);
        if (!$request->hasFile('zip') && empty($d['preview_url'])) return response()->json(['message' => 'Upload a zip or enter a preview URL.', 'errors' => ['zip' => ['Upload a zip or enter a preview URL.']]], 422);

        $slug = Str::slug($d['name']) ?: 'theme';
        for ($i = 2; $product->themes()->where('slug', $slug)->exists(); $i++) $slug = Str::slug($d['name']) . '-' . $i;
        $url = $d['preview_url'] ?? '';
        $thumb = null;
        $source = 'upload';
        $folder = null;

        if ($request->hasFile('zip')) {
            $dir = storage_path("app/demo-themes/{$product->slug}/{$slug}");
            try {
                $thumb = $this->extract($request->file('zip')->getRealPath(), $dir);
            } catch (\RuntimeException $e) {
                File::deleteDirectory($dir);

                return response()->json(['message' => $e->getMessage(), 'errors' => ['zip' => [$e->getMessage()]]], 422);
            }
            $folder = $slug;
            $url = "/demo-themes/{$product->slug}/{$slug}/";
            if ($thumb) $thumb = $url . $thumb;
        } else {
            $source = 'external';
        }

        $first = !$product->themes()->exists();
        $base = $product->themes()->where('is_default', true)->first() ?: $product->themes()->first();
        $t = DemoTheme::create([
            'demo_product_id' => $product->id, 'slug' => $slug, 'name' => trim($d['name']), 'source' => $source, 'folder' => $folder,
            'preview_url' => $url, 'thumbnail' => $thumb, 'price' => $d['price'] ?? 0, 'is_free' => !empty($d['is_free']), 'palette' => $base?->palette, 'is_default' => $first, 'position' => (int) $product->themes()->max('position') + 1,
        ]);

        return response()->json(['theme' => $this->themeRow($t)], 201);
    }

    /** Safe unzip: whitelisted extensions, no traversal, size caps. Returns the thumbnail file name if one is bundled. */
    private function extract(string $zipPath, string $dir): ?string
    {
        $zip = new \ZipArchive;
        if ($zip->open($zipPath) !== true) throw new \RuntimeException('This file is not a valid zip.');
        if ($zip->numFiles > 2000) throw new \RuntimeException('The zip has too many files (max 2000).');

        $names = [];
        $total = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $st = $zip->statIndex($i);
            $n = str_replace('\\', '/', $st['name']);
            if (str_ends_with($n, '/') || str_starts_with($n, '__MACOSX/') || basename($n) === '.DS_Store') continue;
            if (str_starts_with($n, '/') || preg_match('#(^|/)\.\.(/|$)#', $n) || preg_match('/^[A-Za-z]:/', $n)) throw new \RuntimeException('The zip contains unsafe paths.');
            if (!in_array(strtolower(pathinfo($n, PATHINFO_EXTENSION)), self::ALLOWED_EXT, true)) throw new \RuntimeException('The zip contains a file type that is not allowed: ' . basename($n));
            $total += $st['size'];
            if ($total > 100 * 1024 * 1024) throw new \RuntimeException('The zip is too large when extracted (max 100 MB).');
            $names[$i] = $n;
        }
        // optional single top folder: flatten it
        $tops = array_unique(array_map(fn ($n) => explode('/', $n)[0], $names));
        $strip = (count($tops) === 1 && collect($names)->every(fn ($n) => str_contains($n, '/'))) ? $tops[0] . '/' : '';
        if (!collect($names)->contains(fn ($n) => $n === $strip . 'index.html')) throw new \RuntimeException('The zip needs an index.html at its root.');

        File::ensureDirectoryExists($dir);
        $root = realpath($dir);
        foreach ($names as $i => $n) {
            $rel = substr($n, strlen($strip));
            $target = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
            File::ensureDirectoryExists(dirname($target));
            file_put_contents($target, $zip->getFromIndex($i));
        }
        $zip->close();

        foreach (['thumbnail.png', 'thumbnail.jpg', 'thumbnail.jpeg', 'thumbnail.webp', 'preview.png', 'preview.jpg', 'preview.webp'] as $c) {
            if (is_file($root . DIRECTORY_SEPARATOR . $c)) return $c;
        }

        return null;
    }

    public function updateTheme(Request $request, DemoTheme $theme): JsonResponse
    {
        if ($r = $this->unauth($request)) return $r;
        $d = $request->validate(['name' => ['sometimes', 'required', 'string', 'max:80'], 'is_enabled' => ['sometimes', 'boolean'], 'is_default' => ['sometimes', 'boolean'], 'price' => ['sometimes', 'required', 'numeric', 'min:0', 'max:1000000'], 'is_free' => ['sometimes', 'boolean']]);
        if (array_key_exists('is_enabled', $d) && !$d['is_enabled'] && $theme->is_default) {
            return response()->json(['message' => 'The default theme cannot be disabled. Set another theme as default first.'], 422);
        }
        if (!empty($d['is_default'])) {
            if (!$theme->is_enabled && empty($d['is_enabled'])) return response()->json(['message' => 'Enable the theme before making it the default.'], 422);
            DemoTheme::where('demo_product_id', $theme->demo_product_id)->update(['is_default' => false]);
            $theme->is_default = true;
            unset($d['is_default']);
        }
        $theme->fill($d)->save();

        return response()->json(['theme' => $this->themeRow($theme->fresh())]);
    }

    public function savePalette(Request $request, DemoTheme $theme): JsonResponse
    {
        if ($r = $this->unauth($request)) return $r;
        $reset = $request->boolean('reset');
        $p = DemoPalette::clean((array) $request->input('palette', []));
        if (!$reset && count($p) < count(DemoPalette::TOKENS)) return response()->json(['message' => 'Palette is incomplete.'], 422);
        $theme->palette_override = $reset ? null : $p;
        $theme->save();

        return response()->json(['message' => $reset ? 'Palette reset to the theme default.' : 'Palette saved.', 'theme' => $this->themeRow($theme)]);
    }

    public function deleteTheme(Request $request, DemoTheme $theme): JsonResponse
    {
        if ($r = $this->unauth($request)) return $r;
        if ($theme->is_default && $theme->product->themes()->count() > 1) return response()->json(['message' => 'Set another theme as default before deleting this one.'], 422);
        if ($theme->source === 'upload' && $theme->folder) File::deleteDirectory(storage_path("app/demo-themes/{$theme->product->slug}/{$theme->folder}"));
        $theme->delete();

        return response()->json(['ok' => true]);
    }
}
