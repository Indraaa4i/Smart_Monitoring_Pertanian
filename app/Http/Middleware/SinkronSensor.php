<?php

namespace App\Http\Middleware;

use App\Services\ThingSpeakSyncService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Menarik data terbaru dari ThingSpeak sebelum halaman (GET) dibuat. */
class SinkronSensor
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('GET')) {
            app(ThingSpeakSyncService::class)->sinkronSemua();
        }

        return $next($request);
    }
}