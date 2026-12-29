<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Services\AuditLogger;
use App\Services\D1ProjectClient;
use App\Services\F2SdmClient;
use App\Services\ProjectData;
use App\Services\ProjectWorkflowService;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProjectWorkflowController extends ProjectEndpoint
{
    public function __construct(
        ProjectData $data,
        private readonly ProjectWorkflowService $workflow,
        private readonly AuditLogger $auditLogger,
        private readonly D1ProjectClient $d1,
        private readonly F2SdmClient $f2
    ) {
        parent::__construct($data);
    }

    // -------------------------------------------------------------------------
    // Web View Actions
    // -------------------------------------------------------------------------

    public function showInitialAnalysis(Request $request): View
    {
        $projectId = $this->resolveWebProjectId($request);
        $state = $this->workflow->getState($projectId);
        ['state' => $state, 'd1' => $d1] = $this->resolveProjectWithD1($request, $projectId, $state, true);
        $intakeCheck = $this->workflow->evaluateIntakeStatus($d1);

        return view('projects.initial-analysis', [
            'activeMenu' => 'initial-analysis',
            'breadcrumb' => 'Analisis Awal',
            'breadcrumbSeparator' => '/',
            'breadcrumbActiveStyle' => 'solid',
            'state' => $state,
            'd1' => $d1,
            'intakeCheck' => $intakeCheck,
            'projectExists' => $this->data->exists($projectId),
            'canWrite' => $this->hasPermission($request, 'plan.write'),
        ]);
    }

    public function showBaselineSetup(Request $request): View
    {
        $projectId = $this->resolveWebProjectId($request);
        $state = $this->workflow->getState($projectId);
        ['state' => $state, 'd1' => $d1] = $this->resolveProjectWithD1($request, $projectId, $state, true);
        $intakeCheck = $this->workflow->evaluateIntakeStatus($d1);

        return view('projects.baseline-setup', [
            'activeMenu' => 'baseline-setup',
            'breadcrumb' => 'Penyusunan Baseline Proyek',
            'breadcrumbSeparator' => '/',
            'breadcrumbActiveStyle' => 'solid',
            'state' => $state,
            'd1' => $d1,
            'intakeCheck' => $intakeCheck,
            'canWrite' => $this->hasPermission($request, 'plan.write'),
        ]);
    }

    public function showPlannedDate(Request $request): View
    {
        $projectId = $this->resolveWebProjectId($request);

        return view('projects.planned-date', [
            'activeMenu' => 'planned-date',
            'breadcrumb' => 'Penentuan Tanggal Rencana',
            'breadcrumbSeparator' => '/',
            'breadcrumbActiveStyle' => 'solid',
            'state' => $this->workflow->getState($projectId),
            'canWrite' => $this->hasPermission($request, 'plan.write'),
        ]);
    }

    public function showProjectPlanPrint(Request $request): View
    {
        $projectId = $this->resolveWebProjectId($request);
        $state = $this->workflow->getState($projectId);
        ['state' => $state, 'd1' => $d1] = $this->resolveProjectWithD1($request, $projectId, $state, true);

        return view('projects.project-plan-print', [
            'state' => $state,
            'd1' => $d1,
            'approvedByName' => $this->workflow->latestApprovedBaselineApproverName($projectId),
        ]);
    }

    public function showBaselineReview(Request $request): View
    {
        $projectId = $this->resolveWebProjectId($request);

        return view('projects.baseline-review', [
            'activeMenu' => 'baseline-review',
            'breadcrumb' => 'Peninjauan & Persetujuan Baseline',
            'breadcrumbSeparator' => '/',
            'breadcrumbActiveStyle' => 'solid',
            'state' => $this->workflow->getState($projectId),
            'planningReferences' => $this->data->planningReferences($projectId),
            'executionReadiness' => $this->data->executionReadiness($projectId),
            'canWrite' => $this->hasPermission($request, 'baseline.approve'),
            'canCreateRevision' => $this->hasPermission($request, 'plan.write'),
        ]);
    }

    /**
     * Endpoint web JSON untuk memuat opsi dropdown pemilih proyek di header (ISS-07).
     * Dimuat saat dropdown dibuka agar render halaman utama tidak menunggu D-1.
     */
    public function projectOptions(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $actorRole = strtoupper((string) $request->attributes->get('actor_role', config('services.auth.mock_role', 'PM')));
        $f1Account = $request->attributes->get('f1_account');
        $employeeId = '';
        if (is_array($f1Account) && ! empty($f1Account['employeeId'])) {
            $employeeId = trim((string) $f1Account['employeeId']);
        } elseif ($request->hasSession()) {
            $employeeId = trim((string) $request->session()->get('f1.employeeId', ''));
        }

        $forwardToken = $this->resolveForwardToken($request);
        $correlationId = trim((string) $request->attributes->get('correlation_id', ''));
        if ($correlationId === '') {
            $correlationId = Str::uuid7()->toString();
            $request->attributes->set('correlation_id', $correlationId);
        }

        if ($this->d1->isReal()) {
            $res = $this->d1->list(['q' => $q, 'limit' => 100], $forwardToken, $correlationId);
            if ($res['ok']) {
                $options = array_map(function (array $p) use ($employeeId): array {
                    $status = is_string($p['status'] ?? null) ? trim($p['status']) : '';
                    $active = array_key_exists('active', $p) ? (bool) $p['active'] : true;
                    $pmEmployeeId = (string) ($p['pmEmployeeId'] ?? '');
                    $intake = $this->workflow->evaluateIntakeStatus([
                        'ok' => true,
                        'status' => 200,
                        'code' => null,
                        'project' => $p,
                    ]);

                    return [
                        'projectId' => (string) ($p['projectId'] ?? ''),
                        'canonicalCode' => $p['canonicalCode'] ?? null,
                        'projectName' => (string) ($p['projectName'] ?? '-'),
                        'clientName' => (string) ($p['clientName'] ?? '-'),
                        'status' => $status !== '' ? $status : '-',
                        'active' => $active,
                        'pmEmployeeId' => $pmEmployeeId !== '' ? $pmEmployeeId : null,
                        'isMine' => $employeeId !== '' && $pmEmployeeId === $employeeId,
                        'selectable' => $intake['allowed'],
                    ];
                }, $res['projects']);

                if ($actorRole === 'PM' && $employeeId !== '') {
                    usort($options, fn (array $a, array $b): int => ($b['isMine'] <=> $a['isMine'])
                        ?: strcmp($a['projectName'], $b['projectName']));
                }

                return response()->json([
                    'source' => 'd1',
                    'sourceLabel' => 'D-1',
                    'warning' => null,
                    'options' => $options,
                ]);
            }

            $localOptions = $this->localProjectOptions($q, $actorRole, $employeeId);
            $errorCode = (string) ($res['code'] ?? 'D1_UNREACHABLE');
            $warning = in_array($errorCode, ['D1_UNAUTHORIZED', 'D1_FORBIDDEN'], true)
                ? 'Akses daftar proyek D-1 ditolak ('.$errorCode.'); menampilkan data lokal.'
                : 'D-1 tidak dapat dihubungi ('.$errorCode.'); menampilkan data lokal.';

            return response()->json([
                'source' => 'local',
                'sourceLabel' => 'data lokal',
                'warning' => $warning,
                'options' => $localOptions,
            ]);
        }

        return response()->json([
            'source' => 'local',
            'sourceLabel' => 'data lokal',
            'warning' => null,
            'options' => $this->localProjectOptions($q, $actorRole, $employeeId),
        ]);
    }

    /** @return array<int, array<string, mixed>> */
    private function localProjectOptions(string $q, string $actorRole, string $employeeId): array
    {
        $query = Project::query()->orderBy('project_name');
        if ($q !== '') {
            $like = '%'.$q.'%';
            $query->where(function ($sub) use ($like) {
                $sub->where('project_name', 'like', $like)
                    ->orWhere('client_name', 'like', $like)
                    ->orWhere('canonical_code', 'like', $like)
                    ->orWhere('project_id', 'like', $like);
            });
        }

        $allowed = $this->workflow->allowedIntakeStatuses();
        $isMock = ! $this->d1->isReal();

        $options = $query->limit(100)->get()->map(function (Project $p) use ($allowed, $isMock, $employeeId): array {
            $status = trim((string) ($p->intake_status ?? ''));
            $active = (bool) $p->active;
            $pmEmployeeId = (string) ($p->pm_employee_id ?? '');
            $selectable = ($isMock && $status === 'diterima PM')
                || (in_array($status, $allowed, true) && $active);

            return [
                'projectId' => (string) $p->project_id,
                'canonicalCode' => $p->canonical_code,
                'projectName' => (string) ($p->project_name ?? '-'),
                'clientName' => (string) ($p->client_name ?? '-'),
                'status' => $status !== '' ? $status : '-',
                'active' => $active,
                'pmEmployeeId' => $pmEmployeeId !== '' ? $pmEmployeeId : null,
                'isMine' => $employeeId !== '' && $pmEmployeeId === $employeeId,
                'selectable' => $selectable,
            ];
        })->all();

        if ($actorRole === 'PM' && $employeeId !== '') {
            usort($options, fn (array $a, array $b): int => ($b['isMine'] <=> $a['isMine'])
                ?: strcmp($a['projectName'], $b['projectName']));
        }

        return $options;
    }

    public function showOverview(Request $request): View
    {
        $projectId = $this->resolveWebProjectId($request);
        $state = $this->workflow->getState($projectId);
        $f2 = null;

        [
            'state' => $state,
            'd1' => $d1,
            'forwardToken' => $forwardToken,
            'correlationId' => $correlationId,
        ] = $this->resolveProjectWithD1($request, $projectId, $state, false);

        if ($this->f2->isReal()) {
            $pmEmployeeId = (string) ($state['project']['pmEmployeeId'] ?? $state['project']['pmUserId'] ?? '');
            if ($pmEmployeeId !== '') {
                $f2 = $this->f2->find($pmEmployeeId, $forwardToken, $correlationId);
                if ($f2['ok']) {
                    // Perkaya informasi nama PM dan jabatan resmi dari F-2
                    $state['project']['pmName'] = $f2['employee']['namaLengkap'] ?? ($state['project']['pmName'] ?? null);
                    $state['project']['pmRole'] = $f2['employee']['namaJabatan'] ?? ($state['project']['jabatan'] ?? null);
                }
            }
        }

        return view('projects.overview', [
            'activeMenu' => 'overview',
            'breadcrumb' => 'Ringkasan Data',
            'breadcrumbSeparator' => '/',
            'breadcrumbActiveStyle' => 'solid',
            'state' => $state,
            'd1' => $d1,
            'f2' => $f2,
        ]);
    }

    /**
     * Memperkaya data proyek dengan sumber D-1 ketika D1_MODE=real tanpa menyimpan permanen ke E-3.
     *
     * @return array{state: array<string, mixed>, d1: array<string, mixed>|null, forwardToken: string|null, correlationId: string}
     */
    private function resolveProjectWithD1(
        Request $request,
        string $projectId,
        array $state,
        bool $keepLocalFallbackOnFailure
    ): array {
        $d1 = null;
        $sessionJwt = $request->hasSession() ? trim((string) $request->session()->get('f1.jwt', '')) : '';
        $forwardToken = $sessionJwt !== '' ? $sessionJwt : null;
        $correlationId = trim((string) $request->attributes->get('correlation_id', ''));
        if ($correlationId === '') {
            $correlationId = Str::uuid7()->toString();
            $request->attributes->set('correlation_id', $correlationId);
        }

        if ($this->d1->isReal()) {
            $cached = $request->attributes->get('d1_resolved_project');
            if (is_array($cached) && ($cached['projectId'] ?? null) === $projectId && is_array($cached['result'] ?? null)) {
                $d1 = $cached['result'];
            } else {
                $d1 = $this->d1->find($projectId, $forwardToken, $correlationId);
            }

            if ($d1['ok']) {
                $state['project'] = array_merge($state['project'] ?? [], $d1['project']);
            } elseif (! $keepLocalFallbackOnFailure) {
                $state['project'] = ['projectId' => $projectId];
            }
        }

        return [
            'state' => $state,
            'd1' => $d1,
            'forwardToken' => $forwardToken,
            'correlationId' => $correlationId,
        ];
    }

    public function showTechnicalPlan(Request $request): View
    {
        $projectId = $this->resolveWebProjectId($request);

        return view('projects.technical-plan', [
            'activeMenu' => 'technical-plan',
            'breadcrumb' => 'Technical Plan',
            'breadcrumbSeparator' => '/',
            'breadcrumbActiveStyle' => 'solid',
            'state' => $this->workflow->getState($projectId),
            'technicalPlan' => $this->workflow->getTechnicalPlanState($projectId),
            'canWrite' => $this->hasPermission($request, 'estimate.write'),
        ]);
    }

    public function showResourceMatrix(Request $request): View
    {
        $projectId = $this->resolveWebProjectId($request);

        return view('projects.resource-matrix', [
            'activeMenu' => 'resource-matrix',
            'breadcrumb' => 'Resource Matrix',
            'breadcrumbSeparator' => '/',
            'breadcrumbActiveStyle' => 'solid',
            'state' => $this->workflow->getState($projectId),
            'resourceMatrix' => $this->workflow->getResourceMatrixState($projectId),
            'canWrite' => $this->hasPermission($request, 'resource.write'),
        ]);
    }

    public function showRaciMatrix(Request $request): View
    {
        $projectId = $this->resolveWebProjectId($request);

        return view('projects.raci-matrix', [
            'activeMenu' => 'raci-matrix',
            'breadcrumb' => 'Matriks RACI',
            'breadcrumbSeparator' => '/',
            'breadcrumbActiveStyle' => 'solid',
            'state' => $this->workflow->getState($projectId),
            'raciMatrix' => $this->workflow->getRaciMatrixState(),
        ]);
    }

    public function showKickoffAgenda(Request $request): View
    {
        $projectId = $this->resolveWebProjectId($request);

        return view('projects.kickoff-agenda', [
            'activeMenu' => 'kickoff-agenda',
            'breadcrumb' => 'Agenda Kickoff',
            'breadcrumbSeparator' => '/',
            'breadcrumbActiveStyle' => 'solid',
            'state' => $this->workflow->getState($projectId),
            'kickoff' => $this->workflow->getKickoffState($projectId),
            'canWrite' => $this->hasPermission($request, 'kickoff.write'),
        ]);
    }

    public function showMomKickoff(Request $request): View
    {
        $projectId = $this->resolveWebProjectId($request);

        return view('projects.mom-kickoff', [
            'activeMenu' => 'mom-kickoff',
            'breadcrumb' => 'MoM Kickoff',
            'breadcrumbSeparator' => '/',
            'breadcrumbActiveStyle' => 'solid',
            'state' => $this->workflow->getState($projectId),
            'kickoff' => $this->workflow->getKickoffState($projectId),
            'canWrite' => $this->hasPermission($request, 'mom.write'),
        ]);
    }

    public function showAuditLog(Request $request): View
    {
        $projectId = $this->resolveWebProjectId($request);
        $allowedPerPage = [25, 50, 100];
        $rawPerPage = $request->query('perPage', $request->query('limit', '25'));
        $perPageInt = is_scalar($rawPerPage) ? (int) $rawPerPage : 25;
        $perPage = in_array($perPageInt, $allowedPerPage, true) ? $perPageInt : 25;

        $filters = [
            'search' => $this->queryString($request, 'search'),
            'action' => $this->queryString($request, 'action'),
            'result' => $this->queryString($request, 'result'),
            'from' => $this->queryString($request, 'from'),
            'to' => $this->queryString($request, 'to'),
            'actorRole' => $this->queryString($request, 'actorRole'),
            'correlationId' => $this->queryString($request, 'correlationId'),
            'perPage' => $perPage,
        ];

        $paginated = $this->auditLogger->paginateLogs($projectId, $filters, $perPage);
        $paginator = $paginated['paginator'];
        $roleOptions = array_values(array_unique(array_merge((array) config('e3_access.roles', []), ['SERVICE'])));

        return view('projects.audit-log', [
            'activeMenu' => 'audit-log',
            'breadcrumb' => 'Log Audit',
            'breadcrumbSeparator' => '/',
            'breadcrumbActiveStyle' => 'solid',
            'state' => $this->workflow->getState($projectId),
            'projectId' => $projectId,
            'filters' => $filters,
            'logs' => $paginator->items(),
            'paginator' => $paginator,
            'perPage' => $perPage,
            'perPageOptions' => $allowedPerPage,
            'roleOptions' => $roleOptions,
            'summary' => $paginated['summary'],
            'actionLabels' => AuditLogger::actionLabels(),
            'reasonLabels' => AuditLogger::reasonLabels(),
            'entityLabels' => AuditLogger::entityLabels(),
        ]);
    }

    // -------------------------------------------------------------------------
    // REST API Actions (/api/v1/projects/{projectId}/...)
    // -------------------------------------------------------------------------

    public function overview(string $projectId): JsonResponse
    {
        if ($error = $this->guard($projectId)) {
            return $error;
        }

        return response()->json([
            'state' => $this->workflow->getState($projectId),
            'planningReferences' => $this->data->planningReferences($projectId),
            'executionReadiness' => $this->data->executionReadiness($projectId),
        ]);
    }

    public function storeInitialAnalysis(Request $request, string $projectId): JsonResponse
    {
        if ($error = $this->guard($projectId)) {
            return $error;
        }

        if ($intakeError = $this->guardIntakeForPlanning($request, $projectId, 'SAVE_INITIAL_ANALYSIS', 'initial_analysis')) {
            return $intakeError;
        }

        $need = trim((string) $request->input('projectNeed', ''));
        $condition = trim((string) $request->input('projectCondition', ''));

        $errors = [];
        if ($need === '') {
            $errors['projectNeed'] = 'Kebutuhan awal wajib diisi.';
        }
        if ($condition === '') {
            $errors['projectCondition'] = 'Kondisi awal wajib diisi.';
        }

        if (! empty($errors)) {
            $this->recordRejectedAudit(
                $request,
                $projectId,
                'SAVE_INITIAL_ANALYSIS',
                'initial_analysis',
                'VALIDATION_ERROR',
                ['invalidFields' => array_keys($errors)]
            );

            return response()->json([
                'code' => 'VALIDATION_ERROR',
                'message' => 'Isian wajib belum terpenuhi.',
                'errors' => $errors,
            ], 422);
        }

        $analysis = $this->workflow->saveInitialAnalysis(
            $projectId,
            $need,
            $condition,
            $this->auditContext($request)
        );

        return response()->json([
            'message' => 'Analisis awal tersimpan.',
            'initialAnalysis' => $analysis,
        ]);
    }

    public function clearInitialAnalysis(Request $request, string $projectId): JsonResponse
    {
        if ($error = $this->guard($projectId)) {
            return $error;
        }

        return response()->json([
            'message' => 'Formulir analisis awal dikosongkan.',
            'initialAnalysis' => $this->workflow->clearInitialAnalysis($projectId, $this->auditContext($request)),
        ]);
    }

    public function storeBaseline(Request $request, string $projectId): JsonResponse
    {
        if ($error = $this->guard($projectId)) {
            return $error;
        }

        if ($intakeError = $this->guardIntakeForPlanning($request, $projectId, 'SAVE_BASELINE', 'baseline')) {
            return $intakeError;
        }

        $matrices = (array) $request->input('matrices', []);
        $result = $this->workflow->saveBaseline($projectId, $matrices, $this->auditContext($request));

        return response()->json($result['payload'], $result['status']);
    }

    public function approveBaseline(Request $request, string $projectId): JsonResponse
    {
        if ($error = $this->guard($projectId)) {
            return $error;
        }

        if ($intakeError = $this->guardIntakeForPlanning($request, $projectId, 'APPROVE_BASELINE', 'baseline')) {
            return $intakeError;
        }

        $result = $this->workflow->approveBaseline($projectId, $this->auditContext($request));
        $payload = $result['payload'];

        if ($result['ok']) {
            $payload['planningReferences'] = $this->data->planningReferences($projectId);
        }

        return response()->json($payload, $result['status']);
    }

    public function createBaselineRevision(Request $request, string $projectId): JsonResponse
    {
        if ($error = $this->guard($projectId)) {
            return $error;
        }

        if ($intakeError = $this->guardIntakeForPlanning($request, $projectId, 'CREATE_BASELINE_REVISION', 'baseline')) {
            return $intakeError;
        }

        $rawChangeRequestId = $request->input('changeRequestId');
        $rawReason = $request->input('reason');
        $errors = [];

        if ($rawChangeRequestId !== null && ! is_string($rawChangeRequestId)) {
            $errors['changeRequestId'] = 'changeRequestId harus berupa teks UUID v7.';
        } elseif (is_string($rawChangeRequestId) && trim($rawChangeRequestId) !== '' && ! ProjectData::isValidId(trim($rawChangeRequestId))) {
            $errors['changeRequestId'] = 'changeRequestId harus berformat UUID v7.';
        }

        if ($rawReason !== null && ! is_string($rawReason)) {
            $errors['reason'] = 'reason harus berupa teks.';
        } elseif (is_string($rawReason) && strlen(trim($rawReason)) > 65535) {
            $errors['reason'] = 'reason melebihi kapasitas penyimpanan TEXT (maksimal 65.535 byte).';
        }

        $changeRequestId = is_string($rawChangeRequestId) && trim($rawChangeRequestId) !== ''
            ? trim($rawChangeRequestId)
            : null;
        $revisionReason = is_string($rawReason) && trim($rawReason) !== ''
            ? trim($rawReason)
            : null;

        if ($changeRequestId !== null && ! isset($errors['changeRequestId']) && $revisionReason === null && ! isset($errors['reason'])) {
            $errors['reason'] = 'reason wajib diisi ketika changeRequestId disertakan (sumber dari decisionNote E-5).';
        }

        if (! empty($errors)) {
            $this->recordRejectedAudit(
                $request,
                $projectId,
                'CREATE_BASELINE_REVISION',
                'baseline',
                'VALIDATION_ERROR',
                ['invalidFields' => array_keys($errors)]
            );

            return response()->json([
                'code' => 'VALIDATION_ERROR',
                'message' => 'Data revisi baseline tidak valid.',
                'errors' => $errors,
            ], 422);
        }

        $result = $this->workflow->createRevision(
            $projectId,
            $this->auditContext($request),
            $changeRequestId,
            $revisionReason
        );

        return response()->json($result['payload'], $result['status']);
    }

    public function storePlannedDate(Request $request, string $projectId): JsonResponse
    {
        if ($error = $this->guard($projectId)) {
            return $error;
        }

        $rawDate = (string) $request->input('plannedDate', '');
        $result = $this->workflow->savePlannedDate($projectId, $rawDate, $this->auditContext($request));

        return response()->json($result['payload'], $result['status']);
    }

    public function storeProjectPlanDetail(Request $request, string $projectId): JsonResponse
    {
        if ($error = $this->guard($projectId)) {
            return $error;
        }

        $sections = [
            'scopeSection' => $request->input('scopeSection', ''),
            'deliverableSection' => $request->input('deliverableSection', ''),
            'timelineSection' => $request->input('timelineSection', ''),
            'roadmapSection' => $request->input('roadmapSection', ''),
        ];

        $result = $this->workflow->saveProjectPlanDetail($projectId, $sections, $this->auditContext($request));

        return response()->json($result['payload'], $result['status']);
    }

    public function storeTechnicalPlan(Request $request, string $projectId): JsonResponse
    {
        if ($error = $this->guard($projectId)) {
            return $error;
        }

        $estimates = (array) $request->input('estimates', []);
        $result = $this->workflow->saveTechnicalPlan($projectId, $estimates, $this->auditContext($request));

        return response()->json($result['payload'], $result['status']);
    }

    public function storeResourceMatrix(Request $request, string $projectId): JsonResponse
    {
        if ($error = $this->guard($projectId)) {
            return $error;
        }

        $rows = (array) $request->input('rows', []);
        $result = $this->workflow->saveResourceMatrix($projectId, $rows, $this->auditContext($request));

        return response()->json($result['payload'], $result['status']);
    }

    public function storeKickoffAgenda(Request $request, string $projectId): JsonResponse
    {
        if ($error = $this->guard($projectId)) {
            return $error;
        }

        $agendaItems = (array) $request->input('agendaItems', []);
        $materialPoints = (array) $request->input('materialPoints', []);
        $result = $this->workflow->saveKickoffAgenda($projectId, $agendaItems, $materialPoints, $this->auditContext($request));

        return response()->json($result['payload'], $result['status']);
    }

    public function storeMomKickoff(Request $request, string $projectId): JsonResponse
    {
        if ($error = $this->guard($projectId)) {
            return $error;
        }

        $uploadedPath = null;
        if ($request->hasFile('momFile')) {
            $validator = Validator::make($request->all(), [
                'momFile' => ['file', 'max:10240', 'mimes:pdf,doc,docx,png,jpg,jpeg'],
            ], [
                'momFile.file' => 'Lampiran MoM harus berupa berkas yang valid.',
                'momFile.max' => 'Ukuran berkas MoM maksimal 10 MB.',
                'momFile.mimes' => 'Format berkas MoM harus PDF, DOC, DOCX, PNG, atau JPG.',
            ]);

            if ($validator->fails()) {
                $firstError = $validator->errors()->first('momFile') ?: 'Berkas MoM tidak valid.';
                $this->recordRejectedAudit(
                    $request,
                    $projectId,
                    'SAVE_MOM',
                    'kickoff',
                    'VALIDATION_ERROR',
                    ['invalidFields' => ['momFile']]
                );

                return response()->json([
                    'code' => 'VALIDATION_ERROR',
                    'message' => $firstError,
                    'errors' => ['momFile' => $firstError],
                ], 422);
            }

            $file = $request->file('momFile');
            $origBase = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'mom-kickoff';
            $allowedExtensions = ['pdf', 'doc', 'docx', 'png', 'jpg', 'jpeg'];
            $guessedExt = strtolower((string) ($file->extension() ?: ''));
            $ext = in_array($guessedExt, $allowedExtensions, true) ? $guessedExt : 'pdf';
            $storedName = $origBase.'-'.now('Asia/Jakarta')->format('YmdHis').'.'.$ext;
            $attachment = (string) $file->storeAs("mom-attachments/{$projectId}", $storedName, 'public');
            $uploadedPath = $attachment !== '' ? $attachment : null;
        } else {
            $attachment = (string) $request->input('momAttachment', '');
        }

        $rawApprovals = $request->input('approvals', []);
        if (is_string($rawApprovals)) {
            $decoded = json_decode($rawApprovals, true);
            $approvals = is_array($decoded) ? $decoded : [];
        } else {
            $approvals = (array) $rawApprovals;
        }

        $complete = $request->boolean('completeKickoff', false);

        $result = $this->workflow->saveMomKickoff($projectId, $attachment, $approvals, $complete, $this->auditContext($request));
        $payload = $result['payload'];
        if ($result['ok']) {
            $payload['executionReadiness'] = $this->data->executionReadiness($projectId);
        } elseif ($uploadedPath !== null) {
            Storage::disk('public')->delete($uploadedPath);
        }

        return response()->json($payload, $result['status']);
    }

    private function resolveForwardToken(Request $request): ?string
    {
        $bearer = trim((string) ($request->bearerToken() ?? ''));
        if ($bearer !== '') {
            return $bearer;
        }

        $sessionJwt = $request->hasSession() ? trim((string) $request->session()->get('f1.jwt', '')) : '';

        return $sessionJwt !== '' ? $sessionJwt : null;
    }

    private function guardIntakeForPlanning(
        Request $request,
        string $projectId,
        string $action,
        string $entityType
    ): ?JsonResponse {
        $correlationId = trim((string) $request->attributes->get('correlation_id', ''));
        $intake = $this->workflow->checkIntakeForPlanning(
            $projectId,
            $this->resolveForwardToken($request),
            $correlationId !== '' ? $correlationId : null
        );

        if ($intake['allowed']) {
            return null;
        }

        $this->recordRejectedAudit(
            $request,
            $projectId,
            $action,
            $entityType,
            (string) $intake['code'],
            [
                'intakeStatus' => $intake['intakeStatus'],
                'active' => $intake['active'],
                'allowedStatuses' => $intake['allowedStatuses'],
            ]
        );

        $body = [
            'code' => $intake['code'],
            'message' => $intake['message'],
        ];

        if ($intake['statusCode'] === 422) {
            $body['intakeStatus'] = $intake['intakeStatus'];
            $body['active'] = $intake['active'];
            $body['allowedStatuses'] = $intake['allowedStatuses'];
        }

        return response()->json($body, $intake['statusCode']);
    }

    private function hasPermission(Request $request, string $permission): bool
    {
        $role = (string) $request->attributes->get('actor_role', config('services.auth.mock_role', 'PM'));
        $allowed = config('e3_access.permissions', [])[$permission] ?? [];

        return in_array($role, $allowed, true);
    }

    private function resolveWebProjectId(Request $request): string
    {
        if (! $request->query->has('projectId')) {
            return ProjectWorkflowService::DEFAULT_PROJECT_ID;
        }

        $raw = $request->query('projectId');
        if (is_string($raw)) {
            $candidate = trim($raw);
            if ($candidate === '') {
                return ProjectWorkflowService::DEFAULT_PROJECT_ID;
            }
            if (ProjectData::isValidId($candidate)) {
                $this->ensureWebProjectAvailableFromD1($request, $candidate);

                return $candidate;
            }
            $displayValue = $candidate;
        } else {
            $displayValue = '(format parameter bukan teks)';
        }

        [$activeMenu, $breadcrumb] = $this->webRouteMeta($request);

        throw new HttpResponseException(
            response()->view('projects.invalid-project-id', [
                'activeMenu' => $activeMenu,
                'breadcrumb' => $breadcrumb,
                'breadcrumbSeparator' => '/',
                'breadcrumbActiveStyle' => 'solid',
                'invalidProjectId' => $displayValue,
                'cleanUrl' => url()->current(),
            ], 400)->withHeaders([
                'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
                'Pragma' => 'no-cache',
                'Expires' => '0',
            ])
        );
    }

    /**
     * ISS-07: Saat halaman web membuka projectId UUID v7 valid yang belum ada di DB E-3,
     * cek ke D-1 (saat mode real) dan daftarkan otomatis bila status diizinkan & peran adalah PM.
     */
    private function ensureWebProjectAvailableFromD1(Request $request, string $projectId): void
    {
        if (! $this->d1->isReal() || $this->data->exists($projectId)) {
            return;
        }

        $forwardToken = $this->resolveForwardToken($request);
        $correlationId = trim((string) $request->attributes->get('correlation_id', ''));
        if ($correlationId === '') {
            $correlationId = Str::uuid7()->toString();
            $request->attributes->set('correlation_id', $correlationId);
        }

        $d1 = $this->d1->find($projectId, $forwardToken, $correlationId);
        $request->attributes->set('d1_resolved_project', [
            'projectId' => $projectId,
            'result' => $d1,
        ]);

        // D-1 mengembalikan 404: biarkan alur existing menangani PROJECT_NOT_FOUND
        if (! $d1['ok'] && (($d1['status'] ?? null) === 404 || ($d1['code'] ?? null) === 'PROJECT_NOT_FOUND')) {
            return;
        }

        [$activeMenu, $breadcrumb] = $this->webRouteMeta($request);

        // D-1 tidak terjangkau atau error selain 404: tampilkan pesan khusus (bukan 404)
        if (! $d1['ok']) {
            throw new HttpResponseException(
                response()->view('projects.project-unavailable', [
                    'activeMenu' => $activeMenu,
                    'breadcrumb' => $breadcrumb,
                    'breadcrumbSeparator' => '/',
                    'breadcrumbActiveStyle' => 'solid',
                    'httpStatus' => 503,
                    'badgeCode' => $d1['code'] ?? 'D1_UNREACHABLE',
                    'heading' => 'D-1 tidak dapat dihubungi',
                    'reasonMessage' => 'Data proyek belum ada di E-3 dan layanan D-1 tidak dapat dihubungi untuk memverifikasi proyek ini. Coba lagi saat layanan D-1 tersedia.',
                    'projectMeta' => ['projectId' => $projectId],
                    'cleanUrl' => url()->current(),
                ], 503)
            );
        }

        $d1Project = $d1['project'] ?? [];
        $intake = $this->workflow->evaluateIntakeStatus($d1);
        $status = $intake['intakeStatus'] ?? (is_string($d1Project['status'] ?? null) ? trim($d1Project['status']) : null);
        $statusLabel = $status !== null && $status !== '' ? $status : 'tidak diketahui';

        if (! $intake['allowed']) {
            throw new HttpResponseException(
                response()->view('projects.project-unavailable', [
                    'activeMenu' => $activeMenu,
                    'breadcrumb' => $breadcrumb,
                    'breadcrumbSeparator' => '/',
                    'breadcrumbActiveStyle' => 'solid',
                    'httpStatus' => 422,
                    'badgeCode' => $intake['code'] ?? 'PROJECT_NOT_READY_FOR_PLANNING',
                    'heading' => 'Proyek belum siap direncanakan',
                    'reasonMessage' => $intake['message'] ?? ('Proyek tidak didaftarkan ke E-3 karena status intake D-1 saat ini '.$statusLabel.'.'),
                    'projectMeta' => [
                        'projectId' => $projectId,
                        'projectName' => $d1Project['projectName'] ?? null,
                        'status' => $statusLabel,
                    ],
                    'cleanUrl' => url()->current(),
                ], 422)
            );
        }

        $actorRole = strtoupper((string) $request->attributes->get('actor_role', config('services.auth.mock_role', 'PM')));
        if ($actorRole !== 'PM') {
            throw new HttpResponseException(
                response()->view('projects.project-unavailable', [
                    'activeMenu' => $activeMenu,
                    'breadcrumb' => $breadcrumb,
                    'breadcrumbSeparator' => '/',
                    'breadcrumbActiveStyle' => 'solid',
                    'httpStatus' => 200,
                    'badgeCode' => 'PROJECT_NOT_PLANNED',
                    'heading' => 'Proyek belum direncanakan',
                    'reasonMessage' => 'Proyek ditemukan di D-1 tetapi belum direncanakan di E-3. Minta Project Manager membuka proyek ini untuk mendaftarkan dan memulai perencanaan.',
                    'projectMeta' => [
                        'projectId' => $projectId,
                        'projectName' => $d1Project['projectName'] ?? null,
                        'status' => $statusLabel,
                    ],
                    'cleanUrl' => url()->current(),
                ], 200)
            );
        }

        $this->workflow->registerProjectFromD1($d1Project, $this->auditContext($request));
    }

    /** @return array{0: string, 1: string} */
    private function webRouteMeta(Request $request): array
    {
        $routeName = (string) ($request->route()?->getName() ?? '');

        return match ($routeName) {
            'projects.initial-analysis' => ['initial-analysis', 'Analisis Awal'],
            'projects.baseline-setup' => ['baseline-setup', 'Penyusunan Baseline Proyek'],
            'projects.planned-date' => ['planned-date', 'Penentuan Tanggal Rencana'],
            'projects.baseline-review' => ['baseline-review', 'Peninjauan & Persetujuan Baseline'],
            'projects.technical-plan' => ['technical-plan', 'Technical Plan'],
            'projects.resource-matrix' => ['resource-matrix', 'Resource Matrix'],
            'projects.raci-matrix' => ['raci-matrix', 'Matriks RACI'],
            'projects.kickoff-agenda' => ['kickoff-agenda', 'Agenda Kickoff'],
            'projects.mom-kickoff' => ['mom-kickoff', 'MoM Kickoff'],
            'projects.audit-log' => ['audit-log', 'Log Audit'],
            default => ['overview', 'Ringkasan Data'],
        };
    }

    private function queryString(Request $request, string $key): string
    {
        $val = $request->query($key);

        return is_string($val) ? $val : '';
    }

    /** @return array{id: string, role: string, name: string|null} */
    private function resolveActor(Request $request): array
    {
        if (config('services.f1.mode') === 'real') {
            $f1 = $request->attributes->get('f1_account');
            if (is_array($f1)) {
                $accountId = (string) ($f1['accountId'] ?? '');
                if (! Str::isUuid($accountId)) {
                    throw new HttpResponseException(response()->json([
                        'code' => 'INVALID_TOKEN_CLAIMS',
                        'message' => 'Klaim accountId pada token F-1 tidak valid (wajib UUID).',
                    ], 401));
                }

                $rawName = $f1['name'] ?? $f1['username'] ?? ($request->hasSession() ? $request->session()->get('f1.name') : null);
                $actorName = is_string($rawName) && trim($rawName) !== '' ? trim($rawName) : null;

                return [
                    'id' => $accountId,
                    'role' => (string) ($f1['roleCode'] ?? 'UNKNOWN'),
                    'name' => $actorName,
                ];
            }

            throw new HttpResponseException(response()->json([
                'code' => 'UNAUTHENTICATED',
                'message' => 'Identitas akun F-1 tidak ditemukan pada permintaan.',
            ], 401));
        }

        return [
            'id' => ProjectWorkflowService::DEFAULT_PM_USER_ID,
            'role' => (string) $request->attributes->get('actor_role', config('services.auth.mock_role', 'PM')),
            'name' => null,
        ];
    }

    private function recordRejectedAudit(
        Request $request,
        string $projectId,
        string $action,
        string $entityType,
        string $reason,
        ?array $details = null
    ): void {
        $context = $this->auditContext($request);
        $this->auditLogger->record([
            'actor_id' => $context['actor_id'],
            'actor_role' => $context['actor_role'],
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => null,
            'project_id' => $projectId,
            'result' => 'DITOLAK',
            'reason' => $reason,
            'before' => null,
            'after' => $details,
            'correlation_id' => $context['correlation_id'],
            'request_method' => $context['request_method'],
            'request_path' => $context['request_path'],
        ]);
    }

    /** @return array<string, string|null> */
    private function auditContext(Request $request): array
    {
        $actor = $this->resolveActor($request);

        return [
            'actor_id' => $actor['id'],
            'actor_role' => $actor['role'],
            'actor_name' => $actor['name'] ?? null,
            'correlation_id' => ((string) $request->attributes->get('correlation_id', '')) ?: Str::uuid7()->toString(),
            'request_method' => $request->method(),
            'request_path' => '/'.$request->path(),
        ];
    }
}
