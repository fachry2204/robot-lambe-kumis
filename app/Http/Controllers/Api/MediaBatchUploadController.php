<?php

namespace App\\Http\\Controllers\\Api;

use App\\Http\\Controllers\\Controller;
use App\\Models\\LkMediaFile;
use Illuminate\\Http\\JsonResponse;
use Illuminate\\Http\\Request;
use Illuminate\\Support\\Facades\\DB;
use Illuminate\\Support\\Facades\\Storage;
use Illuminate\\Support\\Str;
use Illuminate\\Validation\\ValidationException;
use Throwable;

class MediaBatchUploadController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'files' => ['required', 'array', 'min:1', 'max:10'],
            'files.*' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:15360'],
            'collection' => ['sometimes', 'string', 'alpha_dash', 'max:80'],
            'alt_texts' => ['sometimes', 'array'],
            'alt_texts.*' => ['nullable', 'string', 'max:500'],
        ]);

        $collection = $data['collection'] ?? 'lambe-kumis';
        $storedPaths = [];

        try {
            $records = DB::transaction(function () use ($data, $collection, &$storedPaths) {
                $created = [];

                foreach ($data['files'] as $index => $file) {
                    $imageInfo = @getimagesize($file->getRealPath());
                    if (!$imageInfo || empty($imageInfo[0]) || empty($imageInfo[1])) {
                        throw ValidationException::withMessages([
                            "files.$index" => 'File bukan gambar yang valid.',
                        ]);
                    }

                    if ($imageInfo[0] > 8000 || $imageInfo[1] > 8000) {
                        throw ValidationException::withMessages([
                            "files.$index" => 'Dimensi gambar maksimal 8000 × 8000 piksel.',
                        ]);
                    }

                    $extension = match ($file->getMimeType()) {
                        'image/jpeg' => 'jpg',
                        'image/png' => 'png',
                        'image/webp' => 'webp',
                        default => throw ValidationException::withMessages([
                            "files.$index" => 'Format gambar tidak didukung.',
                        ]),
                    };

                    $publicId = (string) Str::uuid();
                    $directory = 'lambe-kumis/'.now()->format('Y/m').'/'.$collection;
                    $storedPath = $file->storeAs($directory, $publicId.'.'.$extension, 'public');

                    if (!$storedPath) {
                        throw new \\RuntimeException('Gagal menyimpan salah satu gambar.');
                    }

                    $storedPaths[] = $storedPath;
                    $record = LkMediaFile::create([
                        'public_id' => $publicId,
                        'disk' => 'public',
                        'path' => $storedPath,
                        'original_name' => Str::limit($file->getClientOriginalName(), 255, ''),
                        'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                        'size_bytes' => $file->getSize(),
                        'width' => $imageInfo[0],
                        'height' => $imageInfo[1],
                        'alt_text' => $data['alt_texts'][$index] ?? null,
                        'collection' => $collection,
                    ]);

                    $created[] = $record;
                }

                return $created;
            });
        } catch (Throwable $exception) {
            foreach ($storedPaths as $path) {
                Storage::disk('public')->delete($path);
            }

            throw $exception;
        }

        return response()->json([
            'message' => 'Semua gambar berhasil disimpan di LK Media Library.',
            'data' => array_map(fn (LkMediaFile $file) => [
                'id' => $file->public_id,
                'name' => $file->original_name,
                'mime_type' => $file->mime_type,
                'size_bytes' => $file->size_bytes,
                'width' => $file->width,
                'height' => $file->height,
                'alt_text' => $file->alt_text,
                'collection' => $file->collection,
                'url' => $file->public_url,
                'created_at' => $file->created_at?->toIso8601String(),
            ], $records),
            'meta' => ['uploaded_count' => count($records)],
        ], 201);
    }
}
