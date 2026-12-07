<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Baseline;
use App\Services\ProjectData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IntegrationContractAndFixesTest extends TestCase
{
    use RefreshDatabase;

    private const READY_PROJECT_ID = '01924b1e-7f32-7a81-9b12-45e8a1234567';

    private const DRAFT_PROJECT_ID = '01924b1e-7f32-7a81-9b12-45e8a1234568';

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
                'version' => '0.5.1',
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

        $revResponse = $this->postJson('/api/v1/projects/'.self::READY_PROJECT_ID.'/baselines/revisions', [
            'changeRequestId' => 'CR-2026-009',
            'reason' => 'Penambahan modul audit eksternal',
        ], $this->authHeaders('corr-rev-meta-03'))
            ->assertCreated()
            ->assertJsonPath('baseline.version', 3)
            ->assertJsonPath('baseline.changeRequestId', 'CR-2026-009')
            ->assertJsonPath('baseline.revisionReason', 'Penambahan modul audit eksternal')
            ->assertJsonPath('changeRequestId', 'CR-2026-009')
            ->assertJsonPath('reason', 'Penambahan modul audit eksternal');

        $v3 = Baseline::where('baseline_id', $revResponse->json('baseline.baselineId'))->firstOrFail();
        $this->assertSame('CR-2026-009', $v3->change_request_id);
        $this->assertSame('Penambahan modul audit eksternal', $v3->revision_reason);

        $logs = $this->getJson('/api/v1/projects/'.self::READY_PROJECT_ID.'/audit-logs?action=CREATE_BASELINE_REVISION&limit=1', $this->authHeaders())
            ->assertOk();

        $this->assertSame('CR-2026-009', $logs->json('auditLogs.0.after.changeRequestId'));
        $this->assertSame('Penambahan modul audit eksternal', $logs->json('auditLogs.0.after.reason'));

        $this->get('/projects/audit-log?projectId='.self::READY_PROJECT_ID)
            ->assertOk()
            ->assertSee('CR: CR-2026-009', false)
            ->assertSee('Alasan: Penambahan modul audit eksternal', false);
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
}
