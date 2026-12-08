<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Pengujian integrasi modul F-2 (Master SDM & Tenaga Ahli):
 * Memvalidasi pengambilan data pegawai kanonis untuk melengkapi nama PM dan penanganan error graceful.
 */
class F2IntegrationTest extends TestCase
{
    use RefreshDatabase;

    private const EMPLOYEE_ID = '01929b4a-5f10-7a22-9d44-3c8f1b2e7a90';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        config([
            'services.d1.mode' => 'mock',
            'services.f2.mode' => 'real',
            'services.f2.base_url' => 'http://f2.test/api/v1',
            'services.f2.token' => 'token-coo',
        ]);
    }

    public function test_overview_memperkaya_nama_pm_dari_f2(): void
    {
        Http::fake([
            'f2.test/api/v1/referensi/sdm/*' => Http::response([
                'employeeId' => self::EMPLOYEE_ID,
                'nomorPegawai' => 'SDM-2026-001',
                'namaLengkap' => 'Sandy Walsh',
                'jabatanId' => '01929b4a-83a1-7d55-8b12-9f7c2e4a6b10',
                'namaJabatan' => 'Project Manager',
                'statusKerja' => 'karyawan',
            ], 200),
        ]);

        $this->get('/projects/overview')
            ->assertOk()
            ->assertSee('Sandy Walsh')
            ->assertSee('Sumber data SDM: F-2');

        Http::assertSent(fn ($r) => str_contains($r->url(), 'referensi/sdm') && $r->hasHeader('Authorization'));
    }

    public function test_f2_404_menampilkan_pesan_dan_halaman_tetap_berjalan(): void
    {
        Http::fake([
            'f2.test/api/v1/referensi/sdm/*' => Http::response(['code' => 404, 'message' => 'EMPLOYEE_NOT_FOUND'], 404),
        ]);

        $this->get('/projects/overview')
            ->assertOk()
            ->assertSee('Data PM tidak ditemukan di F-2')
            ->assertSee('EMPLOYEE_NOT_FOUND')
            ->assertDontSee('tidak terjangkau');
    }

    public function test_f2_tidak_terjangkau_menampilkan_pesan_tanpa_crash(): void
    {
        Http::fake(function () {
            throw new ConnectionException('Connection refused');
        });

        $this->get('/projects/overview')
            ->assertOk()
            ->assertSee('Referensi SDM F-2 tidak terjangkau')
            ->assertSee('F2_UNREACHABLE');
    }

    public function test_mode_mock_tidak_memanggil_f2(): void
    {
        config(['services.f2.mode' => 'mock']);
        Http::fake();

        $this->get('/projects/overview')->assertOk();

        Http::assertNothingSent();
    }

    public function test_overview_forwards_f1_session_jwt_to_f2_and_maps_jabatan_field(): void
    {
        $pmUuid = '01924b1e-7f32-7c40-8a01-9c0010100188';
        $secret = 'ganti-dengan-rahasia-acak-minimal-32-karakter';
        config([
            'services.f1.mode' => 'real',
            'services.f1.jwt_secret' => $secret,
        ]);

        $headerB64 = rtrim(strtr(base64_encode(json_encode(['alg' => 'HS256', 'typ' => 'JWT'])), '+/', '-_'), '=');
        $payloadB64 = rtrim(strtr(base64_encode(json_encode([
            'accountId' => $pmUuid,
            'roleCode' => 'PM',
            'iat' => time(),
            'exp' => time() + 3600,
        ])), '+/', '-_'), '=');
        $sigB64 = rtrim(strtr(base64_encode(hash_hmac('sha256', "{$headerB64}.{$payloadB64}", $secret, true)), '+/', '-_'), '=');
        $sessionJwt = "{$headerB64}.{$payloadB64}.{$sigB64}";

        Http::fake([
            'f2.test/api/v1/referensi/sdm/*' => Http::response([
                'employeeId' => self::EMPLOYEE_ID,
                'nomorPegawai' => 'SDM-2026-001',
                'namaLengkap' => 'Sandy Walsh',
                'jabatan' => 'Senior Project Manager',
                'statusKerja' => 'karyawan',
                'isArsip' => false,
            ], 200),
        ]);

        $this->withSession([
            'f1' => [
                'jwt' => $sessionJwt,
                'accountId' => $pmUuid,
                'roleCode' => 'PM',
                'name' => 'PM Uji',
                'expiresAt' => time() + 3600,
            ],
        ])->get('/projects/overview')
            ->assertOk()
            ->assertSee('Sandy Walsh')
            ->assertSee('Senior Project Manager')
            ->assertSee('Sumber data SDM: F-2');

        Http::assertSent(fn ($r) => str_contains($r->url(), 'referensi/sdm')
            && $r->header('Authorization')[0] === 'Bearer '.$sessionJwt);
    }

    public function test_f2_401_displays_unauthorized_message_instead_of_unreachable(): void
    {
        Http::fake([
            'f2.test/api/v1/referensi/sdm/*' => Http::response(['message' => 'Token invalid'], 401),
        ]);

        $this->get('/projects/overview')
            ->assertOk()
            ->assertSee('Akses ke F-2 ditolak')
            ->assertSee('F2_UNAUTHORIZED')
            ->assertDontSee('Referensi SDM F-2 tidak terjangkau');
    }
}
