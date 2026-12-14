<?php

namespace Tests\Feature;

use App\Models\Baseline;
use App\Models\BaselineMatrixRow;
use App\Services\ProjectWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BaselineComplexityTest extends TestCase
{
    use RefreshDatabase;

    private const APPROVED_PROJECT_ID = '01924b1e-7f32-7a81-9b12-45e8a1234567';

    private const DRAFT_PROJECT_ID = '01924b1e-7f32-7a81-9b12-45e8a1234002';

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

    public function test_complexity_from_hours_boundary_thresholds(): void
    {
        $this->assertSame('LOW', ProjectWorkflowService::complexityFromHours(8.0));
        $this->assertSame('MEDIUM', ProjectWorkflowService::complexityFromHours(8.5));
        $this->assertSame('MEDIUM', ProjectWorkflowService::complexityFromHours(24.0));
        $this->assertSame('MEDIUM_HIGH', ProjectWorkflowService::complexityFromHours(24.5));
        $this->assertSame('MEDIUM_HIGH', ProjectWorkflowService::complexityFromHours(40.0));
        $this->assertSame('HIGH', ProjectWorkflowService::complexityFromHours(40.5));
        $this->assertNull(ProjectWorkflowService::complexityFromHours(null));
    }

    public function test_save_draft_baseline_ignores_pm_complexity_and_returns_200(): void
    {
        $url = '/api/v1/projects/'.self::DRAFT_PROJECT_ID;

        // Baik nilai valid maupun nilai lama/tidak standar dari PM diabaikan (tidak 422) dan tersimpan null
        $this->postJson($url.'/baselines', [
            'matrices' => [
                'scope' => [
                    ['code' => 'SCP-1', 'module' => 'Core Gateway', 'description' => 'Desc 1', 'picRole' => 'Lead', 'complexity' => 'HIGH'],
                    ['code' => 'SCP-2', 'module' => 'Audit Sync', 'description' => 'Desc 2', 'picRole' => 'Dev', 'complexity' => 'SANGAT_TINGGI'],
                ],
                'deliverable' => [
                    ['code' => 'DEL-1', 'module' => 'Spec OpenAPI', 'description' => 'Docs', 'picRole' => 'TW', 'complexity' => 'MEDIUM'],
                    ['code' => 'DEL-2', 'module' => 'Runbook Ops', 'description' => 'Guide', 'picRole' => 'Ops', 'complexity' => 'LOW'],
                ],
                'timeline' => [
                    ['code' => 'TML-1', 'module' => 'Fase Implementasi', 'description' => '2026-10-19', 'picRole' => 'PM'],
                ],
            ],
        ], $this->authHeaders('corr-cx-ignore'))
            ->assertOk()
            ->assertJsonPath('baseline.matrices.scope.0.complexity', null)
            ->assertJsonPath('baseline.matrices.scope.1.complexity', null)
            ->assertJsonPath('baseline.matrices.deliverable.0.complexity', null)
            ->assertJsonPath('baseline.matrices.deliverable.1.complexity', null)
            ->assertJsonPath('baseline.matrices.timeline.0.complexity', null);

        $draft = Baseline::where('project_id', self::DRAFT_PROJECT_ID)->orderByDesc('version')->firstOrFail();
        $rows = BaselineMatrixRow::where('baseline_id', $draft->baseline_id)->get();
        foreach ($rows as $row) {
            $this->assertNull($row->complexity);
        }

        $overview = $this->getJson($url.'/overview', $this->authHeaders())->assertOk();
        $this->assertNull($overview->json('state.baseline.matrices.scope.0.complexity'));
        $this->assertNull($overview->json('state.baseline.matrices.deliverable.0.complexity'));
    }

    public function test_save_approved_baseline_returns_409_and_keeps_existing_rows(): void
    {
        $url = '/api/v1/projects/'.self::APPROVED_PROJECT_ID;

        $beforeRow = BaselineMatrixRow::whereHas('baseline', fn ($q) => $q->where('project_id', self::APPROVED_PROJECT_ID))
            ->where('matrix_type', 'scope')
            ->orderBy('row_id')
            ->firstOrFail();

        $this->postJson($url.'/baselines', [
            'matrices' => [
                'scope' => [
                    ['module' => 'Diubah Saat Terkunci', 'picRole' => 'PM', 'complexity' => 'LOW'],
                ],
            ],
        ], $this->authHeaders('corr-cx-409'))
            ->assertStatus(409)
            ->assertJsonPath('code', 'BASELINE_LOCKED');

        $beforeRow->refresh();
        $this->assertNotSame('Diubah Saat Terkunci', $beforeRow->module);
    }

    public function test_tl_estimate_derives_complexity_in_technical_plan_overview_and_review(): void
    {
        $url = '/api/v1/projects/'.self::APPROVED_PROJECT_ID;

        $approved = Baseline::where('project_id', self::APPROVED_PROJECT_ID)
            ->where('status', 'APPROVED')
            ->orderByDesc('version')
            ->firstOrFail();

        $deliverables = BaselineMatrixRow::where('baseline_id', $approved->baseline_id)
            ->where('matrix_type', 'deliverable')
            ->orderBy('row_id')
            ->get();

        $this->assertNotEmpty($deliverables);
        $targetRow = $deliverables->first();

        // TL menyimpan estimasi 25 jam pada deliverable pertama -> MEDIUM_HIGH
        config(['services.auth.mock_role' => 'TL']);
        $this->postJson($url.'/technical-plan', [
            'estimates' => [
                ['rowId' => (string) $targetRow->row_id, 'estimateHours' => 25],
            ],
        ], $this->authHeaders('corr-cx-tl-25'))
            ->assertOk()
            ->assertJsonPath('technicalPlan.items.0.complexity', 'MEDIUM_HIGH')
            ->assertJsonPath('technicalPlan.items.0.estimateHours', 25);

        // Overview & Tinjau Baseline menampilkan kompleksitas turunan yang sama
        config(['services.auth.mock_role' => 'PM']);
        $overview = $this->getJson($url.'/overview', $this->authHeaders())->assertOk();
        $deliverablePayload = collect($overview->json('state.baseline.matrices.deliverable'))
            ->firstWhere('rowId', (string) $targetRow->row_id);

        $this->assertNotNull($deliverablePayload);
        $this->assertSame('MEDIUM_HIGH', $deliverablePayload['complexity']);

        // Scope tidak memiliki estimasi jam -> tetap null
        foreach ($overview->json('state.baseline.matrices.scope') as $scopeItem) {
            $this->assertNull($scopeItem['complexity']);
        }

        // Halaman Technical Plan dan Tinjau Baseline menampilkan label Medium-High
        $this->get('/projects/technical-plan?projectId='.self::APPROVED_PROJECT_ID)
            ->assertOk()
            ->assertSee('Kompleksitas', false)
            ->assertSee('Medium-High', false);

        $this->get('/projects/baseline-review?projectId='.self::APPROVED_PROJECT_ID)
            ->assertOk()
            ->assertSee('Medium-High', false)
            ->assertSee('Belum dinilai', false);

        // Uji pembaruan ke 24 jam (MEDIUM) dan 41 jam (HIGH)
        config(['services.auth.mock_role' => 'TL']);
        $this->postJson($url.'/technical-plan', [
            'estimates' => [
                ['rowId' => (string) $targetRow->row_id, 'estimateHours' => 24],
            ],
        ], $this->authHeaders('corr-cx-tl-24'))
            ->assertOk()
            ->assertJsonPath('technicalPlan.items.0.complexity', 'MEDIUM');

        $this->postJson($url.'/technical-plan', [
            'estimates' => [
                ['rowId' => (string) $targetRow->row_id, 'estimateHours' => 41],
            ],
        ], $this->authHeaders('corr-cx-tl-41'))
            ->assertOk()
            ->assertJsonPath('technicalPlan.items.0.complexity', 'HIGH');

        config(['services.auth.mock_role' => 'PM']);
        $overviewAfterHigh = $this->getJson($url.'/overview', $this->authHeaders())->assertOk();
        $deliverableHigh = collect($overviewAfterHigh->json('state.baseline.matrices.deliverable'))
            ->firstWhere('rowId', (string) $targetRow->row_id);
        $this->assertSame('HIGH', $deliverableHigh['complexity']);
    }

    public function test_baseline_setup_hides_complexity_dropdown_and_review_defaults_to_belum_dinilai(): void
    {
        // Sebelum TL mengisi jam, semua baris di Tinjau Baseline tampil "Belum dinilai"
        $this->get('/projects/baseline-review?projectId='.self::APPROVED_PROJECT_ID)
            ->assertOk()
            ->assertSee('Belum dinilai', false)
            ->assertDontSee('High', false)
            ->assertDontSee('Medium-High', false)
            ->assertDontSee('Fase 1', false);

        // Halaman Penyusunan Baseline tidak lagi memiliki dropdown kompleksitas untuk PM
        $this->get('/projects/baseline-setup?projectId='.self::DRAFT_PROJECT_ID)
            ->assertOk()
            ->assertDontSee('scope-complexity', false)
            ->assertDontSee('deliverable-complexity', false);

        $this->get('/projects/baseline-setup?projectId='.self::APPROVED_PROJECT_ID)
            ->assertOk()
            ->assertDontSee('scope-complexity', false)
            ->assertDontSee('deliverable-complexity', false);
    }

    public function test_audit_snapshot_counts_derived_complexity_from_technical_plan(): void
    {
        $url = '/api/v1/projects/'.self::DRAFT_PROJECT_ID;

        // Simpan baseline DRAFT (input complexity PM diabaikan) -> semua BELUM_DINILAI
        $this->postJson($url.'/baselines', [
            'matrices' => [
                'scope' => [
                    ['module' => 'S1', 'picRole' => 'TL', 'complexity' => 'HIGH'],
                ],
                'deliverable' => [
                    ['module' => 'D1', 'picRole' => 'TL', 'complexity' => 'HIGH'],
                    ['module' => 'D2', 'picRole' => 'TL'],
                ],
                'timeline' => [
                    ['module' => 'T1', 'picRole' => 'PM'],
                ],
            ],
        ], $this->authHeaders('corr-cx-audit'))->assertOk();

        $logsResponse = $this->getJson($url.'/audit-logs?action=SAVE_BASELINE&limit=1', $this->authHeaders())
            ->assertOk();

        $this->assertSame(
            ['BELUM_DINILAI' => 3],
            $logsResponse->json('auditLogs.0.after.complexityCounts')
        );

        // Approve v1, lalu TL isi estimasi 25 jam (MEDIUM_HIGH) pada D1, lalu PM buat revisi -> snapshot before memuat MEDIUM_HIGH 1
        $this->postJson($url.'/baselines/approve', [], $this->authHeaders())->assertOk();

        $v1 = Baseline::where('project_id', self::DRAFT_PROJECT_ID)->where('status', 'APPROVED')->firstOrFail();
        $d1 = BaselineMatrixRow::where('baseline_id', $v1->baseline_id)
            ->where('matrix_type', 'deliverable')
            ->where('module', 'D1')
            ->firstOrFail();

        config(['services.auth.mock_role' => 'TL']);
        $this->postJson($url.'/technical-plan', [
            'estimates' => [
                ['rowId' => (string) $d1->row_id, 'estimateHours' => 25],
            ],
        ], $this->authHeaders())->assertOk();

        config(['services.auth.mock_role' => 'PM']);
        $this->postJson($url.'/baselines/revisions', [], $this->authHeaders('corr-cx-rev-audit'))
            ->assertCreated();

        $revLog = $this->getJson($url.'/audit-logs?action=CREATE_BASELINE_REVISION&limit=1', $this->authHeaders())
            ->assertOk();

        $this->assertSame([
            'MEDIUM_HIGH' => 1,
            'BELUM_DINILAI' => 2,
        ], $revLog->json('auditLogs.0.before.complexityCounts'));

        $this->get('/projects/audit-log?projectId='.self::DRAFT_PROJECT_ID)
            ->assertOk()
            ->assertSee('Kompleksitas: MEDIUM_HIGH 1, BELUM_DINILAI 2', false);
    }
}
