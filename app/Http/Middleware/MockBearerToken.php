<?php

namespace App\Http\Middleware;

use App\Services\F1JwtVerifier;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware untuk validasi Bearer Token maupun sesi login F-1.
 * Mendukung mode mock (string token tiruan) dan mode real (verifikasi JWT HS256 milik F-1 beserta hak akses peran).
 * Pada mode real, request dari browser yang sudah login lewat form E-3 boleh tanpa header Bearer:
 * JWT diambil dari sesi, dan request yang mengubah data wajib membawa X-CSRF-TOKEN.
 */
class MockBearerToken
{
    public function __construct(private readonly F1JwtVerifier $verifier)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $given = (string) $request->bearerToken();
        $realMode = config('services.f1.mode') === 'real';

        // Mode nyata, tanpa header Bearer: pakai JWT dari sesi login E-3 (bila ada)
        if ($realMode && $given === '' && $request->hasSession() && $request->session()->has('f1.jwt')) {
            return $this->handleSession($request, $next);
        }

        if ($given === '') {
            return $this->unauthenticated('Token tidak ada atau tidak valid.');
        }

        // Mode nyata: validasi signature JWT HS256 dari F-1
        if ($realMode) {
            $payload = $this->verifier->verify($given);

            if ($payload === null) {
                return $this->unauthenticated('Token JWT F-1 tidak valid atau telah kedaluwarsa.');
            }

            $role = (string) ($payload['roleCode'] ?? '');
            if (! F1JwtVerifier::roleAllowed($role)) {
                return $this->forbidden($role);
            }

            $request->attributes->set('f1_account', $payload);
            $request->attributes->set('actor_role', $role);
            $request->attributes->set('auth_source', 'bearer');

            return $next($request);
        }

        // Mode tiruan (mock): cocokkan dengan konfigurasi mock_token dan terapkan MOCK_ROLE
        $expected = (string) config('services.auth.mock_token');
        if (! hash_equals($expected, $given)) {
            return $this->unauthenticated('Token tidak ada atau tidak valid.');
        }

        $mockRole = (string) config('services.auth.mock_role', 'PM');
        if (! F1JwtVerifier::roleAllowed($mockRole)) {
            return $this->forbidden($mockRole);
        }

        $request->attributes->set('actor_role', $mockRole);
        $request->attributes->set('auth_source', 'mock');

        return $next($request);
    }

    private function handleSession(Request $request, Closure $next): Response
    {
        $payload = $this->verifier->verify((string) $request->session()->get('f1.jwt'));

        if ($payload === null) {
            $request->session()->forget('f1');

            return response()->json([
                'code' => 'SESSION_EXPIRED',
                'message' => 'Sesi Anda berakhir. Silakan masuk kembali.',
            ], 401);
        }

        $role = (string) ($payload['roleCode'] ?? '');
        if (! F1JwtVerifier::roleAllowed($role)) {
            return $this->forbidden($role);
        }

        // Autentikasi lewat cookie sesi wajib dilindungi CSRF untuk request yang mengubah data
        if (! in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true)) {
            $csrf = (string) $request->header('X-CSRF-TOKEN', '');
            if ($csrf === '' || ! hash_equals((string) $request->session()->token(), $csrf)) {
                return response()->json([
                    'code' => 'CSRF_TOKEN_MISMATCH',
                    'message' => 'Token CSRF tidak ada atau tidak cocok. Muat ulang halaman.',
                ], 419);
            }
        }

        $request->attributes->set('f1_account', $payload);
        $request->attributes->set('actor_role', $role);
        $request->attributes->set('auth_source', 'session');

        return $next($request);
    }

    private function unauthenticated(string $message): Response
    {
        return response()->json([
            'code' => 'UNAUTHENTICATED',
            'message' => $message,
        ], 401);
    }

    private function forbidden(string $role): Response
    {
        return response()->json([
            'code' => 'FORBIDDEN',
            'message' => 'Peran pengguna ('.$role.') tidak memiliki hak akses ke modul perencanaan proyek.',
        ], 403);
    }
}
