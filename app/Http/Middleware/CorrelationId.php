<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware Correlation ID: membaca header X-Request-Id atau membuat UUID v7 baru,
 * menyimpannya pada atribut request, dan mengembalikannya di header respons.
 */
class CorrelationId
{
    public function handle(Request $request, Closure $next): Response
    {
        $correlationId = trim((string) $request->header('X-Request-Id', ''));
        if ($correlationId === '') {
            $correlationId = Str::uuid7()->toString();
        } else {
            $correlationId = substr($correlationId, 0, 64);
        }

        $request->attributes->set('correlation_id', $correlationId);
        Log::shareContext(['correlation_id' => $correlationId]);

        $response = $next($request);
        $response->headers->set('X-Request-Id', $correlationId);

        return $response;
    }
}
