<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyLkMediaToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('services.lk_media.token');
        $provided = (string) $request->header('X-LK-Media-Token');

        if ($expected === '') {
            return response()->json(['message' => 'LK_MEDIA_API_TOKEN belum dikonfigurasi di server.'], 503);
        }

        if ($provided === '' || !hash_equals($expected, $provided)) {
            return response()->json(['message' => 'Token media tidak valid.'], 403);
        }

        return $next($request);
    }
}
