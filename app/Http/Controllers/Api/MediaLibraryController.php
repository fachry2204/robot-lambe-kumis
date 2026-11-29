<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LkMediaFile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class MediaLibraryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'collection' => ['sometimes', 'string', 'alpha_dash', 'max:80'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $query = LkMediaFile::query()->latest();
        if (!empty($data['collection'])) {
            $query->where('collection', $data['collection']);
        }

        $files = $query->paginate($data['per_page'] ?? 30)->through(fn (LkMediaFile $file) => $this->serialize($file));

        return response()->json($files);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:15360'],
            'collection' => ['sometimes', 'string', 'max:80'],
            'alt_text' => ['sometimes', 'nullable', 'string', 'max:500'],
            'metadata' => ['sometimes', 'nullable', 'array'],
        ]);

        $file = $data['file'];
        $imageInfo = @getimagesize($file->getRealPath());
        if (!$imageInfo || empty($imageInfo[0]) || empty($imageInfo[1])) {
            throw ValidationException::withMessages(['file' => 'File bukan gambar yang valid.']);
        }

        if ($imageInfo[0] > 8000 || $imageInfo[1] > 8000) {
            throw ValidationException::withMessages(['file' => 'Dimensi gambar maksimal 8000 × 8000 piksel.']);
        }

        $collection = $data['collection'] ?? 'lambe-kumis';
        $extension = match ($file->getMimeType()) {\n            'image/jpeg' => 'jpg',\n            'image/png' => 'png',\n            'image/webp' => 'webp',\n            default => throw ValidationException::withMessages(['file' => 'Format gambar tidak didukung.']),\n        };
        $publicId = (string) Str::uuid();
        $directory = 'lambe-kumis/'.now()->format('Y/m').'/'.$collection;
        $storedPath = $file->storeAs($directory, $publicId.'.'.$extension, 'public');

        if (!$storedPath) {
            return response()->json(['message' => 'Gagal menyimpan gambar.'], 500);
        }

        try {
            $record = LkMediaFile::create([
                'public_id' => $publicId,
                'disk' => 'public',
                'path' => $storedPath,
                'original_name' => Str::limit($file->getClientOriginalName(), 255, ''),
                'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                'size_bytes' => $file->getSize(),
                'width' => $imageInfo[0],
                'height' => $imageInfo[1],
                'alt_text' => $data['alt_text'] ?? null,
                'collection' => $collection,
                'metadata' => $data['metadata'] ?? null,
            ]);
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($storedPath);
            throw $exception;
        }

        return response()->json([
            'message' => 'Media berhasil disimpan.',
            'data' => $this->serialize($record),
        ], 201);
    }

    public function show(string $publicId): JsonResponse
    {
        $file = LkMediaFile::where('public_id', $publicId)->firstOrFail();

        return response()->json(['data' => $this->serialize($file)]);
    }

    public function destroy(string $publicId): JsonResponse
    {
        $file = LkMediaFile::where('public_id', $publicId)->firstOrFail();
        Storage::disk($file->disk)->delete($file->path);
        $file->delete();

        return response()->json(['ok' => true]);
    }

    private function serialize(LkMediaFile $file): array
    {
        return [
            'id' => $file->public_id,
            'name' => $file->original_name,
            'mime_type' => $file->mime_type,
            'size_bytes' => $file->size_bytes,
            'width' => $file->width,
            'height' => $file->height,
            'alt_text' => $file->alt_text,
            'collection' => $file->collection,
            'metadata' => $file->metadata,
            'url' => $file->public_url,
            'created_at' => $file->created_at?->toIso8601String(),
        ];
    }
}
