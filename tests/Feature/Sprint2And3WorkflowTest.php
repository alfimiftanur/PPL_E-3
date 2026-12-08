<?php

namespace Tests\Feature;

use App\Models\BaselineMatrixRow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Sprint2And3WorkflowTest extends TestCase
{
    use RefreshDatabase;

    private const APPROVED_PROJECT_ID = '01924b1e-7f32-7a81-9b12-45e8a1234567';

    private const DRAFT_PROJECT_ID = '01924b1e-7f32-7a81-9b12-45e8a1234568';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function authHeaders(): array
    {
        return ['Authorization' => 'Bearer mock-token'];
    }

    public function test_all_sprint2_and_sprint3_pages_render_without_portofolio_proyek(): void
    {
        $routes = [
            '/projects/technical-plan',
            '/projects/resource-matrix',
            '/projects/raci-matrix',
            '/projects/kickoff-agenda',
            '/projects/mom-kickoff',
        ];

        foreach ($routes as $url) {
            $this->get($url)
                ->assertOk()
                ->assertDontSee('Portofolio Proyek');
        }
    }

    public function test_project_plan_detail_requires_approved_baseline_and_four_sections(): void
    {
        // Proyek dengan baseline DRAFT -> ditolak 422
        $this->postJson('/api/v1/projects/'.self::DRAFT_PROJECT_ID.'/project-plan-detail', [
            'scopeSection' => 'Scope',
            'deliverableSection' => 'Deliverable',
            'timelineSection' => 'Timeline',
            'roadmapSection' => 'Roadmap',
        ], $this->authHeaders())
            ->assertStatus(422)
            ->assertJsonPath('code', 'BASELINE_NOT_APPROVED');

        // Proyek dengan baseline APPROVED, salah satu bagian kosong -> 422 VALIDATION_ERROR
        $this->postJson('/api/v1/projects/'.self::APPROVED_PROJECT_ID.'/project-plan-detail', [
            'scopeSection' => 'Scope rinci',
            'deliverableSection' => 'Deliverable rinci',
            'timelineSection' => 'Timeline rinci',
            'roadmapSection' => '',
        ], $this->authHeaders())
            ->assertStatus(422)
            ->assertJsonPath('code', 'VALIDATION_ERROR');

        // Lengkap keempat bagian -> 200 OK
        $this->postJson('/api/v1/projects/'.self::APPROVED_PROJECT_ID.'/project-plan-detail', [
            'scopeSection' => 'Scope rinci',
            'deliverableSection' => 'Deliverable rinci',
            'timelineSection' => 'Timeline rinci',
            'roadmapSection' => 'Roadmap Q4',
        ], $this->authHeaders())
            ->assertOk()
            ->assertJsonPath('projectPlan.roadmapSection', 'Roadmap Q4');
    }

    public function test_technical_plan_validates_and_saves_hour_estimates(): void
    {
        config(['services.auth.mock_role' => 'TL']);
        $row = BaselineMatrixRow::where('matrix_type', 'deliverable')->firstOrFail();

        // Nilai <= 0 ditolak 422
        $this->postJson('/api/v1/projects/'.self::APPROVED_PROJECT_ID.'/technical-plan', [
            'estimates' => [
                ['rowId' => $row->row_id, 'estimateHours' => 0],
            ],
        ], $this->authHeaders())
            ->assertStatus(422)
            ->assertJsonPath('code', 'INVALID_ESTIMATE');

        // Nilai > 0 tersimpan -> 200 OK
        $this->postJson('/api/v1/projects/'.self::APPROVED_PROJECT_ID.'/technical-plan', [
            'estimates' => [
                ['rowId' => $row->row_id, 'estimateHours' => 24],
            ],
        ], $this->authHeaders())
            ->assertOk()
            ->assertJsonPath('technicalPlan.items.0.estimateHours', 24);
    }

    public function test_resource_matrix_validates_dates_and_saves_dummy_rows(): void
    {
        $url = '/api/v1/projects/'.self::APPROVED_PROJECT_ID.'/resource-matrix';

        // End lebih awal dari Start -> ditolak 422
        $this->postJson($url, [
            'rows' => [[
                'role' => 'TL',
                'personName' => 'Tenaga Ahli Dummy A',
                'module' => 'MOD-01',
                'allocationPercent' => 60,
                'startDate' => '2026-10-20',
                'endDate' => '2026-10-10',
            ]],
        ], $this->authHeaders())
            ->assertStatus(422)
            ->assertJsonPath('code', 'INVALID_RESOURCE_MATRIX');

        // Valid -> 200 OK
        $this->postJson($url, [
            'rows' => [[
                'role' => 'TL',
                'personName' => 'Tenaga Ahli Dummy A',
                'module' => 'MOD-01',
                'allocationPercent' => 60,
                'startDate' => '2026-10-19',
                'endDate' => '2026-11-10',
            ]],
        ], $this->authHeaders())
            ->assertOk()
            ->assertJsonPath('resourceMatrix.rows.0.isDummy', true)
            ->assertJsonPath('resourceMatrix.rows.0.personName', 'Tenaga Ahli Dummy A');
    }

    public function test_kickoff_agenda_and_mom_completion_drive_execution_readiness(): void
    {
        $url = '/api/v1/projects/'.self::APPROVED_PROJECT_ID;

        // Agenda kosong -> 422
        $this->postJson($url.'/kickoff-agenda', [
            'agendaItems' => [],
            'materialPoints' => [],
        ], $this->authHeaders())->assertStatus(422);

        // Agenda valid -> 200
        $this->postJson($url.'/kickoff-agenda', [
            'agendaItems' => [['topic' => 'Pembukaan & Target', 'presenter' => 'PM']],
            'materialPoints' => [
                ['pointNo' => 1, 'title' => 'Latar Belakang', 'filled' => true, 'notes' => 'Siap'],
            ],
        ], $this->authHeaders())->assertOk();

        // Simpan MoM draf (completeKickoff=false) -> status IN_PROGRESS, readyForExecution = false
        $this->postJson($url.'/mom-kickoff', [
            'momAttachment' => 'MoM_Draft.pdf',
            'approvals' => [],
            'completeKickoff' => false,
        ], $this->authHeaders())
            ->assertOk()
            ->assertJsonPath('kickoff.readyForExecution', false);

        // Array approvals kosong saat completeKickoff=true -> ditolak 422 & readyForExecution tetap false
        $this->postJson($url.'/mom-kickoff', [
            'momAttachment' => 'MoM_Empty_Test.pdf',
            'approvals' => [],
            'completeKickoff' => true,
        ], $this->authHeaders())
            ->assertStatus(422)
            ->assertJsonPath('code', 'MOM_INCOMPLETE');

        $this->getJson($url.'/execution-readiness', $this->authHeaders())
            ->assertOk()
            ->assertJsonPath('readyForExecution', false);

        // Stakeholder belum lengkap saat completeKickoff=true -> ditolak 422
        $this->postJson($url.'/mom-kickoff', [
            'momAttachment' => 'MoM_Test.pdf',
            'approvals' => [
                ['participantName' => 'Project Manager', 'participantRole' => 'PM', 'isApproved' => true],
                ['participantName' => 'Perwakilan Divisi Keuangan (dummy)', 'participantRole' => 'Finance', 'isApproved' => false],
            ],
            'completeKickoff' => true,
        ], $this->authHeaders())
            ->assertStatus(422)
            ->assertJsonPath('code', 'MOM_INCOMPLETE');

        // Lengkap seluruh stakeholder -> 200 & execution-readiness readyForExecution = true
        $this->postJson($url.'/mom-kickoff', [
            'momAttachment' => 'MoM_Test.pdf',
            'approvals' => [
                ['participantName' => 'Project Manager', 'participantRole' => 'PM', 'isApproved' => true],
                ['participantName' => 'Perwakilan Divisi Keuangan (dummy)', 'participantRole' => 'Finance', 'isApproved' => true],
            ],
            'completeKickoff' => true,
        ], $this->authHeaders())
            ->assertOk()
            ->assertJsonPath('kickoff.readyForExecution', true)
            ->assertJsonPath('executionReadiness.readyForExecution', true);
    }
}
