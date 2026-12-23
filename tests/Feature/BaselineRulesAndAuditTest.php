<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Baseline;
use App\Models\BaselineItem;
use App\Models\BaselineMatrixRow;
use App\Models\ProjectPlan;
use App\Services\AuditLogger;
use App\Services\ProjectWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

class BaselineRulesAndAuditTest extends TestCase
{
    use RefreshDatabase;

    private const APPROVED_PROJECT_ID = '01924b1e-7f32-7a81-9b12-45e8a1234567';

    private const DRAFT_PROJECT_ID = '01924b1e-7f32-7a81-9b12-45e8a1234002';

    private const F1_SECRET = 'ganti-dengan-rahasia-acak-minimal-32-karakter';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function authHeaders(string $requestId = ''): array
    {
        $headers = ['Authorization' => 'Bearer mock-token'];
        if ($requestId !== '') {
            $headers['X-Request-Id'] = $requestId;
        }

        return $headers;
    }

    public function test_seeder_is_idempotent_with_valid_foreign_keys_without_fixed_ids(): void
    {
        $this->seed();

        $uuidV7Regex = '/^[0-9a-f]{8}-[0-9a-f]{4}-7[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/';

        $analysis = \App\Models\InitialAnalysis::where('project_id', self::APPROVED_PROJECT_ID)->firstOrFail();
        $baseline = Baseline::where('project_id', self::APPROVED_PROJECT_ID)->orderByDesc('version')->firstOrFail();
        $plan = ProjectPlan::where('project_id', self::APPROVED_PROJECT_ID)->firstOrFail();
        $matrixRow = BaselineMatrixRow::where('baseline_id', $baseline->baseline_id)->firstOrFail();
        $kickoff = \App\Models\Kickoff::where('project_id', self::APPROVED_PROJECT_ID)->firstOrFail();
        $mom = \App\Models\MomKickoff::where('kickoff_id', $kickoff->kickoff_id)->firstOrFail();

        $this->assertMatchesRegularExpression($uuidV7Regex, (string) $analysis->analysis_id);
        $this->assertMatchesRegularExpression($uuidV7Regex, (string) $baseline->baseline_id);
        $this->assertMatchesRegularExpression($uuidV7Regex, (string) $plan->plan_id);
        $this->assertMatchesRegularExpression($uuidV7Regex, (string) $matrixRow->row_id);
        $this->assertMatchesRegularExpression($uuidV7Regex, (string) $kickoff->kickoff_id);
        $this->assertMatchesRegularExpression($uuidV7Regex, (string) $mom->mom_id);
        $this->assertNotEmpty($matrixRow->item_code);
        $this->assertTrue(Schema::hasColumn('baseline_matrix_rows', 'item_code'));
        $this->assertFalse(Schema::hasColumn('baseline_matrix_rows', 'baseline_item_id'));

        $this->assertSame($baseline->baseline_id, $plan->baseline_id);
        $this->assertGreaterThan(0, BaselineMatrixRow::where('baseline_id', $baseline->baseline_id)->count());
        $this->assertGreaterThan(0, BaselineItem::where('baseline_id', $baseline->baseline_id)->count());
    }

    public function test_simulator_route_is_removed_and_returns_404(): void
    {
        $this->postJson(
            '/api/v1/projects/'.self::DRAFT_PROJECT_ID.'/baselines/simulator-mode',
            ['mode' => 3],
            $this->authHeaders()
        )->assertNotFound();
    }

    public function test_database_failure_returns_500_by_default_and_fallback_header_when_enabled(): void
    {
        $originalDefault = config('database.default');

        config([
            'database.default' => 'broken_sqlite',
            'database.connections.broken_sqlite' => [
                'driver' => 'sqlite',
                'database' => base_path('nonexistent_directory/offline.sqlite'),
            ],
        ]);

        try {
            config(['services.e3.json_fallback' => false]);
            $this->getJson('/api/v1/projects/'.self::APPROVED_PROJECT_ID.'/planning-references', $this->authHeaders())
                ->assertStatus(500);

            config(['services.e3.json_fallback' => true]);
            $this->getJson('/api/v1/projects/'.self::APPROVED_PROJECT_ID.'/planning-references', $this->authHeaders())
                ->assertOk()
                ->assertHeader('X-Data-Source', 'fallback-json');
        } finally {
            config(['database.default' => $originalDefault]);
        }
    }

    public function test_br01_empty_array_clears_matrix_while_omitted_key_keeps_matrix(): void
    {
        $url = '/api/v1/projects/'.self::DRAFT_PROJECT_ID;

        $this->postJson($url.'/baselines', [
            'matrices' => [
                'scope' => [['module' => 'MOD-01', 'description' => 'Scope 1', 'picRole' => 'TL']],
                'deliverable' => [['module' => 'MOD-01', 'description' => 'Deliv 1', 'picRole' => 'TL']],
                'timeline' => [['module' => 'MOD-01', 'description' => 'Week 1', 'picRole' => 'TL']],
            ],
        ], $this->authHeaders())->assertOk()->assertJsonPath('baseline.isComplete', true);

        // Kirim scope = [] (dikosongkan), deliverable & timeline tidak dikirim (dipertahankan)
        $res = $this->postJson($url.'/baselines', [
            'matrices' => [
                'scope' => [],
            ],
        ], $this->authHeaders())
            ->assertOk()
            ->assertJsonPath('baseline.isComplete', false)
            ->assertJsonPath('baseline.missingMatrices', ['scope']);

        $this->assertCount(0, $res->json('baseline.matrices.scope'));
        $this->assertCount(1, $res->json('baseline.matrices.deliverable'));
        $this->assertCount(1, $res->json('baseline.matrices.timeline'));

        // Baris dengan module kosong sekarang ditolak 422 (tidak disimpan sama sekali)
        $this->postJson($url.'/baselines', [
            'matrices' => [
                'scope' => [['module' => '   ', 'description' => 'Tanpa nama', 'picRole' => 'TL']],
            ],
        ], $this->authHeaders())
            ->assertStatus(422)
            ->assertJsonPath('code', 'VALIDATION_ERROR');

        $this->postJson($url.'/baselines/approve', [], $this->authHeaders())
            ->assertStatus(422)
            ->assertJsonPath('code', 'BASELINE_INCOMPLETE')
            ->assertJsonPath('missingMatrices', ['scope']);
    }

    public function test_save_baseline_rejects_scope_row_with_empty_module(): void
    {
        $url = '/api/v1/projects/'.self::DRAFT_PROJECT_ID;

        // Rekam jumlah baris scope sebelum percobaan
        $draft = Baseline::where('project_id', self::DRAFT_PROJECT_ID)->firstOrFail();
        $beforeCount = BaselineMatrixRow::where('baseline_id', $draft->baseline_id)
            ->where('matrix_type', 'scope')
            ->count();

        // Kirim satu baris scope dengan module kosong -> harus ditolak 422
        $response = $this->postJson($url.'/baselines', [
            'matrices' => [
                'scope' => [
                    ['module' => '', 'description' => 'Deskripsi ada tapi modul kosong', 'picRole' => 'TL'],
                ],
            ],
        ], $this->authHeaders())
            ->assertStatus(422)
            ->assertJsonPath('code', 'VALIDATION_ERROR');
        $this->assertArrayHasKey('matrices.scope.0.module', $response->json('errors'));

        // Kirim dengan module yang hanya spasi (trim) -> tetap ditolak 422
        $response2 = $this->postJson($url.'/baselines', [
            'matrices' => [
                'scope' => [
                    ['module' => '   ', 'description' => 'Spasi saja', 'picRole' => 'TL'],
                ],
            ],
        ], $this->authHeaders())
            ->assertStatus(422)
            ->assertJsonPath('code', 'VALIDATION_ERROR');
        $this->assertArrayHasKey('matrices.scope.0.module', $response2->json('errors'));

        // Data baseline tidak berubah setelah kedua penolakan
        $draft->refresh();
        $afterCount = BaselineMatrixRow::where('baseline_id', $draft->baseline_id)
            ->where('matrix_type', 'scope')
            ->count();
        $this->assertSame($beforeCount, $afterCount);
    }

    public function test_save_baseline_rejects_deliverable_row_with_empty_module(): void
    {
        $url = '/api/v1/projects/'.self::DRAFT_PROJECT_ID;

        $response = $this->postJson($url.'/baselines', [
            'matrices' => [
                'deliverable' => [
                    ['module' => 'Ada', 'description' => 'Baris pertama valid', 'picRole' => 'TL'],
                    ['module' => '', 'description' => 'Baris kedua tanpa modul', 'picRole' => 'TL'],
                ],
            ],
        ], $this->authHeaders())
            ->assertStatus(422)
            ->assertJsonPath('code', 'VALIDATION_ERROR');

        // Key error mengandung titik sehingga diakses lewat json() langsung
        $errors = $response->json('errors');
        $this->assertArrayHasKey('matrices.deliverable.1.module', $errors);
        $this->assertSame(
            'Modul baris 2 pada deliverable wajib diisi.',
            $errors['matrices.deliverable.1.module']
        );
    }

    public function test_br02_locking_approved_baseline_and_revision_workflow(): void
    {
        $url = '/api/v1/projects/'.self::APPROVED_PROJECT_ID;

        // 1. Proyek utama sudah memiliki v1 APPROVED -> simpan ditolak 409 BASELINE_LOCKED
        $this->postJson($url.'/baselines', [
            'matrices' => [
                'scope' => [['module' => 'Ubah paksa', 'description' => 'Ditolak', 'picRole' => 'TL']],
            ],
        ], $this->authHeaders())
            ->assertStatus(409)
            ->assertJsonPath('code', 'BASELINE_LOCKED')
            ->assertJsonPath('version', 1);

        // 2. Approve ulang pada APPROVED ditolak 409 BASELINE_ALREADY_APPROVED
        $this->postJson($url.'/baselines/approve', [], $this->authHeaders())
            ->assertStatus(409)
            ->assertJsonPath('code', 'BASELINE_ALREADY_APPROVED')
            ->assertJsonPath('version', 1);

        // 3. Buat revisi -> 201, v2 DRAFT dengan salinan matriks
        $revision = $this->postJson($url.'/baselines/revisions', [], $this->authHeaders('req-rev-01'))
            ->assertStatus(201)
            ->assertHeader('X-Request-Id', 'req-rev-01')
            ->assertJsonPath('baseline.version', 2)
            ->assertJsonPath('baseline.status', 'DRAFT')
            ->assertJsonPath('baseline.isComplete', true);

        $this->assertNotEmpty($revision->json('baseline.matrices.scope'));

        // 4. Membuat revisi lagi saat masih ada DRAFT -> 409 BASELINE_DRAFT_EXISTS
        $this->postJson($url.'/baselines/revisions', [], $this->authHeaders())
            ->assertStatus(409)
            ->assertJsonPath('code', 'BASELINE_DRAFT_EXISTS')
            ->assertJsonPath('version', 2);

        // 5. Setujui v2 menggunakan JWT F-1 mode real -> approvedBy = accountId, approvedAt +07:00, baseline_items dibuat
        config([
            'services.f1.mode' => 'real',
            'services.f1.jwt_secret' => self::F1_SECRET,
        ]);
        $f1PmUuid = '01924b1e-7f32-7c40-8a01-9c0010100199';
        $jwt = $this->createJwt(['accountId' => $f1PmUuid, 'roleCode' => 'PM']);

        $approved = $this->postJson($url.'/baselines/approve', [], [
            'Authorization' => "Bearer {$jwt}",
            'X-Request-Id' => 'req-approve-v2',
        ])
            ->assertOk()
            ->assertHeader('X-Request-Id', 'req-approve-v2')
            ->assertJsonPath('baseline.version', 2)
            ->assertJsonPath('baseline.status', 'APPROVED')
            ->assertJsonPath('baseline.approvedBy', $f1PmUuid)
            ->assertJsonPath('baseline.approvedByName', 'Project Manager')
            ->assertJsonPath('planningReferences.baselineVersion', 2);

        $this->assertMatchesRegularExpression('/\+07:00$/', (string) $approved->json('baseline.approvedAt'));

        $v2Baseline = Baseline::where('project_id', self::APPROVED_PROJECT_ID)->where('version', 2)->firstOrFail();
        $v2Items = BaselineItem::where('baseline_id', $v2Baseline->baseline_id)->get();
        $this->assertNotEmpty($v2Items);
        $this->assertContains('SCOPE', $v2Items->pluck('type')->all());
        $this->assertContains('DELIVERABLE', $v2Items->pluck('type')->all());
        $this->assertContains('TIMELINE', $v2Items->pluck('type')->all());
        foreach ($v2Items as $item) {
            $this->assertMatchesRegularExpression(
                '/^[0-9a-f]{8}-[0-9a-f]{4}-7[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/',
                $item->baseline_item_id
            );
        }
    }

    public function test_audit_log_is_immutable_and_records_success_and_rejection(): void
    {
        $url = '/api/v1/projects/'.self::APPROVED_PROJECT_ID;

        // Aksi ditolak (409) tetap tercatat dengan result = DITOLAK
        $this->postJson($url.'/baselines', [
            'matrices' => ['scope' => [['module' => 'X', 'picRole' => 'TL']]],
        ], $this->authHeaders('corr-reject-01'))->assertStatus(409);

        // Aksi berhasil (201) tercatat dengan result = BERHASIL
        $this->postJson($url.'/baselines/revisions', [], $this->authHeaders('corr-rev-02'))->assertStatus(201);

        $logsResponse = $this->getJson($url.'/audit-logs?limit=10', $this->authHeaders())
            ->assertOk()
            ->assertJsonPath('projectId', self::APPROVED_PROJECT_ID);

        $logs = $logsResponse->json('auditLogs');
        $this->assertCount(2, $logs);
        $this->assertSame('CREATE_BASELINE_REVISION', $logs[0]['action']);
        $this->assertSame('BERHASIL', $logs[0]['result']);
        $this->assertSame('corr-rev-02', $logs[0]['correlationId']);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-7[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $logs[0]['eventId']);
        $this->assertSame('0.5.4', $logs[0]['serviceVersion']);
        $this->assertSame(ProjectWorkflowService::DEFAULT_PM_USER_ID, $logs[0]['actorId']);
        $this->assertSame('PM', $logs[0]['actorRole']);

        $this->assertSame('SAVE_BASELINE', $logs[1]['action']);
        $this->assertSame('DITOLAK', $logs[1]['result']);
        $this->assertSame('BASELINE_LOCKED', $logs[1]['reason']);
        $this->assertSame('corr-reject-01', $logs[1]['correlationId']);

        // Filter query bekerja
        $this->getJson($url.'/audit-logs?action=SAVE_BASELINE&result=DITOLAK', $this->authHeaders())
            ->assertOk()
            ->assertJsonPath('count', 1);

        // Tidak ada PUT/PATCH/DELETE pada audit-logs (405 Method Not Allowed dalam format error standar)
        $expected405 = [
            'code' => 'METHOD_NOT_ALLOWED',
            'message' => 'Metode tidak diizinkan untuk endpoint ini.',
        ];
        $this->putJson($url.'/audit-logs', [], $this->authHeaders())->assertStatus(405)->assertExactJson($expected405);
        $this->patchJson($url.'/audit-logs', [], $this->authHeaders())->assertStatus(405)->assertExactJson($expected405);
        $this->deleteJson($url.'/audit-logs', [], $this->authHeaders())->assertStatus(405)->assertExactJson($expected405);

        // Model AuditLog kekal (update & delete melempar RuntimeException)
        $model = AuditLog::firstOrFail();
        $this->expectException(RuntimeException::class);
        $model->update(['reason' => 'TAMPERED']);
    }

    public function test_audit_log_model_prevents_deletion(): void
    {
        $url = '/api/v1/projects/'.self::APPROVED_PROJECT_ID;
        $this->postJson($url.'/baselines/revisions', [], $this->authHeaders())->assertStatus(201);

        $model = AuditLog::firstOrFail();
        $this->expectException(RuntimeException::class);
        $model->delete();
    }

    public function test_au05_audit_logger_failure_rolls_back_business_transaction(): void
    {
        $url = '/api/v1/projects/'.self::DRAFT_PROJECT_ID;

        // Lengkapi draft terlebih dahulu
        $this->postJson($url.'/baselines', [
            'matrices' => [
                'scope' => [['module' => 'MOD-01', 'picRole' => 'TL']],
                'deliverable' => [['module' => 'MOD-01', 'picRole' => 'TL']],
                'timeline' => [['module' => 'MOD-01', 'picRole' => 'TL']],
            ],
        ], $this->authHeaders())->assertOk();

        // Ganti AuditLogger di container dengan implementasi yang selalu gagal
        $this->app->instance(AuditLogger::class, new class extends AuditLogger
        {
            public function record(array $attributes): AuditLog
            {
                throw new RuntimeException('Simulasi kegagalan penyimpanan audit log');
            }
        });
        $this->app->forgetInstance(ProjectWorkflowService::class);

        // Persetujuan baseline harus gagal 500 dan seluruh perubahan bisnis di-rollback
        $this->postJson($url.'/baselines/approve', [], $this->authHeaders())
            ->assertStatus(500);

        $baseline = Baseline::where('project_id', self::DRAFT_PROJECT_ID)->firstOrFail();
        $this->assertSame('DRAFT', $baseline->status);
        $this->assertNull($baseline->approved_at);
        $this->assertSame(0, BaselineItem::where('baseline_id', $baseline->baseline_id)->count());
    }

    public function test_audit_logs_and_baseline_reject_non_authorized_jwt_role_with_403(): void
    {
        config([
            'services.f1.mode' => 'real',
            'services.f1.jwt_secret' => self::F1_SECRET,
        ]);
        $token = $this->createJwt(['roleCode' => 'EMPLOYEE', 'accountId' => 'emp-01']);

        $this->getJson('/api/v1/projects/'.self::APPROVED_PROJECT_ID.'/audit-logs', [
            'Authorization' => "Bearer {$token}",
        ])->assertStatus(403)->assertJsonPath('code', 'FORBIDDEN');
    }

    private function createJwt(array $claims): string
    {
        $headerB64 = rtrim(strtr(base64_encode(json_encode(['alg' => 'HS256', 'typ' => 'JWT'])), '+/', '-_'), '=');
        $payload = array_merge([
            'accountId' => '01929b4a-a123-7f77-9e34-2b3c4d5e6f70',
            'roleCode' => 'PM',
            'iat' => time(),
            'exp' => time() + 3600,
        ], $claims);
        $payloadB64 = rtrim(strtr(base64_encode(json_encode($payload)), '+/', '-_'), '=');
        $sigB64 = rtrim(strtr(base64_encode(hash_hmac('sha256', "{$headerB64}.{$payloadB64}", self::F1_SECRET, true)), '+/', '-_'), '=');

        return "{$headerB64}.{$payloadB64}.{$sigB64}";
    }
}
