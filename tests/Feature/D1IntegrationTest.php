<?php

namespace Tests\Feature;

use App\Services\ProjectWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Halaman Ringkasan Data memanggil D-1 (API 7) pada mode real; Http::fake menggantikan D-1. */
class D1IntegrationTest extends TestCase
{
    use RefreshDatabase;

    private const ID = '01924b1e-7f32-7a81-9b12-45e8a1234567';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        config(['services.d1.mode' => 'real', 'services.d1.base_url' => 'http://d1.test/api/v1']);
    }

    public function test_overview_memakai_data_proyek_dari_d1(): void
    {
        Http::fake(['d1.test/*' => Http::response([
            'projectId' => self::ID,
            'canonicalCode' => '202601',
            'projectName' => 'Implementasi Sistem ERP Cloud Phase 1',
            'clientName' => 'PT Fikri Solusi Mandiri',
            'amEmployeeId' => '01929b4a-6e2a-7b3f-8c71-0ab4e3d9f2a1',
            'amName' => 'Fikri Lazuardi Fadilla',
            'pmEmployeeId' => '01929b4a-5f10-7a22-9d44-3c8f1b2e7a01',
            'pmName' => 'Haekal Khadafy',
            'status' => 'REGISTERED',
            'active' => true,
            'indicativeValue' => 950000000,
            'auditLogs' => [],
        ], 200)]);

        $this->get('/projects/overview')
            ->assertOk()
            ->assertSee('Implementasi Sistem ERP Cloud Phase 1')
            ->assertSee('PT Fikri Solusi Mandiri')
            ->assertSee('Haekal Khadafy')
            ->assertDontSee('950000000');

        Http::assertSent(fn ($r) => $r->url() === 'http://d1.test/api/v1/projects/'.self::ID && $r->hasHeader('Authorization'));
    }

    public function test_d1_404_menampilkan_pesan_dan_state_e3_tidak_berubah(): void
    {
        Http::fake(['d1.test/*' => Http::response(['code' => 'PROJECT_NOT_FOUND'], 404)]);
        $before = app(ProjectWorkflowService::class)->getState(self::ID);

        $this->get('/projects/overview')
            ->assertOk()
            ->assertSee('Data proyek tidak tersedia dari D-1')
            ->assertSee('PROJECT_NOT_FOUND');

        $this->assertSame($before, app(ProjectWorkflowService::class)->getState(self::ID));
    }

    public function test_d1_tidak_terjangkau_menampilkan_pesan(): void
    {
        Http::fake(function () {
            throw new ConnectionException('Connection refused');
        });

        $this->get('/projects/overview')
            ->assertOk()
            ->assertSee('Data proyek tidak tersedia dari D-1')
            ->assertSee('D1_UNREACHABLE');
    }

    public function test_mode_mock_tidak_memanggil_d1(): void
    {
        config(['services.d1.mode' => 'mock']);
        Http::fake();

        $this->get('/projects/overview')->assertOk();

        Http::assertNothingSent();
    }

    public function test_overview_and_web_pages_return_400_for_invalid_project_id_instead_of_default_project(): void
    {
        Http::fake();

        $this->get('/projects/overview?projectId=123')
            ->assertStatus(400)
            ->assertSee('INVALID_PROJECT_ID_FORMAT')
            ->assertSee('123')
            ->assertDontSee('Implementasi Sistem ERP Cloud Phase 1')
            ->assertDontSee(self::ID);

        Http::assertNothingSent();

        $this->get('/projects/technical-plan?projectId=bukan-uuid')
            ->assertStatus(400)
            ->assertSee('INVALID_PROJECT_ID_FORMAT')
            ->assertDontSee('Implementasi Sistem ERP Cloud Phase 1');

        config(['services.d1.mode' => 'mock']);
        $this->get('/projects/overview')
            ->assertOk()
            ->assertSee(self::ID);
    }

    public function test_overview_menampilkan_field_lengkap_d1_termasuk_active_tanggal_dan_timestamp_wib(): void
    {
        $draftId = '01924b1e-7f32-7a81-9b12-45e8a1234002';

        Http::fake([
            'd1.test/api/v1/projects/'.self::ID => Http::response([
                'projectId' => self::ID,
                'canonicalCode' => '202601',
                'projectName' => 'Implementasi Sistem ERP Cloud Phase 1',
                'clientName' => 'PT Fikri Solusi Mandiri',
                'amEmployeeId' => '01929b4a-6e2a-7b3f-8c71-0ab4e3d9f2a1',
                'amName' => 'Fikri Lazuardi Fadilla',
                'pmEmployeeId' => '01929b4a-5f10-7a22-9d44-3c8f1b2e7a01',
                'pmName' => 'Haekal Khadafy',
                'startDate' => '2026-03-01',
                'targetEndDate' => '2026-08-31',
                'status' => 'REGISTERED',
                'active' => true,
                'createdAt' => '2026-02-15T08:30:00+07:00',
                'updatedAt' => '2026-02-18T10:00:00+07:00',
                'indicativeValue' => 950000000,
            ], 200),
            'd1.test/api/v1/projects/'.$draftId => Http::response([
                'projectId' => $draftId,
                'canonicalCode' => null,
                'projectName' => 'Integrasi Sistem Gudang & Otomasi Logistik',
                'clientName' => 'PT Haekal Kreasi Nusantara',
                'amEmployeeId' => '01929b4a-6e2a-7b3f-8c71-0ab4e3d9f2a1',
                'amName' => 'Fikri Lazuardi Fadilla',
                'pmEmployeeId' => '01929b4a-5f10-7a22-9d44-3c8f1b2e7a01',
                'pmName' => 'Haekal Khadafy',
                'startDate' => '2026-04-01',
                'targetEndDate' => '2026-09-30',
                'status' => 'UNDER_REVIEW',
                'active' => false,
                'createdAt' => '2026-02-15T01:30:00Z',
                'updatedAt' => '2026-02-18T03:00:00Z',
            ], 200),
        ]);

        $this->get('/projects/overview?projectId='.self::ID)
            ->assertOk()
            ->assertSee('Fikri Lazuardi Fadilla')
            ->assertSee('Aktif (true)')
            ->assertSee('2026-03-01')
            ->assertSee('2026-08-31')
            ->assertSee('2026-02-15T08:30:00+07:00')
            ->assertSee('2026-02-18T10:00:00+07:00')
            ->assertDontSee('950000000');

        $this->get('/projects/overview?projectId='.$draftId)
            ->assertOk()
            ->assertSee('UNDER_REVIEW')
            ->assertSee('Tidak aktif (false)')
            ->assertSee('2026-04-01')
            ->assertSee('2026-09-30')
            ->assertSee('2026-02-15T08:30:00+07:00')
            ->assertSee('2026-02-18T10:00:00+07:00');
    }

    public function test_overview_meneruskan_x_correlation_id_konsisten_ke_d1_dan_f2(): void
    {
        $pmEmployeeId = '01929b4a-5f10-7a22-9d44-3c8f1b2e7a01';
        config([
            'services.d1.mode' => 'real',
            'services.d1.base_url' => 'http://d1.test/api/v1',
            'services.f2.mode' => 'real',
            'services.f2.base_url' => 'http://f2.test/api/v1',
        ]);

        Http::fake([
            'd1.test/api/v1/projects/*' => Http::response([
                'projectId' => self::ID,
                'canonicalCode' => '202601',
                'projectName' => 'Implementasi Sistem ERP Cloud Phase 1',
                'clientName' => 'PT Fikri Solusi Mandiri',
                'amName' => 'Fikri Lazuardi Fadilla',
                'pmEmployeeId' => $pmEmployeeId,
                'pmName' => 'Haekal Khadafy',
                'startDate' => '2026-03-01',
                'targetEndDate' => '2026-08-31',
                'status' => 'REGISTERED',
                'active' => true,
                'createdAt' => '2026-02-15T08:30:00+07:00',
                'updatedAt' => '2026-02-18T10:00:00+07:00',
            ], 200),
            'f2.test/api/v1/referensi/sdm/*' => Http::response([
                'employeeId' => $pmEmployeeId,
                'nomorPegawai' => 'SDM-2026-001',
                'namaLengkap' => 'Sandy Walsh',
                'namaJabatan' => 'Project Manager',
                'statusKerja' => 'karyawan',
            ], 200),
        ]);

        // 1. Menerima X-Request-Id dan meneruskan sebagai X-Correlation-Id ke D-1 serta F-2
        $res1 = $this->withHeaders(['X-Request-Id' => 'corr-e3-lintas-001'])
            ->get('/projects/overview?projectId='.self::ID)
            ->assertOk()
            ->assertHeader('X-Request-Id', 'corr-e3-lintas-001')
            ->assertHeader('X-Correlation-Id', 'corr-e3-lintas-001');

        $recorded = Http::recorded();
        $this->assertCount(2, $recorded);
        $this->assertSame(['corr-e3-lintas-001'], $recorded[0][0]->header('X-Correlation-Id'));
        $this->assertSame(['corr-e3-lintas-001'], $recorded[1][0]->header('X-Correlation-Id'));

        // 2. Menerima X-Correlation-Id langsung dan meneruskan identik ke D-1 serta F-2
        $this->withHeaders(['X-Correlation-Id' => 'corr-direct-002'])
            ->get('/projects/overview?projectId='.self::ID)
            ->assertOk()
            ->assertHeader('X-Request-Id', 'corr-direct-002')
            ->assertHeader('X-Correlation-Id', 'corr-direct-002');

        $recorded = Http::recorded();
        $this->assertCount(4, $recorded);
        $this->assertSame(['corr-direct-002'], $recorded[2][0]->header('X-Correlation-Id'));
        $this->assertSame(['corr-direct-002'], $recorded[3][0]->header('X-Correlation-Id'));

        // 3. Tanpa header korelasi masuk -> membangkitkan satu UUID korelasi yang sama di respons dan request keluar
        $res3 = $this->get('/projects/overview?projectId='.self::ID)->assertOk();
        $generatedCorrelationId = $res3->headers->get('X-Correlation-Id');
        $this->assertNotEmpty($generatedCorrelationId);
        $this->assertSame($generatedCorrelationId, $res3->headers->get('X-Request-Id'));

        $recorded = Http::recorded();
        $this->assertCount(6, $recorded);
        $this->assertSame([$generatedCorrelationId], $recorded[4][0]->header('X-Correlation-Id'));
        $this->assertSame([$generatedCorrelationId], $recorded[5][0]->header('X-Correlation-Id'));
    }

    public function test_initial_analysis_card_displays_active_project_from_e3_and_d1_without_legacy_hardcoded_text(): void
    {
        $draftId = '01924b1e-7f32-7a81-9b12-45e8a1234002';
        $missingId = '01924b1e-7f32-7a81-9b12-45e8a1234568';

        // 1. Mode mock -> baca dari basis data E-3 dan tampilkan label sumber mock
        config(['services.d1.mode' => 'mock']);
        $this->get('/projects/initial-analysis?projectId='.self::ID)
            ->assertOk()
            ->assertSee('Implementasi Sistem ERP Cloud Phase 1')
            ->assertSee('Kode: 202601')
            ->assertSee('ID: '.self::ID)
            ->assertSee('PT Fikri Solusi Mandiri')
            ->assertSee('REGISTERED')
            ->assertSee('SUMBER DATA: BASIS DATA E-3 (MODE MOCK)')
            ->assertDontSee('PRJ-ANU-2026-001')
            ->assertDontSee('Sistem Terpadu Nimbus Core Enterprise ERP')
            ->assertDontSee('PT Nusantara Sejahtera Pratama')
            ->assertDontSee('TERHUBUNG SECARA REAL-TIME');

        $draftHtml = $this->get('/projects/initial-analysis?projectId='.$draftId)
            ->assertOk()
            ->assertSee('Integrasi Sistem Gudang &amp; Otomasi Logistik', false)
            ->assertSee('PT Haekal Kreasi Nusantara')
            ->assertSee('UNDER_REVIEW')
            ->assertSee('Kode: -')
            ->assertDontSee('PRJ-ANU-2026-001')
            ->assertDontSee('Sistem Terpadu Nimbus Core Enterprise ERP')
            ->getContent();
        $this->assertMatchesRegularExpression('/const\s+PROJECT_ID\s*=\s*"'.$draftId.'"/', $draftHtml);

        // 2. Mode real (200 OK) -> perbarui kartu dengan data langsung D-1 dan teruskan X-Correlation-Id
        config(['services.d1.mode' => 'real']);
        Http::fake([
            'd1.test/api/v1/projects/'.self::ID => Http::response([
                'projectId' => self::ID,
                'canonicalCode' => '202601',
                'projectName' => 'Implementasi Sistem ERP Cloud Phase 1',
                'clientName' => 'PT Fikri Solusi Mandiri',
                'amName' => 'Fikri Lazuardi Fadilla',
                'pmEmployeeId' => '01929b4a-5f10-7a22-9d44-3c8f1b2e7a98',
                'pmName' => 'PM Uji',
                'startDate' => '2026-03-01',
                'targetEndDate' => '2026-08-31',
                'status' => 'REGISTERED',
                'active' => true,
                'createdAt' => '2026-02-15T08:30:00+07:00',
                'updatedAt' => '2026-02-18T10:00:00+07:00',
            ], 200),
            'd1.test/api/v1/projects/'.$missingId => Http::response([
                'code' => 'PROJECT_NOT_FOUND',
                'message' => 'Project not found',
            ], 404),
        ]);

        $this->withHeaders(['X-Correlation-Id' => 'corr-init-d1-01'])
            ->get('/projects/initial-analysis?projectId='.self::ID)
            ->assertOk()
            ->assertHeader('X-Correlation-Id', 'corr-init-d1-01')
            ->assertSee('SUMBER DATA: D-1 (MODE NYATA)')
            ->assertSee('Implementasi Sistem ERP Cloud Phase 1')
            ->assertSee('Fikri Lazuardi Fadilla')
            ->assertSee('Tgl Mulai: 2026-03-01');

        Http::assertSent(fn ($request) => $request->url() === 'http://d1.test/api/v1/projects/'.self::ID
            && $request->header('X-Correlation-Id') === ['corr-init-d1-01']);

        // 3. Mode real (404 PROJECT_NOT_FOUND) -> fallback ke basis data E-3 tanpa error
        $this->get('/projects/initial-analysis?projectId='.$missingId)
            ->assertOk()
            ->assertSee('SUMBER DATA: FALLBACK E-3 (PROJECT_NOT_FOUND)');
    }
}
