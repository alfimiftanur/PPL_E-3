<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Baseline;
use Carbon\Carbon;
use Illuminate\Support\Str;

/**
 * Pencatat jejak audit (append-only) ke tabel audit_logs.
 * Didaftarkan melalui container Laravel agar dapat diganti pada pengujian rollback (AU-05).
 */
class AuditLogger
{
    public const SERVICE_NAME = 'e3-project-baseline';

    public function record(array $attributes): AuditLog
    {
        return AuditLog::create([
            'event_id' => $attributes['event_id'] ?? Str::uuid7()->toString(),
            'occurred_at' => $attributes['occurred_at'] ?? Carbon::now('Asia/Jakarta'),
            'service' => self::SERVICE_NAME,
            'service_version' => config('services.e3.version', '0.4.1'),
            'actor_id' => (string) ($attributes['actor_id'] ?? ProjectWorkflowService::DEFAULT_PM_USER_ID),
            'actor_role' => (string) ($attributes['actor_role'] ?? 'SERVICE'),
            'action' => (string) $attributes['action'],
            'entity_type' => (string) ($attributes['entity_type'] ?? 'baseline'),
            'entity_id' => isset($attributes['entity_id']) ? (string) $attributes['entity_id'] : null,
            'project_id' => $attributes['project_id'] ?? null,
            'result' => (string) $attributes['result'],
            'reason' => $attributes['reason'] ?? null,
            'before' => $attributes['before'] ?? null,
            'after' => $attributes['after'] ?? null,
            'correlation_id' => (string) ($attributes['correlation_id'] ?? Str::uuid7()->toString()),
            'request_method' => (string) ($attributes['request_method'] ?? 'POST'),
            'request_path' => (string) ($attributes['request_path'] ?? '/'),
        ]);
    }

    public function snapshot(?Baseline $baseline, array $matrixCounts): ?array
    {
        if (! $baseline) {
            return null;
        }

        return [
            'status' => $baseline->status,
            'version' => (int) $baseline->version,
            'isComplete' => (bool) $baseline->is_complete,
            'matrixCounts' => [
                'scope' => (int) ($matrixCounts['scope'] ?? 0),
                'deliverable' => (int) ($matrixCounts['deliverable'] ?? 0),
                'timeline' => (int) ($matrixCounts['timeline'] ?? 0),
            ],
        ];
    }
}
