<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Baseline;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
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
            'service_version' => config('services.e3.version', '0.5.5'),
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

    /**
     * Mengambil entri audit terurut terbaru lebih dulu, dipakai bersama oleh API dan halaman web.
     *
     * @param  array<string, mixed>  $filters
     * @return array<int, array<string, mixed>>
     */
    public function queryLogs(string $projectId, array $filters = []): array
    {
        $rawLimit = $filters['limit'] ?? 50;
        $limit = is_scalar($rawLimit) ? (int) $rawLimit : 50;
        if ($limit < 1) {
            $limit = 1;
        } elseif ($limit > 200) {
            $limit = 200;
        }

        return $this->buildFilterQuery($projectId, $filters)
            ->orderByDesc('occurred_at')
            ->orderByDesc('event_id')
            ->limit($limit)
            ->get()
            ->map(fn (AuditLog $log): array => $this->mapLogRow($log))
            ->values()
            ->all();
    }

    /**
     * Mengambil entri audit berpaginasi sekaligus ringkasan hasil filter untuk halaman web.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function paginateLogs(string $projectId, array $filters = [], int $perPage = 25): array
    {
        $baseQuery = $this->buildFilterQuery($projectId, $filters);

        $total = (clone $baseQuery)->count();
        $berhasil = (clone $baseQuery)->where('result', 'BERHASIL')->count();
        $ditolak = (clone $baseQuery)->where('result', 'DITOLAK')->count();
        $latestLog = (clone $baseQuery)->orderByDesc('occurred_at')->orderByDesc('event_id')->first();
        $latestAt = $latestLog ? $this->mapLogRow($latestLog)['occurredAtWib'] : '-';

        $paginator = (clone $baseQuery)
            ->orderByDesc('occurred_at')
            ->orderByDesc('event_id')
            ->paginate($perPage)
            ->withQueryString();

        $paginator->through(fn (AuditLog $log): array => $this->mapLogRow($log));

        return [
            'paginator' => $paginator,
            'summary' => [
                'total' => $total,
                'berhasil' => $berhasil,
                'ditolak' => $ditolak,
                'latestAt' => $latestAt,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function buildFilterQuery(string $projectId, array $filters = []): Builder
    {
        $query = AuditLog::where('project_id', $projectId);

        $action = $this->stringFilter($filters, 'action');
        if ($action !== '') {
            $query->where('action', $action);
        }

        $result = $this->stringFilter($filters, 'result');
        if ($result !== '') {
            $query->where('result', $result);
        }

        $actorRole = strtoupper($this->stringFilter($filters, 'actorRole'));
        if ($actorRole !== '') {
            $query->where('actor_role', $actorRole);
        }

        $correlationId = $this->stringFilter($filters, 'correlationId');
        if ($correlationId !== '') {
            $query->where('correlation_id', $correlationId);
        }

        $entityType = $this->stringFilter($filters, 'entityType');
        if ($entityType !== '') {
            $query->where('entity_type', $entityType);
        }

        $fromRaw = $this->stringFilter($filters, 'from');
        if ($fromRaw !== '') {
            $query->where('occurred_at', '>=', $this->parseDateFilter($fromRaw, false));
        }

        $toRaw = $this->stringFilter($filters, 'to');
        if ($toRaw !== '') {
            $query->where('occurred_at', '<=', $this->parseDateFilter($toRaw, true));
        }

        $search = $this->stringFilter($filters, 'search');
        if ($search !== '') {
            $needle = mb_strtolower($search);
            $matchedActions = [];
            foreach (self::actionLabels() as $code => $label) {
                if (str_contains(mb_strtolower($label), $needle)) {
                    $matchedActions[] = $code;
                }
            }
            $matchedReasons = [];
            foreach (self::reasonLabels() as $code => $label) {
                if (str_contains(mb_strtolower($label), $needle)) {
                    $matchedReasons[] = $code;
                }
            }
            $matchedEntities = [];
            foreach (self::entityLabels() as $code => $label) {
                if (str_contains(mb_strtolower($label), $needle)) {
                    $matchedEntities[] = $code;
                }
            }

            $like = '%'.$needle.'%';
            $query->where(function (Builder $q) use ($like, $matchedActions, $matchedReasons, $matchedEntities): void {
                $q->whereRaw('LOWER(action) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(actor_role) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(actor_id) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(correlation_id) LIKE ?', [$like])
                    ->orWhereRaw("LOWER(COALESCE(reason, '')) LIKE ?", [$like])
                    ->orWhereRaw("LOWER(COALESCE(entity_type, '')) LIKE ?", [$like])
                    ->orWhereRaw("LOWER(COALESCE(request_path, '')) LIKE ?", [$like])
                    ->orWhereRaw('LOWER(event_id) LIKE ?', [$like]);

                if ($matchedActions !== []) {
                    $q->orWhereIn('action', $matchedActions);
                }
                if ($matchedReasons !== []) {
                    $q->orWhereIn('reason', $matchedReasons);
                }
                if ($matchedEntities !== []) {
                    $q->orWhereIn('entity_type', $matchedEntities);
                }
            });
        }

        return $query;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function stringFilter(array $filters, string $key): string
    {
        $value = $filters[$key] ?? null;

        return is_string($value) ? trim($value) : '';
    }

    /** @return array<string, mixed> */
    private function mapLogRow(AuditLog $log): array
    {
        $occurredJakarta = $log->occurred_at
            ? $log->occurred_at->copy()->setTimezone('Asia/Jakarta')
            : null;

        return [
            'eventId' => $log->event_id,
            'occurredAt' => $occurredJakarta?->format('Y-m-d\TH:i:sP'),
            'occurredAtWib' => $occurredJakarta?->format('d-m-Y H:i:s').($occurredJakarta ? ' WIB' : ''),
            'service' => $log->service,
            'serviceVersion' => $log->service_version,
            'actorId' => $log->actor_id,
            'actorRole' => $log->actor_role,
            'action' => $log->action,
            'entityType' => $log->entity_type,
            'entityId' => $log->entity_id,
            'projectId' => $log->project_id,
            'result' => $log->result,
            'reason' => $log->reason,
            'before' => $log->before,
            'after' => $log->after,
            'correlationId' => $log->correlation_id,
            'requestMethod' => $log->request_method,
            'requestPath' => $log->request_path,
        ];
    }

    /** @return array<string, string> */
    public static function actionLabels(): array
    {
        return [
            'SAVE_BASELINE' => 'Simpan baseline',
            'APPROVE_BASELINE' => 'Setujui baseline',
            'CREATE_BASELINE_REVISION' => 'Buat revisi baseline',
            'SAVE_INITIAL_ANALYSIS' => 'Simpan analisis awal',
            'CLEAR_INITIAL_ANALYSIS' => 'Hapus analisis awal',
            'SAVE_PLANNED_DATE' => 'Simpan tanggal rencana',
            'SAVE_PROJECT_PLAN' => 'Simpan project plan',
            'SAVE_TECHNICAL_PLAN' => 'Simpan estimasi Technical Plan',
            'SAVE_RESOURCE_MATRIX' => 'Simpan resource matrix',
            'SAVE_KICKOFF_AGENDA' => 'Simpan agenda dan materi kickoff',
            'SAVE_MOM' => 'Simpan progres MoM',
            'COMPLETE_KICKOFF' => 'Tetapkan kickoff selesai',
            'REGISTER_PROJECT' => 'Daftarkan proyek dari D-1',
            'ACCESS_DENIED' => 'Akses ditolak',
        ];
    }

    /** @return array<string, string> */
    public static function reasonLabels(): array
    {
        return [
            'BASELINE_LOCKED' => 'Baseline sudah dikunci (disetujui), tidak bisa diubah',
            'BASELINE_INCOMPLETE' => 'Matriks baseline belum lengkap',
            'BASELINE_ALREADY_APPROVED' => 'Baseline sudah disetujui sebelumnya',
            'BASELINE_NOT_FOUND' => 'Belum ada baseline untuk direvisi',
            'BASELINE_DRAFT_EXISTS' => 'Masih ada draf revisi yang belum disetujui',
            'BASELINE_NOT_APPROVED' => 'Baseline belum disetujui',
            'INVALID_ESTIMATE' => 'Estimasi tidak valid',
            'INVALID_RESOURCE_MATRIX' => 'Isi resource matrix tidak valid',
            'PROJECT_PLAN_REQUIRED' => 'Project plan belum disimpan',
            'KICKOFF_REQUIRED' => 'Agenda kickoff belum disimpan',
            'MOM_INCOMPLETE' => 'Lampiran MoM atau persetujuan stakeholder belum lengkap',
            'VALIDATION_ERROR' => 'Isian tidak valid',
            'INVALID_PLANNED_DATE' => 'Format tanggal rencana tidak valid',
            'PROJECT_NOT_READY_FOR_PLANNING' => 'Status intake proyek di D-1 belum diizinkan untuk perencanaan',
            'D1_UNREACHABLE' => 'Layanan D-1 tidak dapat dihubungi untuk verifikasi status intake',
            'FORBIDDEN' => 'Peran tidak memiliki izin untuk aksi ini',
        ];
    }

    /** @return array<string, string> */
    public static function entityLabels(): array
    {
        return [
            'baseline' => 'Baseline',
            'kickoff' => 'Kickoff',
            'resource_matrix' => 'Resource matrix',
            'technical_plan' => 'Technical plan',
            'project_plan' => 'Project plan',
            'initial_analysis' => 'Analisis awal',
            'project' => 'Proyek',
            'authorization' => 'Otorisasi',
        ];
    }

    private function parseDateFilter(string $raw, bool $endOfDay): Carbon|string
    {
        $tz = (string) config('app.timezone', 'Asia/Jakarta');

        try {
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw) === 1) {
                $dt = Carbon::createFromFormat('Y-m-d', $raw, 'Asia/Jakarta');

                return ($endOfDay ? $dt->endOfDay() : $dt->startOfDay())->setTimezone($tz);
            }

            return Carbon::parse($raw, 'Asia/Jakarta')->setTimezone($tz);
        } catch (\Throwable) {
            return $raw;
        }
    }

    public function snapshot(?Baseline $baseline, array $matrixCounts, ?array $complexityCounts = null): ?array
    {
        if (! $baseline) {
            return null;
        }

        $snapshot = [
            'status' => $baseline->status,
            'version' => (int) $baseline->version,
            'isComplete' => (bool) $baseline->is_complete,
            'matrixCounts' => [
                'scope' => (int) ($matrixCounts['scope'] ?? 0),
                'deliverable' => (int) ($matrixCounts['deliverable'] ?? 0),
                'timeline' => (int) ($matrixCounts['timeline'] ?? 0),
            ],
        ];

        if ($complexityCounts !== null) {
            $snapshot['complexityCounts'] = $complexityCounts;
        }

        return $snapshot;
    }
}
