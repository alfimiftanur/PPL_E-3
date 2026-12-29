<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Project;
use App\Services\D1ProjectClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Pengujian ISS-07: daftar proyek dari D-1 (limit terkirim), pendaftaran otomatis proyek baru
 * pada halaman web sesuai peran dan status intake, endpoint opsi dropdown header,
 * dan kepastian API konsumen tidak berubah.
 */
class ProjectPickerAndRegistrationTest extends TestCase
{
    use RefreshDatabase;

    private const NEW_REGISTERED_ID = '01924b1e-7f32-7a81-9b12-45e8a1238001';

    private const NEW_REVIEW_ID = '01924b1e-7f32-7a81-9b12-45e8a1238002';

    private const PM_EMP_ID = '01929b4a-5f10-7a22-9d44-3c8f1b2e7a98';

    private const OTHER_EMP_ID = '01929b4a-5f10-7a22-9d44-3c8f1b2e7a99';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        config([
            'services.d1.mode' => 'real',
            'services.d1.base_url' => 'http://d1.test/api/v1',
            'services.e3.allowed_intake_statuses' => ['REGISTERED'],
            'services.auth.mock_role' => 'PM',
        ]);
    }

    public function test_d1_list_always_sends_limit_and_forwards_token_and_correlation_id(): void
    {
        $canonicalRow = [
            'projectId' => self::NEW_REGISTERED_ID,
            'canonicalCode' => '202650',
            'projectName' => 'Proyek List D-1',
            'clientId' => 'CLI-001',
            'clientName' => 'PT Klien List',
            'amEmployeeId' => '01929b4a-5f10-7a22-9d44-3c8f1b2e7a97',
            'amName' => 'Account Manager',
            'pmEmployeeId' => self::PM_EMP_ID,
            'pmName' => 'PM Uji',
            'startDate' => '2026-03-01',
            'targetEndDate' => '2026-08-31',
            'documentsComplete' => true,
            'poReceived' => true,
            'status' => 'REGISTERED',
            'active' => true,
            'createdAt' => '2026-02-15T08:30:00.000+07:00',
            'updatedAt' => '2026-02-18T10:00:00.000+07:00',
            'indicativeValue' => 100000000,
        ];

        Http::fake([
            'd1.test/api/v1/projects*' => Http::response([
                'data' => [$canonicalRow],
                'items' => [$canonicalRow],
                'meta' => ['page' => 1, 'limit' => 100, 'total' => 1, 'totalPages' => 1],
                'correlationId' => 'corr-list-01',
            ], 200),
        ]);

        config(['services.d1.token' => 'fallback-service-token']);
        $client = app(D1ProjectClient::class);
        $result = $client->list(['q' => 'List', 'limit' => 250], 'jwt-uji', 'corr-list-01');

        $this->assertTrue($result['ok']);
        $this->assertCount(1, $result['projects']);
        $this->assertArrayNotHasKey('indicativeValue', $result['projects'][0]);

        Http::assertSent(function ($request) {
            return str_starts_with($request->url(), 'http://d1.test/api/v1/projects?')
                && str_contains($request->url(), 'limit=100')
                && str_contains($request->url(), 'q=List')
                && $request->header('Authorization') === ['Bearer jwt-uji']
                && $request->header('X-Correlation-Id') === ['corr-list-01'];
        });

        // Default limit = 50 dan fallback token dari services.d1.token
        $defaultRes = $client->list([], null, 'corr-list-default');
        $this->assertTrue($defaultRes['ok']);
        Http::assertSent(function ($request) {
            return str_starts_with($request->url(), 'http://d1.test/api/v1/projects?')
                && str_contains($request->url(), 'limit=50')
                && $request->header('Authorization') === ['Bearer fallback-service-token']
                && $request->header('X-Correlation-Id') === ['corr-list-default'];
        });
    }

    public function test_d1_list_supports_items_only_shape_and_handles_401_unauthorized(): void
    {
        Http::fake([
            'd1.test/api/v1/projects*' => Http::response([
                'items' => [
                    [
                        'projectId' => self::NEW_REGISTERED_ID,
                        'canonicalCode' => '202651',
                        'projectName' => 'Proyek Items Shape',
                        'clientName' => 'PT Items',
                        'status' => 'REGISTERED',
                        'active' => true,
                    ],
                ],
                'meta' => ['page' => 1, 'limit' => 50, 'total' => 1, 'totalPages' => 1],
                'correlationId' => 'corr-items-01',
            ], 200),
        ]);

        $client = app(D1ProjectClient::class);
        $itemsRes = $client->list([], 'jwt-uji', 'corr-items-01');
        $this->assertTrue($itemsRes['ok']);
        $this->assertCount(1, $itemsRes['projects']);
        $this->assertSame('Proyek Items Shape', $itemsRes['projects'][0]['projectName']);

        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::fake([
            'd1.test/api/v1/projects*' => Http::response([
                'code' => 'UNAUTHORIZED',
                'message' => 'Token wajib diisi',
            ], 401),
        ]);

        $unauthRes = $client->list([], 'token-kedaluwarsa', 'corr-401-01');
        $this->assertFalse($unauthRes['ok']);
        $this->assertSame(401, $unauthRes['status']);
        $this->assertSame('D1_UNAUTHORIZED', $unauthRes['code']);

        $this->getJson('/projects/options')
            ->assertOk()
            ->assertJsonPath('source', 'local')
            ->assertJsonPath('sourceLabel', 'data lokal')
            ->assertJsonPath('warning', 'Akses daftar proyek D-1 ditolak (D1_UNAUTHORIZED); menampilkan data lokal.');
    }

    public function test_pm_opening_new_registered_project_auto_registers_and_audits(): void
    {
        $this->assertFalse(Project::where('project_id', self::NEW_REGISTERED_ID)->exists());

        Http::fake([
            'd1.test/api/v1/projects/'.self::NEW_REGISTERED_ID => Http::response([
                'projectId' => self::NEW_REGISTERED_ID,
                'canonicalCode' => '202677',
                'projectName' => 'Proyek Baru Terdaftar',
                'clientName' => 'PT Maju Bersama',
                'pmEmployeeId' => self::PM_EMP_ID,
                'pmName' => 'PM Uji',
                'status' => 'REGISTERED',
                'active' => true,
            ], 200),
        ]);

        $this->withHeaders(['X-Correlation-Id' => 'corr-register-001'])
            ->get('/projects/initial-analysis?projectId='.self::NEW_REGISTERED_ID)
            ->assertOk()
            ->assertHeader('X-Correlation-Id', 'corr-register-001')
            ->assertSee('Proyek Baru Terdaftar');

        $registered = Project::where('project_id', self::NEW_REGISTERED_ID)->first();
        $this->assertNotNull($registered);
        $this->assertSame('Proyek Baru Terdaftar', $registered->project_name);
        $this->assertSame('REGISTERED', $registered->intake_status);

        $audit = AuditLog::where('project_id', self::NEW_REGISTERED_ID)
            ->where('action', 'REGISTER_PROJECT')
            ->first();
        $this->assertNotNull($audit);
        $this->assertSame('BERHASIL', $audit->result);
        $this->assertSame('corr-register-001', $audit->correlation_id);
        $this->assertSame('project', $audit->entity_type);
    }

    public function test_non_pm_roles_do_not_auto_register_new_project(): void
    {
        Http::fake([
            'd1.test/api/v1/projects/'.self::NEW_REGISTERED_ID => Http::response([
                'projectId' => self::NEW_REGISTERED_ID,
                'projectName' => 'Proyek Baru Belum Direncanakan',
                'clientName' => 'PT Klien',
                'status' => 'REGISTERED',
                'active' => true,
            ], 200),
        ]);

        config(['services.auth.mock_role' => 'EMPLOYEE']);
        $this->get('/projects/raci-matrix?projectId='.self::NEW_REGISTERED_ID)
            ->assertOk()
            ->assertSee('PROJECT_NOT_PLANNED')
            ->assertSee('Proyek belum direncanakan');

        $this->assertFalse(Project::where('project_id', self::NEW_REGISTERED_ID)->exists());

        // COO juga punya plan.write tetapi pendaftaran otomatis khusus PM
        config(['services.auth.mock_role' => 'COO']);
        $this->get('/projects/initial-analysis?projectId='.self::NEW_REGISTERED_ID)
            ->assertOk()
            ->assertSee('PROJECT_NOT_PLANNED')
            ->assertSee('Proyek belum direncanakan');

        $this->assertFalse(Project::where('project_id', self::NEW_REGISTERED_ID)->exists());
    }

    public function test_disallowed_status_is_rejected_and_not_registered(): void
    {
        Http::fake([
            'd1.test/api/v1/projects/'.self::NEW_REVIEW_ID => Http::response([
                'projectId' => self::NEW_REVIEW_ID,
                'projectName' => 'Proyek Masih Ditinjau',
                'clientName' => 'PT Klien Review',
                'status' => 'UNDER_REVIEW',
                'active' => false,
            ], 200),
            'd1.test/api/v1/projects/'.self::NEW_REGISTERED_ID => Http::response([
                'projectId' => self::NEW_REGISTERED_ID,
                'projectName' => 'Proyek Registered Nonaktif',
                'clientName' => 'PT Klien Nonaktif',
                'status' => 'REGISTERED',
                'active' => false,
            ], 200),
        ]);

        $this->get('/projects/initial-analysis?projectId='.self::NEW_REVIEW_ID)
            ->assertStatus(422)
            ->assertSee('PROJECT_NOT_READY_FOR_PLANNING')
            ->assertSee('UNDER_REVIEW');

        $this->assertFalse(Project::where('project_id', self::NEW_REVIEW_ID)->exists());

        $this->get('/projects/initial-analysis?projectId='.self::NEW_REGISTERED_ID)
            ->assertStatus(422)
            ->assertSee('PROJECT_NOT_READY_FOR_PLANNING')
            ->assertSee('tidak aktif');

        $this->assertFalse(Project::where('project_id', self::NEW_REGISTERED_ID)->exists());
    }

    public function test_d1_unreachable_shows_503_message_not_404(): void
    {
        Http::fake(function () {
            throw new ConnectionException('Connection refused');
        });

        $this->get('/projects/initial-analysis?projectId='.self::NEW_REGISTERED_ID)
            ->assertStatus(503)
            ->assertSee('D-1 tidak dapat dihubungi')
            ->assertSee('D1_UNREACHABLE');
    }

    public function test_project_options_prioritizes_pm_projects_and_falls_back_to_local_when_d1_down(): void
    {
        $f1Secret = 'ganti-dengan-rahasia-acak-minimal-32-karakter';
        config([
            'services.f1.mode' => 'real',
            'services.f1.jwt_secret' => $f1Secret,
        ]);

        $header = rtrim(strtr(base64_encode((string) json_encode(['alg' => 'HS256', 'typ' => 'JWT'])), '+/', '-_'), '=');
        $payload = rtrim(strtr(base64_encode((string) json_encode([
            'accountId' => '01929b4a-e567-73bb-8c78-6a7b8c9d0e14',
            'employeeId' => self::PM_EMP_ID,
            'roleCode' => 'PM',
            'iat' => time(),
            'exp' => time() + 3600,
        ])), '+/', '-_'), '=');
        $sig = rtrim(strtr(base64_encode(hash_hmac('sha256', "{$header}.{$payload}", $f1Secret, true)), '+/', '-_'), '=');
        $jwt = "{$header}.{$payload}.{$sig}";

        $session = [
            'f1' => [
                'jwt' => $jwt,
                'accountId' => '01929b4a-e567-73bb-8c78-6a7b8c9d0e14',
                'employeeId' => self::PM_EMP_ID,
                'roleCode' => 'PM',
                'name' => 'PM Uji',
                'expiresAt' => time() + 3600,
            ],
        ];

        Http::fake([
            'd1.test/api/v1/projects*' => Http::response([
                'data' => [
                    [
                        'projectId' => self::NEW_REVIEW_ID,
                        'projectName' => 'AAA Proyek Orang Lain',
                        'clientName' => 'PT A',
                        'pmEmployeeId' => self::OTHER_EMP_ID,
                        'status' => 'UNDER_REVIEW',
                        'active' => false,
                    ],
                    [
                        'projectId' => self::NEW_REGISTERED_ID,
                        'projectName' => 'ZZZ Proyek Saya',
                        'clientName' => 'PT B',
                        'pmEmployeeId' => self::PM_EMP_ID,
                        'status' => 'REGISTERED',
                        'active' => true,
                    ],
                ],
                'meta' => ['total' => 2],
            ], 200),
        ]);

        $res = $this->withSession($session)
            ->getJson('/projects/options')
            ->assertOk()
            ->assertJsonPath('source', 'd1')
            ->assertJsonPath('options.0.projectId', self::NEW_REGISTERED_ID)
            ->assertJsonPath('options.0.isMine', true)
            ->assertJsonPath('options.0.selectable', true)
            ->assertJsonPath('options.1.projectId', self::NEW_REVIEW_ID)
            ->assertJsonPath('options.1.selectable', false);

        // Fallback ke data lokal ketika D-1 mati
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::fake(function () {
            throw new ConnectionException('Connection refused');
        });

        $this->withSession($session)
            ->getJson('/projects/options')
            ->assertOk()
            ->assertJsonPath('source', 'local')
            ->assertJsonPath('sourceLabel', 'data lokal')
            ->assertJsonStructure(['options' => ['*' => ['projectId', 'projectName', 'status', 'selectable']]]);
    }

    public function test_consumer_apis_remain_unchanged_and_return_404_for_unregistered_project(): void
    {
        $headers = ['Authorization' => 'Bearer '.config('services.auth.mock_token', 'mock-token')];

        $this->getJson('/api/v1/projects/'.self::NEW_REGISTERED_ID.'/execution-readiness', $headers)
            ->assertStatus(404)
            ->assertJsonPath('code', 'PROJECT_NOT_FOUND');

        $this->getJson('/api/v1/projects/'.self::NEW_REGISTERED_ID.'/planning-references', $headers)
            ->assertStatus(404)
            ->assertJsonPath('code', 'PROJECT_NOT_FOUND');
    }

    public function test_employee_and_restricted_roles_cannot_access_project_options_or_see_switcher(): void
    {
        Http::fake();

        // EMPLOYEE ditolak 403 dan D-1 tidak dipanggil
        config(['services.auth.mock_role' => 'EMPLOYEE']);
        $this->getJson('/projects/options')
            ->assertStatus(403)
            ->assertJsonPath('code', 'FORBIDDEN')
            ->assertJsonPath('permission', 'plan.read');

        $this->assertSame(1, AuditLog::where('action', 'ACCESS_DENIED')
            ->where('actor_role', 'EMPLOYEE')
            ->where('reason', 'FORBIDDEN')
            ->count());

        // TW juga tidak punya izin plan.read
        config(['services.auth.mock_role' => 'TW']);
        $this->getJson('/projects/options')
            ->assertStatus(403)
            ->assertJsonPath('code', 'FORBIDDEN')
            ->assertJsonPath('permission', 'plan.read');

        Http::assertNothingSent();

        // Header untuk EMPLOYEE menampilkan nama proyek teks biasa tanpa dropdown pemilih
        config(['services.auth.mock_role' => 'EMPLOYEE']);
        $this->get('/projects/raci-matrix')
            ->assertOk()
            ->assertSee('Implementasi Sistem ERP Cloud Phase 1')
            ->assertDontSee('id="btnProjectSwitcher"', false)
            ->assertDontSee('id="projectSwitcherPanel"', false);

        // COO punya izin plan.read sehingga tetap boleh memuat opsi proyek
        config(['services.auth.mock_role' => 'COO']);
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::fake([
            'd1.test/api/v1/projects*' => Http::response([
                'data' => [
                    [
                        'projectId' => self::NEW_REGISTERED_ID,
                        'projectName' => 'Proyek untuk COO',
                        'clientName' => 'PT Klien COO',
                        'status' => 'REGISTERED',
                        'active' => true,
                    ],
                ],
                'meta' => ['total' => 1],
            ], 200),
        ]);

        $this->getJson('/projects/options')
            ->assertOk()
            ->assertJsonPath('source', 'd1')
            ->assertJsonPath('options.0.projectName', 'Proyek untuk COO');
    }
}
