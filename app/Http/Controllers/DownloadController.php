<?php

namespace App\Http\Controllers;

use App\Models\Download;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Free themes and code: the public download, and its admin list (behind the admin middleware). */
class DownloadController extends Controller
{
    public function get(Download $download): StreamedResponse
    {
        abort_unless($download->is_enabled && $download->price <= 0 && Storage::disk('local')->exists($download->file_path), 404);
        $download->increment('downloads');

        return Storage::disk('local')->download($download->file_path, $download->file_name);
    }

    public function index(): JsonResponse
    {
        return response()->json(['items' => Download::latest('id')->get()->makeHidden('file_path')]);
    }

    public function store(Request $request): JsonResponse
    {
        $d = $request->validate([
            'title' => ['required', 'string', 'max:120'], 'description' => ['nullable', 'string', 'max:300'],
            'price' => ['nullable', 'numeric', 'min:0', 'max:1000000'], 'zip' => ['required', 'file', 'mimes:zip', 'max:51200'],
        ]);
        $zip = $request->file('zip');
        Download::create([
            'title' => $d['title'], 'description' => $d['description'] ?? null, 'price' => $d['price'] ?? 0,
            'file_path' => $zip->store('downloads', 'local'), 'file_name' => mb_substr($zip->getClientOriginalName(), -200),
        ]);

        return response()->json(['ok' => true]);
    }

    public function update(Request $request, Download $download): JsonResponse
    {
        $download->update($request->validate([
            'is_enabled' => ['sometimes', 'boolean'], 'price' => ['sometimes', 'numeric', 'min:0', 'max:1000000'],
            'fake_downloads' => ['sometimes', 'integer', 'min:0', 'max:100000000'],
        ]));

        return response()->json(['ok' => true]);
    }

    /** Offered only when the two counts are equal: the typed one is cleared and the real count stays. */
    public function merge(Download $download): JsonResponse
    {
        abort_unless($download->fake_downloads === $download->downloads, 422, 'The two counts are not equal.');
        $download->update(['fake_downloads' => 0]);

        return response()->json(['ok' => true]);
    }

    public function destroy(Download $download): JsonResponse
    {
        Storage::disk('local')->delete($download->file_path);
        $download->delete();

        return response()->json(['ok' => true]);
    }
}
