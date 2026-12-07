<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Klien login ke F-1 (POST /auth/login, kontrak F-1 v0.6.0).
 * E-3 tidak memeriksa kata sandi dan tidak menerbitkan token sendiri; semua itu dilakukan F-1.
 * Kata sandi hanya diteruskan ke F-1 dan tidak pernah dicatat ke log.
 */
class F1AuthClient
{
    /**
     * @return array{ok: bool, status: int, code: string|null, data: array<string, mixed>|null}
     */
    public function login(string $emailOrUsername, string $password, bool $rememberMe = false): array
    {
        $url = rtrim((string) config('services.f1.base_url'), '/').'/auth/login';

        try {
            $response = Http::acceptJson()
                ->timeout((int) config('services.f1.timeout', 5))
                ->post($url, [
                    'emailOrUsername' => $emailOrUsername,
                    'password' => $password,
                    'rememberMe' => $rememberMe,
                ]);
        } catch (ConnectionException) {
            Log::warning('F-1 tidak terjangkau', ['url' => $url]);

            return ['ok' => false, 'status' => 0, 'code' => 'F1_UNREACHABLE', 'data' => null];
        }

        $json = $response->json();
        $json = is_array($json) ? $json : null;

        if ($response->successful()) {
            return ['ok' => true, 'status' => $response->status(), 'code' => null, 'data' => $json];
        }

        $code = isset($json['code']) ? (string) $json['code'] : null;
        Log::warning('F-1 menolak login', [
            'url' => $url,
            'status' => $response->status(),
            'code' => $code,
        ]);

        return [
            'ok' => false,
            'status' => $response->status(),
            'code' => $code,
            'data' => null,
        ];
    }
}
