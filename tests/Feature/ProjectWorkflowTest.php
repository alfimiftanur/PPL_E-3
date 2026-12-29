<?php

namespace Tests\Feature;

use App\Services\ProjectWorkflowService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private const PROJECT_ID = '01924b1e-7f32-7a81-9b12-45e8a1234567';

    private const DRAFT_PROJECT_ID = '01924b1e-7f32-7a81-9b12-45e8a1234002';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function authHeaders(): array
    {
        return ['Authorization' => 'Bearer mock-token'];
    }

    public function test_all_four_web_ui_pages_render_ok(): void
    {
        $this->get('/projects/initial-analysis')->assertOk()->assertSee('Pencatatan Analisis Awal Proyek');
        $this->get('/projects/baseline-setup')->assertOk()->assertSee('Penyusunan Baseline Proyek');
        $this->get('/projects/planned-date')->assertOk()->assertSee('Penentuan Tanggal Rencana Project Plan');
        $this->get('/projects/baseline-review')->assertOk()->assertSee('Peninjauan dan Persetujuan Baseline Proyek');
    }

    public function test_api_overview_returns_project_state_and_references(): void
    {
        $this->getJson('/api/v1/projects/'.self::PROJECT_ID.'/overview', $this->authHeaders())
            ->assertOk()
            ->assertJsonStructure([
                'state' => ['project', 'initialAnalysis', 'baseline', 'projectPlan'],
                'planningReferences' => ['projectId', 'baselineId', 'baselineVersion', 'approvedAt', 'planId'],
                'executionReadiness' => ['projectId', 'kickoffId', 'momId', 'status', 'completedAt', 'readyForExecution'],
            ]);
    }

    public function test_api_initial_analysis_validation_and_save(): void
    {
        // Rejects empty fields with 422
        $this->postJson('/api/v1/projects/'.self::PROJECT_ID.'/initial-analysis', [
            'projectNeed' => '',
            'projectCondition' => '',
        ], $this->authHeaders())
            ->assertStatus(422)
            ->assertJsonPath('errors.projectNeed', 'Kebutuhan awal wajib diisi.')
            ->assertJsonPath('errors.projectCondition', 'Kondisi awal wajib diisi.');

        // Saves valid analysis
        $this->postJson('/api/v1/projects/'.self::PROJECT_ID.'/initial-analysis', [
            'projectNeed' => 'Migrasi core transaction ke microservices',
            'projectCondition' => 'Server CentOS 9 Stream siap',
        ], $this->authHeaders())
            ->assertOk()
            ->assertJsonPath('initialAnalysis.status', 'Tersimpan')
            ->assertJsonPath('initialAnalysis.isSaved', true);
    }

    public function test_api_initial_analysis_keeps_created_fields_on_update(): void
    {
        $url = '/api/v1/projects/'.self::PROJECT_ID.'/initial-analysis';

        // Buat
        $first = $this->postJson($url, [
            'projectNeed' => 'Kebutuhan A',
            'projectCondition' => 'Kondisi A',
        ], $this->authHeaders())
            ->assertOk()
            ->json('initialAnalysis');

        $this->assertNotEmpty($first['createdAt']);
        $this->assertNotEmpty($first['createdBy']);

        // Ubah
        $second = $this->postJson($url, [
            'projectNeed' => 'Kebutuhan A',
            'projectCondition' => 'Kondisi B',
        ], $this->authHeaders())
            ->assertOk()
            ->json('initialAnalysis');

        // createdBy dan createdAt tetap, isi berubah, ID tetap
        $this->assertSame($first['createdAt'], $second['createdAt']);
        $this->assertSame($first['createdBy'], $second['createdBy']);
        $this->assertSame('Kondisi B', $second['projectCondition']);
        $this->assertSame($first['analysisId'], $second['analysisId']);
    }

    public function test_initial_analysis_project_id_invariant_and_database_source(): void
    {
        $service = app(ProjectWorkflowService::class);
        $url = '/api/v1/projects/'.self::PROJECT_ID.'/initial-analysis';

        // 1. State from DB has projectId matching project.projectId
        $state = $service->getState(self::PROJECT_ID);
        $this->assertSame(self::PROJECT_ID, $state['initialAnalysis']['projectId']);
        $this->assertSame($state['project']['projectId'], $state['initialAnalysis']['projectId']);

        // 2. Deleting legacy JSON cache file does not affect DB state
        @unlink(storage_path('app/workflow_state.json'));

        // 3. Save initial analysis retains projectId in response and state
        $saved = $this->postJson($url, [
            'projectNeed' => 'Kebutuhan Uji',
            'projectCondition' => 'Kondisi Uji',
        ], $this->authHeaders())
            ->assertOk()
            ->json('initialAnalysis');

        $this->assertSame(self::PROJECT_ID, $saved['projectId']);

        // 4. Overview API returns matching projectId directly from MySQL
        $overview = $this->getJson('/api/v1/projects/'.self::PROJECT_ID.'/overview', $this->authHeaders())
            ->assertOk()
            ->json('state');
        $this->assertSame(self::PROJECT_ID, $overview['initialAnalysis']['projectId']);
        $this->assertSame('Kebutuhan Uji', $overview['initialAnalysis']['projectNeed']);

        // 5. Clear initial analysis keeps projectId
        $cleared = $this->deleteJson($url, [], $this->authHeaders())
            ->assertOk()
            ->json('initialAnalysis');
        $this->assertSame(self::PROJECT_ID, $cleared['projectId']);
        $this->assertSame('Belum dicatat', $cleared['status']);
        $this->assertFalse($cleared['isSaved']);
    }

    public function test_api_planned_date_calculates_h_minus_1_working_day_skipping_weekend(): void
    {
        // Upcoming Monday -> H-1 working day is Friday (skipping weekend)
        $nextMonday = Carbon::today('Asia/Jakarta')->next(Carbon::MONDAY);
        $expectedH1 = $nextMonday->copy()->subDays(3)->format('Y-m-d');
        $this->postJson('/api/v1/projects/'.self::PROJECT_ID.'/planned-date', [
            'plannedDate' => $nextMonday->format('m/d/Y'),
        ], $this->authHeaders())
            ->assertOk()
            ->assertJsonPath('projectPlan.plannedDate', $nextMonday->format('Y-m-d'))
            ->assertJsonPath('projectPlan.dueDateH1', $expectedH1)
            ->assertJsonPath('projectPlan.dueDayName', 'Jumat');

        // Invalid date returns 422
        $this->postJson('/api/v1/projects/'.self::PROJECT_ID.'/planned-date', [
            'plannedDate' => 'invalid-date',
        ], $this->authHeaders())
            ->assertStatus(422)
            ->assertJsonPath('message', 'Tanggal rencana tidak valid.');
    }

    public function test_api_baseline_completeness_and_approval_flow(): void
    {
        // Draft project starts with incomplete matrices -> blocks approval with 422
        $this->postJson('/api/v1/projects/'.self::DRAFT_PROJECT_ID.'/baselines', [
            'matrices' => [
                'scope' => [['module' => 'Modul Auth', 'description' => 'Autentikasi', 'picRole' => 'TL']],
                'deliverable' => [['module' => 'Modul Auth', 'description' => 'Spec OpenAPI', 'picRole' => 'TL']],
                'timeline' => [],
            ],
        ], $this->authHeaders())
            ->assertOk()
            ->assertJsonPath('baseline.isComplete', false);

        $this->postJson('/api/v1/projects/'.self::DRAFT_PROJECT_ID.'/baselines/approve', [], $this->authHeaders())
            ->assertStatus(422)
            ->assertJsonPath('code', 'BASELINE_INCOMPLETE')
            ->assertJsonPath('missingMatrices', ['timeline']);

        // Complete the 3rd matrix -> approval succeeds
        $this->postJson('/api/v1/projects/'.self::DRAFT_PROJECT_ID.'/baselines', [
            'matrices' => [
                'timeline' => [['module' => 'Modul Auth', 'description' => 'Fase 1', 'picRole' => 'TL']],
            ],
        ], $this->authHeaders())
            ->assertOk()
            ->assertJsonPath('baseline.isComplete', true);

        $this->postJson('/api/v1/projects/'.self::DRAFT_PROJECT_ID.'/baselines/approve', [], $this->authHeaders())
            ->assertOk()
            ->assertJsonPath('baseline.status', 'APPROVED');
    }

    public function test_overview_page_shows_saved_analysis(): void
    {
        $this->postJson('/api/v1/projects/'.self::PROJECT_ID.'/initial-analysis', [
            'projectNeed' => 'Kebutuhan A',
            'projectCondition' => 'Kondisi A',
        ], $this->authHeaders())->assertOk();

        $this->get('/projects/overview')
            ->assertOk()
            ->assertSee('Ringkasan Data Tersimpan')
            ->assertSee('Kebutuhan A')
            ->assertSee('Kondisi A')
            ->assertSee('Tersimpan');
    }

    public function test_overview_page_shows_empty_state_before_save(): void
    {
        $this->get('/projects/overview')
            ->assertOk()
            ->assertSee('Belum dicatat');
    }
}
