<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Baseline;
use App\Models\BaselineMatrixRow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BaselineComplexityTest extends TestCase
{
    use RefreshDatabase;

    private const APPROVED_PROJECT_ID = '01924b1e-7f32-7a81-9b12-45e8a1234567';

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

    public function test_save_draft_baseline_with_complexity_returns_200_and_persists_in_overview(): void
    {
        $url = '/api/v1/projects/'.self::DRAFT_PROJECT_ID;

        $this->postJson($url.'/baselines', [
            'matrices' => [
                'scope' => [
                    ['code' => 'SCP-1', 'module' => 'Core Gateway', 'description' => 'Desc 1', 'picRole' => 'Lead', 'complexity' => 'HIGH'],
                    ['code' => 'SCP-2', 'module' => 'Audit Sync', 'description' => 'Desc 2', 'picRole' => 'Dev', 'complexity' => 'Medium-High'],
                ],
                'deliverable' => [
                    ['code' => 'DEL-1', 'module' => 'Spec OpenAPI', 'description' => 'Docs', 'picRole' => 'TW', 'complexity' => 'MEDIUM'],
                    ['code' => 'DEL-2', 'module' => 'Runbook Ops', 'description' => 'Guide', 'picRole' => 'Ops', 'complexity' => ''],
                ],
                'timeline' => [
                    ['code' => 'TML-1', 'module' => 'Fase Implementasi', 'description' => '2026-10-19', 'picRole' => 'PM'],
                ],
            ],
        ], $this->authHeaders('corr-cx-save'))
            ->assertOk()
            ->assertJsonPath('baseline.matrices.scope.0.complexity', 'HIGH')
            ->assertJsonPath('baseline.matrices.scope.1.complexity', 'MEDIUM_HIGH')
            ->assertJsonPath('baseline.matrices.deliverable.0.complexity', 'MEDIUM')
            ->assertJsonPath('baseline.matrices.deliverable.1.complexity', null)
            ->assertJsonPath('baseline.matrices.timeline.0.complexity', null);

        $overview = $this->getJson($url.'/overview', $this->authHeaders())
            ->assertOk();

        $this->assertSame('HIGH', $overview->json('state.baseline.matrices.scope.0.complexity'));
        $this->assertSame('MEDIUM_HIGH', $overview->json('state.baseline.matrices.scope.1.complexity'));
        $this->assertSame('MEDIUM', $overview->json('state.baseline.matrices.deliverable.0.complexity'));
        $this->assertNull($overview->json('state.baseline.matrices.deliverable.1.complexity'));
    }

    public function test_save_baseline_with_invalid_complexity_returns_422_and_does_not_modify_data(): void
    {
        $url = '/api/v1/projects/'.self::DRAFT_PROJECT_ID;

        // Simpan nilai awal yang valid terlebih dahulu
        $this->postJson($url.'/baselines', [
            'matrices' => [
                'scope' => [
                    ['module' => 'Modul Awal', 'picRole' => 'TL', 'complexity' => 'LOW'],
                ],
            ],
        ], $this->authHeaders())->assertOk();

        // Kirim kompleksitas tidak sah -> harus ditolak 422 VALIDATION_ERROR tanpa mengubah data
        $this->postJson($url.'/baselines', [
            'matrices' => [
                'scope' => [
                    ['module' => 'Modul Diubah', 'picRole' => 'PM', 'complexity' => 'SANGAT_TINGGI'],
                ],
            ],
        ], $this->authHeaders('corr-cx-422'))
            ->assertStatus(422)
            ->assertJsonPath('code', 'VALIDATION_ERROR')
            ->assertJsonStructure(['code', 'message', 'errors' => ['matrices.scope.0.complexity']]);

        $draft = Baseline::where('project_id', self::DRAFT_PROJECT_ID)->orderByDesc('version')->firstOrFail();
        $row = BaselineMatrixRow::where('baseline_id', $draft->baseline_id)
            ->where('matrix_type', 'scope')
            ->firstOrFail();

        $this->assertSame('Modul Awal', $row->module);
        $this->assertSame('LOW', $row->complexity);

        $rejectLog = AuditLog::where('correlation_id', 'corr-cx-422')->first();
        $this->assertNotNull($rejectLog);
        $this->assertSame('SAVE_BASELINE', $rejectLog->action);
        $this->assertSame('DITOLAK', $rejectLog->result);
        $this->assertSame('VALIDATION_ERROR', $rejectLog->reason);
    }

    public function test_save_approved_baseline_with_different_complexity_returns_409_and_keeps_old_value(): void
    {
        $url = '/api/v1/projects/'.self::APPROVED_PROJECT_ID;

        $beforeRow = BaselineMatrixRow::whereHas('baseline', fn ($q) => $q->where('project_id', self::APPROVED_PROJECT_ID))
            ->where('matrix_type', 'scope')
            ->orderBy('row_id')
            ->firstOrFail();
        $oldComplexity = $beforeRow->complexity;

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
        $this->assertSame($oldComplexity, $beforeRow->complexity);
        $this->assertNotSame('Diubah Saat Terkunci', $beforeRow->module);
    }

    public function test_create_revision_copies_complexity_from_approved_baseline(): void
    {
        $url = '/api/v1/projects/'.self::DRAFT_PROJECT_ID;

        // Lengkapi baseline DRAFT dengan nilai complexity lalu approve v1
        $this->postJson($url.'/baselines', [
            'matrices' => [
                'scope' => [
                    ['module' => 'Scope A', 'description' => 'Desc A', 'picRole' => 'TL', 'complexity' => 'HIGH'],
                ],
                'deliverable' => [
                    ['module' => 'Deliverable A', 'description' => 'Del A', 'picRole' => 'TL', 'complexity' => 'MEDIUM_HIGH'],
                ],
                'timeline' => [
                    ['module' => 'Timeline A', 'description' => 'Tml A', 'picRole' => 'PM'],
                ],
            ],
        ], $this->authHeaders())->assertOk();

        $this->postJson($url.'/baselines/approve', [], $this->authHeaders())->assertOk();

        // Buat revisi v2 -> harus menyalin complexity dari v1 APPROVED
        $this->postJson($url.'/baselines/revisions', [], $this->authHeaders('corr-cx-rev'))
            ->assertCreated()
            ->assertJsonPath('baseline.version', 2)
            ->assertJsonPath('baseline.status', 'DRAFT')
            ->assertJsonPath('baseline.matrices.scope.0.complexity', 'HIGH')
            ->assertJsonPath('baseline.matrices.deliverable.0.complexity', 'MEDIUM_HIGH')
            ->assertJsonPath('baseline.matrices.timeline.0.complexity', null);
    }

    public function test_baseline_review_renders_belum_dinilai_for_null_complexity_without_fake_defaults(): void
    {
        // Baris proyek APPROVED bawaan seeder belum memiliki nilai complexity (null)
        $this->get('/projects/baseline-review?projectId='.self::APPROVED_PROJECT_ID)
            ->assertOk()
            ->assertSee('Belum dinilai', false)
            ->assertDontSee('High', false)
            ->assertDontSee('Medium-High', false)
            ->assertDontSee('Fase 1', false);

        // Setup page menampilkan dropdown kompleksitas aktif saat DRAFT dan disabled saat APPROVED
        $draftSetupHtml = $this->get('/projects/baseline-setup?projectId='.self::DRAFT_PROJECT_ID)
            ->assertOk()
            ->assertSee('class="scope-complexity', false)
            ->getContent();
        $this->assertDoesNotMatchRegularExpression('/<select[^>]*disabled[^>]*class="scope-complexity/', $draftSetupHtml);

        $approvedSetupHtml = $this->get('/projects/baseline-setup?projectId='.self::APPROVED_PROJECT_ID)
            ->assertOk()
            ->assertSee('class="scope-complexity', false)
            ->assertSee('class="deliverable-complexity', false)
            ->getContent();
        $this->assertMatchesRegularExpression('/<select[^>]*disabled[^>]*class="scope-complexity/', $approvedSetupHtml);
        $this->assertMatchesRegularExpression('/<select[^>]*disabled[^>]*class="deliverable-complexity/', $approvedSetupHtml);
    }

    public function test_save_baseline_audit_log_contains_complexity_counts_in_after_snapshot(): void
    {
        $url = '/api/v1/projects/'.self::DRAFT_PROJECT_ID;

        $this->postJson($url.'/baselines', [
            'matrices' => [
                'scope' => [
                    ['module' => 'S1', 'picRole' => 'TL', 'complexity' => 'HIGH'],
                    ['module' => 'S2', 'picRole' => 'TL', 'complexity' => 'HIGH'],
                ],
                'deliverable' => [
                    ['module' => 'D1', 'picRole' => 'TL', 'complexity' => 'MEDIUM'],
                    ['module' => 'D2', 'picRole' => 'TL'],
                ],
                'timeline' => [
                    ['module' => 'T1', 'picRole' => 'PM'],
                ],
            ],
        ], $this->authHeaders('corr-cx-audit'))->assertOk();

        $logsResponse = $this->getJson($url.'/audit-logs?action=SAVE_BASELINE&limit=1', $this->authHeaders())
            ->assertOk();

        $counts = $logsResponse->json('auditLogs.0.after.complexityCounts');
        $this->assertSame([
            'HIGH' => 2,
            'MEDIUM' => 1,
            'BELUM_DINILAI' => 1,
        ], $counts);

        $this->get('/projects/audit-log?projectId='.self::DRAFT_PROJECT_ID)
            ->assertOk()
            ->assertSee('Kompleksitas: HIGH 2, MEDIUM 1, BELUM_DINILAI 1', false);
    }
}
