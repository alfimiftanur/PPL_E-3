<?php

namespace App\Http\Middleware;

use App\Services\F1JwtVerifier;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Melindungi halaman web E-3 pada F1_MODE=real: wajib login lewat form E-3 (JWT F-1 di sesi).
 * Pada F1_MODE=mock halaman tetap terbuka seperti sebelumnya.
 */
class EnsureF1Session
{
    public function __construct(private readonly F1JwtVerifier $verifier)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (config('services.f1.mode') !== 'real') {
            $request->attributes->set('actor_role', (string) config('services.auth.mock_role', 'PM'));

            return $this->withNoCacheHeaders($next($request));
        }

        $jwt = (string) $request->session()->get('f1.jwt', '');
        $payload = $jwt !== '' ? $this->verifier->verify($jwt) : null;

        if ($payload === null) {
            $request->session()->forget('f1');

            $redirect = redirect()->guest(route('login'));

            return $jwt !== ''
                ? $redirect->with('status', 'Sesi Anda berakhir. Silakan masuk kembali.')
                : $redirect;
        }

        $role = (string) ($payload['roleCode'] ?? '');
        if (! F1JwtVerifier::roleAllowed($role)) {
            $request->session()->forget('f1');

            return redirect()->route('login')->withErrors([
                'login' => 'Peran Anda tidak memiliki akses ke modul ini.',
            ]);
        }

        $request->attributes->set('f1_account', $payload);
        $request->attributes->set('actor_role', $role);

        return $this->withNoCacheHeaders($next($request));
    }

    private function withNoCacheHeaders(Response $response): Response
    {
        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Expires', '0');

        return $response;
    }
}
