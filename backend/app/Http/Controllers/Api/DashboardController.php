<?php

namespace App\\Http\\Controllers\\Api;

use App\\Http\\Controllers\\Controller;
use Illuminate\\Http\\JsonResponse;
use Illuminate\\Support\\Facades\\DB;

class DashboardController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $counts = [
            'articles' => $this->countIfTableExists('articles'),
            'projects' => $this->countIfTableExists('carousel_projects'),
            'pending_approvals' => $this->countIfTableExists('approval_records', fn ($q) => $q->where('status', 'pending')),
            'published' => $this->countIfTableExists('publication_records', fn ($q) => $q->where('status', 'published')),
        ];

        return response()->json([
            'data' => [
                'counts' => $counts,
                'service' => 'robot-lambe-kumis-api',
                'generated_at' => now()->toIso8601String(),
            ],
        ]);
    }

    private function countIfTableExists(string $table, ?\\Closure $filter = null): int
    {
        if (! DB::getSchemaBuilder()->hasTable($table)) {
            return 0;
        }

        $query = DB::table($table);
        if ($filter) {
            $filter($query);
        }

        return $query->count();
    }
}
