<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Article;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NewsRadarController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:160'],
            'category' => ['nullable', 'string', 'max:80'],
            'status' => ['nullable', 'in:inbox,review,selected,rejected'],
            'sort' => ['nullable', 'in:latest,importance'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:50'],
        ]);

        $query = Article::query()
            ->with('source:id,name,url')
            ->when($filters['q'] ?? null, function ($query, $term) {
                $query->where(function ($nested) use ($term) {
                    $nested->where('title', 'like', "%{$term}%")
                        ->orWhere('excerpt', 'like', "%{$term}%");
                });
            })
            ->when($filters['category'] ?? null, fn ($query, $category) => $query->where('category', $category))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('editorial_status', $status));

        if (($filters['sort'] ?? 'latest') === 'importance') {
            $query->orderByDesc('importance_score')->orderByDesc('published_at');
        } else {
            $query->orderByDesc('published_at')->orderByDesc('id');
        }

        $articles = $query->paginate($filters['per_page'] ?? 15)->withQueryString();

        return response()->json([
            'data' => $articles->getCollection()->map(fn (Article $article) => [
                'id' => $article->id,
                'title' => $article->title,
                'url' => $article->url,
                'category' => $article->category,
                'excerpt' => $article->excerpt,
                'published_at' => $article->published_at?->toIso8601String(),
                'editorial_status' => $article->editorial_status,
                'importance_score' => $article->importance_score,
                'source' => $article->source?->name,
            ]),
            'meta' => [
                'current_page' => $articles->currentPage(),
                'last_page' => $articles->lastPage(),
                'per_page' => $articles->perPage(),
                'total' => $articles->total(),
                'categories' => Article::query()->whereNotNull('category')->distinct()->orderBy('category')->pluck('category'),
            ],
        ]);
    }
}
