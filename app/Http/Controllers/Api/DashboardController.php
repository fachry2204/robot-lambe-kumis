<?php

namespace App\\Http\\Controllers\\Api;

use App\\Http\\Controllers\\Controller;
use Illuminate\\Http\\JsonResponse;
use Illuminate\\Support\\Facades\\DB;
use Illuminate\\Support\\Facades\\Schema;

class DashboardController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'data' => [
                'counts' => [
                    'articles' => $this->countIfTableExists('articles'),
                    'projects' => $this->countIfTableExists('carousel_projects'),
                    'pending_approvals' => $this->countIfTableExists('approval_records', 'pending'),
                    'published' => $this->countIfTableExists('publication_records', 'published'),
                ],
                'service' => 'robot-lambe-kumis-api',
                'generated_at' => now()->toIso8601String(),
            ],
        ]);
    }

    private function countIfTableExists(string $table, ?string $status = null): int
    {
        if (! Schema::hasTable($table)) {
            return 0;
        }

        $query = DB::table($table);

        if ($status !== null && Schema::hasColumn($table, 'status')) {
            $query->where('status', $status);
        }

        return $query->count();
    }
}
