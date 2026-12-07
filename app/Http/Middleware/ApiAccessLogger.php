<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Access logger HTTP API terstruktur tanpa mencatat token, cookie, atau payload sensitif.
 */
class ApiAccessLogger
{
    public function handle(Request $request, Closure $next): Response
    {
        $startedAt = microtime(true);
        $response = $next($request);
        $durationMs = round((microtime(true) - $startedAt) * 1000, 2);

        Log::info('API request', [
            'method' => $request->method(),
            'path' => '/'.$request->path(),
            'status' => $response->getStatusCode(),
            'duration_ms' => $durationMs,
            'actor_role' => $request->attributes->get('actor_role'),
            'correlation_id' => $request->attributes->get('correlation_id'),
        ]);

        return $response;
    }
}
