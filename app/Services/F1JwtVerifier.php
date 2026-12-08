<?php

namespace App\Services;

/**
 * Verifikasi JWT HS256 terbitan F-1 (signature dan masa berlaku) serta pemeriksaan peran.
 * Dipakai bersama oleh middleware API (MockBearerToken), middleware halaman web (EnsureF1Session),
 * dan form login E-3 (LoginController), supaya aturan verifikasi hanya ada di satu tempat.
 */
class F1JwtVerifier
{
    /** Daftar peran bawaan F-1 yang dikenal modul E-3 (cadangan bila config belum termuat). */
    public const ALLOWED_ROLES = ['PM', 'TL', 'ADMIN', 'COO', 'CTO', 'AM', 'TW', 'EMPLOYEE', 'SPECIALIST', 'CEO', 'CFO'];

    /**
     * @return array<string, mixed>|null Payload bila signature dan exp sah; null bila tidak sah.
     */
    public function verify(string $token, ?string $secret = null): ?array
    {
        $secret ??= (string) config('services.f1.jwt_secret');

        $parts = explode('.', $token);
        if (count($parts) !== 3 || $secret === '') {
            return null;
        }

        [$headerB64, $payloadB64, $sigB64] = $parts;

        $expectedSig = hash_hmac('sha256', "{$headerB64}.{$payloadB64}", $secret, true);
        $providedSig = $this->base64UrlDecode($sigB64);

        if ($providedSig === null || ! hash_equals($expectedSig, $providedSig)) {
            return null;
        }

        $payloadJson = $this->base64UrlDecode($payloadB64);
        if ($payloadJson === null) {
            return null;
        }

        $payload = json_decode($payloadJson, true);
        if (! is_array($payload)) {
            return null;
        }

        // Wajib memuat klaim waktu kedaluwarsa (exp) numerik yang masih berlaku
        if (! isset($payload['exp']) || ! is_numeric($payload['exp']) || (int) $payload['exp'] < time()) {
            return null;
        }

        return $payload;
    }

    public static function roleAllowed(string $role): bool
    {
        $known = config('e3_access.roles', self::ALLOWED_ROLES);

        return in_array($role, is_array($known) ? $known : self::ALLOWED_ROLES, true);
    }

    private function base64UrlDecode(string $input): ?string
    {
        $remainder = strlen($input) % 4;
        if ($remainder > 0) {
            $input .= str_repeat('=', 4 - $remainder);
        }

        $decoded = base64_decode(strtr($input, '-_', '+/'), true);

        return $decoded !== false ? $decoded : null;
    }
}
