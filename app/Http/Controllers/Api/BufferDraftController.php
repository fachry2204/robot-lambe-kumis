<?php

namespace App\\Http\\Controllers\\Api;

use App\\Http\\Controllers\\Controller;
use App\\Models\\LkMediaFile;
use Illuminate\\Http\\JsonResponse;
use Illuminate\\Http\\Request;
use Illuminate\\Support\\Facades\\Http;

class BufferDraftController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'media_ids' => ['required', 'array', 'min:2', 'max:10'],
            'media_ids.*' => ['required', 'string', 'distinct'],
            'text' => ['required', 'string', 'max:2200'],
        ]);

        $token = config('services.buffer.token');
        $channelId = config('services.buffer.channel_id');

        if (!$token || !$channelId) {
            return response()->json([
                'message' => 'Integrasi Buffer belum dikonfigurasi. Isi BUFFER_ACCESS_TOKEN dan BUFFER_CHANNEL_ID di .env server.',
            ], 503);
        }

        $media = LkMediaFile::query()
            ->whereIn('public_id', $data['media_ids'])
            ->get()
            ->keyBy('public_id');

        if ($media->count() !== count($data['media_ids'])) {
            return response()->json(['message' => 'Satu atau lebih gambar tidak ditemukan di LK Media Storage.'], 422);
        }

        // Preserve the exact slide order selected in the Media Library UI.
        $orderedMedia = collect($data['media_ids'])->map(fn (string $id) => $media->get($id));

        $assets = $orderedMedia->map(function (LkMediaFile $file) {
            return [
                'image' => [
                    'url' => $file->public_url,
                    'metadata' => ['altText' => $file->alt_text ?: $file->original_name],
                ],
            ];
        })->values()->all();

        $assetFields = collect($assets)->map(function (array $asset) {
            $image = $asset['image'];
            return '{ image: { url: '.json_encode($image['url'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
                .', metadata: { altText: '.json_encode($image['metadata']['altText'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE).' } } }';
        })->implode("\n");

        $query = 'mutation CreateLkCarouselDraft { createPost(input: {'
            .' text: '.json_encode($data['text'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
            .' channelId: '.json_encode($channelId)
            .' schedulingType: automatic'
            .' mode: addToQueue'
            .' saveToDraft: true'
            .' assets: ['.$assetFields.']'
            .' metadata: { instagram: { type: post, shouldShareToFeed: true } }'
            .' }) { ... on PostActionSuccess { post { id text status } } ... on MutationError { message } } }';

        try {
            $response = Http::acceptJson()
                ->withToken($token)
                ->timeout(30)
                ->post('https://api.buffer.com', ['query' => $query]);
        } catch (\\Throwable $exception) {
            report($exception);
            return response()->json(['message' => 'Tidak dapat menghubungi Buffer. Coba lagi beberapa saat.'], 502);
        }

        if (!$response->successful()) {
            return response()->json([
                'message' => 'Buffer menolak permintaan (HTTP '.$response->status().'). Periksa API key dan izin posting.',
            ], 502);
        }

        $payload = $response->json();
        if (!empty($payload['errors'])) {
            return response()->json([
                'message' => $payload['errors'][0]['message'] ?? 'Buffer GraphQL mengembalikan error.',
            ], 422);
        }

        $result = $payload['data']['createPost'] ?? null;
        if (isset($result['message']) && !isset($result['post'])) {
            return response()->json(['message' => $result['message']], 422);
        }

        $post = $result['post'] ?? null;
        if (!$post || empty($post['id'])) {
            return response()->json(['message' => 'Buffer tidak mengembalikan ID draft. Periksa respons API Buffer.'], 502);
        }

        return response()->json([
            'message' => 'Draft carousel berhasil dikirim ke Buffer. Belum dipublikasikan.',
            'data' => [
                'buffer_post_id' => $post['id'],
                'status' => $post['status'] ?? 'draft',
                'slide_count' => count($assets),
            ],
        ], 201);
    }
}
