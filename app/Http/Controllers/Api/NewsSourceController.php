<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\NewsSource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class NewsSourceController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => NewsSource::query()->withCount('articles')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'url' => ['required', 'url', 'max:2048'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $this->assertPublicFeedUrl($data['url']);

        $source = NewsSource::create([
            'name' => $data['name'],
            'url' => $data['url'],
            'type' => 'rss',
            'is_active' => $data['is_active'] ?? true,
        ]);

        return response()->json(['data' => $source], 201);
    }

    public function update(Request $request, NewsSource $newsSource): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'url' => ['sometimes', 'required', 'url', 'max:2048'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if (isset($data['url'])) {
            $this->assertPublicFeedUrl($data['url']);
        }

        $newsSource->update($data);

        return response()->json(['data' => $newsSource->fresh()]);
    }

    public function destroy(NewsSource $newsSource): JsonResponse
    {
        // Articles are retained; their nullable source reference is set to null.
        $newsSource->delete();

        return response()->json(['ok' => true]);
    }

    public function fetch(NewsSource $newsSource): JsonResponse
    {
        if (!$newsSource->is_active) {
            return response()->json(['message' => 'Sumber sedang nonaktif.'], 422);
        }

        if (!$newsSource->url) {
            return response()->json(['message' => 'URL RSS belum diisi.'], 422);
        }

        try {
            $this->assertPublicFeedUrl($newsSource->url);

            $response = Http::timeout(15)
                ->connectTimeout(7)
                ->withHeaders(['User-Agent' => 'RobotLambeKumis-NewsRadar/1.0', 'Accept' => 'application/rss+xml, application/atom+xml, application/xml, text/xml'])
                ->withOptions(['allow_redirects' => false])
                ->get($newsSource->url);

            if (!$response->successful()) {
                return response()->json(['message' => 'Sumber RSS merespons HTTP '.$response->status().'.'], 422);
            }

            $xmlContent = $response->body();
            if (strlen($xmlContent) > 2 * 1024 * 1024) {
                return response()->json(['message' => 'Ukuran feed melebihi batas 2 MB.'], 422);
            }

            $previous = libxml_use_internal_errors(true);
            $xml = simplexml_load_string($xmlContent, \SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA | LIBXML_NOBLANKS);
            libxml_clear_errors();
            libxml_use_internal_errors($previous);

            if (!$xml) {
                return response()->json(['message' => 'Format XML RSS/Atom tidak valid.'], 422);
            }

            $entries = [];
            if (isset($xml->channel->item)) {
                foreach ($xml->channel->item as $item) {
                    $entries[] = [
                        'title' => (string) ($item->title ?? ''),
                        'url' => (string) ($item->link ?? ''),
                        'excerpt' => (string) ($item->description ?? ''),
                        'content' => (string) ($item->children('content', true)->encoded ?? ''),
                        'published' => (string) ($item->pubDate ?? ''),
                    ];
                }
            } elseif (isset($xml->entry)) {
                foreach ($xml->entry as $item) {
                    $link = '';
                    foreach ($item->link as $candidate) {
                        $attributes = $candidate->attributes();
                        if (!isset($attributes['rel']) || (string) $attributes['rel'] === 'alternate') {
                            $link = (string) ($attributes['href'] ?? '');
                            break;
                        }
                    }
                    $entries[] = [
                        'title' => (string) ($item->title ?? ''),
                        'url' => $link,
                        'excerpt' => (string) ($item->summary ?? ''),
                        'content' => (string) ($item->content ?? ''),
                        'published' => (string) ($item->published ?? $item->updated ?? ''),
                    ];
                }
            }

            $created = 0;
            $duplicates = 0;
            foreach (array_slice($entries, 0, 100) as $entry) {
                $title = trim(strip_tags(html_entity_decode($entry['title'], ENT_QUOTES | ENT_HTML5, 'UTF-8')));
                $url = trim($entry['url']);
                if ($title === '' || !$this->isPublicHttpUrl($url)) {
                    continue;
                }

                $canonical = strtok($url, '#');
                $hash = hash('sha256', Str::lower(trim($canonical)));
                $publishedAt = null;
                if ($entry['published'] !== '') {
                    try {
                        $publishedAt = Carbon::parse($entry['published']);
                    } catch (Throwable) {
                        $publishedAt = null;
                    }
                }

                $article = Article::firstOrCreate(
                    ['canonical_hash' => $hash],
                    [
                        'news_source_id' => $newsSource->id,
                        'title' => Str::limit($title, 250, ''),
                        'url' => $canonical,
                        'category' => null,
                        'excerpt' => Str::limit(trim(strip_tags(html_entity_decode($entry['excerpt'], ENT_QUOTES | ENT_HTML5, 'UTF-8'))), 2000, ''),
                        'content' => Str::limit(trim(strip_tags(html_entity_decode($entry['content'], ENT_QUOTES | ENT_HTML5, 'UTF-8'))), 12000, ''),
                        'published_at' => $publishedAt,
                        'editorial_status' => 'inbox',
                        'importance_score' => 0,
                        'source_metadata' => ['feed_title' => (string) ($xml->channel->title ?? $xml->title ?? '')],
                    ]
                );

                $article->wasRecentlyCreated ? $created++ : $duplicates++;
            }

            return response()->json([
                'message' => 'Pengambilan RSS selesai.',
                'data' => [
                    'source_id' => $newsSource->id,
                    'entries_seen' => count($entries),
                    'created' => $created,
                    'duplicates' => $duplicates,
                ],
            ]);
        } catch (Throwable $exception) {
            report($exception);

            return response()->json(['message' => 'Gagal mengambil RSS. Periksa URL, koneksi server, dan log Laravel.'], 422);
        }
    }

    private function assertPublicFeedUrl(string $url): void
    {
        if (!$this->isPublicHttpUrl($url)) {
            abort(422, 'URL harus menggunakan HTTP/HTTPS publik dan tidak boleh mengarah ke jaringan lokal.');
        }

        $host = parse_url($url, PHP_URL_HOST);
        $ip = $host ? gethostbyname($host) : '';
        if ($ip && $ip !== $host && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            abort(422, 'Host RSS mengarah ke alamat IP privat atau reserved.');
        }
    }

    private function isPublicHttpUrl(string $url): bool
    {
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        if (!in_array($scheme, ['http', 'https'], true) || $host === '' || in_array($host, ['localhost', 'localhost.localdomain'], true)) {
            return false;
        }

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
        }

        return !str_ends_with($host, '.local') && !str_ends_with($host, '.internal');
    }
}
