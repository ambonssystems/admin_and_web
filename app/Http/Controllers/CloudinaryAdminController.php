<?php

namespace App\Http\Controllers;

use App\Services\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Admin > Brand > Cloudinary: cloud name, API key, API secret (encrypted, shown masked), folder, and a connection test. */
class CloudinaryAdminController extends Controller
{
    private function payload(): array
    {
        $s = Media::settings();

        return ['cloud' => $s['cloud'], 'key' => $s['key'], 'folder' => $s['folder'], 'secret_set' => $s['secret'] !== '',
            'secret_mask' => $s['secret'] === '' ? '' : str_repeat('•', 12) . substr($s['secret'], -4), 'enabled' => Media::enabled()];
    }

    private function rules(): array
    {
        return ['cloud' => ['nullable', 'string', 'max:80', 'regex:/^[A-Za-z0-9_-]*$/'], 'key' => ['nullable', 'string', 'max:80', 'regex:/^[0-9A-Za-z_-]*$/'],
            'secret' => ['nullable', 'string', 'max:120'], 'folder' => ['nullable', 'string', 'max:60', 'regex:/^[A-Za-z0-9_\/-]*$/']];
    }

    public function show(): JsonResponse
    {
        return response()->json($this->payload());
    }

    public function save(Request $request): JsonResponse
    {
        $d = $request->validate($this->rules());
        Media::save(['cloud' => $d['cloud'] ?? '', 'key' => $d['key'] ?? '', 'secret' => $d['secret'] ?? '', 'folder' => ($d['folder'] ?? '') ?: 'ambons']);

        return response()->json(['message' => 'Cloudinary settings saved.'] + $this->payload());
    }

    /** Tests the typed values (blank secret = the saved one) without saving them. */
    public function test(Request $request): JsonResponse
    {
        $d = $request->validate($this->rules());
        $saved = Media::settings();
        [$ok, $msg] = Media::test([
            'cloud' => ($d['cloud'] ?? '') ?: $saved['cloud'], 'key' => ($d['key'] ?? '') ?: $saved['key'], 'secret' => ($d['secret'] ?? '') ?: $saved['secret'],
        ]);

        return response()->json(['ok' => $ok, 'message' => $msg]);
    }
}
