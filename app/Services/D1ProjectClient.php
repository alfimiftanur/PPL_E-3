<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Klien API 7 milik D-1: GET /api/v1/projects/{projectId} (API-K01-07).
 * Hanya field yang dibutuhkan E-3 yang diambil; indicativeValue dan auditLogs sengaja dibuang.
 */
class D1ProjectClient
{
    private const FIELDS = [
        'projectId',
        'canonicalCode',
        'projectName',
        'clientName',
        'amName',
        'pmEmployeeId',
        'pmName',
        'startDate',
        'targetEndDate',
        'status',
        'active',
        'createdAt',
        'updatedAt',
    ];

    public function isReal(): bool
    {
        return config('services.d1.mode') === 'real';
    }

    /** @return array{ok: bool, status: int|null, code: string|null, project: array|null} */
    public function find(string $projectId, ?string $bearerToken = null, ?string $correlationId = null): array
    {
        $url = rtrim((string) config('services.d1.base_url'), '/').'/projects/'.rawurlencode($projectId);
        $token = ($bearerToken !== null && trim($bearerToken) !== '')
            ? trim($bearerToken)
            : (string) config('services.d1.token');
        $resolvedCorrelationId = $this->resolveCorrelationId($correlationId);

        try {
            $response = Http::acceptJson()
                ->withToken($token)
                ->withHeaders(['X-Correlation-Id' => $resolvedCorrelationId])
                ->timeout((int) config('services.d1.timeout'))
                ->get($url);
        } catch (ConnectionException $e) {
            Log::warning('D-1 tidak terjangkau', ['url' => $url, 'correlation_id' => $resolvedCorrelationId]);

            return $this->fail('D1_UNREACHABLE', null);
        }

        // Jejak sisi E-3 untuk bukti (token tidak dicatat).
        Log::info('D-1 GET', ['url' => $url, 'status' => $response->status(), 'correlation_id' => $resolvedCorrelationId]);

        if ($response->status() === 401) {
            return $this->fail('D1_UNAUTHORIZED', 401);
        }

        if ($response->status() === 403) {
            return $this->fail('D1_FORBIDDEN', 403);
        }

        if ($response->status() === 404) {
            return $this->fail('PROJECT_NOT_FOUND', 404);
        }

        if (! $response->successful()) {
            return $this->fail('D1_ERROR', $response->status());
        }

        $body = $response->json();
        if (! is_array($body) || empty($body['projectId'])) {
            return $this->fail('D1_INVALID_RESPONSE', $response->status());
        }

        $project = Arr::only($body, self::FIELDS);
        foreach (['createdAt', 'updatedAt'] as $timestampField) {
            if (array_key_exists($timestampField, $project)) {
                $project[$timestampField] = $this->normalizeWibTimestamp($project[$timestampField]);
            }
        }

        return ['ok' => true, 'status' => $response->status(), 'code' => null, 'project' => $project];
    }

    /**
     * Mengambil daftar proyek dari D-1 (GET /api/v1/projects).
     * Selalu mengirim parameter limit (default 50, maksimal 100) karena default D-1 hanya 3.
     *
     * @param  array<string, mixed>  $filters
     * @return array{
     *     ok: bool,
     *     status: int|null,
     *     code: string|null,
     *     projects: array<int, array<string, mixed>>,
     *     meta: array<string, mixed>
     * }
     */
    public function list(array $filters = [], ?string $bearerToken = null, ?string $correlationId = null): array
    {
        $url = rtrim((string) config('services.d1.base_url'), '/').'/projects';
        $token = ($bearerToken !== null && trim($bearerToken) !== '')
            ? trim($bearerToken)
            : (string) config('services.d1.token');
        $resolvedCorrelationId = $this->resolveCorrelationId($correlationId);

        $rawLimit = isset($filters['limit']) && is_numeric($filters['limit']) ? (int) $filters['limit'] : 50;
        $query = [
            'limit' => max(1, min(100, $rawLimit)),
        ];
        foreach (['status', 'q', 'pmEmployeeId'] as $key) {
            $val = trim((string) ($filters[$key] ?? ''));
            if ($val !== '') {
                $query[$key] = $val;
            }
        }
        if (isset($filters['page']) && is_numeric($filters['page']) && (int) $filters['page'] >= 1) {
            $query['page'] = (int) $filters['page'];
        }

        try {
            $response = Http::acceptJson()
                ->withToken($token)
                ->withHeaders(['X-Correlation-Id' => $resolvedCorrelationId])
                ->timeout((int) config('services.d1.timeout'))
                ->get($url, $query);
        } catch (ConnectionException) {
            Log::warning('D-1 tidak terjangkau saat mengambil daftar proyek', [
                'url' => $url,
                'correlation_id' => $resolvedCorrelationId,
            ]);

            return $this->failList('D1_UNREACHABLE', null);
        }

        Log::info('D-1 GET list', [
            'url' => $url,
            'query' => $query,
            'status' => $response->status(),
            'correlation_id' => $resolvedCorrelationId,
        ]);

        if ($response->status() === 401) {
            return $this->failList('D1_UNAUTHORIZED', 401);
        }

        if ($response->status() === 403) {
            return $this->failList('D1_FORBIDDEN', 403);
        }

        if (! $response->successful()) {
            return $this->failList('D1_ERROR', $response->status());
        }

        $body = $response->json();
        $rawItems = null;
        if (is_array($body)) {
            if (is_array($body['data'] ?? null)) {
                $rawItems = $body['data'];
            } elseif (is_array($body['items'] ?? null)) {
                $rawItems = $body['items'];
            }
        }
        if ($rawItems === null) {
            return $this->failList('D1_INVALID_RESPONSE', $response->status());
        }

        $projects = [];
        foreach ($rawItems as $item) {
            if (! is_array($item) || empty($item['projectId'])) {
                continue;
            }
            $project = Arr::only($item, self::FIELDS);
            foreach (['createdAt', 'updatedAt'] as $timestampField) {
                if (array_key_exists($timestampField, $project)) {
                    $project[$timestampField] = $this->normalizeWibTimestamp($project[$timestampField]);
                }
            }
            $projects[] = $project;
        }

        return [
            'ok' => true,
            'status' => $response->status(),
            'code' => null,
            'projects' => $projects,
            'meta' => is_array($body['meta'] ?? null) ? $body['meta'] : [],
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

    private function normalizeWibTimestamp(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        $trimmed = trim($value);
        try {
            return Carbon::parse($trimmed)->setTimezone('Asia/Jakarta')->format('Y-m-d\TH:i:sP');
        } catch (\Throwable) {
            return $trimmed;
        }
    }

    private function fail(string $code, ?int $status): array
    {
        return ['ok' => false, 'status' => $status, 'code' => $code, 'project' => null];
    }

    /**
     * @return array{ok: false, status: int|null, code: string, projects: array<int, array<string, mixed>>, meta: array<string, mixed>}
     */
    private function failList(string $code, ?int $status): array
    {
        return ['ok' => false, 'status' => $status, 'code' => $code, 'projects' => [], 'meta' => []];
    }
}
