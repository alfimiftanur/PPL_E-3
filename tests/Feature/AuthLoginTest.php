<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AuthLoginTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'ganti-dengan-rahasia-acak-minimal-32-karakter';

    private const PROJECT_ID = '01924b1e-7f32-7a81-9b12-45e8a1234567';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        config([
            'services.f1.mode' => 'real',
            'services.f1.base_url' => 'http://f1.test',
            'services.f1.jwt_secret' => self::SECRET,
        ]);
    }

    public function test_unauthenticated_project_page_redirects_to_login_in_real_mode_and_stays_open_in_mock_mode(): void
    {
        $this->get('/projects/initial-analysis')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('Masuk');

        config(['services.f1.mode' => 'mock']);
        $this->get('/projects/initial-analysis')->assertOk();
        $this->get('/login')->assertOk()->assertSee('Mode tiruan (F1_MODE=mock)');
    }

    public function test_login_with_f1_stores_jwt_in_session_and_requires_csrf_for_api_writes(): void
    {
        $pmUuid = '01924b1e-7f32-7c40-8a01-9c0010100188';
        $jwt = $this->createJwt(['accountId' => $pmUuid, 'roleCode' => 'PM']);

        Http::fake([
            'f1.test/auth/login' => Http::response([
                'accessToken' => $jwt,
                'tokenType' => 'Bearer',
                'expiresIn' => 3600,
                'account' => [
                    'accountId' => $pmUuid,
                    'name' => 'Amaliyah PM',
                    'roleCode' => 'PM',
                ],
            ], 200),
        ]);

        $loginRes = $this->post('/login', [
            'emailOrUsername' => 'amaliyah',
            'password' => 'Password123!',
        ]);
        $loginRes->assertRedirect('/projects/initial-analysis');

        $sessionCookie = $loginRes->getCookie((string) config('session.cookie'), true);
        $this->assertNotNull($sessionCookie);
        $cookieValue = $sessionCookie->getValue();

        $this->withCredentials()
            ->withCookie((string) config('session.cookie'), $cookieValue)
            ->get('/projects/initial-analysis')
            ->assertOk()
            ->assertSee('Amaliyah PM')
            ->assertSee('PM')
            ->assertDontSee($jwt);

        // API GET via session cookie works without Bearer header
        $this->withCredentials()
            ->withCookie((string) config('session.cookie'), $cookieValue)
            ->getJson('/api/v1/projects/'.self::PROJECT_ID.'/overview')
            ->assertOk();

        // Session-based POST without matching X-CSRF-TOKEN is rejected with 419
        $this->withCredentials()
            ->withCookie((string) config('session.cookie'), $cookieValue)
            ->withHeaders(['X-CSRF-TOKEN' => 'wrong-token'])
            ->postJson('/api/v1/projects/'.self::PROJECT_ID.'/initial-analysis', [
                'projectNeed' => 'Kebutuhan sesi',
                'projectCondition' => 'Kondisi sesi',
            ])
            ->assertStatus(419)
            ->assertJsonPath('code', 'CSRF_TOKEN_MISMATCH');

        // Session-based POST with valid X-CSRF-TOKEN succeeds and sets createdBy from F-1 JWT
        $this->withCredentials()
            ->withCookie((string) config('session.cookie'), $cookieValue)
            ->withHeaders(['X-CSRF-TOKEN' => csrf_token()])
            ->postJson('/api/v1/projects/'.self::PROJECT_ID.'/initial-analysis', [
                'projectNeed' => 'Kebutuhan sesi',
                'projectCondition' => 'Kondisi sesi',
            ])
            ->assertOk()
            ->assertJsonPath('initialAnalysis.createdBy', $pmUuid);

        // Logout clears session and blocks subsequent project access
        $this->post('/logout')->assertRedirect('/login');
        $this->get('/projects/initial-analysis')->assertRedirect('/login');
    }

    public function test_login_rejects_disallowed_role_bad_password_and_rate_limits(): void
    {
        $guestJwt = $this->createJwt(['accountId' => '01924b1e-7f32-7c40-8a01-9c0010100177', 'roleCode' => 'GUEST']);

        Http::fake([
            'f1.test/auth/login' => Http::sequence()
                ->push([
                    'accessToken' => $guestJwt,
                    'account' => ['accountId' => '01924b1e-7f32-7c40-8a01-9c0010100177', 'name' => 'Tamu', 'roleCode' => 'GUEST'],
                ], 200)
                ->push(['code' => 'INVALID_CREDENTIALS'], 401)
                ->push(['code' => 'INVALID_CREDENTIALS'], 401)
                ->push(['code' => 'INVALID_CREDENTIALS'], 401)
                ->push(['code' => 'INVALID_CREDENTIALS'], 401)
                ->push(['code' => 'INVALID_CREDENTIALS'], 401),
        ]);

        // Unknown role rejected
        $this->from('/login')->post('/login', [
            'emailOrUsername' => 'tamu',
            'password' => 'Password123!',
        ])->assertRedirect('/login')->assertSessionHasErrors('login');

        // 5 failed attempts trigger rate limit on 6th attempt
        for ($i = 0; $i < 5; $i++) {
            $this->from('/login')->post('/login', [
                'emailOrUsername' => 'user.limit',
                'password' => 'salah',
            ])->assertRedirect('/login')->assertSessionHasErrors('login');
        }

        $this->from('/login')->post('/login', [
            'emailOrUsername' => 'user.limit',
            'password' => 'salah',
        ])->assertRedirect('/login')->assertSessionHasErrors('login');
    }

    public function test_login_handles_f1_unreachable(): void
    {
        Http::fake(fn () => throw new ConnectionException('Connection refused'));

        $this->from('/login')->post('/login', [
            'emailOrUsername' => 'super.admin',
            'password' => 'Password123!',
        ])->assertRedirect('/login')->assertSessionHasErrors('login');
    }

    public function test_authenticated_pages_send_no_store_cache_headers_to_block_back_after_logout(): void
    {
        $pmUuid = '01924b1e-7f32-7c40-8a01-9c0010100188';
        $jwt = $this->createJwt(['accountId' => $pmUuid, 'roleCode' => 'PM']);

        Http::fake([
            'f1.test/auth/login' => Http::response([
                'accessToken' => $jwt,
                'tokenType' => 'Bearer',
                'expiresIn' => 3600,
                'account' => ['accountId' => $pmUuid, 'name' => 'PM Uji', 'roleCode' => 'PM'],
            ], 200),
        ]);

        $loginRes = $this->post('/login', [
            'emailOrUsername' => 'pm.uji',
            'password' => 'Password123!',
        ])->assertRedirect('/projects/initial-analysis');

        $cookieValue = $loginRes->getCookie((string) config('session.cookie'), true)->getValue();
        $pageRes = $this->withCredentials()
            ->withCookie((string) config('session.cookie'), $cookieValue)
            ->get('/projects/initial-analysis')
            ->assertOk();

        $cacheControl = (string) $pageRes->headers->get('Cache-Control');
        $this->assertStringContainsString('no-store', $cacheControl);
        $this->assertStringContainsString('no-cache', $cacheControl);
        $this->assertSame('no-cache', $pageRes->headers->get('Pragma'));
    }

    public function test_login_clears_unauthorized_intended_url_and_redirects_to_role_default(): void
    {
        $empUuid = '01924b1e-7f32-7c40-8a01-9c0010100211';
        $empJwt = $this->createJwt(['accountId' => $empUuid, 'roleCode' => 'EMPLOYEE']);
        $tlUuid = '01924b1e-7f32-7c40-8a01-9c0010100212';
        $tlJwt = $this->createJwt(['accountId' => $tlUuid, 'roleCode' => 'TL']);

        Http::fake([
            'f1.test/auth/login' => Http::sequence()
                ->push([
                    'accessToken' => $empJwt,
                    'account' => ['accountId' => $empUuid, 'name' => 'Dwi Employee', 'roleCode' => 'EMPLOYEE'],
                ], 200)
                ->push([
                    'accessToken' => $tlJwt,
                    'account' => ['accountId' => $tlUuid, 'name' => 'Amaliyah TL', 'roleCode' => 'TL'],
                ], 200),
        ]);

        // EMPLOYEE mencoba halaman khusus plan.read -> diarahkan ke /login, lalu login -> masuk RACI (bukan 403)
        $this->get('/projects/initial-analysis')->assertRedirect('/login');
        $this->post('/login', [
            'emailOrUsername' => 'dwi.saputra',
            'password' => 'Password123!',
        ])->assertRedirect('/projects/raci-matrix');

        $this->post('/logout')->assertRedirect('/login');

        // TL mencoba halaman khusus audit.read -> login -> masuk default plan.read (bukan 403)
        $this->get('/projects/audit-log')->assertRedirect('/login');
        $this->post('/login', [
            'emailOrUsername' => 'amaliyah.tl',
            'password' => 'Password123!',
        ])->assertRedirect('/projects/initial-analysis');
    }

    public function test_env_example_uses_persistent_cache_store_for_rate_limiter(): void
    {
        $envExample = file_get_contents(base_path('.env.example'));
        $this->assertIsString($envExample);
        $this->assertStringContainsString('CACHE_STORE=file', $envExample);
        $this->assertStringNotContainsString('CACHE_STORE=array', $envExample);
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
        $sigB64 = rtrim(strtr(base64_encode(hash_hmac('sha256', "{$headerB64}.{$payloadB64}", self::SECRET, true)), '+/', '-_'), '=');

        return "{$headerB64}.{$payloadB64}.{$sigB64}";
    }
}
