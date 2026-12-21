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
        Http::fake([
            'd1.test/api/v1/projects*' => Http::response([
                'data' => [
                    [
                        'projectId' => self::NEW_REGISTERED_ID,
                        'canonicalCode' => '202650',
                        'projectName' => 'Proyek List D-1',
                        'clientName' => 'PT Klien List',
                        'status' => 'REGISTERED',
                        'active' => true,
                        'indicativeValue' => 100000000,
                    ],
                ],
                'meta' => ['page' => 1, 'limit' => 100, 'total' => 1],
            ], 200),
        ]);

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

        $this->get('/projects/initial-analysis?projectId='.self::NEW_REGISTERED_ID)
            ->assertOk()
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
    }

    public function test_employee_does_not_auto_register_new_project(): void
    {
        config(['services.auth.mock_role' => 'EMPLOYEE']);

        Http::fake([
            'd1.test/api/v1/projects/'.self::NEW_REGISTERED_ID => Http::response([
                'projectId' => self::NEW_REGISTERED_ID,
                'projectName' => 'Proyek Baru Belum Direncanakan',
                'clientName' => 'PT Klien',
                'status' => 'REGISTERED',
                'active' => true,
            ], 200),
        ]);

        $this->get('/projects/raci-matrix?projectId='.self::NEW_REGISTERED_ID)
            ->assertOk()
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
        ]);

        $this->get('/projects/initial-analysis?projectId='.self::NEW_REVIEW_ID)
            ->assertStatus(422)
            ->assertSee('PROJECT_NOT_READY_FOR_PLANNING')
            ->assertSee('UNDER_REVIEW');

        $this->assertFalse(Project::where('project_id', self::NEW_REVIEW_ID)->exists());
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
}
