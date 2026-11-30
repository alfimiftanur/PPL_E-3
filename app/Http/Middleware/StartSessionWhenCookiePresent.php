<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menyalakan sesi pada route API hanya bila request membawa cookie sesi (berasal dari browser yang login).
 * Konsumen API lain (E-4, E-5, Postman dengan Bearer) tidak membawa cookie, sehingga tidak dibuatkan sesi baru.
 */
class StartSessionWhenCookiePresent extends StartSession
{
    public function handle($request, Closure $next): Response
    {
        /** @var Request $request */
        if (! $request->cookies->has((string) config('session.cookie'))) {
            return $next($request);
        }

        return parent::handle($request, $next);
    }
}
