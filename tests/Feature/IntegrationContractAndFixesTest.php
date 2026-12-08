<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Baseline;
use App\Models\Project;
use App\Services\ProjectData;
use App\Services\ProjectWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class IntegrationContractAndFixesTest extends TestCase
{
    use RefreshDatabase;

    private const READY_PROJECT_ID = '01924b1e-7f32-7a81-9b12-45e8a1234567';

    private const DRAFT_PROJECT_ID = '01924b1e-7f32-7a81-9b12-45e8a1234002';

    private const LEGACY_REMOVED_PROJECT_ID = '01924b1e-7f32-7a81-9b12-45e8a1234568';

    private const SAMPLE_CR_UUID_V7 = '01a250c7-3a67-7053-b227-8c644a62473f';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function authHeaders(string $corrId = ''): array
    {
        $headers = ['Authorization' => 'Bearer mock-token'];
        if ($corrId !== '') {
            $headers['X-Request-Id'] = $corrId;
        }

        return $headers;
    }

    public function test_health_endpoint_is_public_and_returns_current_version_with_request_id(): void
    {
        $response = $this->getJson('/api/health', ['X-Request-Id' => 'corr-health-01'])
            ->assertOk()
            ->assertHeader('X-Request-Id', 'corr-health-01')
            ->assertExactJson([
                'status' => 'ok',
                'service' => 'e3-project-baseline',
                'version' => '0.5.2',
            ]);

        $this->assertNotEmpty($response->headers->get('X-Request-Id'));
    }

    public function test_bug06_ui_seed_and_overview_sample_ids_are_uuid_v7(): void
    {
        $seed = json_decode((string) file_get_contents(base_path('data/ui_seed.json')), true, 512, JSON_THROW_ON_ERROR);

        $this->assertMatchesRegularExpression(ProjectData::UUID_V7, $seed['initialAnalysis']['analysisId']);
        $this->assertMatchesRegularExpression(ProjectData::UUID_V7, $seed['baseline']['baselineId']);
        $this->assertMatchesRegularExpression(ProjectData::UUID_V7, $seed['projectPlan']['planId']);

        foreach ($seed['initialAnalysisSamples'] as $sample) {
            $this->assertMatchesRegularExpression(ProjectData::UUID_V7, $sample['analysisId']);
        }

        $overview = $this->getJson('/api/v1/projects/'.self::READY_PROJECT_ID.'/overview', $this->authHeaders())
            ->assertOk();

        $samples = $overview->json('state.initialAnalysisSamples');
        $this->assertIsArray($samples);
        $this->assertNotEmpty($samples);

        foreach ($samples as $sample) {
            $this->assertMatchesRegularExpression(ProjectData::UUID_V7, $sample['analysisId']);
        }
    }

    public function test_bug10_baseline_setup_page_shows_locked_status_and_feedback_container(): void
    {
        $approvedHtml = $this->get('/projects/baseline-setup?projectId='.self::READY_PROJECT_ID)
            ->assertOk()
            ->assertSee('id="baselineLockedBanner"', false)
            ->assertSee('Disetujui (APPROVED)', false)
            ->assertSee('sudah disetujui dan terkunci. Buat revisi untuk mengubah.', false)
            ->assertSee('Buat Revisi di Peninjauan Baseline', false)
            ->assertSee('BASELINE_LOCKED', false)
            ->assertSee('/projects/baseline-review', false)
            ->getContent();

        $this->assertMatchesRegularExpression('/id="baselineSetupFeedback"\s+class="mt-5\b/', $approvedHtml);
        $this->assertMatchesRegularExpression('/id="btnSaveBaseline"[^>]*\sdisabled(?=[\s>])/', $approvedHtml);
        $this->assertMatchesRegularExpression('/id="btnSaveDraft"[^>]*\sdisabled(?=[\s>])/', $approvedHtml);
        $this->assertMatchesRegularExpression('/id="btnResetBaseline"[^>]*\sdisabled(?=[\s>])/', $approvedHtml);
        $this->assertMatchesRegularExpression('/id="btnAddScopeRow"[^>]*\sdisabled(?=[\s>])/', $approvedHtml);

        $draftHtml = $this->get('/projects/baseline-setup?projectId='.self::DRAFT_PROJECT_ID)
            ->assertOk()
            ->assertDontSee('id="baselineLockedBanner"', false)
            ->assertSee('id="baselineSetupFeedback" class="hidden', false)
            ->getContent();

        $this->assertDoesNotMatchRegularExpression('/id="btnSaveBaseline"[^>]*\sdisabled(?=[\s>])/', $draftHtml);
    }

    public function test_bug_int04_execution_readiness_returns_latest_approved_baseline_only(): void
    {
        $approvedV1 = Baseline::where('project_id', self::READY_PROJECT_ID)
            ->where('status', 'APPROVED')
            ->orderByDesc('version')
            ->firstOrFail();

        $this->getJson('/api/v1/projects/'.self::READY_PROJECT_ID.'/execution-readiness', $this->authHeaders())
            ->assertOk()
            ->assertJsonPath('baselineId', (string) $approvedV1->baseline_id)
            ->assertJsonPath('baselineVersion', 1);

        // Membuat revisi DRAFT v2 tidak boleh membocorkan v2 ke execution-readiness
        $this->postJson('/api/v1/projects/'.self::READY_PROJECT_ID.'/baselines/revisions', [], $this->authHeaders())
            ->assertCreated();

        $this->getJson('/api/v1/projects/'.self::READY_PROJECT_ID.'/execution-readiness', $this->authHeaders())
            ->assertOk()
            ->assertJsonPath('baselineId', (string) $approvedV1->baseline_id)
            ->assertJsonPath('baselineVersion', 1);

        // Proyek yang baru memiliki baseline DRAFT mengembalikan null
        $this->getJson('/api/v1/projects/'.self::DRAFT_PROJECT_ID.'/execution-readiness', $this->authHeaders())
            ->assertOk()
            ->assertJsonPath('baselineId', null)
            ->assertJsonPath('baselineVersion', null);
    }

    public function test_bug_int05_create_revision_persists_metadata_to_db_and_audit_log_ui(): void
    {
        // Body kosong tetap valid (kompatibel mundur) -> buat v2 DRAFT
        $this->postJson('/api/v1/projects/'.self::READY_PROJECT_ID.'/baselines/revisions', [], $this->authHeaders())
            ->assertCreated()
            ->assertJsonPath('baseline.version', 2)
            ->assertJsonPath('baseline.changeRequestId', null)
            ->assertJsonPath('baseline.revisionReason', null)
            ->assertJsonPath('changeRequestId', null)
            ->assertJsonPath('reason', null);

        // Setujui v2 agar dapat membuat revisi v3 dengan payload changeRequestId & reason
        $this->postJson('/api/v1/projects/'.self::READY_PROJECT_ID.'/baselines/approve', [], $this->authHeaders())
            ->assertOk();

        $longReason = str_repeat('Penyesuaian lingkup dari E-5. ', 100); // > 2500 karakter (> batas lama 1000)

        $revResponse = $this->postJson('/api/v1/projects/'.self::READY_PROJECT_ID.'/baselines/revisions', [
            'changeRequestId' => self::SAMPLE_CR_UUID_V7,
            'reason' => $longReason,
        ], $this->authHeaders('corr-rev-meta-03'))
            ->assertCreated()
            ->assertJsonPath('baseline.version', 3)
            ->assertJsonPath('baseline.changeRequestId', self::SAMPLE_CR_UUID_V7)
            ->assertJsonPath('baseline.revisionReason', trim($longReason))
            ->assertJsonPath('changeRequestId', self::SAMPLE_CR_UUID_V7)
            ->assertJsonPath('reason', trim($longReason));

        $v3 = Baseline::where('baseline_id', $revResponse->json('baseline.baselineId'))->firstOrFail();
        $this->assertSame(self::SAMPLE_CR_UUID_V7, $v3->change_request_id);
        $this->assertSame(trim($longReason), $v3->revision_reason);

        $logs = $this->getJson('/api/v1/projects/'.self::READY_PROJECT_ID.'/audit-logs?action=CREATE_BASELINE_REVISION&limit=1', $this->authHeaders())
            ->assertOk();

        $this->assertSame(self::SAMPLE_CR_UUID_V7, $logs->json('auditLogs.0.after.changeRequestId'));
        $this->assertSame(trim($longReason), $logs->json('auditLogs.0.after.reason'));

        $this->get('/projects/audit-log?projectId='.self::READY_PROJECT_ID)
            ->assertOk()
            ->assertSee('CR: '.self::SAMPLE_CR_UUID_V7, false)
            ->assertSee('Alasan: '.trim($longReason), false);
    }

    public function test_d1_seeder_alignment_and_cr_uuid_v7_validation_rules(): void
    {
        // Proyek 1 sesuai D-1 (canonicalCode 202601) & Proyek 2 (4002)
        $this->getJson('/api/v1/projects/'.self::READY_PROJECT_ID.'/overview', $this->authHeaders())
            ->assertOk()
            ->assertJsonPath('state.project.canonicalCode', '202601')
            ->assertJsonPath('state.project.projectName', 'Implementasi Sistem ERP Cloud Phase 1');

        $this->getJson('/api/v1/projects/'.self::DRAFT_PROJECT_ID.'/overview', $this->authHeaders())
            ->assertOk()
            ->assertJsonPath('state.project.projectName', 'Integrasi Sistem Gudang & Otomasi Logistik');

        // ID lama 4568 mengembalikan 404 PROJECT_NOT_FOUND untuk pengujian integrasi
        $this->getJson('/api/v1/projects/'.self::LEGACY_REMOVED_PROJECT_ID.'/execution-readiness', $this->authHeaders())
            ->assertNotFound()
            ->assertJsonPath('code', 'PROJECT_NOT_FOUND');
        $this->getJson('/api/v1/projects/'.self::LEGACY_REMOVED_PROJECT_ID.'/planning-references', $this->authHeaders())
            ->assertNotFound()
            ->assertJsonPath('code', 'PROJECT_NOT_FOUND');

        $url = '/api/v1/projects/'.self::READY_PROJECT_ID.'/baselines/revisions';

        // Non-UUID v7 ditolak 422 VALIDATION_ERROR
        $this->postJson($url, [
            'changeRequestId' => 'CR-2026-009',
            'reason' => 'Alasan valid',
        ], $this->authHeaders())->assertStatus(422)->assertJsonPath('code', 'VALIDATION_ERROR')->assertJsonStructure(['errors' => ['changeRequestId']]);

        // UUID v7 tanpa reason wajib ditolak 422 VALIDATION_ERROR
        $this->postJson($url, [
            'changeRequestId' => self::SAMPLE_CR_UUID_V7,
            'reason' => '   ',
        ], $this->authHeaders())->assertStatus(422)->assertJsonPath('code', 'VALIDATION_ERROR')->assertJsonStructure(['errors' => ['reason']]);

        // reason melebihi kapasitas TEXT (65535 byte) ditolak 422
        $this->postJson($url, [
            'changeRequestId' => self::SAMPLE_CR_UUID_V7,
            'reason' => str_repeat('A', 65536),
        ], $this->authHeaders())->assertStatus(422)->assertJsonPath('code', 'VALIDATION_ERROR')->assertJsonStructure(['errors' => ['reason']]);
    }

    public function test_audit_logs_capture_422_rejections_and_403_access_denied_with_filters(): void
    {
        $url = '/api/v1/projects/'.self::READY_PROJECT_ID;

        // 1. 422 VALIDATION_ERROR pada initial-analysis
        $this->postJson($url.'/initial-analysis', [
            'projectNeed' => '',
            'projectCondition' => '',
        ], $this->authHeaders('corr-422-init'))->assertStatus(422);

        $initLog = AuditLog::where('correlation_id', 'corr-422-init')->first();
        $this->assertNotNull($initLog);
        $this->assertSame('SAVE_INITIAL_ANALYSIS', $initLog->action);
        $this->assertSame('DITOLAK', $initLog->result);
        $this->assertSame('VALIDATION_ERROR', $initLog->reason);

        // 2. 422 VALIDATION_ERROR pada baselines/revisions
        $this->postJson($url.'/baselines/revisions', [
            'changeRequestId' => str_repeat('X', 101),
            'reason' => ['bukan-teks'],
        ], $this->authHeaders('corr-422-rev'))
            ->assertStatus(422)
            ->assertJsonPath('code', 'VALIDATION_ERROR')
            ->assertJsonStructure(['code', 'message', 'errors' => ['changeRequestId', 'reason']]);

        $revRejectLog = AuditLog::where('correlation_id', 'corr-422-rev')->first();
        $this->assertNotNull($revRejectLog);
        $this->assertSame('CREATE_BASELINE_REVISION', $revRejectLog->action);
        $this->assertSame('DITOLAK', $revRejectLog->result);
        $this->assertSame('VALIDATION_ERROR', $revRejectLog->reason);

        // 3. 422 INVALID_PLANNED_DATE pada planned-date
        $this->postJson($url.'/planned-date', [
            'plannedDate' => 'bukan-tanggal',
        ], $this->authHeaders('corr-422-date'))
            ->assertStatus(422)
            ->assertJsonPath('code', 'INVALID_PLANNED_DATE');

        $dateLog = AuditLog::where('correlation_id', 'corr-422-date')->first();
        $this->assertNotNull($dateLog);
        $this->assertSame('SAVE_PLANNED_DATE', $dateLog->action);
        $this->assertSame('DITOLAK', $dateLog->result);
        $this->assertSame('INVALID_PLANNED_DATE', $dateLog->reason);

        // 4. 403 FORBIDDEN (ACCESS_DENIED) untuk peran TW yang tidak berizin menulis baseline
        config(['services.auth.mock_role' => 'TW']);
        $this->postJson($url.'/baselines', [
            'matrices' => ['scope' => [['module' => 'MOD-TW', 'picRole' => 'TW']]],
        ], $this->authHeaders('corr-403-tw'))->assertStatus(403);

        // Kembalikan ke PM untuk query audit-logs dengan filter actorRole & correlationId
        config(['services.auth.mock_role' => 'PM']);
        $filtered = $this->getJson($url.'/audit-logs?actorRole=TW&correlationId=corr-403-tw', $this->authHeaders())
            ->assertOk()
            ->assertJsonPath('count', 1);

        $this->assertSame('ACCESS_DENIED', $filtered->json('auditLogs.0.action'));
        $this->assertSame('DITOLAK', $filtered->json('auditLogs.0.result'));
        $this->assertSame('FORBIDDEN', $filtered->json('auditLogs.0.reason'));
        $this->assertSame('authorization', $filtered->json('auditLogs.0.entityType'));
        $this->assertSame('TW', $filtered->json('auditLogs.0.actorRole'));
    }

    public function test_seeded_pm_account_id_and_default_actor_align_with_f1_active_pm(): void
    {
        $f1ActivePmAccountId = '01929b4a-e567-73bb-8c78-6a7b8c9d0e14';
        $f2ActivePmEmployeeId = '01929b4a-5f10-7a22-9d44-3c8f1b2e7a98';

        $this->assertSame($f1ActivePmAccountId, ProjectWorkflowService::DEFAULT_PM_USER_ID);

        $readyProject = Project::findOrFail(self::READY_PROJECT_ID);
        $draftProject = Project::findOrFail(self::DRAFT_PROJECT_ID);
        $this->assertSame($f1ActivePmAccountId, $readyProject->pm_user_id);
        $this->assertSame($f2ActivePmEmployeeId, $readyProject->pm_employee_id);
        $this->assertSame($f1ActivePmAccountId, $draftProject->pm_user_id);
        $this->assertSame($f2ActivePmEmployeeId, $draftProject->pm_employee_id);

        $uiSeed = json_decode((string) file_get_contents(base_path('data/ui_seed.json')), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame($f1ActivePmAccountId, $uiSeed['project']['pmUserId'] ?? null);
        $this->assertSame($f2ActivePmEmployeeId, $uiSeed['project']['pmEmployeeId'] ?? null);

        $catalogById = collect($uiSeed['projectsCatalog'] ?? [])->keyBy('projectId');
        $this->assertSame($f1ActivePmAccountId, $catalogById->get(self::READY_PROJECT_ID)['pmUserId'] ?? null);
        $this->assertSame($f2ActivePmEmployeeId, $catalogById->get(self::READY_PROJECT_ID)['pmEmployeeId'] ?? null);
        $this->assertSame($f1ActivePmAccountId, $catalogById->get(self::DRAFT_PROJECT_ID)['pmUserId'] ?? null);
        $this->assertSame($f2ActivePmEmployeeId, $catalogById->get(self::DRAFT_PROJECT_ID)['pmEmployeeId'] ?? null);

        $approvedBaseline = Baseline::where('project_id', self::READY_PROJECT_ID)
            ->where('version', 1)
            ->firstOrFail();
        $this->assertSame($f1ActivePmAccountId, $approvedBaseline->created_by);
        $this->assertSame($f1ActivePmAccountId, $approvedBaseline->approved_by);
    }

    public function test_overview_uses_official_d1_pm_employee_id_when_d1_and_f2_are_in_real_mode(): void
    {
        $officialD1PmEmployeeId = '01929b4a-5f10-7a22-9d44-3c8f1b2e7a01';
        $seededPmEmployeeId = '01929b4a-5f10-7a22-9d44-3c8f1b2e7a98';

        config([
            'services.d1.mode' => 'real',
            'services.d1.base_url' => 'http://d1.test/api/v1',
            'services.f2.mode' => 'real',
            'services.f2.base_url' => 'http://f2.test/api/v1',
        ]);

        Http::fake([
            'd1.test/api/v1/projects/*' => Http::response([
                'projectId' => self::READY_PROJECT_ID,
                'canonicalCode' => '202601',
                'projectName' => 'Implementasi Sistem ERP Cloud Phase 1',
                'clientName' => 'PT Fikri Solusi Mandiri',
                'pmEmployeeId' => $officialD1PmEmployeeId,
                'pmName' => 'Haekal Khadafy',
                'status' => 'REGISTERED',
                'active' => true,
            ], 200),
            'f2.test/api/v1/referensi/sdm/*' => Http::response([
                'employeeId' => $officialD1PmEmployeeId,
                'nomorPegawai' => 'SDM-2026-001',
                'namaLengkap' => 'Sandy Walsh',
                'namaJabatan' => 'Project Manager',
                'statusKerja' => 'karyawan',
            ], 200),
        ]);

        $this->get('/projects/overview?projectId='.self::READY_PROJECT_ID)
            ->assertOk()
            ->assertSee('Sandy Walsh')
            ->assertSee('Project Manager')
            ->assertDontSee($seededPmEmployeeId);

        Http::assertSent(fn ($request) => $request->url() === 'http://f2.test/api/v1/referensi/sdm/'.$officialD1PmEmployeeId);
        Http::assertNotSent(fn ($request) => str_contains($request->url(), $seededPmEmployeeId));
    }
}
