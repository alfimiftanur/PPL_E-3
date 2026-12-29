<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Pengujian ISS-12 (#68): formulir Analisis Awal harus disembunyikan
 * ketika proyek tidak ditemukan di E-3 maupun D-1.
 */
class InitialAnalysisProjectNotFoundTest extends TestCase
{
    use RefreshDatabase;

    private const EXISTING_ID = '01924b1e-7f32-7a81-9b12-45e8a1234567';

    private const MISSING_ID = '01924b1e-7f32-7a81-9b12-45e8a1234568';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        config([
            'services.d1.base_url' => 'http://d1.test/api/v1',
            'services.auth.mock_role' => 'PM',
        ]);
    }

    public function test_hides_initial_analysis_form_when_project_not_found_in_real_d1_mode(): void
    {
        config(['services.d1.mode' => 'real']);

        Http::fake([
            'd1.test/api/v1/projects/'.self::MISSING_ID => Http::response([
                'code' => 'PROJECT_NOT_FOUND',
                'message' => 'Project not found',
            ], 404),
        ]);

        $this->get('/projects/initial-analysis?projectId='.self::MISSING_ID)
            ->assertOk()
            ->assertSee('PROJECT_NOT_FOUND')
            ->assertSee('id="projectNotFoundBanner"', false)
            ->assertSee('Proyek Tidak Ditemukan')
            ->assertDontSee('id="analysisForm"', false)
            ->assertDontSee('id="projectNeed"', false)
            ->assertDontSee('id="projectCondition"', false)
            ->assertDontSee('id="btnSaveAnalysis"', false);
    }

    public function test_hides_initial_analysis_form_when_project_not_found_in_mock_mode(): void
    {
        config(['services.d1.mode' => 'mock']);

        $this->get('/projects/initial-analysis?projectId='.self::MISSING_ID)
            ->assertOk()
            ->assertSee('PROJECT_NOT_FOUND')
            ->assertSee('id="projectNotFoundBanner"', false)
            ->assertSee('Proyek Tidak Ditemukan')
            ->assertDontSee('id="analysisForm"', false)
            ->assertDontSee('id="btnSaveAnalysis"', false);
    }

    public function test_shows_initial_analysis_form_for_existing_project_in_mock_and_real_modes(): void
    {
        config(['services.d1.mode' => 'mock']);

        $this->get('/projects/initial-analysis?projectId='.self::EXISTING_ID)
            ->assertOk()
            ->assertDontSee('id="projectNotFoundBanner"', false)
            ->assertSee('id="analysisForm"', false)
            ->assertSee('id="btnSaveAnalysis"', false);

        config(['services.d1.mode' => 'real']);

        Http::fake([
            'd1.test/api/v1/projects/'.self::EXISTING_ID => Http::response([
                'projectId' => self::EXISTING_ID,
                'canonicalCode' => '202601',
                'projectName' => 'Implementasi Sistem ERP Cloud Phase 1',
                'clientName' => 'PT Maju Jaya',
                'status' => 'REGISTERED',
                'active' => true,
            ], 200),
        ]);

        $this->get('/projects/initial-analysis?projectId='.self::EXISTING_ID)
            ->assertOk()
            ->assertDontSee('id="projectNotFoundBanner"', false)
            ->assertSee('id="analysisForm"', false)
            ->assertSee('id="btnSaveAnalysis"', false);
    }
}
