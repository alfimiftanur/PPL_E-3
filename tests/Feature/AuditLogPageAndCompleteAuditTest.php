<?php

namespace Tests\Feature;

use App\Http\Controllers\ProjectWorkflowController;
use App\Models\AuditLog;
use App\Models\Baseline;
use App\Models\BaselineMatrixRow;
use App\Models\Kickoff;
use App\Models\MomKickoff;
use App\Models\ProjectPlan;
use App\Services\AuditLogger;
use App\Services\ProjectWorkflowService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class AuditLogPageAndCompleteAuditTest extends TestCase
{
    use RefreshDatabase;

    private const APPROVED_PROJECT_ID = '01924b1e-7f32-7a81-9b12-45e8a1234567';

    private const DRAFT_PROJECT_ID = '01924b1e-7f32-7a81-9b12-45e8a1234002';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function authHeaders(string $corrId = 'corr-audit-test'): array
    {
        return [
            'Authorization' => 'Bearer mock-token',
            'X-Request-Id' => $corrId,
        ];
    }

    public function test_audit_log_page_is_accessible_for_pm_admin_coo_cto_and_forbidden_for_other_roles(): void
    {
        foreach (['PM', 'ADMIN', 'COO', 'CTO'] as $role) {
            config(['services.auth.mock_role' => $role]);

            $this->get('/projects/audit-log')
                ->assertOk()
                ->assertSee('Log Audit Aktivitas Proyek')
                ->assertSee('Log Audit')
                ->assertSee('Mode Baca Saja');
        }

        foreach (['TL', 'AM', 'CEO', 'CFO', 'TW', 'EMPLOYEE', 'SPECIALIST'] as $role) {
            config(['services.auth.mock_role' => $role]);

            $this->get('/projects/audit-log')->assertStatus(403);
            $this->get('/projects/raci-matrix')
                ->assertOk()
                ->assertDontSee('href="'.route('projects.audit-log').'"', false);
        }
    }

    public function test_audit_log_page_filters_by_action_result_and_empty_date_range(): void
    {
        config(['services.auth.mock_role' => 'PM']);
        $url = '/api/v1/projects/'.self::APPROVED_PROJECT_ID;

        // Buat 1 entri DITOLAK dan 1 entri BERHASIL
        $this->postJson($url.'/baselines', [
            'matrices' => ['scope' => [['module' => 'X', 'picRole' => 'TL']]],
        ], $this->authHeaders('corr-ui-reject-01'))->assertStatus(409);

        $this->postJson($url.'/baselines/revisions', [], $this->authHeaders('corr-ui-rev-01'))->assertStatus(201);

        // Filter result=DITOLAK -> hanya menampilkan yang ditolak
        $this->get('/projects/audit-log?result=DITOLAK')
            ->assertOk()
            ->assertSee('Simpan baseline')
            ->assertSee('Baseline sudah dikunci (disetujui), tidak bisa diubah')
            ->assertSee('corr-ui-reject-01')
            ->assertDontSee('corr-ui-rev-01');

        // Filter rentang tanggal kosong -> pesan kosong
        $this->get('/projects/audit-log?from=2020-01-01&to=2020-01-02')
            ->assertOk()
            ->assertSee('Belum ada entri log untuk filter ini.');
    }

    public function test_mom_and_complete_kickoff_write_audit_logs_and_rollback_on_failure(): void
    {
        config(['services.auth.mock_role' => 'PM']);
        $url = '/api/v1/projects/'.self::APPROVED_PROJECT_ID;
        $mom = MomKickoff::where('kickoff_id', Kickoff::where('project_id', self::APPROVED_PROJECT_ID)->value('kickoff_id'))->firstOrFail();
        $mom->update(['status' => 'IN_PROGRESS', 'completed_at' => null]);

        $beforeCount = AuditLog::count();

        // 1. SAVE_MOM (completeKickoff=false) -> tepat 1 entri BERHASIL
        $this->postJson($url.'/mom-kickoff', [
            'momAttachment' => 'MoM_Draft_Audit.pdf',
            'approvals' => [
                ['participantName' => 'Project Manager', 'participantRole' => 'PM', 'isApproved' => true],
                ['participantName' => 'Tech Lead', 'participantRole' => 'TL', 'isApproved' => false],
            ],
            'completeKickoff' => false,
        ], $this->authHeaders('corr-mom-draft'))->assertOk();

        $this->assertSame($beforeCount + 1, AuditLog::count());
        $draftLog = AuditLog::orderByDesc('occurred_at')->orderByDesc('event_id')->firstOrFail();
        $this->assertSame('SAVE_MOM', $draftLog->action);
        $this->assertSame('kickoff', $draftLog->entity_type);
        $this->assertSame('BERHASIL', $draftLog->result);
        $this->assertSame('IN_PROGRESS', $draftLog->after['status']);
        $this->assertSame(1, $draftLog->after['approvedCount']);
        $this->assertSame(2, $draftLog->after['participantCount']);

        // 2. Uji F-15 (approvals: [] + completeKickoff: true) -> 422 & 1 entri DITOLAK MOM_INCOMPLETE
        $this->postJson($url.'/mom-kickoff', [
            'momAttachment' => 'MoM_Empty_F15.pdf',
            'approvals' => [],
            'completeKickoff' => true,
        ], $this->authHeaders('corr-f15-reject'))->assertStatus(422);

        $this->assertSame($beforeCount + 2, AuditLog::count());
        $rejectLog = AuditLog::orderByDesc('occurred_at')->orderByDesc('event_id')->firstOrFail();
        $this->assertSame('COMPLETE_KICKOFF', $rejectLog->action);
        $this->assertSame('DITOLAK', $rejectLog->result);
        $this->assertSame('MOM_INCOMPLETE', $rejectLog->reason);

        // 3. COMPLETE_KICKOFF sah -> 1 entri BERHASIL dengan IN_PROGRESS -> COMPLETED
        $this->postJson($url.'/mom-kickoff', [
            'momAttachment' => 'MoM_Final_Ok.pdf',
            'approvals' => [
                ['participantName' => 'Project Manager', 'participantRole' => 'PM', 'isApproved' => true],
                ['participantName' => 'Tech Lead', 'participantRole' => 'TL', 'isApproved' => true],
            ],
            'completeKickoff' => true,
        ], $this->authHeaders('corr-mom-complete'))->assertOk();

        $completeLog = AuditLog::orderByDesc('occurred_at')->orderByDesc('event_id')->firstOrFail();
        $this->assertSame('COMPLETE_KICKOFF', $completeLog->action);
        $this->assertSame('BERHASIL', $completeLog->result);
        $this->assertSame('IN_PROGRESS', $completeLog->before['status']);
        $this->assertSame('COMPLETED', $completeLog->after['status']);
        $this->assertSame(2, $completeLog->after['approvedCount']);
        $this->assertTrue($completeLog->after['readyForExecution']);
    }

    public function test_mom_kickoff_rolls_back_when_audit_logger_fails(): void
    {
        config(['services.auth.mock_role' => 'PM']);
        $url = '/api/v1/projects/'.self::APPROVED_PROJECT_ID;
        $mom = MomKickoff::where('kickoff_id', Kickoff::where('project_id', self::APPROVED_PROJECT_ID)->value('kickoff_id'))->firstOrFail();
        $mom->update(['status' => 'IN_PROGRESS', 'completed_at' => null]);

        $this->app->instance(AuditLogger::class, new class extends AuditLogger
        {
            public function record(array $attributes): AuditLog
            {
                throw new RuntimeException('Simulasi kegagalan pencatatan audit MoM.');
            }
        });
        $this->app->forgetInstance(ProjectWorkflowService::class);
        $this->app->forgetInstance(ProjectWorkflowController::class);

        $this->postJson($url.'/mom-kickoff', [
            'momAttachment' => 'MoM_Final.pdf',
            'approvals' => [
                ['participantName' => 'Project Manager', 'participantRole' => 'PM', 'isApproved' => true],
            ],
            'completeKickoff' => true,
        ], $this->authHeaders('corr-mom-rollback'))->assertStatus(500);

        $this->assertSame('IN_PROGRESS', $mom->fresh()->status);
    }

    public function test_all_other_write_actions_are_recorded_in_audit_logs_with_summaries(): void
    {
        $url = '/api/v1/projects/'.self::APPROVED_PROJECT_ID;

        // 1. SAVE_INITIAL_ANALYSIS & CLEAR_INITIAL_ANALYSIS (PM)
        config(['services.auth.mock_role' => 'PM']);
        $this->postJson($url.'/initial-analysis', [
            'projectNeed' => 'Kebutuhan rahasia audit panjang 1',
            'projectCondition' => 'Kondisi awal audit panjang 2',
        ], $this->authHeaders('corr-init-save'))->assertOk();

        $initSave = AuditLog::where('action', 'SAVE_INITIAL_ANALYSIS')->latest('occurred_at')->firstOrFail();
        $this->assertSame('initial_analysis', $initSave->entity_type);
        $this->assertSame('BERHASIL', $initSave->result);
        $this->assertArrayNotHasKey('projectNeed', $initSave->after);
        $this->assertSame(mb_strlen('Kebutuhan rahasia audit panjang 1'), $initSave->after['needLength']);

        $this->deleteJson($url.'/initial-analysis', [], $this->authHeaders('corr-init-clear'))->assertOk();
        $initClear = AuditLog::where('action', 'CLEAR_INITIAL_ANALYSIS')->latest('occurred_at')->firstOrFail();
        $this->assertSame('BERHASIL', $initClear->result);
        $this->assertFalse($initClear->after['isSaved']);

        // 2. SAVE_PLANNED_DATE (PM)
        $nextMonday = Carbon::today('Asia/Jakarta')->next(Carbon::MONDAY);
        $expectedH1 = $nextMonday->copy()->subDays(3)->format('Y-m-d');
        $this->postJson($url.'/planned-date', ['plannedDate' => $nextMonday->format('Y-m-d')], $this->authHeaders('corr-date'))->assertOk();
        $dateLog = AuditLog::where('action', 'SAVE_PLANNED_DATE')->latest('occurred_at')->firstOrFail();
        $this->assertSame('project_plan', $dateLog->entity_type);
        $this->assertSame($nextMonday->format('Y-m-d'), $dateLog->after['plannedDate']);
        $this->assertSame($expectedH1, $dateLog->after['dueDateH1']);

        // 3. SAVE_PROJECT_PLAN (BERHASIL pada approved project & DITOLAK BASELINE_NOT_APPROVED pada draft project)
        $this->postJson($url.'/project-plan-detail', [
            'scopeSection' => 'S',
            'deliverableSection' => 'D',
            'timelineSection' => 'T',
            'roadmapSection' => 'R',
        ], $this->authHeaders('corr-plan-ok'))->assertOk();
        $planLog = AuditLog::where('action', 'SAVE_PROJECT_PLAN')->where('result', 'BERHASIL')->firstOrFail();
        $this->assertSame(4, $planLog->after['filledCount']);

        $this->postJson('/api/v1/projects/'.self::DRAFT_PROJECT_ID.'/project-plan-detail', [
            'scopeSection' => 'S',
            'deliverableSection' => 'D',
            'timelineSection' => 'T',
            'roadmapSection' => 'R',
        ], $this->authHeaders('corr-plan-reject'))->assertStatus(422);
        $planReject = AuditLog::where('action', 'SAVE_PROJECT_PLAN')->where('result', 'DITOLAK')->firstOrFail();
        $this->assertSame('BASELINE_NOT_APPROVED', $planReject->reason);

        // 4. SAVE_KICKOFF_AGENDA (PM)
        $this->postJson($url.'/kickoff-agenda', [
            'agendaItems' => [['topic' => 'Agenda 1', 'presenter' => 'PM']],
            'materialPoints' => [['pointNo' => 1, 'title' => 'Latar Belakang', 'filled' => true, 'notes' => 'Ok']],
        ], $this->authHeaders('corr-agenda'))->assertOk();
        $agendaLog = AuditLog::where('action', 'SAVE_KICKOFF_AGENDA')->firstOrFail();
        $this->assertSame('kickoff', $agendaLog->entity_type);
        $this->assertSame(1, $agendaLog->after['agendaCount']);

        // 5. SAVE_TECHNICAL_PLAN & SAVE_RESOURCE_MATRIX (TL)
        config(['services.auth.mock_role' => 'TL']);
        $approvedBaseline = Baseline::where('project_id', self::APPROVED_PROJECT_ID)->where('status', 'APPROVED')->firstOrFail();
        $deliverableRow = BaselineMatrixRow::where('baseline_id', $approvedBaseline->baseline_id)
            ->where('matrix_type', 'deliverable')
            ->firstOrFail();

        $this->postJson($url.'/technical-plan', [
            'estimates' => [['rowId' => $deliverableRow->row_id, 'estimateHours' => 18]],
        ], $this->authHeaders('corr-tech'))->assertOk();
        $techLog = AuditLog::where('action', 'SAVE_TECHNICAL_PLAN')->firstOrFail();
        $this->assertSame('TL', $techLog->actor_role);
        $this->assertSame('technical_plan', $techLog->entity_type);

        $this->postJson($url.'/resource-matrix', [
            'rows' => [[
                'role' => 'TL',
                'personName' => 'Nama Rahasia Dummy',
                'module' => 'Core',
                'allocationPercent' => 80,
                'startDate' => '2026-10-19',
                'endDate' => '2026-10-30',
            ]],
        ], $this->authHeaders('corr-res'))->assertOk();
        $resLog = AuditLog::where('action', 'SAVE_RESOURCE_MATRIX')->firstOrFail();
        $this->assertSame('TL', $resLog->actor_role);
        $this->assertSame('resource_matrix', $resLog->entity_type);
        $this->assertSame(1, $resLog->after['rowCount']);
        $this->assertStringNotContainsString('Nama Rahasia Dummy', json_encode($resLog->after));

        // Pastikan halaman web menampilkan label bahasa Indonesia untuk entri baru tersebut
        config(['services.auth.mock_role' => 'PM']);
        $this->get('/projects/audit-log')
            ->assertOk()
            ->assertSee('Simpan resource matrix')
            ->assertSee('Simpan estimasi Technical Plan')
            ->assertSee('Simpan analisis awal');
    }

    public function test_audit_log_page_supports_pagination_25_50_100_search_and_hides_raw_action_code_in_table(): void
    {
        config(['services.auth.mock_role' => 'PM']);
        AuditLog::query()->delete();

        $logger = $this->app->make(AuditLogger::class);
        $baseTime = now('Asia/Jakarta');

        for ($i = 1; $i <= 29; $i++) {
            $logger->record([
                'occurred_at' => $baseTime->copy()->subSeconds($i),
                'actor_id' => '01924b1e-7f32-7c40-8a01-9c0010100101',
                'actor_role' => 'PM',
                'action' => 'SAVE_BASELINE',
                'entity_type' => 'baseline',
                'project_id' => self::APPROVED_PROJECT_ID,
                'result' => 'BERHASIL',
                'correlation_id' => 'corr-batch-'.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'request_method' => 'POST',
                'request_path' => '/api/v1/projects/'.self::APPROVED_PROJECT_ID.'/baselines',
            ]);
        }

        $logger->record([
            'occurred_at' => $baseTime->copy()->subSeconds(30),
            'actor_id' => '01924b1e-7f32-7c40-8a01-9c0010100102',
            'actor_role' => 'TL',
            'action' => 'SAVE_PLANNED_DATE',
            'entity_type' => 'project_plan',
            'project_id' => self::APPROVED_PROJECT_ID,
            'result' => 'BERHASIL',
            'correlation_id' => 'corr-search-target-99',
            'request_method' => 'POST',
            'request_path' => '/api/v1/projects/'.self::APPROVED_PROJECT_ID.'/planned-date',
        ]);

        // Halaman 1 default: batas 25 baris, pilihan 25/50/100, ringkasan tetap 30, kode SAVE_BASELINE tidak muncul di tbody
        $page1 = $this->get('/projects/audit-log')
            ->assertOk()
            ->assertSee('<option value="25" selected>25 baris</option>', false)
            ->assertSee('<option value="50"', false)
            ->assertSee('<option value="100"', false)
            ->assertDontSee('<option value="20"', false)
            ->assertDontSee('<option value="200"', false)
            ->assertSee('id="auditPaginationBar"', false)
            ->assertSeeInOrder(['1-25', '30', 'Halaman 1 dari 2'])
            ->assertSee('page=2', false)
            ->getContent();

        $this->assertSame(25, substr_count($page1, 'class="btn-toggle-detail'));
        $this->assertMatchesRegularExpression('/<tbody[^>]*>(.*?)<\/tbody>/s', $page1);
        preg_match('/<tbody[^>]*>(.*?)<\/tbody>/s', $page1, $tbodyMatch);
        $tbodyHtml = $tbodyMatch[1] ?? '';
        $this->assertStringContainsString('Simpan baseline', $tbodyHtml);
        $this->assertStringNotContainsString('SAVE_BASELINE', $tbodyHtml);

        // Halaman 2: sisa 5 baris (termasuk entri ke-30)
        $page2 = $this->get('/projects/audit-log?page=2')
            ->assertOk()
            ->assertSeeInOrder(['26-30', '30', 'Halaman 2 dari 2'])
            ->assertSee('Simpan tanggal rencana')
            ->getContent();
        $this->assertSame(5, substr_count($page2, 'class="btn-toggle-detail'));

        // Ubah perPage=50: seluruh 30 entri tampil di halaman 1
        $per50 = $this->get('/projects/audit-log?perPage=50')
            ->assertOk()
            ->assertSee('<option value="50" selected>50 baris</option>', false)
            ->assertSeeInOrder(['1-30', '30', 'Halaman 1 dari 1'])
            ->getContent();
        $this->assertSame(30, substr_count($per50, 'class="btn-toggle-detail'));

        // Pencarian lewat Correlation ID maupun label aksi bahasa Indonesia
        $searchCorr = $this->get('/projects/audit-log?search=corr-search-target-99')
            ->assertOk()
            ->getContent();
        preg_match('/<tbody[^>]*>(.*?)<\/tbody>/s', $searchCorr, $corrBodyMatch);
        $corrBody = $corrBodyMatch[1] ?? '';
        $this->assertStringContainsString('Simpan tanggal rencana', $corrBody);
        $this->assertStringNotContainsString('Simpan baseline', $corrBody);

        $searchLabel = $this->get('/projects/audit-log?search=tanggal+rencana')
            ->assertOk()
            ->assertSee('corr-search-target-99')
            ->getContent();
        preg_match('/<tbody[^>]*>(.*?)<\/tbody>/s', $searchLabel, $labelBodyMatch);
        $labelBody = $labelBodyMatch[1] ?? '';
        $this->assertStringContainsString('Simpan tanggal rencana', $labelBody);
        $this->assertStringNotContainsString('Simpan baseline', $labelBody);
    }

    public function test_audit_log_api_and_web_ignore_array_query_parameters_without_500(): void
    {
        config(['services.auth.mock_role' => 'ADMIN']);

        $this->getJson('/api/v1/projects/'.self::APPROVED_PROJECT_ID.'/audit-logs?action[]=SAVE_MOM&result[]=BERHASIL&actorRole[]=PM&correlationId[]=abc&entityType[]=baseline&from[]=2026-01-01&to[]=2026-12-31&limit[]=10', $this->authHeaders())
            ->assertOk()
            ->assertJsonStructure(['projectId', 'count', 'auditLogs']);

        $this->get('/projects/audit-log?action[]=SAVE_MOM&result[]=BERHASIL&search[]=uji&perPage[]=25')
            ->assertOk()
            ->assertSee('Log Audit Aktivitas Proyek');

        $this->get('/projects/audit-log?projectId[]=bad')
            ->assertStatus(400)
            ->assertSee('INVALID_PROJECT_ID_FORMAT');
    }
}
