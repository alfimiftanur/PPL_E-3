<?php

namespace Tests\Feature;

use App\Models\Baseline;
use App\Models\BaselineMatrixRow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessMatrixTest extends TestCase
{
    use RefreshDatabase;

    private const APPROVED_PROJECT_ID = '01924b1e-7f32-7a81-9b12-45e8a1234567';

    private const DRAFT_PROJECT_ID = '01924b1e-7f32-7a81-9b12-45e8a1234568';

    private const CLEAN_PROJECT_ID = '01924b1e-7f32-7a81-9b12-45e8a1234570';

    private const F1_SECRET = 'ganti-dengan-rahasia-acak-minimal-32-karakter';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function mockHeaders(): array
    {
        return ['Authorization' => 'Bearer mock-token'];
    }

    private function createJwt(array $claims): string
    {
        $b64 = fn (string $raw) => rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
        $header = $b64(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
        $payload = $b64(json_encode(array_merge([
            'accountId' => '01924b1e-7f32-7c40-8a01-9c0010100199',
            'roleCode' => 'PM',
            'exp' => time() + 3600,
        ], $claims)));
        $sig = $b64(hash_hmac('sha256', "{$header}.{$payload}", self::F1_SECRET, true));

        return "{$header}.{$payload}.{$sig}";
    }

    public function test_tl_can_save_technical_plan_and_resource_matrix_but_cannot_write_plan_or_approve(): void
    {
        config(['services.auth.mock_role' => 'TL']);
        $approvedBaseline = Baseline::where('project_id', self::APPROVED_PROJECT_ID)
            ->where('status', 'APPROVED')
            ->firstOrFail();
        $row = BaselineMatrixRow::where('baseline_id', $approvedBaseline->baseline_id)
            ->where('matrix_type', 'deliverable')
            ->firstOrFail();

        $this->postJson('/api/v1/projects/'.self::APPROVED_PROJECT_ID.'/technical-plan', [
            'estimates' => [['rowId' => $row->row_id, 'estimateHours' => 16]],
        ], $this->mockHeaders())->assertOk();

        $this->postJson('/api/v1/projects/'.self::APPROVED_PROJECT_ID.'/resource-matrix', [
            'rows' => [[
                'role' => 'TL',
                'personName' => 'Dummy TL',
                'module' => 'Core',
                'allocationPercent' => 100,
                'startDate' => '2026-10-19',
                'endDate' => '2026-10-25',
            ]],
        ], $this->mockHeaders())->assertOk();

        $this->postJson('/api/v1/projects/'.self::APPROVED_PROJECT_ID.'/initial-analysis', [
            'projectNeed' => 'X',
            'projectCondition' => 'Y',
        ], $this->mockHeaders())->assertStatus(403)->assertJsonPath('code', 'FORBIDDEN');

        $this->postJson('/api/v1/projects/'.self::APPROVED_PROJECT_ID.'/baselines/approve', [], $this->mockHeaders())
            ->assertStatus(403);

        $this->postJson('/api/v1/projects/'.self::APPROVED_PROJECT_ID.'/kickoff-agenda', [
            'agendaItems' => [['topic' => 'A', 'presenter' => 'PM']],
        ], $this->mockHeaders())->assertStatus(403);

        $this->getJson('/api/v1/projects/'.self::APPROVED_PROJECT_ID.'/audit-logs', $this->mockHeaders())
            ->assertStatus(403);
    }

    public function test_admin_coo_cto_are_rejected_403_when_saving_technical_plan_or_resource_matrix(): void
    {
        $approvedBaseline = Baseline::where('project_id', self::APPROVED_PROJECT_ID)
            ->where('status', 'APPROVED')
            ->firstOrFail();
        $row = BaselineMatrixRow::where('baseline_id', $approvedBaseline->baseline_id)
            ->where('matrix_type', 'deliverable')
            ->firstOrFail();

        foreach (['ADMIN', 'COO', 'CTO'] as $role) {
            config(['services.auth.mock_role' => $role]);

            $this->postJson('/api/v1/projects/'.self::APPROVED_PROJECT_ID.'/technical-plan', [
                'estimates' => [['rowId' => $row->row_id, 'estimateHours' => 12]],
            ], $this->mockHeaders())->assertStatus(403)->assertJsonPath('code', 'FORBIDDEN');

            $this->postJson('/api/v1/projects/'.self::APPROVED_PROJECT_ID.'/resource-matrix', [
                'rows' => [[
                    'role' => 'TL',
                    'personName' => 'Dummy',
                    'module' => 'Core',
                    'allocationPercent' => 100,
                    'startDate' => '2026-10-19',
                    'endDate' => '2026-10-25',
                ]],
            ], $this->mockHeaders())->assertStatus(403)->assertJsonPath('code', 'FORBIDDEN');

            $this->getJson('/api/v1/projects/'.self::APPROVED_PROJECT_ID.'/overview', $this->mockHeaders())
                ->assertOk();
        }
    }

    public function test_am_can_open_overview_and_initial_analysis_read_only_without_save_button(): void
    {
        config(['services.auth.mock_role' => 'AM']);

        $this->getJson('/api/v1/projects/'.self::APPROVED_PROJECT_ID.'/overview', $this->mockHeaders())
            ->assertOk();

        $this->get('/projects/initial-analysis')
            ->assertOk()
            ->assertSee('Mode baca saja')
            ->assertDontSee('Simpan Analisis Awal');

        $this->postJson('/api/v1/projects/'.self::APPROVED_PROJECT_ID.'/initial-analysis', [
            'projectNeed' => 'X',
            'projectCondition' => 'Y',
        ], $this->mockHeaders())->assertStatus(403);
    }

    public function test_tw_employee_specialist_only_read_raci_and_kickoff_agenda_and_root_redirects_to_raci(): void
    {
        foreach (['TW', 'EMPLOYEE', 'SPECIALIST'] as $role) {
            config(['services.auth.mock_role' => $role]);

            $this->get('/')->assertRedirect('/projects/raci-matrix');
            $this->get('/projects/raci-matrix')->assertOk();
            $this->get('/projects/kickoff-agenda')->assertOk()->assertSee('Mode baca saja');
            $this->get('/projects/overview')->assertStatus(403);
            $this->get('/projects/mom-kickoff')->assertStatus(403);

            $this->getJson('/api/v1/projects/'.self::APPROVED_PROJECT_ID.'/overview', $this->mockHeaders())
                ->assertStatus(403);
        }
    }

    public function test_technical_plan_requires_approved_baseline_and_revision_requires_existing_baseline(): void
    {
        config(['services.auth.mock_role' => 'TL']);
        $draftRow = BaselineMatrixRow::whereHas('baseline', function ($q) {
            $q->where('project_id', self::DRAFT_PROJECT_ID);
        })->first();

        $this->postJson('/api/v1/projects/'.self::DRAFT_PROJECT_ID.'/technical-plan', [
            'estimates' => [['rowId' => $draftRow?->row_id ?? '01924b1e-7f32-7a81-9b12-000000000000', 'estimateHours' => 8]],
        ], $this->mockHeaders())
            ->assertStatus(422)
            ->assertJsonPath('code', 'BASELINE_NOT_APPROVED');

        config(['services.auth.mock_role' => 'PM']);
        Baseline::where('project_id', self::CLEAN_PROJECT_ID)->delete();
        $this->postJson('/api/v1/projects/'.self::CLEAN_PROJECT_ID.'/baselines/revisions', [], $this->mockHeaders())
            ->assertStatus(422)
            ->assertJsonPath('code', 'BASELINE_NOT_FOUND');
    }

    public function test_real_mode_rejects_non_uuid_account_id_claim_with_401_invalid_token_claims(): void
    {
        config([
            'services.f1.mode' => 'real',
            'services.f1.jwt_secret' => self::F1_SECRET,
        ]);

        $badJwt = $this->createJwt(['accountId' => 'not-a-uuid', 'roleCode' => 'PM']);

        $this->postJson('/api/v1/projects/'.self::APPROVED_PROJECT_ID.'/initial-analysis', [
            'projectNeed' => 'Kebutuhan',
            'projectCondition' => 'Kondisi',
        ], ['Authorization' => "Bearer {$badJwt}"])
            ->assertStatus(401)
            ->assertJsonPath('code', 'INVALID_TOKEN_CLAIMS');
    }
}
