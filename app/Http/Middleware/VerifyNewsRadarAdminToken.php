<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyNewsRadarAdminToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('services.news_radar.admin_token');
        $provided = (string) $request->header('X-News-Radar-Token');

        if ($expected === '') {
            return response()->json(['message' => 'NEWS_RADAR_ADMIN_TOKEN belum dikonfigurasi di server.'], 503);
        }

        if ($provided === '' || !hash_equals($expected, $provided)) {
            return response()->json(['message' => 'Token administrator tidak valid.'], 403);
        }

        return $next($request);
    }
}
