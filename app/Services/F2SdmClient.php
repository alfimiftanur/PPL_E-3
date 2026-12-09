<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Klien API Modul F-2 (Master SDM & Tenaga Ahli): GET /api/v1/referensi/sdm/{employeeId} (API-K02-17).
 * Mengambil informasi profil pegawai kanonis (nama lengkap, jabatan, NIP) berdasarkan employeeId.
 */
class F2SdmClient
{
    private const FIELDS = [
        'employeeId',
        'nomorPegawai',
        'namaLengkap',
        'jabatanId',
        'namaJabatan',
        'jabatan',
        'statusKerja',
    ];

    public function isReal(): bool
    {
        return config('services.f2.mode') === 'real';
    }

    /**
     * Mengambil data referensi SDM berdasarkan employeeId.
     *
     * @return array{ok: bool, status: int|null, code: string|null, employee: array<string, mixed>|null}
     */
    public function find(string $employeeId, ?string $bearerToken = null, ?string $correlationId = null): array
    {
        $url = rtrim((string) config('services.f2.base_url'), '/').'/referensi/sdm/'.rawurlencode($employeeId);
        $token = ($bearerToken !== null && trim($bearerToken) !== '')
            ? trim($bearerToken)
            : (string) config('services.f2.token');
        $resolvedCorrelationId = $this->resolveCorrelationId($correlationId);

        try {
            $response = Http::acceptJson()
                ->withToken($token)
                ->withHeaders(['X-Correlation-Id' => $resolvedCorrelationId])
                ->timeout((int) config('services.f2.timeout', 3))
                ->get($url);
        } catch (ConnectionException $e) {
            Log::warning('F-2 tidak terjangkau', ['url' => $url, 'correlation_id' => $resolvedCorrelationId]);

            return $this->fail('F2_UNREACHABLE', null);
        }

        Log::info('F-2 GET SDM', ['url' => $url, 'status' => $response->status(), 'correlation_id' => $resolvedCorrelationId]);

        if ($response->status() === 401) {
            return $this->fail('F2_UNAUTHORIZED', 401);
        }

        if ($response->status() === 403) {
            return $this->fail('F2_FORBIDDEN', 403);
        }

        if ($response->status() === 404) {
            return $this->fail('EMPLOYEE_NOT_FOUND', 404);
        }

        if (! $response->successful()) {
            return $this->fail('F2_ERROR', $response->status());
        }

        $body = $response->json();
        if (! is_array($body) || empty($body['employeeId'])) {
            return $this->fail('F2_INVALID_RESPONSE', $response->status());
        }

        $employee = Arr::only($body, self::FIELDS);
        $employee['namaJabatan'] = $body['namaJabatan'] ?? ($body['jabatan'] ?? null);

        return [
            'ok' => true,
            'status' => $response->status(),
            'code' => null,
            'employee' => $employee,
        ];
    }

    private function resolveCorrelationId(?string $correlationId): string
    {
        $candidate = trim((string) $correlationId);
        if ($candidate === '' && app()->bound('request')) {
            $candidate = trim((string) request()->attributes->get('correlation_id', ''));
        }
        if ($candidate === '') {
            $candidate = Str::uuid7()->toString();
        }

        return substr($candidate, 0, 64);
    }

    /**
     * @return array{ok: false, status: int|null, code: string, employee: null}
     */
    private function fail(string $code, ?int $status): array
    {
        return [
            'ok' => false,
            'status' => $status,
            'code' => $code,
            'employee' => null,
        ];
    }
}
