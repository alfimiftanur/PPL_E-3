<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Baseline;
use App\Models\BaselineItem;
use App\Models\BaselineMatrixRow;
use App\Models\InitialAnalysis;
use App\Models\Kickoff;
use App\Models\KickoffApproval;
use App\Models\MomKickoff;
use App\Models\Project;
use App\Models\ProjectPlan;
use App\Models\RaciTemplate;
use App\Models\ResourceMatrix;
use App\Models\TechnicalPlan;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Mengelola state alur kerja perencanaan proyek langsung dari basis data MySQL.
 * Menegakkan aturan kelengkapan matriks (BR-01), penguncian baseline APPROVED (BR-02),
 * dan pencatatan jejak audit (audit_logs).
 */
class ProjectWorkflowService
{
    public const DEFAULT_PROJECT_ID = '01924b1e-7f32-7a81-9b12-45e8a1234567';

    public const DEFAULT_PM_USER_ID = '01929b4a-e567-73bb-8c78-6a7b8c9d0e14';

    public const MATRIX_TYPES = ['scope', 'deliverable', 'timeline'];

    public const COMPLEXITY_VALUES = ['LOW', 'MEDIUM', 'MEDIUM_HIGH', 'HIGH'];

    // Q-02 / FTR-K-E3-06: kompleksitas diturunkan dari estimasi jam TL; 1 hari kerja = 8 jam.
    public static function complexityFromHours(?float $hours): ?string
    {
        return match (true) {
            $hours === null => null,
            $hours <= 8 => 'LOW',
            $hours <= 24 => 'MEDIUM',
            $hours <= 40 => 'MEDIUM_HIGH',
            default => 'HIGH',
        };
    }

    private string $seedPath;

    private readonly D1ProjectClient $d1;

    public function __construct(
        private readonly AuditLogger $auditLogger,
        ?D1ProjectClient $d1 = null
    ) {
        $this->seedPath = base_path('data/ui_seed.json');
        $this->d1 = $d1 ?? app(D1ProjectClient::class);
    }

    /**
     * Daftar status intake D-1 yang diizinkan untuk mulai perencanaan (KB-04 / ISS-01).
     *
     * @return list<string>
     */
    public function allowedIntakeStatuses(): array
    {
        $configured = config('services.e3.allowed_intake_statuses', ['REGISTERED']);
        $list = is_array($configured) ? $configured : [];
        $normalized = array_values(array_filter(array_map(
            static fn ($item) => is_string($item) ? trim($item) : '',
            $list
        ), static fn (string $item) => $item !== ''));

        return $normalized !== [] ? $normalized : ['REGISTERED'];
    }

    /**
     * Mengevaluasi kelayakan status intake proyek dari respons D-1 (ISS-01).
     *
     * @param  array<string, mixed>|null  $d1Response
     * @return array{
     *     allowed: bool,
     *     statusCode: int,
     *     code: string|null,
     *     message: string|null,
     *     intakeStatus: string|null,
     *     active: bool|null,
     *     allowedStatuses: list<string>,
     *     warning: string|null
     * }
     */
    public function evaluateIntakeStatus(?array $d1Response): array
    {
        $allowedStatuses = $this->allowedIntakeStatuses();

        if (! $this->d1->isReal() || $d1Response === null) {
            return [
                'allowed' => true,
                'statusCode' => 200,
                'code' => null,
                'message' => null,
                'intakeStatus' => null,
                'active' => null,
                'allowedStatuses' => $allowedStatuses,
                'warning' => null,
            ];
        }

        if (! ($d1Response['ok'] ?? false)) {
            $errCode = (string) ($d1Response['code'] ?? 'D1_UNREACHABLE');
            if (($d1Response['status'] ?? null) === 404 || $errCode === 'PROJECT_NOT_FOUND') {
                return [
                    'allowed' => false,
                    'statusCode' => 404,
                    'code' => 'PROJECT_NOT_FOUND',
                    'message' => 'Proyek tidak ditemukan pada layanan D-1.',
                    'intakeStatus' => null,
                    'active' => null,
                    'allowedStatuses' => $allowedStatuses,
                    'warning' => null,
                ];
            }

            if (config('services.e3.intake_on_d1_unreachable', 'block') === 'allow') {
                return [
                    'allowed' => true,
                    'statusCode' => 200,
                    'code' => null,
                    'message' => null,
                    'intakeStatus' => null,
                    'active' => null,
                    'allowedStatuses' => $allowedStatuses,
                    'warning' => 'Status intake D-1 tidak dapat diverifikasi ('.$errCode.'); penyimpanan diizinkan sementara dengan peringatan.',
                ];
            }

            return [
                'allowed' => false,
                'statusCode' => 503,
                'code' => 'D1_UNREACHABLE',
                'message' => 'Status intake proyek tidak dapat diverifikasi karena layanan D-1 tidak dapat dihubungi ('.$errCode.').',
                'intakeStatus' => null,
                'active' => null,
                'allowedStatuses' => $allowedStatuses,
                'warning' => null,
            ];
        }

        $project = is_array($d1Response['project'] ?? null) ? $d1Response['project'] : [];
        $status = is_string($project['status'] ?? null) && trim($project['status']) !== ''
            ? trim($project['status'])
            : null;
        $active = array_key_exists('active', $project) ? (bool) $project['active'] : null;

        $isAllowed = $status !== null && in_array($status, $allowedStatuses, true) && $active !== false;
        if (! $isAllowed) {
            $statusLabel = $status ?? 'tidak diketahui';
            $activeNote = $active === false ? ' (tidak aktif)' : '';
            $allowedText = implode(', ', $allowedStatuses);

            return [
                'allowed' => false,
                'statusCode' => 422,
                'code' => 'PROJECT_NOT_READY_FOR_PLANNING',
                'message' => 'Proyek belum dapat direncanakan karena status intake D-1 saat ini '.$statusLabel.$activeNote.'. Status yang diizinkan: '.$allowedText.' (aktif).',
                'intakeStatus' => $status,
                'active' => $active,
                'allowedStatuses' => $allowedStatuses,
                'warning' => null,
            ];
        }

        return [
            'allowed' => true,
            'statusCode' => 200,
            'code' => null,
            'message' => null,
            'intakeStatus' => $status,
            'active' => $active,
            'allowedStatuses' => $allowedStatuses,
            'warning' => null,
        ];
    }

    /**
     * Memanggil D-1 (saat mode real) dan mengevaluasi status intake sebelum simpan analisis atau baseline.
     *
     * @return array{
     *     allowed: bool,
     *     statusCode: int,
     *     code: string|null,
     *     message: string|null,
     *     intakeStatus: string|null,
     *     active: bool|null,
     *     allowedStatuses: list<string>,
     *     warning: string|null,
     *     d1: array<string, mixed>|null
     * }
     */
    public function checkIntakeForPlanning(
        string $projectId,
        ?string $bearerToken = null,
        ?string $correlationId = null
    ): array {
        if (! $this->d1->isReal()) {
            return array_merge($this->evaluateIntakeStatus(null), ['d1' => null]);
        }

        $d1 = $this->d1->find($projectId, $bearerToken, $correlationId);

        return array_merge($this->evaluateIntakeStatus($d1), ['d1' => $d1]);
    }

    /**
     * Mendaftarkan proyek baru dari D-1 saat pertama kali dibuka di antarmuka web (ISS-07).
     *
     * @param  array<string, mixed>  $d1Project
     */
    public function registerProjectFromD1(array $d1Project, ?array $actor = null): Project
    {
        $projectId = trim((string) ($d1Project['projectId'] ?? ''));
        $status = trim((string) ($d1Project['status'] ?? 'REGISTERED'));
        $active = array_key_exists('active', $d1Project) ? (bool) $d1Project['active'] : true;

        $project = Project::firstOrCreate(
            ['project_id' => $projectId],
            [
                'canonical_code' => $d1Project['canonicalCode'] ?? null,
                'project_name' => (string) ($d1Project['projectName'] ?? 'Proyek D-1'),
                'client_name' => (string) ($d1Project['clientName'] ?? '-'),
                'intake_status' => $status !== '' ? $status : 'REGISTERED',
                'pm_name' => (string) ($d1Project['pmName'] ?? 'Project Manager'),
                'pm_employee_id' => $d1Project['pmEmployeeId'] ?? null,
                'active' => $active,
            ]
        );

        if ($project->wasRecentlyCreated) {
            $context = $this->normalizeContext($actor, "/projects?projectId={$projectId}");
            $this->recordAudit($context, [
                'action' => 'REGISTER_PROJECT',
                'entity_type' => 'project',
                'entity_id' => $projectId,
                'project_id' => $projectId,
                'result' => 'BERHASIL',
                'before' => null,
                'after' => [
                    'projectId' => $project->project_id,
                    'canonicalCode' => $project->canonical_code,
                    'projectName' => $project->project_name,
                    'clientName' => $project->client_name,
                    'intakeStatus' => $project->intake_status,
                    'active' => (bool) $project->active,
                ],
            ]);
        }

        return $project;
    }

    public function getState(string $projectId = self::DEFAULT_PROJECT_ID): array
    {
        try {
            $project = Project::where('project_id', $projectId)->first();
            $analysis = InitialAnalysis::where('project_id', $projectId)->first();
            $baseline = Baseline::where('project_id', $projectId)->orderByDesc('version')->first();
            $plan = ProjectPlan::where('project_id', $projectId)->latest('plan_id')->first();

            $rows = $baseline
                ? BaselineMatrixRow::where('baseline_id', $baseline->baseline_id)->orderBy('created_at')->orderBy('row_id')->get()
                : collect();

            $uiHelpers = $this->readUiHelpers();

            $hasApprovedBaseline = Baseline::where('project_id', $projectId)->where('status', 'APPROVED')->exists();

            return [
                'project' => $this->formatProject($project, $projectId),
                'initialAnalysis' => $this->formatInitialAnalysis($analysis, $projectId),
                'baseline' => $this->formatBaseline($baseline, $rows),
                'projectPlan' => $this->formatProjectPlan($plan, $hasApprovedBaseline),
                'initialAnalysisSamples' => $uiHelpers['initialAnalysisSamples'] ?? [],
                'plannedDatePresets' => $uiHelpers['plannedDatePresets'] ?? [],
            ];
        } catch (\Throwable $e) {
            Log::error('ProjectWorkflowService::getState gagal mengakses basis data: '.$e->getMessage(), [
                'projectId' => $projectId,
                'exception' => $e,
            ]);

            throw $e;
        }
    }

    public function saveInitialAnalysis(
        string $projectId,
        string $projectNeed,
        string $projectCondition,
        ?array $actor = null
    ): array {
        $context = $this->normalizeContext($actor, "/api/v1/projects/{$projectId}/initial-analysis");
        $actorId = $context['actor_id'];
        $now = Carbon::now('Asia/Jakarta');

        try {
            $analysis = DB::transaction(function () use ($projectId, $projectNeed, $projectCondition, $actorId, $now, $context) {
                $existing = InitialAnalysis::where('project_id', $projectId)->first();
                $before = $this->initialAnalysisSnapshot($existing);
                $isUpdate = $existing !== null && (bool) $existing->is_saved === true;

                if ($existing) {
                    if (! $isUpdate) {
                        $existing->created_by = $actorId;
                        $existing->created_at = $now;
                    }
                    $existing->project_need = $projectNeed;
                    $existing->project_condition = $projectCondition;
                    $existing->status = 'Tersimpan';
                    $existing->is_saved = true;
                    $existing->updated_by = $actorId;
                    $existing->updated_at = $now;
                    $existing->save();
                    $saved = $existing->fresh();
                } else {
                    $saved = InitialAnalysis::create([
                        'project_id' => $projectId,
                        'project_need' => $projectNeed,
                        'project_condition' => $projectCondition,
                        'status' => 'Tersimpan',
                        'is_saved' => true,
                        'created_by' => $actorId,
                        'updated_by' => $actorId,
                    ]);
                }

                $this->recordAudit($context, [
                    'action' => 'SAVE_INITIAL_ANALYSIS',
                    'entity_type' => 'initial_analysis',
                    'entity_id' => (string) $saved->analysis_id,
                    'project_id' => $projectId,
                    'result' => 'BERHASIL',
                    'before' => $before,
                    'after' => $this->initialAnalysisSnapshot($saved),
                ]);

                return $saved;
            });

            return $this->formatInitialAnalysis($analysis, $projectId);
        } catch (\Throwable $e) {
            Log::error('ProjectWorkflowService::saveInitialAnalysis gagal: '.$e->getMessage(), [
                'projectId' => $projectId,
                'exception' => $e,
            ]);

            throw $e;
        }
    }

    public function clearInitialAnalysis(string $projectId, ?array $actor = null): array
    {
        $context = $this->normalizeContext($actor, "/api/v1/projects/{$projectId}/initial-analysis");
        $context['request_method'] = $actor['request_method'] ?? 'DELETE';

        try {
            $analysis = DB::transaction(function () use ($projectId, $context) {
                $existing = InitialAnalysis::where('project_id', $projectId)->first();
                $before = $this->initialAnalysisSnapshot($existing);

                $cleared = InitialAnalysis::updateOrCreate(
                    ['project_id' => $projectId],
                    [
                        'project_need' => '',
                        'project_condition' => '',
                        'status' => 'Belum dicatat',
                        'is_saved' => false,
                        'created_by' => null,
                        'updated_by' => null,
                    ]
                );
                $cleared->refresh();

                $this->recordAudit($context, [
                    'action' => 'CLEAR_INITIAL_ANALYSIS',
                    'entity_type' => 'initial_analysis',
                    'entity_id' => (string) $cleared->analysis_id,
                    'project_id' => $projectId,
                    'result' => 'BERHASIL',
                    'before' => $before,
                    'after' => $this->initialAnalysisSnapshot($cleared),
                ]);

                return $cleared;
            });

            return $this->formatInitialAnalysis($analysis, $projectId);
        } catch (\Throwable $e) {
            Log::error('ProjectWorkflowService::clearInitialAnalysis gagal: '.$e->getMessage(), [
                'projectId' => $projectId,
                'exception' => $e,
            ]);

            throw $e;
        }
    }

    /**
     * BR-01: Baseline lengkap apabila ketiga matriks (scope, deliverable, timeline)
     * masing-masing memiliki minimal satu baris dengan kolom module tidak kosong.
     *
     * @return array{complete: bool, missing: array<int, string>}
     */
    public function isComplete(Baseline $baseline, ?Collection $rows = null): array
    {
        $rows ??= BaselineMatrixRow::where('baseline_id', $baseline->baseline_id)->get();

        $missing = [];
        foreach (self::MATRIX_TYPES as $type) {
            $hasValidRow = $rows->contains(
                fn (BaselineMatrixRow $row) => $row->matrix_type === $type && trim((string) $row->module) !== ''
            );
            if (! $hasValidRow) {
                $missing[] = $type;
            }
        }

        return [
            'complete' => empty($missing),
            'missing' => $missing,
        ];
    }

    /**
     * Menyimpan atau memperbarui baris matriks pada baseline berstatus DRAFT.
     * Menolak dengan 409 BASELINE_LOCKED jika versi terbaru sudah APPROVED.
     *
     * @return array{ok: bool, status: int, payload: array<string, mixed>}
     */
    public function saveBaseline(string $projectId, array $matrices, array $context = []): array
    {
        try {
            $latest = Baseline::where('project_id', $projectId)->orderByDesc('version')->first();

            if ($latest && $latest->status === 'APPROVED') {
                $before = $this->baselineSnapshot($latest);
                $this->recordAudit($context, [
                    'action' => 'SAVE_BASELINE',
                    'entity_id' => (string) $latest->baseline_id,
                    'project_id' => $projectId,
                    'result' => 'DITOLAK',
                    'reason' => 'BASELINE_LOCKED',
                    'before' => $before,
                    'after' => $before,
                ]);

                return [
                    'ok' => false,
                    'status' => 409,
                    'payload' => [
                        'code' => 'BASELINE_LOCKED',
                        'message' => 'Baseline versi '.$latest->version.' sudah disetujui dan terkunci. Buat revisi untuk mengubah.',
                        'baselineId' => (string) $latest->baseline_id,
                        'version' => (int) $latest->version,
                    ],
                ];
            }

            // Field complexity dari PM diabaikan (Q-02 / FTR-K-E3-06: kompleksitas diturunkan dari estimasi jam TL).
            $validationErrors = [];

            if (array_key_exists('timeline', $matrices) && is_array($matrices['timeline'])) {
                foreach ($matrices['timeline'] as $idx => $row) {
                    if (! is_array($row)) {
                        continue;
                    }
                    $startRaw = isset($row['startDate']) ? trim((string) $row['startDate']) : '';
                    $endRaw = isset($row['endDate']) ? trim((string) $row['endDate']) : '';
                    $startParsed = $startRaw !== '' ? $this->parseDate($startRaw) : null;
                    $endParsed = $endRaw !== '' ? $this->parseDate($endRaw) : null;

                    if ($startRaw !== '' && ! $startParsed) {
                        $validationErrors["matrices.timeline.{$idx}.startDate"] = 'Tanggal mulai timeline baris '.($idx + 1).' tidak valid (YYYY-MM-DD).';
                    }
                    if ($endRaw !== '' && ! $endParsed) {
                        $validationErrors["matrices.timeline.{$idx}.endDate"] = 'Tanggal selesai timeline baris '.($idx + 1).' tidak valid (YYYY-MM-DD).';
                    }
                    if ($startParsed && $endParsed && $endParsed->lt($startParsed)) {
                        $validationErrors["matrices.timeline.{$idx}.endDate"] = 'Tanggal selesai timeline baris '.($idx + 1).' harus sama atau setelah tanggal mulai.';
                    }
                }
            }

            foreach (['scope', 'deliverable'] as $type) {
                foreach (($matrices[$type] ?? []) as $idx => $row) {
                    if (! is_array($row)) {
                        continue;
                    }
                    if (trim((string) ($row['module'] ?? '')) === '') {
                        $validationErrors["matrices.{$type}.{$idx}.module"] =
                            'Modul baris '.($idx + 1).' pada '.$type.' wajib diisi.';
                    }
                }
            }

            $before = $this->baselineSnapshot($latest);

            if (! empty($validationErrors)) {
                $this->recordAudit($context, [
                    'action' => 'SAVE_BASELINE',
                    'entity_id' => $latest ? (string) $latest->baseline_id : null,
                    'project_id' => $projectId,
                    'result' => 'DITOLAK',
                    'reason' => 'VALIDATION_ERROR',
                    'before' => $before,
                    'after' => $before,
                ]);

                return [
                    'ok' => false,
                    'status' => 422,
                    'payload' => [
                        'code' => 'VALIDATION_ERROR',
                        'message' => reset($validationErrors),
                        'errors' => $validationErrors,
                    ],
                ];
            }

            $actorId = (string) ($context['actor_id'] ?? self::DEFAULT_PM_USER_ID);

            $saved = DB::transaction(function () use ($projectId, $matrices, $latest, $actorId, $context, $before) {
                $nowDate = Carbon::now('Asia/Jakarta')->format('Y-m-d');

                if (! $latest) {
                    $analysisId = InitialAnalysis::where('project_id', $projectId)->value('analysis_id');
                    $baseline = Baseline::create([
                        'project_id' => $projectId,
                        'analysis_id' => $analysisId,
                        'version' => 1,
                        'baseline_date' => $nowDate,
                        'status' => 'DRAFT',
                        'is_complete' => false,
                        'created_by' => $actorId,
                    ]);
                } else {
                    $baseline = $latest;
                    $baseline->update([
                        'baseline_date' => $nowDate,
                        'status' => 'DRAFT',
                    ]);
                }

                foreach (self::MATRIX_TYPES as $type) {
                    if (! array_key_exists($type, $matrices)) {
                        continue;
                    }

                    BaselineMatrixRow::where('baseline_id', $baseline->baseline_id)
                        ->where('matrix_type', $type)
                        ->delete();

                    $rowsInput = is_array($matrices[$type]) ? $matrices[$type] : [];
                    foreach ($rowsInput as $idx => $row) {
                        if (! is_array($row)) {
                            continue;
                        }
                        $desc = $row['description'] ?? null;
                        if ($type === 'timeline' && trim((string) $desc) === '' && ! empty($row['startDate']) && ! empty($row['endDate'])) {
                            $desc = trim((string) $row['startDate']).' s/d '.trim((string) $row['endDate']);
                        }
                        BaselineMatrixRow::create([
                            'baseline_id' => $baseline->baseline_id,
                            'item_code' => $row['code'] ?? ($row['baselineItemId'] ?? null),
                            'matrix_type' => $type,
                            'module' => (string) ($row['module'] ?? ''),
                            'description' => $desc,
                            'start_date' => $row['startDate'] ?? null,
                            'end_date' => $row['endDate'] ?? null,
                            'pic_role' => (string) ($row['picRole'] ?? 'TL'),
                            'complexity' => null,
                        ]);
                    }
                }

                $rows = BaselineMatrixRow::where('baseline_id', $baseline->baseline_id)->orderBy('created_at')->orderBy('row_id')->get();
                $check = $this->isComplete($baseline, $rows);
                $baseline->update(['is_complete' => $check['complete']]);
                $baseline->refresh();

                $after = $this->baselineSnapshot($baseline, $rows);
                $this->recordAudit($context, [
                    'action' => 'SAVE_BASELINE',
                    'entity_id' => (string) $baseline->baseline_id,
                    'project_id' => $projectId,
                    'result' => 'BERHASIL',
                    'before' => $before,
                    'after' => $after,
                ]);

                return [
                    'baseline' => $baseline,
                    'rows' => $rows,
                ];
            });

            return [
                'ok' => true,
                'status' => 200,
                'payload' => [
                    'message' => 'Baseline versi '.$saved['baseline']->version.' tersimpan.',
                    'baseline' => $this->formatBaseline($saved['baseline'], $saved['rows']),
                ],
            ];
        } catch (\Throwable $e) {
            Log::error('ProjectWorkflowService::saveBaseline gagal: '.$e->getMessage(), [
                'projectId' => $projectId,
                'exception' => $e,
            ]);

            throw $e;
        }
    }

    /**
     * Menyetujui baseline versi terbaru apabila berstatus DRAFT dan memenuhi BR-01 (3/3 matriks).
     *
     * @return array{ok: bool, status: int, payload: array<string, mixed>}
     */
    public function approveBaseline(string $projectId, array $context = []): array
    {
        try {
            $result = DB::transaction(function () use ($projectId, $context) {
                $latest = Baseline::where('project_id', $projectId)
                    ->orderByDesc('version')
                    ->lockForUpdate()
                    ->first();

                if (! $latest) {
                    $this->recordAudit($context, [
                        'action' => 'APPROVE_BASELINE',
                        'entity_id' => null,
                        'project_id' => $projectId,
                        'result' => 'DITOLAK',
                        'reason' => 'BASELINE_INCOMPLETE',
                        'before' => null,
                        'after' => null,
                    ]);

                    return [
                        'ok' => false,
                        'status' => 422,
                        'payload' => [
                            'code' => 'BASELINE_INCOMPLETE',
                            'message' => 'Baseline belum lengkap.',
                            'missingMatrices' => self::MATRIX_TYPES,
                        ],
                    ];
                }

                $rows = BaselineMatrixRow::where('baseline_id', $latest->baseline_id)
                    ->orderBy('created_at')
                    ->orderBy('row_id')
                    ->get();
                $before = $this->baselineSnapshot($latest, $rows);

                if ($latest->status === 'APPROVED') {
                    $this->recordAudit($context, [
                        'action' => 'APPROVE_BASELINE',
                        'entity_id' => (string) $latest->baseline_id,
                        'project_id' => $projectId,
                        'result' => 'DITOLAK',
                        'reason' => 'BASELINE_ALREADY_APPROVED',
                        'before' => $before,
                        'after' => $before,
                    ]);

                    return [
                        'ok' => false,
                        'status' => 409,
                        'payload' => [
                            'code' => 'BASELINE_ALREADY_APPROVED',
                            'message' => 'Baseline versi '.$latest->version.' sudah disetujui sebelumnya.',
                            'baselineId' => (string) $latest->baseline_id,
                            'version' => (int) $latest->version,
                        ],
                    ];
                }

                $check = $this->isComplete($latest, $rows);
                if (! $check['complete']) {
                    $this->recordAudit($context, [
                        'action' => 'APPROVE_BASELINE',
                        'entity_id' => (string) $latest->baseline_id,
                        'project_id' => $projectId,
                        'result' => 'DITOLAK',
                        'reason' => 'BASELINE_INCOMPLETE',
                        'before' => $before,
                        'after' => $before,
                    ]);

                    return [
                        'ok' => false,
                        'status' => 422,
                        'payload' => [
                            'code' => 'BASELINE_INCOMPLETE',
                            'message' => 'Baseline belum lengkap.',
                            'missingMatrices' => $check['missing'],
                        ],
                    ];
                }

                $actorId = (string) ($context['actor_id'] ?? self::DEFAULT_PM_USER_ID);
                $now = Carbon::now('Asia/Jakarta');

                $latest->update([
                    'status' => 'APPROVED',
                    'is_complete' => true,
                    'approved_by' => $actorId,
                    'approved_at' => $now,
                ]);
                $latest->refresh();

                // Sinkronkan baseline_items (SCOPE, DELIVERABLE, TIMELINE) untuk konsumen E-5.
                BaselineItem::where('baseline_id', $latest->baseline_id)->delete();
                $typeMap = [
                    'scope' => 'SCOPE',
                    'deliverable' => 'DELIVERABLE',
                    'timeline' => 'TIMELINE',
                ];
                foreach ($rows as $row) {
                    $itemType = $typeMap[$row->matrix_type] ?? null;
                    if (! $itemType) {
                        continue;
                    }

                    $name = trim((string) $row->module);
                    if ($name === '') {
                        continue;
                    }

                    BaselineItem::create([
                        'baseline_item_id' => Str::uuid7()->toString(),
                        'baseline_id' => $latest->baseline_id,
                        'project_id' => $projectId,
                        'name' => $name,
                        'type' => $itemType,
                    ]);
                }

                $after = $this->baselineSnapshot($latest, $rows);
                if (! empty($context['actor_name'])) {
                    $after['approvedByName'] = $context['actor_name'];
                }
                $this->recordAudit($context, [
                    'action' => 'APPROVE_BASELINE',
                    'entity_id' => (string) $latest->baseline_id,
                    'project_id' => $projectId,
                    'result' => 'BERHASIL',
                    'before' => $before,
                    'after' => $after,
                ]);

                return [
                    'ok' => true,
                    'baseline' => $latest,
                    'rows' => $rows,
                ];
            });

            if (! $result['ok']) {
                return $result;
            }

            $formatted = $this->formatBaseline($result['baseline'], $result['rows']);

            return [
                'ok' => true,
                'status' => 200,
                'payload' => [
                    'message' => 'Baseline versi '.$result['baseline']->version.' disetujui oleh '.$formatted['approvedByName'].' pada '.$formatted['approvedAt'].'.',
                    'baseline' => $formatted,
                ],
            ];
        } catch (\Throwable $e) {
            Log::error('ProjectWorkflowService::approveBaseline gagal: '.$e->getMessage(), [
                'projectId' => $projectId,
                'exception' => $e,
            ]);

            throw $e;
        }
    }

    /**
     * Membuat revisi baseline baru (versi N+1 berstatus DRAFT) dengan menyalin baris matriks
     * dari versi APPROVED terbaru. Menolak 409 jika sudah ada versi DRAFT terbaru.
     *
     * @return array{ok: bool, status: int, payload: array<string, mixed>}
     */
    public function createRevision(
        string $projectId,
        array $context = [],
        ?string $changeRequestId = null,
        ?string $revisionReason = null
    ): array {
        try {
            $result = DB::transaction(function () use ($projectId, $context, $changeRequestId, $revisionReason) {
                $latest = Baseline::where('project_id', $projectId)
                    ->orderByDesc('version')
                    ->lockForUpdate()
                    ->first();

                if (! $latest) {
                    $this->recordAudit($context, [
                        'action' => 'CREATE_BASELINE_REVISION',
                        'entity_id' => null,
                        'project_id' => $projectId,
                        'result' => 'DITOLAK',
                        'reason' => 'BASELINE_NOT_FOUND',
                        'before' => null,
                        'after' => null,
                    ]);

                    return [
                        'ok' => false,
                        'status' => 422,
                        'payload' => [
                            'code' => 'BASELINE_NOT_FOUND',
                            'message' => 'Belum ada baseline yang disetujui untuk dibuatkan revisi.',
                        ],
                    ];
                }

                if ($latest->status === 'DRAFT') {
                    $before = $this->baselineSnapshot($latest);
                    $this->recordAudit($context, [
                        'action' => 'CREATE_BASELINE_REVISION',
                        'entity_id' => (string) $latest->baseline_id,
                        'project_id' => $projectId,
                        'result' => 'DITOLAK',
                        'reason' => 'BASELINE_DRAFT_EXISTS',
                        'before' => $before,
                        'after' => $before,
                    ]);

                    return [
                        'ok' => false,
                        'status' => 409,
                        'payload' => [
                            'code' => 'BASELINE_DRAFT_EXISTS',
                            'message' => 'Baseline versi '.$latest->version.' masih berstatus DRAFT. Selesaikan atau setujui draf tersebut terlebih dahulu.',
                            'baselineId' => (string) $latest->baseline_id,
                            'version' => (int) $latest->version,
                        ],
                    ];
                }

                $actorId = (string) ($context['actor_id'] ?? self::DEFAULT_PM_USER_ID);
                $sourceRows = BaselineMatrixRow::where('baseline_id', $latest->baseline_id)
                    ->orderBy('created_at')
                    ->orderBy('row_id')
                    ->get();
                $before = $this->baselineSnapshot($latest, $sourceRows);

                $nextVersion = (int) $latest->version + 1;
                $analysisId = $latest->analysis_id ?? InitialAnalysis::where('project_id', $projectId)->value('analysis_id');

                $newBaseline = Baseline::create([
                    'project_id' => $projectId,
                    'analysis_id' => $analysisId,
                    'version' => $nextVersion,
                    'baseline_date' => Carbon::now('Asia/Jakarta')->format('Y-m-d'),
                    'status' => 'DRAFT',
                    'approved_by' => null,
                    'approved_at' => null,
                    'is_complete' => false,
                    'created_by' => $actorId,
                    'change_request_id' => $changeRequestId,
                    'revision_reason' => $revisionReason,
                ]);

                foreach ($sourceRows as $row) {
                    BaselineMatrixRow::create([
                        'baseline_id' => $newBaseline->baseline_id,
                        'item_code' => $row->item_code,
                        'matrix_type' => $row->matrix_type,
                        'module' => $row->module,
                        'description' => $row->description,
                        'start_date' => $row->start_date?->format('Y-m-d'),
                        'end_date' => $row->end_date?->format('Y-m-d'),
                        'pic_role' => $row->pic_role,
                        'complexity' => $row->complexity,
                    ]);
                }

                $newRows = BaselineMatrixRow::where('baseline_id', $newBaseline->baseline_id)
                    ->orderBy('created_at')
                    ->orderBy('row_id')
                    ->get();
                $check = $this->isComplete($newBaseline, $newRows);
                $newBaseline->update(['is_complete' => $check['complete']]);
                $newBaseline->refresh();

                $after = $this->baselineSnapshot($newBaseline, $newRows);
                if ($changeRequestId !== null) {
                    $after['changeRequestId'] = $changeRequestId;
                }
                if ($revisionReason !== null) {
                    $after['reason'] = $revisionReason;
                }

                $this->recordAudit($context, [
                    'action' => 'CREATE_BASELINE_REVISION',
                    'entity_id' => (string) $newBaseline->baseline_id,
                    'project_id' => $projectId,
                    'result' => 'BERHASIL',
                    'before' => $before,
                    'after' => $after,
                ]);

                return [
                    'ok' => true,
                    'baseline' => $newBaseline,
                    'rows' => $newRows,
                ];
            });

            if (! $result['ok']) {
                return $result;
            }

            return [
                'ok' => true,
                'status' => 201,
                'payload' => [
                    'message' => 'Revisi baseline versi '.$result['baseline']->version.' berhasil dibuat.',
                    'baseline' => $this->formatBaseline($result['baseline'], $result['rows']),
                    'changeRequestId' => $changeRequestId,
                    'reason' => $revisionReason,
                ],
            ];
        } catch (\Throwable $e) {
            Log::error('ProjectWorkflowService::createRevision gagal: '.$e->getMessage(), [
                'projectId' => $projectId,
                'exception' => $e,
            ]);

            throw $e;
        }
    }

    /**
     * Menghitung hari kerja H-1 (Senin-Jumat, melewati Sabtu & Minggu) dan menyimpan ke MySQL.
     *
     * @return array{ok: bool, status: int, payload: array<string, mixed>}
     */
    public function savePlannedDate(string $projectId, string $rawDate, ?array $actor = null): array
    {
        $context = $this->normalizeContext($actor, "/api/v1/projects/{$projectId}/planned-date");
        $parsed = $this->parseDate($rawDate);
        if (! $parsed) {
            $this->recordAudit($context, [
                'action' => 'SAVE_PLANNED_DATE',
                'entity_type' => 'project_plan',
                'entity_id' => null,
                'project_id' => $projectId,
                'result' => 'DITOLAK',
                'reason' => 'INVALID_PLANNED_DATE',
                'before' => null,
                'after' => null,
            ]);

            return [
                'ok' => false,
                'status' => 422,
                'payload' => [
                    'code' => 'INVALID_PLANNED_DATE',
                    'message' => 'Tanggal rencana tidak valid.',
                ],
            ];
        }

        $todayWib = Carbon::today('Asia/Jakarta');
        if ($parsed->lt($todayWib)) {
            $existing = ProjectPlan::where('project_id', $projectId)->latest('plan_id')->first();
            $this->recordAudit($context, [
                'action' => 'SAVE_PLANNED_DATE',
                'entity_type' => 'project_plan',
                'entity_id' => $existing ? (string) $existing->plan_id : null,
                'project_id' => $projectId,
                'result' => 'DITOLAK',
                'reason' => 'INVALID_PLANNED_DATE',
                'before' => $this->plannedDateSnapshot($existing),
                'after' => [
                    'plannedDate' => $parsed->format('Y-m-d'),
                    'todayWib' => $todayWib->format('Y-m-d'),
                ],
            ]);

            return [
                'ok' => false,
                'status' => 422,
                'payload' => [
                    'code' => 'INVALID_PLANNED_DATE',
                    'message' => 'Tanggal rencana tidak boleh sebelum hari ini ('.$todayWib->format('Y-m-d').' WIB).',
                ],
            ];
        }

        $h1 = $parsed->copy()->subDay();
        while ($h1->isWeekend()) {
            $h1->subDay();
        }

        $actorId = $context['actor_id'];

        try {
            $plan = DB::transaction(function () use ($projectId, $parsed, $h1, $actorId, $context) {
                $latestBaseline = Baseline::where('project_id', $projectId)->orderByDesc('version')->first();
                $existing = ProjectPlan::where('project_id', $projectId)->latest('plan_id')->first();
                $before = $this->plannedDateSnapshot($existing);

                if ($existing) {
                    $existing->update([
                        'planned_date' => $parsed->format('Y-m-d'),
                        'due_date_h1' => $h1->format('Y-m-d'),
                        'baseline_id' => $existing->baseline_id ?? $latestBaseline?->baseline_id,
                        'updated_by' => $actorId,
                    ]);
                    $saved = $existing->fresh();
                } else {
                    $saved = ProjectPlan::create([
                        'project_id' => $projectId,
                        'planned_date' => $parsed->format('Y-m-d'),
                        'due_date_h1' => $h1->format('Y-m-d'),
                        'baseline_id' => $latestBaseline?->baseline_id,
                        'updated_by' => $actorId,
                    ]);
                }

                $this->recordAudit($context, [
                    'action' => 'SAVE_PLANNED_DATE',
                    'entity_type' => 'project_plan',
                    'entity_id' => (string) $saved->plan_id,
                    'project_id' => $projectId,
                    'result' => 'BERHASIL',
                    'before' => $before,
                    'after' => $this->plannedDateSnapshot($saved),
                ]);

                return $saved;
            });

            return [
                'ok' => true,
                'status' => 200,
                'payload' => [
                    'message' => 'Tanggal rencana dan tenggat H-1 berhasil disimpan.',
                    'projectPlan' => $this->formatProjectPlan($plan),
                ],
            ];
        } catch (\Throwable $e) {
            Log::error('ProjectWorkflowService::savePlannedDate gagal: '.$e->getMessage(), [
                'projectId' => $projectId,
                'exception' => $e,
            ]);

            throw $e;
        }
    }

    private function recordAudit(array $context, array $overrides): void
    {
        $this->auditLogger->record(array_merge([
            'actor_id' => $context['actor_id'] ?? self::DEFAULT_PM_USER_ID,
            'actor_role' => $context['actor_role'] ?? (string) config('services.auth.mock_role', 'PM'),
            'entity_type' => 'baseline',
            'correlation_id' => ((string) ($context['correlation_id'] ?? '')) ?: Str::uuid7()->toString(),
            'request_method' => $context['request_method'] ?? 'POST',
            'request_path' => $context['request_path'] ?? '/',
        ], $overrides));
    }

    /** @return array<string, string|null> */
    private function normalizeContext(?array $input, string $defaultPath = '/'): array
    {
        $input ??= [];
        $rawActorName = $input['actor_name'] ?? null;
        $actorName = is_string($rawActorName) && trim($rawActorName) !== '' ? trim($rawActorName) : null;

        return [
            'actor_id' => (string) ($input['actor_id'] ?? $input['id'] ?? self::DEFAULT_PM_USER_ID),
            'actor_role' => (string) ($input['actor_role'] ?? $input['role'] ?? config('services.auth.mock_role', 'PM')),
            'actor_name' => $actorName,
            'correlation_id' => ((string) ($input['correlation_id'] ?? '')) ?: Str::uuid7()->toString(),
            'request_method' => (string) ($input['request_method'] ?? 'POST'),
            'request_path' => (string) ($input['request_path'] ?? $defaultPath),
        ];
    }

    private function initialAnalysisSnapshot(?InitialAnalysis $analysis): ?array
    {
        if (! $analysis) {
            return null;
        }

        return [
            'isSaved' => (bool) $analysis->is_saved,
            'status' => $analysis->status,
            'needLength' => mb_strlen((string) $analysis->project_need),
            'conditionLength' => mb_strlen((string) $analysis->project_condition),
        ];
    }

    private function plannedDateSnapshot(?ProjectPlan $plan): ?array
    {
        if (! $plan) {
            return null;
        }

        return [
            'plannedDate' => $plan->planned_date?->format('Y-m-d'),
            'dueDateH1' => $plan->due_date_h1?->format('Y-m-d'),
        ];
    }

    private function projectPlanDetailSnapshot(?ProjectPlan $plan): ?array
    {
        if (! $plan) {
            return null;
        }

        $sections = [
            'scope' => trim((string) ($plan->scope_section ?? '')) !== '',
            'deliverable' => trim((string) ($plan->deliverable_section ?? '')) !== '',
            'timeline' => trim((string) ($plan->timeline_section ?? '')) !== '',
            'roadmap' => trim((string) ($plan->roadmap_section ?? '')) !== '',
        ];
        $filledSections = array_keys(array_filter($sections));

        return [
            'filledSections' => $filledSections,
            'filledCount' => count($filledSections),
        ];
    }

    private function technicalPlanSnapshot(?Baseline $baseline): ?array
    {
        if (! $baseline) {
            return null;
        }

        $estimates = TechnicalPlan::where('baseline_id', $baseline->baseline_id)->get();

        return [
            'baselineVersion' => (int) $baseline->version,
            'itemCount' => $estimates->count(),
            'totalHours' => round((float) $estimates->sum('estimate_hours'), 2),
        ];
    }

    private function resourceMatrixSnapshot(string $projectId): array
    {
        $rows = ResourceMatrix::where('project_id', $projectId)->get();
        $allocationByRole = [];
        foreach ($rows as $row) {
            $role = (string) $row->role;
            $allocationByRole[$role] = ($allocationByRole[$role] ?? 0) + (int) $row->allocation_percent;
        }

        return [
            'rowCount' => $rows->count(),
            'allocationByRole' => $allocationByRole,
        ];
    }

    private function kickoffAgendaSnapshot(?Kickoff $kickoff): ?array
    {
        if (! $kickoff) {
            return null;
        }

        $agendaCount = count($this->parseAgenda($kickoff->agenda));
        $points = $this->parseMaterialPoints($kickoff->material);
        $filledPoints = count(array_filter($points, fn (array $pt) => ! empty($pt['filled'])));

        return [
            'agendaCount' => $agendaCount,
            'filledMaterialPoints' => $filledPoints,
            'totalMaterialPoints' => 10,
        ];
    }

    private function momSnapshot(?Kickoff $kickoff, ?MomKickoff $mom): ?array
    {
        if (! $kickoff && ! $mom) {
            return null;
        }

        $approvals = $mom ? KickoffApproval::where('mom_id', $mom->mom_id)->get() : collect();
        $approvedCount = $approvals->where('is_approved', true)->count();

        return [
            'status' => $mom?->status ?? 'IN_PROGRESS',
            'momAttachment' => $mom?->mom_attachment,
            'participantCount' => $approvals->count(),
            'approvedCount' => $approvedCount,
            'readyForExecution' => $mom !== null && $mom->status === 'COMPLETED',
        ];
    }

    private function matrixCounts(string $baselineId): array
    {
        $rows = BaselineMatrixRow::where('baseline_id', $baselineId)->get();

        return $this->countsFromCollection($rows);
    }

    private function countsFromCollection(Collection $rows): array
    {
        $counts = ['scope' => 0, 'deliverable' => 0, 'timeline' => 0];
        foreach ($rows as $row) {
            if (array_key_exists($row->matrix_type, $counts)) {
                $counts[$row->matrix_type]++;
            }
        }

        return $counts;
    }

    /** @return array<string, int> */
    private function complexityCountsFromCollection(Collection $rows, ?Collection $estimates = null): array
    {
        $estimates ??= collect();
        $raw = [];
        foreach ($rows as $row) {
            if (! in_array($row->matrix_type, ['scope', 'deliverable'], true)) {
                continue;
            }
            $derived = null;
            if ($row->matrix_type === 'deliverable') {
                $est = $estimates->get($row->row_id);
                $derived = self::complexityFromHours($est ? (float) $est->estimate_hours : null);
            }
            $key = $derived ?: 'BELUM_DINILAI';
            $raw[$key] = ($raw[$key] ?? 0) + 1;
        }

        $ordered = [];
        foreach (['HIGH', 'MEDIUM_HIGH', 'MEDIUM', 'LOW', 'BELUM_DINILAI'] as $key) {
            if (($raw[$key] ?? 0) > 0) {
                $ordered[$key] = $raw[$key];
            }
        }

        return $ordered;
    }

    private function baselineSnapshot(?Baseline $baseline, ?Collection $rows = null): ?array
    {
        if (! $baseline) {
            return null;
        }

        if ($rows === null) {
            $rows = BaselineMatrixRow::where('baseline_id', $baseline->baseline_id)->get();
        }

        $estimates = TechnicalPlan::where('baseline_id', $baseline->baseline_id)
            ->get()
            ->keyBy('row_id');

        return $this->auditLogger->snapshot(
            $baseline,
            $this->countsFromCollection($rows),
            $this->complexityCountsFromCollection($rows, $estimates)
        );
    }

    private function formatProject(?Project $project, string $projectId): array
    {
        return [
            'projectId' => $project?->project_id ?? $projectId,
            'canonicalCode' => $project?->canonical_code,
            'projectName' => $project?->project_name ?? 'Proyek Tidak Ditemukan',
            'clientName' => $project?->client_name ?? '-',
            'clientDivision' => $project?->client_division,
            'intakeStatus' => $project ? ($project->intake_status ?? 'diterima PM') : '-',
            'handoverDate' => $project?->handover_date?->format('Y-m-d'),
            'pmName' => $project?->pm_name ?? 'Project Manager',
            'pmEmployeeId' => $project?->pm_employee_id,
            'pmUserId' => $project?->pm_user_id,
        ];
    }

    private function formatInitialAnalysis(?InitialAnalysis $analysis, string $projectId): array
    {
        $isSaved = $analysis !== null && (bool) $analysis->is_saved === true;

        return [
            'analysisId' => $analysis ? (string) $analysis->analysis_id : null,
            'projectId' => $analysis?->project_id ?? $projectId,
            'projectNeed' => $analysis?->project_need ?? '',
            'projectCondition' => $analysis?->project_condition ?? '',
            'status' => $analysis?->status ?? 'Belum dicatat',
            'isSaved' => $isSaved,
            'createdBy' => $isSaved ? $analysis->created_by : null,
            'createdAt' => $isSaved && $analysis->created_at
                ? $analysis->created_at->setTimezone('Asia/Jakarta')->format('Y-m-d\TH:i:sP')
                : null,
            'updatedBy' => $isSaved ? $analysis->updated_by : null,
            'updatedAt' => $isSaved && $analysis->updated_at
                ? $analysis->updated_at->setTimezone('Asia/Jakarta')->format('Y-m-d\TH:i:sP')
                : null,
        ];
    }

    public function latestApprovedBaselineApproverName(string $projectId): ?string
    {
        $approved = Baseline::where('project_id', $projectId)
            ->where('status', 'APPROVED')
            ->orderByDesc('version')
            ->first();

        return $approved ? $this->approverName($approved) : null;
    }

    private function approverName(Baseline $baseline): ?string
    {
        if (! $baseline->approved_by) {
            return null;
        }

        $audit = AuditLog::where('action', 'APPROVE_BASELINE')
            ->where('entity_id', (string) $baseline->baseline_id)
            ->where('result', 'BERHASIL')
            ->orderByDesc('occurred_at')
            ->orderByDesc('event_id')
            ->first();

        $auditName = is_array($audit?->after) ? ($audit->after['approvedByName'] ?? null) : null;
        if (is_string($auditName) && trim($auditName) !== '') {
            return trim($auditName);
        }

        $pmName = Project::where('project_id', $baseline->project_id)
            ->where('pm_user_id', $baseline->approved_by)
            ->value('pm_name');
        if (is_string($pmName) && trim($pmName) !== '') {
            return trim($pmName);
        }

        $role = strtoupper(trim((string) ($audit?->actor_role ?? '')));
        if ($role !== '') {
            return match ($role) {
                'PM' => 'Project Manager',
                'ADMIN' => 'Admin',
                default => $role,
            };
        }

        return 'Project Manager';
    }

    private function formatBaseline(?Baseline $baseline, ?Collection $rows = null): array
    {
        $matrices = ['scope' => [], 'deliverable' => [], 'timeline' => []];
        $estimates = ($baseline && $rows && $rows->isNotEmpty())
            ? TechnicalPlan::where('baseline_id', $baseline->baseline_id)->get()->keyBy('row_id')
            : collect();

        if ($rows) {
            foreach ($rows as $row) {
                $type = $row->matrix_type;
                if (! array_key_exists($type, $matrices)) {
                    continue;
                }
                $complexity = null;
                if ($type === 'deliverable') {
                    $est = $estimates->get($row->row_id);
                    $complexity = self::complexityFromHours($est ? (float) $est->estimate_hours : null);
                }
                $matrices[$type][] = [
                    'rowId' => (string) $row->row_id,
                    'code' => $row->item_code,
                    'module' => $row->module,
                    'description' => $row->description,
                    'startDate' => $row->start_date?->format('Y-m-d'),
                    'endDate' => $row->end_date?->format('Y-m-d'),
                    'picRole' => $row->pic_role,
                    'complexity' => $complexity,
                ];
            }
        }

        if (! $baseline) {
            return [
                'baselineId' => null,
                'version' => null,
                'versionLabel' => 'Belum Ada',
                'baselineDate' => null,
                'createdAt' => null,
                'status' => 'DRAFT',
                'statusLabel' => 'Belum Ada Baseline',
                'statusSub' => 'Belum disimpan ke basis data',
                'isComplete' => false,
                'missingMatrices' => self::MATRIX_TYPES,
                'completenessLabel' => 'Belum Lengkap (0/3 Matriks)',
                'completenessSub' => 'Scope, Deliverable, Timeline belum diisi',
                'approvedBy' => null,
                'approvedByName' => null,
                'approvedAt' => null,
                'changeRequestId' => null,
                'revisionReason' => null,
                'matrices' => $matrices,
            ];
        }

        $check = $this->isComplete($baseline, $rows);
        $isComplete = $check['complete'];
        $filledCount = 3 - count($check['missing']);
        $status = $baseline->status ?? 'DRAFT';

        return [
            'baselineId' => (string) $baseline->baseline_id,
            'version' => (int) $baseline->version,
            'versionLabel' => 'v'.$baseline->version.'.0',
            'baselineDate' => $baseline->baseline_date?->format('Y-m-d'),
            'createdAt' => $baseline->created_at
                ? $baseline->created_at->setTimezone('Asia/Jakarta')->format('Y-m-d\TH:i:sP')
                : null,
            'status' => $status,
            'statusLabel' => $status === 'APPROVED'
                ? 'Disetujui (APPROVED)'
                : ($isComplete ? 'Draf Baseline' : 'Draf Belum Lengkap'),
            'statusSub' => $status === 'APPROVED'
                ? 'Acuan resmi terkunci'
                : ($isComplete ? 'Siap ditinjau untuk persetujuan' : 'Menunggu kelengkapan matriks'),
            'isComplete' => $isComplete,
            'missingMatrices' => $check['missing'],
            'completenessLabel' => $isComplete
                ? 'Lengkap (3/3 Matriks)'
                : 'Belum Lengkap ('.$filledCount.'/3 Matriks)',
            'completenessSub' => $isComplete
                ? 'Scope, Deliverables, Timeline'
                : 'Belum diisi: '.implode(', ', $check['missing']),
            'approvedBy' => $baseline->approved_by,
            'approvedByName' => $this->approverName($baseline),
            'approvedAt' => $baseline->approved_at
                ? $baseline->approved_at->setTimezone('Asia/Jakarta')->format('Y-m-d\TH:i:sP')
                : null,
            'changeRequestId' => $baseline->change_request_id,
            'revisionReason' => $baseline->revision_reason,
            'matrices' => $matrices,
        ];
    }

    /**
     * Menyimpan 4 bagian detail Project Plan (FTR-K-E3-05) setelah baseline disetujui.
     *
     * @return array{ok: bool, status: int, payload: array<string, mixed>}
     */
    public function saveProjectPlanDetail(string $projectId, array $sections, ?array $actor = null): array
    {
        $context = $this->normalizeContext($actor, "/api/v1/projects/{$projectId}/project-plan-detail");
        $existing = ProjectPlan::where('project_id', $projectId)->latest('plan_id')->first();
        $before = $this->projectPlanDetailSnapshot($existing);

        $approvedBaseline = Baseline::where('project_id', $projectId)
            ->where('status', 'APPROVED')
            ->orderByDesc('version')
            ->first();

        if (! $approvedBaseline) {
            $this->recordAudit($context, [
                'action' => 'SAVE_PROJECT_PLAN',
                'entity_type' => 'project_plan',
                'entity_id' => $existing ? (string) $existing->plan_id : null,
                'project_id' => $projectId,
                'result' => 'DITOLAK',
                'reason' => 'BASELINE_NOT_APPROVED',
                'before' => $before,
                'after' => $before,
            ]);

            return [
                'ok' => false,
                'status' => 422,
                'payload' => [
                    'code' => 'BASELINE_NOT_APPROVED',
                    'message' => 'Baseline belum disetujui. Setujui baseline sebelum mengisi Project Plan.',
                ],
            ];
        }

        $scope = trim((string) ($sections['scopeSection'] ?? ''));
        $deliverable = trim((string) ($sections['deliverableSection'] ?? ''));
        $timeline = trim((string) ($sections['timelineSection'] ?? ''));
        $roadmap = trim((string) ($sections['roadmapSection'] ?? ''));

        $errors = [];
        if ($scope === '') {
            $errors['scopeSection'] = 'Scope pada Project Plan wajib diisi.';
        }
        if ($deliverable === '') {
            $errors['deliverableSection'] = 'Deliverable pada Project Plan wajib diisi.';
        }
        if ($timeline === '') {
            $errors['timelineSection'] = 'Timeline pada Project Plan wajib diisi.';
        }
        if ($roadmap === '') {
            $errors['roadmapSection'] = 'Roadmap pada Project Plan wajib diisi.';
        }

        if (! empty($errors)) {
            $firstError = reset($errors);

            return [
                'ok' => false,
                'status' => 422,
                'payload' => [
                    'code' => 'VALIDATION_ERROR',
                    'message' => 'Project plan belum lengkap: '.$firstError,
                    'errors' => $errors,
                ],
            ];
        }

        $actorId = $context['actor_id'];

        try {
            $plan = DB::transaction(function () use ($existing, $projectId, $approvedBaseline, $scope, $deliverable, $timeline, $roadmap, $actorId, $context, $before) {
                if ($existing) {
                    $existing->update([
                        'baseline_id' => $approvedBaseline->baseline_id,
                        'scope_section' => $scope,
                        'deliverable_section' => $deliverable,
                        'timeline_section' => $timeline,
                        'roadmap_section' => $roadmap,
                        'updated_by' => $actorId,
                    ]);
                    $saved = $existing->fresh();
                } else {
                    $saved = ProjectPlan::create([
                        'project_id' => $projectId,
                        'baseline_id' => $approvedBaseline->baseline_id,
                        'scope_section' => $scope,
                        'deliverable_section' => $deliverable,
                        'timeline_section' => $timeline,
                        'roadmap_section' => $roadmap,
                        'updated_by' => $actorId,
                    ]);
                }

                $this->recordAudit($context, [
                    'action' => 'SAVE_PROJECT_PLAN',
                    'entity_type' => 'project_plan',
                    'entity_id' => (string) $saved->plan_id,
                    'project_id' => $projectId,
                    'result' => 'BERHASIL',
                    'before' => $before,
                    'after' => $this->projectPlanDetailSnapshot($saved),
                ]);

                return $saved;
            });
        } catch (\Throwable $e) {
            Log::error('ProjectWorkflowService::saveProjectPlanDetail gagal: '.$e->getMessage(), [
                'projectId' => $projectId,
                'exception' => $e,
            ]);

            throw $e;
        }

        return [
            'ok' => true,
            'status' => 200,
            'payload' => [
                'message' => 'Project plan tersimpan.',
                'projectPlan' => $this->formatProjectPlan($plan, true),
            ],
        ];
    }

    public function getTechnicalPlanState(string $projectId): array
    {
        $baseline = Baseline::where('project_id', $projectId)
            ->where('status', 'APPROVED')
            ->orderByDesc('version')
            ->first()
            ?? Baseline::where('project_id', $projectId)->orderByDesc('version')->first();

        if (! $baseline) {
            return [
                'baselineId' => null,
                'baselineVersion' => null,
                'baselineStatus' => null,
                'items' => [],
            ];
        }

        $deliverables = BaselineMatrixRow::where('baseline_id', $baseline->baseline_id)
            ->where('matrix_type', 'deliverable')
            ->orderBy('row_id')
            ->get();

        $estimates = TechnicalPlan::where('baseline_id', $baseline->baseline_id)
            ->get()
            ->keyBy('row_id');

        $items = $deliverables->map(function (BaselineMatrixRow $row) use ($estimates) {
            $est = $estimates->get($row->row_id);

            return [
                'rowId' => (string) $row->row_id,
                'code' => $row->item_code,
                'module' => $row->module,
                'description' => $row->description,
                'picRole' => $row->pic_role,
                'complexity' => self::complexityFromHours($est ? (float) $est->estimate_hours : null),
                'estimateHours' => $est ? (float) $est->estimate_hours : null,
                'estimatedBy' => $est?->estimated_by,
            ];
        })->values()->all();

        return [
            'baselineId' => (string) $baseline->baseline_id,
            'baselineVersion' => (int) $baseline->version,
            'baselineStatus' => $baseline->status,
            'items' => $items,
        ];
    }

    /**
     * Menyimpan estimasi jam kerja TL per baris Deliverable Matrix (UI-K-E3-05 / FTR-K-E3-06).
     *
     * @return array{ok: bool, status: int, payload: array<string, mixed>}
     */
    public function saveTechnicalPlan(string $projectId, array $estimates, ?array $actor = null): array
    {
        $context = $this->normalizeContext($actor, "/api/v1/projects/{$projectId}/technical-plan");
        $baseline = Baseline::where('project_id', $projectId)
            ->where('status', 'APPROVED')
            ->orderByDesc('version')
            ->first();

        if (! $baseline) {
            $this->recordAudit($context, [
                'action' => 'SAVE_TECHNICAL_PLAN',
                'entity_type' => 'technical_plan',
                'entity_id' => null,
                'project_id' => $projectId,
                'result' => 'DITOLAK',
                'reason' => 'BASELINE_NOT_APPROVED',
                'before' => null,
                'after' => null,
            ]);

            return [
                'ok' => false,
                'status' => 422,
                'payload' => [
                    'code' => 'BASELINE_NOT_APPROVED',
                    'message' => 'Estimasi hanya dapat dibuat dari baseline yang sudah disetujui.',
                ],
            ];
        }

        $before = $this->technicalPlanSnapshot($baseline);

        if (empty($estimates)) {
            $this->recordAudit($context, [
                'action' => 'SAVE_TECHNICAL_PLAN',
                'entity_type' => 'technical_plan',
                'entity_id' => (string) $baseline->baseline_id,
                'project_id' => $projectId,
                'result' => 'DITOLAK',
                'reason' => 'INVALID_ESTIMATE',
                'before' => $before,
                'after' => $before,
            ]);

            return [
                'ok' => false,
                'status' => 422,
                'payload' => [
                    'code' => 'INVALID_ESTIMATE',
                    'message' => 'Estimasi tidak valid.',
                ],
            ];
        }

        $validRowIds = BaselineMatrixRow::where('baseline_id', $baseline->baseline_id)
            ->where('matrix_type', 'deliverable')
            ->pluck('row_id')
            ->map(fn ($id) => (string) $id)
            ->all();

        $normalized = [];
        foreach ($estimates as $item) {
            if (! is_array($item)) {
                $this->recordAudit($context, [
                    'action' => 'SAVE_TECHNICAL_PLAN',
                    'entity_type' => 'technical_plan',
                    'entity_id' => (string) $baseline->baseline_id,
                    'project_id' => $projectId,
                    'result' => 'DITOLAK',
                    'reason' => 'INVALID_ESTIMATE',
                    'before' => $before,
                    'after' => $before,
                ]);

                return ['ok' => false, 'status' => 422, 'payload' => ['code' => 'INVALID_ESTIMATE', 'message' => 'Estimasi tidak valid.']];
            }
            $rowId = (string) ($item['rowId'] ?? '');
            $hoursRaw = $item['estimateHours'] ?? null;
            if (! in_array($rowId, $validRowIds, true) || ! is_numeric($hoursRaw) || (float) $hoursRaw <= 0) {
                $this->recordAudit($context, [
                    'action' => 'SAVE_TECHNICAL_PLAN',
                    'entity_type' => 'technical_plan',
                    'entity_id' => (string) $baseline->baseline_id,
                    'project_id' => $projectId,
                    'result' => 'DITOLAK',
                    'reason' => 'INVALID_ESTIMATE',
                    'before' => $before,
                    'after' => $before,
                ]);

                return [
                    'ok' => false,
                    'status' => 422,
                    'payload' => [
                        'code' => 'INVALID_ESTIMATE',
                        'message' => 'Estimasi tidak valid. Setiap pekerjaan wajib bernilai angka lebih dari 0 jam.',
                    ],
                ];
            }
            $normalized[] = ['row_id' => $rowId, 'estimate_hours' => round((float) $hoursRaw, 2)];
        }

        $actorId = $context['actor_id'];

        try {
            DB::transaction(function () use ($baseline, $normalized, $actorId, $projectId, $context, $before): void {
                foreach ($normalized as $entry) {
                    TechnicalPlan::updateOrCreate(
                        ['baseline_id' => $baseline->baseline_id, 'row_id' => $entry['row_id']],
                        ['estimate_hours' => $entry['estimate_hours'], 'estimated_by' => $actorId]
                    );
                }

                $this->recordAudit($context, [
                    'action' => 'SAVE_TECHNICAL_PLAN',
                    'entity_type' => 'technical_plan',
                    'entity_id' => (string) $baseline->baseline_id,
                    'project_id' => $projectId,
                    'result' => 'BERHASIL',
                    'before' => $before,
                    'after' => $this->technicalPlanSnapshot($baseline),
                ]);
            });
        } catch (\Throwable $e) {
            Log::error('ProjectWorkflowService::saveTechnicalPlan gagal: '.$e->getMessage(), [
                'projectId' => $projectId,
                'exception' => $e,
            ]);

            throw $e;
        }

        return [
            'ok' => true,
            'status' => 200,
            'payload' => [
                'message' => 'Estimasi tersimpan.',
                'technicalPlan' => $this->getTechnicalPlanState($projectId),
            ],
        ];
    }

    public function getResourceMatrixState(string $projectId): array
    {
        $rows = ResourceMatrix::where('project_id', $projectId)
            ->orderBy('resource_id')
            ->get()
            ->map(fn (ResourceMatrix $r) => [
                'resourceId' => (string) $r->resource_id,
                'role' => $r->role,
                'personName' => $r->person_name,
                'isDummy' => (bool) $r->is_dummy,
                'module' => $r->module,
                'allocationPercent' => (int) $r->allocation_percent,
                'startDate' => $r->start_date?->format('Y-m-d'),
                'endDate' => $r->end_date?->format('Y-m-d'),
            ])
            ->values()
            ->all();

        return [
            'rows' => $rows,
        ];
    }

    /**
     * Menyimpan alokasi resource matrix memakai data dummy (UI-K-E3-06 / FTR-K-E3-07).
     *
     * @return array{ok: bool, status: int, payload: array<string, mixed>}
     */
    public function saveResourceMatrix(string $projectId, array $rows, ?array $actor = null): array
    {
        $context = $this->normalizeContext($actor, "/api/v1/projects/{$projectId}/resource-matrix");
        $before = $this->resourceMatrixSnapshot($projectId);

        $rejectResource = function (string $message) use ($context, $projectId, $before): array {
            $this->recordAudit($context, [
                'action' => 'SAVE_RESOURCE_MATRIX',
                'entity_type' => 'resource_matrix',
                'entity_id' => null,
                'project_id' => $projectId,
                'result' => 'DITOLAK',
                'reason' => 'INVALID_RESOURCE_MATRIX',
                'before' => $before,
                'after' => $before,
            ]);

            return [
                'ok' => false,
                'status' => 422,
                'payload' => [
                    'code' => 'INVALID_RESOURCE_MATRIX',
                    'message' => $message,
                ],
            ];
        };

        if (empty($rows)) {
            return $rejectResource('Resource matrix minimal harus memiliki satu baris.');
        }

        $prepared = [];
        foreach (array_values($rows) as $idx => $row) {
            $line = $idx + 1;
            $role = trim((string) ($row['role'] ?? ''));
            $personName = trim((string) ($row['personName'] ?? ''));
            $module = trim((string) ($row['module'] ?? ''));
            $alloc = $row['allocationPercent'] ?? null;
            $startRaw = trim((string) ($row['startDate'] ?? ''));
            $endRaw = trim((string) ($row['endDate'] ?? ''));

            if ($role === '' || $personName === '' || $module === '') {
                return $rejectResource("Baris {$line}: Role, Name, dan Module wajib diisi.");
            }

            if (! is_numeric($alloc) || (int) $alloc < 1 || (int) $alloc > 100) {
                return $rejectResource("Baris {$line}: Alokasi harus berupa angka antara 1 sampai 100 persen.");
            }

            $startDate = $this->parseDate($startRaw);
            $endDate = $this->parseDate($endRaw);
            if (! $startDate || ! $endDate) {
                return $rejectResource("Baris {$line}: Tanggal Start dan End wajib valid (YYYY-MM-DD).");
            }

            if ($endDate->lt($startDate)) {
                return $rejectResource("Baris {$line}: End tidak boleh lebih awal dari Start.");
            }

            $prepared[] = [
                'project_id' => $projectId,
                'role' => $role,
                'person_name' => $personName,
                'is_dummy' => true,
                'module' => $module,
                'allocation_percent' => (int) $alloc,
                'start_date' => $startDate->format('Y-m-d'),
                'end_date' => $endDate->format('Y-m-d'),
            ];
        }

        $actorId = $context['actor_id'];

        try {
            DB::transaction(function () use ($projectId, $prepared, $actorId, $context, $before): void {
                ResourceMatrix::where('project_id', $projectId)->delete();
                $firstId = null;
                foreach ($prepared as $item) {
                    $created = ResourceMatrix::create(array_merge($item, ['updated_by' => $actorId]));
                    $firstId ??= (string) $created->resource_id;
                }

                $this->recordAudit($context, [
                    'action' => 'SAVE_RESOURCE_MATRIX',
                    'entity_type' => 'resource_matrix',
                    'entity_id' => $firstId,
                    'project_id' => $projectId,
                    'result' => 'BERHASIL',
                    'before' => $before,
                    'after' => $this->resourceMatrixSnapshot($projectId),
                ]);
            });
        } catch (\Throwable $e) {
            Log::error('ProjectWorkflowService::saveResourceMatrix gagal: '.$e->getMessage(), [
                'projectId' => $projectId,
                'exception' => $e,
            ]);

            throw $e;
        }

        return [
            'ok' => true,
            'status' => 200,
            'payload' => [
                'message' => 'Resource matrix tersimpan.',
                'resourceMatrix' => $this->getResourceMatrixState($projectId),
            ],
        ];
    }

    public function getRaciMatrixState(): array
    {
        $roles = ['AM', 'PMO', 'PM', 'TL', 'Developer', 'TW', 'User'];
        $rows = RaciTemplate::orderBy('process_no')->get()->groupBy('process_no');

        $processes = [];
        foreach ($rows as $processNo => $entries) {
            $first = $entries->first();
            $roleMap = array_fill_keys($roles, '-');
            foreach ($entries as $entry) {
                if (array_key_exists($entry->role_code, $roleMap)) {
                    $roleMap[$entry->role_code] = $entry->raci_value;
                }
            }
            $processes[] = [
                'processNo' => (int) $processNo,
                'processName' => $first?->process_name ?? 'Aktivitas',
                'roles' => $roleMap,
            ];
        }

        return [
            'roles' => $roles,
            'processes' => $processes,
        ];
    }

    public function getKickoffState(string $projectId): array
    {
        $plan = ProjectPlan::where('project_id', $projectId)->latest('plan_id')->first();
        $kickoff = Kickoff::where('project_id', $projectId)->latest('kickoff_id')->first();
        $mom = $kickoff ? MomKickoff::where('kickoff_id', $kickoff->kickoff_id)->latest('mom_id')->first() : null;

        $agendaItems = $this->parseAgenda($kickoff?->agenda);
        $materialPoints = $this->parseMaterialPoints($kickoff?->material);

        $approvals = $mom
            ? KickoffApproval::where('mom_id', $mom->mom_id)->orderBy('approval_id')->get()->map(fn (KickoffApproval $a) => [
                'approvalId' => (string) $a->approval_id,
                'participantName' => $a->participant_name,
                'participantRole' => $a->participant_role,
                'isApproved' => (bool) $a->is_approved,
                'approvedAt' => $a->approved_at?->setTimezone('Asia/Jakarta')->format('Y-m-d\TH:i:sP'),
            ])->values()->all()
            : [
                ['approvalId' => null, 'participantName' => 'Perwakilan Klien (dummy)', 'participantRole' => 'Client Representative', 'isApproved' => false, 'approvedAt' => null],
                ['approvalId' => null, 'participantName' => 'Project Manager', 'participantRole' => 'PM', 'isApproved' => false, 'approvedAt' => null],
                ['approvalId' => null, 'participantName' => 'Tech Lead', 'participantRole' => 'TL', 'isApproved' => false, 'approvedAt' => null],
                ['approvalId' => null, 'participantName' => 'Perwakilan Divisi Keuangan (dummy)', 'participantRole' => 'Finance Division', 'isApproved' => false, 'approvedAt' => null],
            ];

        return [
            'hasProjectPlan' => $plan !== null,
            'hasKickoff' => $kickoff !== null,
            'kickoffId' => $kickoff ? (string) $kickoff->kickoff_id : null,
            'agendaItems' => $agendaItems,
            'materialPoints' => $materialPoints,
            'momId' => $mom ? (string) $mom->mom_id : null,
            'momAttachment' => $mom?->mom_attachment ?? '',
            'status' => $mom?->status ?? 'IN_PROGRESS',
            'completedAt' => $mom?->completed_at?->setTimezone('Asia/Jakarta')->format('Y-m-d\TH:i:sP'),
            'readyForExecution' => $mom !== null && $mom->status === 'COMPLETED',
            'approvals' => $approvals,
        ];
    }

    /**
     * Menyimpan agenda kickoff dan materi 10 poin SOP Level 1 (UI-K-E3-08 / FTR-K-E3-09).
     *
     * @return array{ok: bool, status: int, payload: array<string, mixed>}
     */
    public function saveKickoffAgenda(string $projectId, array $agendaItems, array $materialPoints, ?array $actor = null): array
    {
        $context = $this->normalizeContext($actor, "/api/v1/projects/{$projectId}/kickoff-agenda");
        $existing = Kickoff::where('project_id', $projectId)->latest('kickoff_id')->first();
        $before = $this->kickoffAgendaSnapshot($existing);

        $plan = ProjectPlan::where('project_id', $projectId)->latest('plan_id')->first();
        if (! $plan) {
            $this->recordAudit($context, [
                'action' => 'SAVE_KICKOFF_AGENDA',
                'entity_type' => 'kickoff',
                'entity_id' => $existing ? (string) $existing->kickoff_id : null,
                'project_id' => $projectId,
                'result' => 'DITOLAK',
                'reason' => 'PROJECT_PLAN_REQUIRED',
                'before' => $before,
                'after' => $before,
            ]);

            return [
                'ok' => false,
                'status' => 422,
                'payload' => [
                    'code' => 'PROJECT_PLAN_REQUIRED',
                    'message' => 'Project plan belum tersimpan. Simpan project plan sebelum menyusun kickoff.',
                ],
            ];
        }

        $cleanAgenda = [];
        foreach ($agendaItems as $item) {
            if (! is_array($item)) {
                continue;
            }
            $topic = trim((string) ($item['topic'] ?? ''));
            $presenter = trim((string) ($item['presenter'] ?? 'PM'));
            if ($topic !== '') {
                $cleanAgenda[] = ['topic' => $topic, 'presenter' => $presenter !== '' ? $presenter : 'PM'];
            }
        }

        if (empty($cleanAgenda)) {
            return [
                'ok' => false,
                'status' => 422,
                'payload' => [
                    'code' => 'VALIDATION_ERROR',
                    'message' => 'Agenda belum diisi. Tambahkan minimal satu topik agenda.',
                ],
            ];
        }

        $defaultTitles = $this->defaultMaterialTitles();
        $cleanPoints = [];
        for ($i = 1; $i <= 10; $i++) {
            $inputPoint = $materialPoints[$i - 1] ?? [];
            $title = trim((string) ($inputPoint['title'] ?? $defaultTitles[$i - 1]));
            $filled = (bool) ($inputPoint['filled'] ?? false);
            $notes = trim((string) ($inputPoint['notes'] ?? ''));
            $cleanPoints[] = [
                'pointNo' => $i,
                'title' => $title,
                'filled' => $filled || $notes !== '',
                'notes' => $notes,
            ];
        }

        $actorId = $context['actor_id'];
        $agendaJson = json_encode($cleanAgenda, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $materialJson = json_encode($cleanPoints, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        try {
            DB::transaction(function () use ($existing, $projectId, $plan, $agendaJson, $materialJson, $actorId, $context, $before): void {
                if ($existing) {
                    $existing->update([
                        'plan_id' => $plan->plan_id,
                        'agenda' => $agendaJson,
                        'material' => $materialJson,
                        'created_by' => $existing->created_by ?? $actorId,
                    ]);
                    $saved = $existing->fresh();
                } else {
                    $saved = Kickoff::create([
                        'project_id' => $projectId,
                        'plan_id' => $plan->plan_id,
                        'agenda' => $agendaJson,
                        'material' => $materialJson,
                        'created_by' => $actorId,
                    ]);
                }

                $this->recordAudit($context, [
                    'action' => 'SAVE_KICKOFF_AGENDA',
                    'entity_type' => 'kickoff',
                    'entity_id' => (string) $saved->kickoff_id,
                    'project_id' => $projectId,
                    'result' => 'BERHASIL',
                    'before' => $before,
                    'after' => $this->kickoffAgendaSnapshot($saved),
                ]);
            });
        } catch (\Throwable $e) {
            Log::error('ProjectWorkflowService::saveKickoffAgenda gagal: '.$e->getMessage(), [
                'projectId' => $projectId,
                'exception' => $e,
            ]);

            throw $e;
        }

        return [
            'ok' => true,
            'status' => 200,
            'payload' => [
                'message' => 'Agenda dan materi tersimpan.',
                'kickoff' => $this->getKickoffState($projectId),
            ],
        ];
    }

    /**
     * Menyimpan lampiran MoM, persetujuan stakeholder, dan menetapkan status kickoff selesai (UI-K-E3-09 / FTR-K-E3-10).
     *
     * @return array{ok: bool, status: int, payload: array<string, mixed>}
     */
    public function saveMomKickoff(
        string $projectId,
        string $momAttachment,
        array $approvals,
        bool $completeKickoff,
        ?array $actor = null
    ): array {
        $context = $this->normalizeContext($actor, "/api/v1/projects/{$projectId}/mom-kickoff");
        $actionName = $completeKickoff ? 'COMPLETE_KICKOFF' : 'SAVE_MOM';
        $kickoff = Kickoff::where('project_id', $projectId)->latest('kickoff_id')->first();

        if (! $kickoff) {
            $this->recordAudit($context, [
                'action' => $actionName,
                'entity_type' => 'kickoff',
                'entity_id' => null,
                'project_id' => $projectId,
                'result' => 'DITOLAK',
                'reason' => 'KICKOFF_REQUIRED',
                'before' => null,
                'after' => null,
            ]);

            return [
                'ok' => false,
                'status' => 422,
                'payload' => [
                    'code' => 'KICKOFF_REQUIRED',
                    'message' => 'Agenda dan materi kickoff belum tersimpan.',
                ],
            ];
        }

        $existingMom = MomKickoff::where('kickoff_id', $kickoff->kickoff_id)->latest('mom_id')->first();
        $before = $this->momSnapshot($kickoff, $existingMom);
        $entityId = (string) ($existingMom?->mom_id ?? $kickoff->kickoff_id);

        if ($existingMom !== null && $existingMom->status === 'COMPLETED') {
            $this->recordAudit($context, [
                'action' => $actionName,
                'entity_type' => 'kickoff',
                'entity_id' => $entityId,
                'project_id' => $projectId,
                'result' => 'DITOLAK',
                'reason' => 'KICKOFF_ALREADY_COMPLETED',
                'before' => $before,
                'after' => $before,
            ]);

            return [
                'ok' => false,
                'status' => 409,
                'payload' => [
                    'code' => 'KICKOFF_ALREADY_COMPLETED',
                    'message' => 'Kickoff sudah ditetapkan selesai sehingga data MoM tidak dapat diubah lagi.',
                ],
            ];
        }

        $cleanAttachment = trim($momAttachment);
        if ($cleanAttachment === '') {
            $this->recordAudit($context, [
                'action' => $actionName,
                'entity_type' => 'kickoff',
                'entity_id' => $entityId,
                'project_id' => $projectId,
                'result' => 'DITOLAK',
                'reason' => 'MOM_INCOMPLETE',
                'before' => $before,
                'after' => $before,
            ]);

            return [
                'ok' => false,
                'status' => 422,
                'payload' => [
                    'code' => 'MOM_INCOMPLETE',
                    'message' => 'MoM belum dilampirkan.',
                ],
            ];
        }

        $cleanApprovals = [];
        $unapprovedNames = [];
        foreach ($approvals as $a) {
            if (! is_array($a)) {
                continue;
            }
            $name = trim((string) ($a['participantName'] ?? ''));
            if ($name === '') {
                continue;
            }
            $approved = (bool) ($a['isApproved'] ?? false);
            if (! $approved) {
                $unapprovedNames[] = $name;
            }
            $cleanApprovals[] = [
                'participant_name' => $name,
                'participant_role' => trim((string) ($a['participantRole'] ?? '')),
                'is_approved' => $approved,
            ];
        }

        if ($completeKickoff && (empty($cleanApprovals) || ! empty($unapprovedNames))) {
            $message = empty($cleanApprovals)
                ? 'Persetujuan stakeholder belum ada atau belum lengkap.'
                : 'Persetujuan stakeholder belum lengkap: '.implode(', ', $unapprovedNames).'.';

            $this->recordAudit($context, [
                'action' => $actionName,
                'entity_type' => 'kickoff',
                'entity_id' => $entityId,
                'project_id' => $projectId,
                'result' => 'DITOLAK',
                'reason' => 'MOM_INCOMPLETE',
                'before' => $before,
                'after' => $before,
            ]);

            return [
                'ok' => false,
                'status' => 422,
                'payload' => [
                    'code' => 'MOM_INCOMPLETE',
                    'message' => $message,
                ],
            ];
        }

        $actorId = $context['actor_id'];
        $now = Carbon::now('Asia/Jakarta');

        try {
            DB::transaction(function () use ($kickoff, $existingMom, $cleanAttachment, $cleanApprovals, $completeKickoff, $actorId, $now, $context, $actionName, $projectId, $before): void {
                $mom = MomKickoff::updateOrCreate(
                    ['kickoff_id' => $kickoff->kickoff_id],
                    [
                        'mom_attachment' => $cleanAttachment,
                        'status' => $completeKickoff ? 'COMPLETED' : 'IN_PROGRESS',
                        'completed_at' => $completeKickoff ? ($existingMom?->completed_at ?? $now) : null,
                        'recorded_by' => $actorId,
                    ]
                );

                KickoffApproval::where('mom_id', $mom->mom_id)->delete();
                foreach ($cleanApprovals as $item) {
                    KickoffApproval::create([
                        'mom_id' => $mom->mom_id,
                        'participant_name' => $item['participant_name'],
                        'participant_role' => $item['participant_role'],
                        'user_id' => $item['is_approved'] ? $actorId : null,
                        'is_approved' => $item['is_approved'],
                        'approved_at' => $item['is_approved'] ? $now : null,
                    ]);
                }

                $mom->refresh();
                $this->recordAudit($context, [
                    'action' => $actionName,
                    'entity_type' => 'kickoff',
                    'entity_id' => (string) $mom->mom_id,
                    'project_id' => $projectId,
                    'result' => 'BERHASIL',
                    'before' => $before,
                    'after' => $this->momSnapshot($kickoff, $mom),
                ]);
            });
        } catch (\Throwable $e) {
            Log::error('ProjectWorkflowService::saveMomKickoff gagal: '.$e->getMessage(), [
                'projectId' => $projectId,
                'exception' => $e,
            ]);

            throw $e;
        }

        return [
            'ok' => true,
            'status' => 200,
            'payload' => [
                'message' => $completeKickoff
                    ? 'Kickoff ditetapkan selesai.'
                    : 'Lampiran MoM dan persetujuan stakeholder tersimpan.',
                'kickoff' => $this->getKickoffState($projectId),
            ],
        ];
    }

    private function formatProjectPlan(?ProjectPlan $plan, bool $hasApprovedBaseline = false): array
    {
        if (! $plan) {
            return [
                'planId' => null,
                'baselineId' => null,
                'hasApprovedBaseline' => $hasApprovedBaseline,
                'plannedDateInput' => '',
                'plannedDate' => null,
                'dueDateH1' => null,
                'dueDayName' => null,
                'cutoffTime' => '23:59:59 WIB',
                'lastSavedAt' => null,
                'authorizedBy' => null,
                'scopeSection' => '',
                'deliverableSection' => '',
                'timelineSection' => '',
                'roadmapSection' => '',
            ];
        }

        $dayNames = [
            0 => 'Minggu',
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
        ];

        $h1 = $plan->due_date_h1;

        return [
            'planId' => (string) $plan->plan_id,
            'baselineId' => $plan->baseline_id ? (string) $plan->baseline_id : null,
            'hasApprovedBaseline' => $hasApprovedBaseline,
            'plannedDateInput' => $plan->planned_date?->format('m/d/Y') ?? '',
            'plannedDate' => $plan->planned_date?->format('Y-m-d'),
            'dueDateH1' => $h1?->format('Y-m-d'),
            'dueDayName' => $h1 ? $dayNames[$h1->dayOfWeek] : null,
            'cutoffTime' => '23:59:59 WIB',
            'lastSavedAt' => $plan->updated_at
                ? $plan->updated_at->setTimezone('Asia/Jakarta')->format('Y-m-d\TH:i:sP')
                : null,
            'authorizedBy' => $plan->updated_by ?? 'Project Manager',
            'scopeSection' => (string) ($plan->scope_section ?? ''),
            'deliverableSection' => (string) ($plan->deliverable_section ?? ''),
            'timelineSection' => (string) ($plan->timeline_section ?? ''),
            'roadmapSection' => (string) ($plan->roadmap_section ?? ''),
        ];
    }

    private function parseAgenda(?string $raw): array
    {
        if ($raw) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded) && ! empty($decoded)) {
                return $decoded;
            }
        }

        return [
            ['topic' => 'Pembukaan dan tujuan proyek', 'presenter' => 'PM'],
            ['topic' => 'Baseline dan project plan', 'presenter' => 'PM'],
            ['topic' => 'Arsitektur dan teknologi', 'presenter' => 'TL'],
            ['topic' => 'Resource dan RACI', 'presenter' => 'PM'],
            ['topic' => 'Tanya jawab dan penutup', 'presenter' => 'PM'],
        ];
    }

    private function parseMaterialPoints(?string $raw): array
    {
        if ($raw) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded) && count($decoded) === 10) {
                return $decoded;
            }
        }

        $titles = $this->defaultMaterialTitles();
        $points = [];
        for ($i = 1; $i <= 10; $i++) {
            $points[] = [
                'pointNo' => $i,
                'title' => $titles[$i - 1],
                'filled' => $i <= 7,
                'notes' => $i <= 7 ? 'Materi siap untuk paparan kickoff.' : '',
            ];
        }

        return $points;
    }

    private function defaultMaterialTitles(): array
    {
        return [
            'Latar Belakang & Tujuan Proyek',
            'Ruang Lingkup Pekerjaan (Scope)',
            'Daftar Artefak & Deliverable',
            'Linimasa & Milestone Utama',
            'Arsitektur & Teknologi Sistem',
            'Struktur Tim & Resource Matrix',
            'Pembagian Tanggung Jawab (RACI)',
            'Prosedur Komunikasi & Eskalasi',
            'Manajemen Risiko & Mitigasi Awal',
            'Kriteria Penerimaan & Langkah Eksekusi',
        ];
    }

    private function readUiHelpers(): array
    {
        if (! file_exists($this->seedPath)) {
            return [];
        }

        $decoded = json_decode((string) file_get_contents($this->seedPath), true);

        return is_array($decoded) ? $decoded : [];
    }

    private function parseDate(string $raw): ?Carbon
    {
        $trimmed = trim($raw);
        try {
            if (preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $trimmed)) {
                $dt = Carbon::createFromFormat('!m/d/Y', $trimmed, 'Asia/Jakarta');

                return ($dt && $dt->format('m/d/Y') === $trimmed) ? $dt->startOfDay() : null;
            }
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $trimmed)) {
                $dt = Carbon::createFromFormat('!Y-m-d', $trimmed, 'Asia/Jakarta');

                return ($dt && $dt->format('Y-m-d') === $trimmed) ? $dt->startOfDay() : null;
            }
        } catch (\Throwable) {
            return null;
        }

        return null;
    }
}
