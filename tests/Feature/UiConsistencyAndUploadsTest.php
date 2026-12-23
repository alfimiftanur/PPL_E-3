<?php

namespace Tests\Feature;

use App\Models\Baseline;
use App\Models\Kickoff;
use App\Models\MomKickoff;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UiConsistencyAndUploadsTest extends TestCase
{
    use RefreshDatabase;

    private const READY_PROJECT_ID = '01924b1e-7f32-7a81-9b12-45e8a1234567';

    private const DRAFT_PROJECT_ID = '01924b1e-7f32-7a81-9b12-45e8a1234002';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function authHeaders(): array
    {
        return ['Authorization' => 'Bearer mock-token'];
    }

    public function test_initial_analysis_page_hides_load_sample_button(): void
    {
        $this->get('/projects/initial-analysis')
            ->assertOk()
            ->assertDontSee('Muat Contoh Data', false)
            ->assertDontSee('btnLoadSample', false)
            ->assertSee('Kosongkan', false)
            ->assertSee('0 karakter', false);
    }

    public function test_baseline_setup_timeline_uses_date_pickers_and_validates_date_range(): void
    {
        $approvedHtml = $this->get('/projects/baseline-setup?projectId='.self::READY_PROJECT_ID)
            ->assertOk()
            ->assertSee('id="timelineTableBody"', false)
            ->assertSee('<input type="date"', false)
            ->getContent();

        $this->assertMatchesRegularExpression('/type="date"[^>]*disabled[^>]*class="timeline-start/', $approvedHtml);

        $url = '/api/v1/projects/'.self::DRAFT_PROJECT_ID.'/baselines';

        // Tanggal selesai lebih awal dari tanggal mulai ditolak 422
        $this->postJson($url, [
            'matrices' => [
                'timeline' => [
                    [
                        'module' => 'Modul Integrasi',
                        'startDate' => '2026-10-25',
                        'endDate' => '2026-10-20',
                        'picRole' => 'PM',
                    ],
                ],
            ],
        ], $this->authHeaders())
            ->assertStatus(422)
            ->assertJsonPath('code', 'VALIDATION_ERROR')
            ->assertJsonStructure(['code', 'message', 'errors' => ['matrices.timeline.0.endDate']]);

        // Tanggal valid disimpan dan diformat, lalu halaman setup DRAFT menampilkan date picker aktif
        $this->postJson($url, [
            'matrices' => [
                'timeline' => [
                    [
                        'module' => 'Modul Integrasi',
                        'startDate' => '2026-10-19',
                        'endDate' => '2026-10-23',
                        'picRole' => 'PM',
                    ],
                ],
            ],
        ], $this->authHeaders())
            ->assertOk()
            ->assertJsonPath('baseline.matrices.timeline.0.startDate', '2026-10-19')
            ->assertJsonPath('baseline.matrices.timeline.0.endDate', '2026-10-23')
            ->assertJsonPath('baseline.matrices.timeline.0.description', '2026-10-19 s/d 2026-10-23');

        $draftHtml = $this->get('/projects/baseline-setup?projectId='.self::DRAFT_PROJECT_ID)
            ->assertOk()
            ->assertSee('id="timelineTableBody"', false)
            ->assertSee('<input type="date"', false)
            ->assertSee('value="2026-10-19"', false)
            ->assertSee('value="2026-10-23"', false)
            ->getContent();

        $this->assertDoesNotMatchRegularExpression('/type="date"[^>]*disabled[^>]*class="timeline-start/', $draftHtml);
    }

    public function test_mom_kickoff_page_uses_file_input_and_accepts_multipart_file_upload(): void
    {
        $this->get('/projects/mom-kickoff?projectId='.self::READY_PROJECT_ID)
            ->assertOk()
            ->assertSee('type="file" id="momAttachmentFile"', false)
            ->assertSee('name="momFile"', false)
            ->assertDontSee('id="momAttachmentInput"', false);

        Storage::fake('public');

        $url = '/api/v1/projects/'.self::READY_PROJECT_ID.'/mom-kickoff';
        // ISS-09: MoM COMPLETED terkunci; set ke IN_PROGRESS untuk menguji alur upload berkas sah
        $seedKickoff = Kickoff::where('project_id', self::READY_PROJECT_ID)->latest('kickoff_id')->firstOrFail();
        MomKickoff::where('kickoff_id', $seedKickoff->kickoff_id)->update(['status' => 'IN_PROGRESS', 'completed_at' => null]);

        // Ekstensi terlarang ditolak 422
        $badFile = UploadedFile::fake()->create('malicious.exe', 50);
        $this->post($url, [
            'momFile' => $badFile,
            'approvals' => json_encode([
                ['participantName' => 'PM', 'participantRole' => 'PM', 'isApproved' => true],
            ]),
            'completeKickoff' => '0',
        ], array_merge($this->authHeaders(), ['Accept' => 'application/json']))
            ->assertStatus(422)
            ->assertJsonPath('code', 'VALIDATION_ERROR')
            ->assertJsonStructure(['errors' => ['momFile']]);

        // Berkas PDF sah tersimpan ke public disk
        $pdf = UploadedFile::fake()->create('MoM_Kickoff_Resmi.pdf', 120, 'application/pdf');
        $res = $this->post($url, [
            'momFile' => $pdf,
            'approvals' => json_encode([
                ['participantName' => 'Project Manager', 'participantRole' => 'PM', 'isApproved' => true],
            ]),
            'completeKickoff' => '1',
        ], array_merge($this->authHeaders(), ['Accept' => 'application/json']))
            ->assertOk()
            ->assertJsonPath('executionReadiness.readyForExecution', true);

        $storedPath = (string) $res->json('kickoff.momAttachment');
        $this->assertStringStartsWith('mom-attachments/'.self::READY_PROJECT_ID.'/mom-kickoff-resmi-', $storedPath);
        $this->assertStringEndsWith('.pdf', $storedPath);
        Storage::disk('public')->assertExists($storedPath);

        $kickoff = Kickoff::where('project_id', self::READY_PROJECT_ID)->latest('kickoff_id')->firstOrFail();
        $latestMom = MomKickoff::where('kickoff_id', $kickoff->kickoff_id)->firstOrFail();
        $this->assertSame($storedPath, $latestMom->mom_attachment);
    }

    public function test_all_project_pages_render_consistent_solid_breadcrumb_with_slash_separator(): void
    {
        config(['services.auth.mock_role' => 'PM']);

        $routes = [
            '/projects/initial-analysis',
            '/projects/baseline-setup',
            '/projects/planned-date',
            '/projects/baseline-review',
            '/projects/technical-plan',
            '/projects/resource-matrix',
            '/projects/raci-matrix',
            '/projects/kickoff-agenda',
            '/projects/mom-kickoff',
            '/projects/audit-log',
            '/projects/overview',
        ];

        foreach ($routes as $path) {
            $html = $this->get($path)->assertOk()->getContent();
            $this->assertMatchesRegularExpression('/<span[^>]*>\s*\/\s*<\/span>/', $html, "Separator breadcrumb tidak '/' pada {$path}");
            $this->assertStringContainsString('rounded-full bg-nimbus-primary text-white', $html, "Badge breadcrumb solid tidak ditemukan pada {$path}");
            $this->assertStringNotContainsString('bg-[#e3edff] text-nimbus-primary', $html, "Badge breadcrumb soft lama masih tampil pada {$path}");
        }
    }

    public function test_planned_date_page_uses_html5_date_picker_and_accepts_iso_date(): void
    {
        $html = $this->get('/projects/planned-date?projectId='.self::READY_PROJECT_ID)
            ->assertOk()
            ->assertSee('value="2026-10-19"', false)
            ->getContent();

        $this->assertMatchesRegularExpression('/type="date"[^>]*id="plannedDateInput"/s', $html);
        $this->assertDoesNotMatchRegularExpression('/type="text"[^>]*id="plannedDateInput"/s', $html);

        $nextMonday = Carbon::today('Asia/Jakarta')->next(Carbon::MONDAY);
        $expectedH1 = $nextMonday->copy()->subDays(3)->format('Y-m-d');
        $this->postJson('/api/v1/projects/'.self::READY_PROJECT_ID.'/planned-date', [
            'plannedDate' => $nextMonday->format('Y-m-d'),
        ], $this->authHeaders())
            ->assertOk()
            ->assertJsonPath('projectPlan.plannedDate', $nextMonday->format('Y-m-d'))
            ->assertJsonPath('projectPlan.dueDateH1', $expectedH1)
            ->assertJsonPath('projectPlan.dueDayName', 'Jumat');
    }

    public function test_global_centered_modal_and_action_alerts_are_wired_across_workflow_pages(): void
    {
        config(['services.auth.mock_role' => 'PM']);

        $interactiveRoutes = [
            '/projects/initial-analysis',
            '/projects/baseline-setup',
            '/projects/planned-date',
            '/projects/baseline-review',
            '/projects/technical-plan',
            '/projects/resource-matrix',
            '/projects/kickoff-agenda',
            '/projects/mom-kickoff',
        ];

        foreach ($interactiveRoutes as $path) {
            $html = $this->get($path)->assertOk()->getContent();
            $this->assertStringContainsString('id="e3ModalBackdrop"', $html, "Modal global tidak ditemukan pada {$path}");
            $this->assertStringContainsString('id="e3ModalAccentBar"', $html, "Accent bar modal tidak ditemukan pada {$path}");
            $this->assertStringContainsString('id="e3ModalBadge"', $html, "Badge modal tidak ditemukan pada {$path}");
            $this->assertStringContainsString('id="e3ModalCloseBtn"', $html, "Tombol tutup modal tidak ditemukan pada {$path}");
            $this->assertStringContainsString('window.e3Alert', $html, "Helper window.e3Alert tidak ditemukan pada {$path}");
            $this->assertStringContainsString('window.e3Confirm', $html, "Helper window.e3Confirm tidak ditemukan pada {$path}");
            $this->assertStringContainsString('window.e3Alert(', $html, "Pemanggilan window.e3Alert( belum terpasang pada {$path}");
            $this->assertMatchesRegularExpression('/id="e3ModalCancelBtn"[^>]*hidden[^>]*class="hidden\b(?![^"]*\binline-flex\b)/', $html, "Tombol Batal modal berpotensi bentrok kelas display pada {$path}");
            $this->assertMatchesRegularExpression('/id="e3ModalActionLink"[^>]*hidden[^>]*class="hidden\b(?![^"]*\binline-flex\b)/', $html, "Tautan aksi modal berpotensi bentrok kelas display pada {$path}");
        }

        $confirmRoutes = [
            '/projects/initial-analysis',
            '/projects/baseline-setup',
            '/projects/planned-date',
            '/projects/baseline-review',
            '/projects/technical-plan',
            '/projects/resource-matrix',
            '/projects/kickoff-agenda',
            '/projects/mom-kickoff',
        ];

        foreach ($confirmRoutes as $path) {
            $html = $this->get($path)->assertOk()->getContent();
            $this->assertStringContainsString('window.e3Confirm(', $html, "Pemanggilan window.e3Confirm( belum terpasang pada {$path}");
        }
    }

    public function test_project_pages_do_not_expose_internal_spec_codes_and_resource_matrix_respects_read_only(): void
    {
        config(['services.auth.mock_role' => 'PM']);

        $routes = [
            '/projects/initial-analysis',
            '/projects/baseline-setup',
            '/projects/planned-date',
            '/projects/baseline-review',
            '/projects/technical-plan',
            '/projects/resource-matrix',
            '/projects/raci-matrix',
            '/projects/kickoff-agenda',
            '/projects/mom-kickoff',
            '/projects/audit-log',
            '/projects/overview',
        ];

        foreach ($routes as $path) {
            $html = $this->get($path)->assertOk()->getContent();
            foreach (['ENT-K-', 'WI-02', 'WI-03', '(asumsi)'] as $internalCode) {
                $this->assertStringNotContainsString($internalCode, $html, "Kode internal {$internalCode} masih tampil pada {$path}");
            }
        }

        // Peran ADMIN (read-only pada Resource Matrix): seluruh input terkunci & tombol hapus tidak dirender
        config(['services.auth.mock_role' => 'ADMIN']);
        $adminHtml = $this->get('/projects/resource-matrix')
            ->assertOk()
            ->assertSee('Mode baca saja')
            ->getContent();

        $this->assertMatchesRegularExpression('/<tbody[^>]*>(.*?)<\/tbody>/s', $adminHtml);
        preg_match('/<tbody[^>]*>(.*?)<\/tbody>/s', $adminHtml, $tbodyMatch);
        $tbodyHtml = $tbodyMatch[1] ?? '';
        $this->assertStringNotContainsString('btn-rm-delete', $tbodyHtml);
        $this->assertMatchesRegularExpression('/<input[^>]*disabled[^>]*class="rm-role/', $tbodyHtml);
    }

    public function test_ringkasan_data_sidebar_menu_and_overview_redirect_follow_plan_read_permission(): void
    {
        config(['services.auth.mock_role' => 'PM']);

        $this->get('/projects/initial-analysis')
            ->assertOk()
            ->assertSee('Ringkasan Data')
            ->assertSee('href="'.route('projects.overview').'"', false);

        $this->get('/overview')->assertRedirect(route('projects.overview'));

        config(['services.auth.mock_role' => 'TW']);

        $this->get('/projects/raci-matrix')
            ->assertOk()
            ->assertDontSee('href="'.route('projects.overview').'"', false);
    }

    public function test_mom_upload_derives_extension_from_file_content_instead_of_filename(): void
    {
        Storage::fake('public');

        $url = '/api/v1/projects/'.self::READY_PROJECT_ID.'/mom-kickoff';
        // ISS-09: MoM COMPLETED terkunci; set ke IN_PROGRESS untuk menguji alur upload berkas sah
        $seedKickoff = Kickoff::where('project_id', self::READY_PROJECT_ID)->latest('kickoff_id')->firstOrFail();
        MomKickoff::where('kickoff_id', $seedKickoff->kickoff_id)->update(['status' => 'IN_PROGRESS', 'completed_at' => null]);
        $pdfBytes = "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF\n";
        $tmpPhp = tempnam(sys_get_temp_dir(), 'e3php');
        $tmpHtml = tempnam(sys_get_temp_dir(), 'e3htm');
        file_put_contents($tmpPhp, $pdfBytes);
        file_put_contents($tmpHtml, $pdfBytes);

        try {
            // 1. Nama berkas .php ditolak langsung oleh validasi mimes (422)
            $phpNamedPdf = new UploadedFile($tmpPhp, 'laporan.php', 'application/octet-stream', null, true);
            $this->post($url, [
                'momFile' => $phpNamedPdf,
                'approvals' => json_encode([
                    ['participantName' => 'Project Manager', 'participantRole' => 'PM', 'isApproved' => true],
                ]),
                'completeKickoff' => '1',
            ], array_merge($this->authHeaders(), ['Accept' => 'application/json']))
                ->assertStatus(422)
                ->assertJsonPath('code', 'VALIDATION_ERROR');

            // 2. Berkas spoofing ekstensi non-PHP (.html berisi PDF) disimpan memakai ekstensi isi (.pdf)
            $htmlNamedPdf = new UploadedFile($tmpHtml, 'laporan.html', 'application/octet-stream', null, true);
            $res = $this->post($url, [
                'momFile' => $htmlNamedPdf,
                'approvals' => json_encode([
                    ['participantName' => 'Project Manager', 'participantRole' => 'PM', 'isApproved' => true],
                ]),
                'completeKickoff' => '1',
            ], array_merge($this->authHeaders(), ['Accept' => 'application/json']))
                ->assertOk();

            $storedPath = (string) $res->json('kickoff.momAttachment');
            $this->assertStringStartsWith('mom-attachments/'.self::READY_PROJECT_ID.'/laporan-', $storedPath);
            $this->assertStringEndsWith('.pdf', $storedPath);
            $this->assertStringNotContainsString('.html', $storedPath);
            Storage::disk('public')->assertExists($storedPath);
        } finally {
            @unlink($tmpPhp);
            @unlink($tmpHtml);
        }
    }

    public function test_project_plan_print_page_accessible_by_pm_and_shows_four_sections(): void
    {
        config(['services.auth.mock_role' => 'PM']);

        $html = $this->get('/projects/project-plan/print?projectId='.self::READY_PROJECT_ID)
            ->assertOk()
            ->getContent();

        // Keempat judul bagian harus muncul
        $this->assertStringContainsString('Scope', $html);
        $this->assertStringContainsString('Deliverable', $html);
        $this->assertStringContainsString('Timeline', $html);
        $this->assertStringContainsString('Roadmap', $html);

        // Tombol cetak dan kembali harus ada
        $this->assertStringContainsString('window.print()', $html);
        $this->assertStringContainsString('window.close()', $html);
    }

    public function test_project_plan_print_page_shows_version_label_not_uuid(): void
    {
        config(['services.auth.mock_role' => 'PM']);

        $html = $this->get('/projects/project-plan/print?projectId='.self::READY_PROJECT_ID)
            ->assertOk()
            ->getContent();

        // versionLabel ("v1.0") harus tampil, UUID mentah tidak boleh bocor ke label "Versi Baseline"
        $this->assertMatchesRegularExpression('/VERSI BASELINE.*v\d+\.\d+/si', $html);
        $this->assertDoesNotMatchRegularExpression(
            '/VERSI BASELINE[^<]{0,200}[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}/si',
            $html,
            'UUID mentah tidak boleh muncul di bawah label Versi Baseline'
        );
    }

    public function test_project_plan_print_page_shows_pm_name_not_uuid_as_authorized_by(): void
    {
        config(['services.auth.mock_role' => 'PM']);

        $html = $this->get('/projects/project-plan/print?projectId='.self::READY_PROJECT_ID)
            ->assertOk()
            ->getContent();

        // "Disahkan oleh" harus menampilkan nama (Project Manager atau nama PM), bukan UUID
        $this->assertDoesNotMatchRegularExpression(
            '/DISAHKAN OLEH[^<]{0,200}[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}/si',
            $html,
            'UUID tidak boleh muncul sebagai nilai Disahkan oleh'
        );
    }

    public function test_project_plan_print_page_shows_unavailable_message_when_no_plan(): void
    {
        config(['services.auth.mock_role' => 'PM']);

        // Proyek draft belum punya project plan
        $this->get('/projects/project-plan/print?projectId='.self::DRAFT_PROJECT_ID)
            ->assertOk()
            ->assertSee('Project plan belum tersedia', false);
    }

    public function test_project_plan_print_page_returns_403_for_employee(): void
    {
        config(['services.auth.mock_role' => 'EMPLOYEE']);

        $this->get('/projects/project-plan/print?projectId='.self::READY_PROJECT_ID)
            ->assertStatus(403);
    }
}
