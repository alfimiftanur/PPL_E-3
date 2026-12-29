<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Baseline;
use App\Models\BaselineMatrixRow;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Pengujian rancangan ISS-01 (validasi status intake D-1 sebelum simpan analisis awal dan baseline)
 * serta gladi langkah 4 UAT-04 (PM POST technical-plan body kosong harus 403, bukan 422).
 */
class IntakeStatusCheckTest extends TestCase
{
    use RefreshDatabase;

    private const REGISTERED_ID = '01924b1e-7f32-7a81-9b12-45e8a1234567';

    private const UNDER_REVIEW_ID = '01924b1e-7f32-7a81-9b12-45e8a1234002';

    private const MISSING_ID = '01924b1e-7f32-7a81-9b12-45e8a1234568';

    private const F1_SECRET = 'ganti-dengan-rahasia-acak-minimal-32-karakter';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        config([
            'services.d1.mode' => 'real',
            'services.d1.base_url' => 'http://d1.test/api/v1',
            'services.e3.allowed_intake_statuses' => ['REGISTERED'],
            'services.e3.intake_on_d1_unreachable' => 'block',
            'services.auth.mock_role' => 'PM',
        ]);
    }

    public function test_registered_active_project_is_allowed_for_initial_analysis_and_baseline(): void
    {
        Http::fake([
            'd1.test/api/v1/projects/'.self::UNDER_REVIEW_ID => Http::response([
                'projectId' => self::UNDER_REVIEW_ID,
                'projectName' => 'Proyek Registered',
                'clientName' => 'PT Klien',
                'status' => 'REGISTERED',
                'active' => true,
            ], 200),
        ]);

        $this->postJson('/api/v1/projects/'.self::UNDER_REVIEW_ID.'/initial-analysis', [
            'projectNeed' => 'Kebutuhan uji ISS-01',
            'projectCondition' => 'Kondisi uji ISS-01',
        ], $this->mockHeaders())->assertOk();

        $this->postJson('/api/v1/projects/'.self::UNDER_REVIEW_ID.'/baselines', [
            'matrices' => [
                'scope' => [['module' => 'Modul A', 'description' => 'Desc A', 'picRole' => 'TL']],
            ],
        ], $this->mockHeaders())->assertOk();

        $this->get('/projects/initial-analysis?projectId='.self::UNDER_REVIEW_ID)
            ->assertOk()
            ->assertDontSee('intakeBlockedBanner', false)
            ->assertSee('id="btnSaveAnalysis"', false);

        $this->get('/projects/baseline-setup?projectId='.self::UNDER_REVIEW_ID)
            ->assertOk()
            ->assertDontSee('intakeBlockedBanner', false)
            ->assertSee('id="btnSaveBaseline"', false);
    }

    public function test_under_review_project_is_rejected_422_and_hides_save_buttons(): void
    {
        Http::fake([
            'd1.test/api/v1/projects/'.self::UNDER_REVIEW_ID => Http::response([
                'projectId' => self::UNDER_REVIEW_ID,
                'projectName' => 'Integrasi Sistem Gudang & Otomasi Logistik',
                'clientName' => 'PT Haekal Kreasi Nusantara',
                'status' => 'UNDER_REVIEW',
                'active' => false,
            ], 200),
        ]);

        $this->postJson('/api/v1/projects/'.self::UNDER_REVIEW_ID.'/initial-analysis', [
            'projectNeed' => 'Kebutuhan uji ditolak',
            'projectCondition' => 'Kondisi uji ditolak',
        ], $this->mockHeaders())
            ->assertStatus(422)
            ->assertJsonPath('code', 'PROJECT_NOT_READY_FOR_PLANNING')
            ->assertJsonPath('intakeStatus', 'UNDER_REVIEW')
            ->assertJsonPath('active', false)
            ->assertJsonPath('allowedStatuses', ['REGISTERED']);

        $this->postJson('/api/v1/projects/'.self::UNDER_REVIEW_ID.'/baselines', [
            'matrices' => [
                'scope' => [['module' => 'Modul A', 'description' => 'Desc A', 'picRole' => 'TL']],
            ],
        ], $this->mockHeaders())
            ->assertStatus(422)
            ->assertJsonPath('code', 'PROJECT_NOT_READY_FOR_PLANNING')
            ->assertJsonPath('intakeStatus', 'UNDER_REVIEW')
            ->assertJsonPath('active', false);

        $rejectedCount = AuditLog::where('project_id', self::UNDER_REVIEW_ID)
            ->where('result', 'DITOLAK')
            ->where('reason', 'PROJECT_NOT_READY_FOR_PLANNING')
            ->count();
        $this->assertSame(2, $rejectedCount);

        $this->get('/projects/initial-analysis?projectId='.self::UNDER_REVIEW_ID)
            ->assertOk()
            ->assertSee('intakeBlockedBanner', false)
            ->assertSee('UNDER_REVIEW')
            ->assertDontSee('id="btnSaveAnalysis"', false);

        $this->get('/projects/baseline-setup?projectId='.self::UNDER_REVIEW_ID)
            ->assertOk()
            ->assertSee('intakeBlockedBanner', false)
            ->assertSee('UNDER_REVIEW')
            ->assertDontSee('id="btnSaveBaseline"', false);
    }

    public function test_registered_but_inactive_project_is_rejected_422(): void
    {
        Http::fake([
            'd1.test/api/v1/projects/'.self::UNDER_REVIEW_ID => Http::response([
                'projectId' => self::UNDER_REVIEW_ID,
                'projectName' => 'Proyek Nonaktif',
                'status' => 'REGISTERED',
                'active' => false,
            ], 200),
        ]);

        $this->postJson('/api/v1/projects/'.self::UNDER_REVIEW_ID.'/initial-analysis', [
            'projectNeed' => 'Kebutuhan uji',
            'projectCondition' => 'Kondisi uji',
        ], $this->mockHeaders())
            ->assertStatus(422)
            ->assertJsonPath('code', 'PROJECT_NOT_READY_FOR_PLANNING')
            ->assertJsonPath('intakeStatus', 'REGISTERED')
            ->assertJsonPath('active', false);
    }

    public function test_missing_project_still_returns_404(): void
    {
        Http::fake();

        $this->postJson('/api/v1/projects/'.self::MISSING_ID.'/initial-analysis', [
            'projectNeed' => 'Kebutuhan',
            'projectCondition' => 'Kondisi',
        ], $this->mockHeaders())
            ->assertStatus(404)
            ->assertJsonPath('code', 'PROJECT_NOT_FOUND');

        $this->postJson('/api/v1/projects/'.self::MISSING_ID.'/baselines', [
            'matrices' => [],
        ], $this->mockHeaders())
            ->assertStatus(404)
            ->assertJsonPath('code', 'PROJECT_NOT_FOUND');

        $this->postJson('/api/v1/projects/'.self::MISSING_ID.'/baselines/approve', [], $this->mockHeaders())
            ->assertStatus(404)
            ->assertJsonPath('code', 'PROJECT_NOT_FOUND');

        $this->postJson('/api/v1/projects/'.self::MISSING_ID.'/baselines/revisions', [], $this->mockHeaders())
            ->assertStatus(404)
            ->assertJsonPath('code', 'PROJECT_NOT_FOUND');

        Http::assertNothingSent();
    }

    public function test_approve_baseline_checks_intake_status_and_keeps_draft_when_blocked(): void
    {
        $baseline = $this->createCompleteBaseline(self::UNDER_REVIEW_ID, 'DRAFT');

        // 1. UNDER_REVIEW (active: false) -> 422 PROJECT_NOT_READY_FOR_PLANNING, tetap DRAFT
        Http::fake([
            'd1.test/api/v1/projects/'.self::UNDER_REVIEW_ID => Http::response([
                'projectId' => self::UNDER_REVIEW_ID,
                'projectName' => 'Integrasi Sistem Gudang',
                'status' => 'UNDER_REVIEW',
                'active' => false,
            ], 200),
        ]);

        $this->postJson('/api/v1/projects/'.self::UNDER_REVIEW_ID.'/baselines/approve', [], $this->mockHeaders())
            ->assertStatus(422)
            ->assertJsonPath('code', 'PROJECT_NOT_READY_FOR_PLANNING')
            ->assertJsonPath('intakeStatus', 'UNDER_REVIEW')
            ->assertJsonPath('active', false);

        $baseline->refresh();
        $this->assertSame('DRAFT', $baseline->status);
        $this->assertNull($baseline->approved_at);

        $this->assertSame(1, AuditLog::where('project_id', self::UNDER_REVIEW_ID)
            ->where('action', 'APPROVE_BASELINE')
            ->where('result', 'DITOLAK')
            ->where('reason', 'PROJECT_NOT_READY_FOR_PLANNING')
            ->count());

        // 2. REGISTERED tetapi active: false -> 422, tetap DRAFT
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::fake([
            'd1.test/api/v1/projects/'.self::UNDER_REVIEW_ID => Http::response([
                'projectId' => self::UNDER_REVIEW_ID,
                'projectName' => 'Proyek Nonaktif',
                'status' => 'REGISTERED',
                'active' => false,
            ], 200),
        ]);

        $this->postJson('/api/v1/projects/'.self::UNDER_REVIEW_ID.'/baselines/approve', [], $this->mockHeaders())
            ->assertStatus(422)
            ->assertJsonPath('code', 'PROJECT_NOT_READY_FOR_PLANNING')
            ->assertJsonPath('intakeStatus', 'REGISTERED')
            ->assertJsonPath('active', false);

        $baseline->refresh();
        $this->assertSame('DRAFT', $baseline->status);
        $this->assertNull($baseline->approved_at);

        // 3. D-1 tidak terjangkau -> 503 D1_UNREACHABLE, tetap DRAFT
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::fake(function () {
            throw new ConnectionException('Connection refused');
        });

        $this->postJson('/api/v1/projects/'.self::UNDER_REVIEW_ID.'/baselines/approve', [], $this->mockHeaders())
            ->assertStatus(503)
            ->assertJsonPath('code', 'D1_UNREACHABLE');

        $baseline->refresh();
        $this->assertSame('DRAFT', $baseline->status);
        $this->assertNull($baseline->approved_at);

        $this->assertSame(1, AuditLog::where('project_id', self::UNDER_REVIEW_ID)
            ->where('action', 'APPROVE_BASELINE')
            ->where('result', 'DITOLAK')
            ->where('reason', 'D1_UNREACHABLE')
            ->count());

        // 4. REGISTERED (active: true) -> 200 OK, baseline menjadi APPROVED
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::fake([
            'd1.test/api/v1/projects/'.self::UNDER_REVIEW_ID => Http::response([
                'projectId' => self::UNDER_REVIEW_ID,
                'projectName' => 'Proyek Registered',
                'status' => 'REGISTERED',
                'active' => true,
            ], 200),
        ]);

        $this->postJson('/api/v1/projects/'.self::UNDER_REVIEW_ID.'/baselines/approve', [], $this->mockHeaders())
            ->assertOk();

        $baseline->refresh();
        $this->assertSame('APPROVED', $baseline->status);
        $this->assertNotNull($baseline->approved_at);
    }

    public function test_create_baseline_revision_checks_intake_status_and_keeps_data_when_blocked(): void
    {
        $this->createCompleteBaseline(self::UNDER_REVIEW_ID, 'APPROVED');
        $initialCount = Baseline::where('project_id', self::UNDER_REVIEW_ID)->count();

        // 1. UNDER_REVIEW (active: false) -> 422 PROJECT_NOT_READY_FOR_PLANNING, tidak ada revisi v2
        Http::fake([
            'd1.test/api/v1/projects/'.self::UNDER_REVIEW_ID => Http::response([
                'projectId' => self::UNDER_REVIEW_ID,
                'projectName' => 'Integrasi Sistem Gudang',
                'status' => 'UNDER_REVIEW',
                'active' => false,
            ], 200),
        ]);

        $this->postJson('/api/v1/projects/'.self::UNDER_REVIEW_ID.'/baselines/revisions', [], $this->mockHeaders())
            ->assertStatus(422)
            ->assertJsonPath('code', 'PROJECT_NOT_READY_FOR_PLANNING')
            ->assertJsonPath('intakeStatus', 'UNDER_REVIEW')
            ->assertJsonPath('active', false);

        $this->assertSame($initialCount, Baseline::where('project_id', self::UNDER_REVIEW_ID)->count());
        $this->assertSame(1, AuditLog::where('project_id', self::UNDER_REVIEW_ID)
            ->where('action', 'CREATE_BASELINE_REVISION')
            ->where('result', 'DITOLAK')
            ->where('reason', 'PROJECT_NOT_READY_FOR_PLANNING')
            ->count());

        // 2. D-1 tidak terjangkau -> 503 D1_UNREACHABLE, tidak ada revisi v2
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::fake(function () {
            throw new ConnectionException('Connection refused');
        });

        $this->postJson('/api/v1/projects/'.self::UNDER_REVIEW_ID.'/baselines/revisions', [], $this->mockHeaders())
            ->assertStatus(503)
            ->assertJsonPath('code', 'D1_UNREACHABLE');

        $this->assertSame($initialCount, Baseline::where('project_id', self::UNDER_REVIEW_ID)->count());
        $this->assertSame(1, AuditLog::where('project_id', self::UNDER_REVIEW_ID)
            ->where('action', 'CREATE_BASELINE_REVISION')
            ->where('result', 'DITOLAK')
            ->where('reason', 'D1_UNREACHABLE')
            ->count());

        // 3. REGISTERED (active: true) -> 201 Created, revisi v2 DRAFT terbuat
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::fake([
            'd1.test/api/v1/projects/'.self::UNDER_REVIEW_ID => Http::response([
                'projectId' => self::UNDER_REVIEW_ID,
                'projectName' => 'Proyek Registered',
                'status' => 'REGISTERED',
                'active' => true,
            ], 200),
        ]);

        $this->postJson('/api/v1/projects/'.self::UNDER_REVIEW_ID.'/baselines/revisions', [], $this->mockHeaders())
            ->assertStatus(201);

        $this->assertSame($initialCount + 1, Baseline::where('project_id', self::UNDER_REVIEW_ID)->count());
        $v2 = Baseline::where('project_id', self::UNDER_REVIEW_ID)->orderByDesc('version')->first();
        $this->assertNotNull($v2);
        $this->assertSame('DRAFT', $v2->status);
        $this->assertSame(2, (int) $v2->version);
    }

    public function test_coo_with_real_f1_jwt_forwards_token_to_d1_and_can_approve_registered_project(): void
    {
        config([
            'services.f1.mode' => 'real',
            'services.f1.jwt_secret' => self::F1_SECRET,
            'services.d1.mode' => 'real',
        ]);

        $cooId = '01929b4a-c111-7a00-8b22-111111111111';
        $cooJwt = $this->createJwt([
            'accountId' => $cooId,
            'roleCode' => 'COO',
            'name' => 'Yuril Salsabila',
        ]);

        $baseline = $this->createCompleteBaseline(self::UNDER_REVIEW_ID, 'DRAFT');

        // 1. Proyek REGISTERED aktif -> token COO diteruskan ke D-1, approve berhasil 200
        Http::fake([
            'd1.test/api/v1/projects/'.self::UNDER_REVIEW_ID => Http::response([
                'projectId' => self::UNDER_REVIEW_ID,
                'projectName' => 'Proyek Registered COO',
                'status' => 'REGISTERED',
                'active' => true,
            ], 200),
        ]);

        $this->postJson('/api/v1/projects/'.self::UNDER_REVIEW_ID.'/baselines/approve', [], [
            'Authorization' => "Bearer {$cooJwt}",
            'X-Correlation-Id' => 'corr-coo-approve-01',
        ])
            ->assertOk()
            ->assertJsonPath('baseline.status', 'APPROVED')
            ->assertJsonPath('baseline.approvedBy', $cooId);

        Http::assertSent(function ($request) use ($cooJwt) {
            return $request->url() === 'http://d1.test/api/v1/projects/'.self::UNDER_REVIEW_ID
                && $request->header('Authorization') === ["Bearer {$cooJwt}"]
                && $request->header('X-Correlation-Id') === ['corr-coo-approve-01'];
        });

        // 2. Proyek UNDER_REVIEW (active: false) -> token COO tetap diteruskan, ditolak 422 dan baseline tetap DRAFT
        $draftBaseline = $this->createCompleteBaseline(self::UNDER_REVIEW_ID, 'DRAFT');

        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::fake([
            'd1.test/api/v1/projects/'.self::UNDER_REVIEW_ID => Http::response([
                'projectId' => self::UNDER_REVIEW_ID,
                'projectName' => 'Proyek Review COO',
                'status' => 'UNDER_REVIEW',
                'active' => false,
            ], 200),
        ]);

        $this->postJson('/api/v1/projects/'.self::UNDER_REVIEW_ID.'/baselines/approve', [], [
            'Authorization' => "Bearer {$cooJwt}",
            'X-Correlation-Id' => 'corr-coo-approve-02',
        ])
            ->assertStatus(422)
            ->assertJsonPath('code', 'PROJECT_NOT_READY_FOR_PLANNING')
            ->assertJsonPath('intakeStatus', 'UNDER_REVIEW')
            ->assertJsonPath('active', false);

        $draftBaseline->refresh();
        $this->assertSame('DRAFT', $draftBaseline->status);
        $this->assertNull($draftBaseline->approved_at);

        Http::assertSent(function ($request) use ($cooJwt) {
            return $request->url() === 'http://d1.test/api/v1/projects/'.self::UNDER_REVIEW_ID
                && $request->header('Authorization') === ["Bearer {$cooJwt}"]
                && $request->header('X-Correlation-Id') === ['corr-coo-approve-02'];
        });
    }

    private function createCompleteBaseline(string $projectId, string $status): Baseline
    {
        $isApproved = $status === 'APPROVED';
        $baseline = Baseline::updateOrCreate(
            ['project_id' => $projectId, 'version' => 1],
            [
                'baseline_date' => Carbon::now('Asia/Jakarta')->format('Y-m-d'),
                'status' => $status,
                'approved_by' => $isApproved ? '01929b4a-e567-73bb-8c78-6a7b8c9d0e14' : null,
                'approved_at' => $isApproved ? Carbon::now('Asia/Jakarta') : null,
                'is_complete' => true,
                'created_by' => '01929b4a-e567-73bb-8c78-6a7b8c9d0e14',
            ]
        );

        BaselineMatrixRow::where('baseline_id', $baseline->baseline_id)->delete();
        foreach (['scope', 'deliverable', 'timeline'] as $type) {
            BaselineMatrixRow::create([
                'baseline_id' => $baseline->baseline_id,
                'matrix_type' => $type,
                'module' => 'Modul '.ucfirst($type),
                'description' => 'Deskripsi uji '.$type,
                'start_date' => $type === 'timeline' ? '2026-12-30' : null,
                'end_date' => $type === 'timeline' ? '2027-01-15' : null,
                'pic_role' => 'TL',
            ]);
        }

        return $baseline;
    }

    public function test_d1_unreachable_blocks_by_default_and_allows_with_warning_when_configured(): void
    {
        Http::fake(function () {
            throw new ConnectionException('Connection refused');
        });

        // Default: block (503 D1_UNREACHABLE)
        $this->postJson('/api/v1/projects/'.self::UNDER_REVIEW_ID.'/initial-analysis', [
            'projectNeed' => 'Kebutuhan uji',
            'projectCondition' => 'Kondisi uji',
        ], $this->mockHeaders())
            ->assertStatus(503)
            ->assertJsonPath('code', 'D1_UNREACHABLE');

        $this->get('/projects/initial-analysis?projectId='.self::UNDER_REVIEW_ID)
            ->assertOk()
            ->assertSee('intakeBlockedBanner', false)
            ->assertDontSee('id="btnSaveAnalysis"', false);

        // Mode allow: simpan diizinkan + banner peringatan tampil
        config(['services.e3.intake_on_d1_unreachable' => 'allow']);

        $this->postJson('/api/v1/projects/'.self::UNDER_REVIEW_ID.'/initial-analysis', [
            'projectNeed' => 'Kebutuhan uji allow',
            'projectCondition' => 'Kondisi uji allow',
        ], $this->mockHeaders())->assertOk();

        $this->get('/projects/initial-analysis?projectId='.self::UNDER_REVIEW_ID)
            ->assertOk()
            ->assertSee('intakeWarningBanner', false)
            ->assertSee('id="btnSaveAnalysis"', false);
    }

    public function test_allowed_intake_statuses_is_configurable(): void
    {
        config(['services.e3.allowed_intake_statuses' => ['REGISTERED', 'UNDER_REVIEW']]);

        Http::fake([
            'd1.test/api/v1/projects/'.self::UNDER_REVIEW_ID => Http::response([
                'projectId' => self::UNDER_REVIEW_ID,
                'projectName' => 'Proyek Review Aktif',
                'status' => 'UNDER_REVIEW',
                'active' => true,
            ], 200),
        ]);

        $this->postJson('/api/v1/projects/'.self::UNDER_REVIEW_ID.'/initial-analysis', [
            'projectNeed' => 'Kebutuhan uji config',
            'projectCondition' => 'Kondisi uji config',
        ], $this->mockHeaders())->assertOk();
    }

    public function test_uat04_step4_pm_post_technical_plan_with_empty_body_returns_403_not_422(): void
    {
        config([
            'services.f1.mode' => 'real',
            'services.f1.jwt_secret' => self::F1_SECRET,
        ]);

        $jwt = $this->createJwt([
            'accountId' => '01929b4a-e567-73bb-8c78-6a7b8c9d0e14',
            'roleCode' => 'PM',
        ]);

        $this->postJson('/api/v1/projects/'.self::REGISTERED_ID.'/technical-plan', [], [
            'Authorization' => "Bearer {$jwt}",
            'X-Correlation-Id' => 'e3-uat04-aufa-local',
        ])
            ->assertStatus(403)
            ->assertJsonPath('code', 'FORBIDDEN');
    }

    /** @return array<string, string> */
    private function mockHeaders(): array
    {
        return [
            'Authorization' => 'Bearer '.config('services.auth.mock_token', 'mock-token'),
        ];
    }

    /** @param array<string, mixed> $claims */
    private function createJwt(array $claims): string
    {
        $header = $this->base64Url((string) json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
        $payload = $this->base64Url((string) json_encode(array_merge([
            'iat' => time(),
            'exp' => time() + 3600,
        ], $claims)));
        $signature = $this->base64Url(hash_hmac('sha256', "{$header}.{$payload}", self::F1_SECRET, true));

        return "{$header}.{$payload}.{$signature}";
    }

    private function base64Url(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
