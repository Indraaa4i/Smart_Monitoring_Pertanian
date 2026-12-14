<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyDeviceApiKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('sawah.api_key');

        // Gagal-tertutup: bila kunci server belum diisi, endpoint tidak boleh terbuka.
        if ($expected === '') {
            return response()->json(['message' => 'SAWAH_API_KEY belum diatur di server.'], 503);
        }

        $given = (string) $request->header('X-API-KEY', '');

        if (! hash_equals($expected, $given)) {
            return response()->json(['message' => 'API key tidak valid.'], 401);
        }

        return $next($request);
    }
}