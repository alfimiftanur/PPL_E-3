<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pengujian ISS-10: tombol tambah/hapus baris Deliverable & Timeline pada halaman Penyusunan Baseline,
 * status kelengkapan dinamis, penguncian tombol saat APPROVED, dan Distribusi Beban Kerja dinamis.
 */
class BaselineMatrixUiTest extends TestCase
{
    use RefreshDatabase;

    private const DRAFT_PROJECT_ID = '01924b1e-7f32-7a81-9b12-45e8a1234002';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        config(['services.auth.mock_role' => 'PM']);
    }

    public function test_empty_draft_shows_add_buttons_incomplete_status_and_hides_static_workload(): void
    {
        $setupHtml = $this->get('/projects/baseline-setup?projectId='.self::DRAFT_PROJECT_ID)
            ->assertOk()
            ->assertSee('id="btnAddScopeRow"', false)
            ->assertSee('id="btnAddDeliverableRow"', false)
            ->assertSee('id="btnAddTimelineRow"', false)
            ->assertSee('id="countBadgeDeliverable"', false)
            ->assertSee('id="countBadgeTimeline"', false)
            ->assertSee('Belum Lengkap', false)
            ->getContent();

        $this->assertMatchesRegularExpression('/id="baselineCompletenessSub"[^>]*>\s*Belum diisi:/s', $setupHtml);
        $this->assertDoesNotMatchRegularExpression('/id="baselineCompletenessSub"[^>]*>\s*Validasi struktur baseline lulus/s', $setupHtml);

        $this->assertDoesNotMatchRegularExpression('/id="btnAddDeliverableRow"[^>]*\sdisabled(?:[\s=>]|$)/', $setupHtml);
        $this->assertDoesNotMatchRegularExpression('/id="btnAddTimelineRow"[^>]*\sdisabled(?:[\s=>]|$)/', $setupHtml);

        $this->get('/projects/baseline-review?projectId='.self::DRAFT_PROJECT_ID)
            ->assertOk()
            ->assertDontSee('30 Hari Kerja', false)
            ->assertDontSee('Fase Core Ledger', false);
    }

    public function test_complete_baseline_updates_readiness_workload_and_disables_buttons_when_locked(): void
    {
        $url = '/api/v1/projects/'.self::DRAFT_PROJECT_ID;

        $this->postJson($url.'/baselines', [
            'matrices' => [
                'scope' => [['module' => 'Modul Inventori', 'description' => 'Kelola stok', 'picRole' => 'TL']],
                'deliverable' => [['module' => 'Dokumen Inventori', 'description' => 'Spec API', 'picRole' => 'TL']],
                'timeline' => [
                    [
                        'module' => 'Fase Implementasi Inventori',
                        'description' => '2026-12-21 s/d 2026-12-25',
                        'startDate' => '2026-12-21',
                        'endDate' => '2026-12-25',
                        'picRole' => 'TL',
                    ],
                ],
            ],
        ], $this->authHeaders())->assertOk();

        $setupDraftHtml = $this->get('/projects/baseline-setup?projectId='.self::DRAFT_PROJECT_ID)
            ->assertOk()
            ->assertSee('Lengkap (3/3 Matriks)', false)
            ->assertSee('Validasi struktur baseline lulus', false)
            ->assertSee('btn-delete-row', false)
            ->getContent();

        // Deliverable, Scope, dan Timeline memiliki tombol hapus aktif di dalam <main> saat DRAFT
        preg_match('/<main[^>]*>.*<\/main>/s', $setupDraftHtml, $draftMainMatch);
        $draftMainHtml = $draftMainMatch[0] ?? '';
        $this->assertSame(3, substr_count($draftMainHtml, 'class="btn-delete-row '));

        // Halaman peninjauan menghitung hari kerja nyata (21-25 Des 2026 = 5 hari kerja)
        $this->get('/projects/baseline-review?projectId='.self::DRAFT_PROJECT_ID)
            ->assertOk()
            ->assertSee('Total: 5 Hari Kerja', false)
            ->assertSee('Fase Implementasi Inventori', false)
            ->assertDontSee('30 Hari Kerja', false)
            ->assertDontSee('Fase Core Ledger', false);

        // Setujui baseline -> seluruh tombol tambah dan hapus baris harus disabled
        $this->postJson($url.'/baselines/approve', [], $this->authHeaders())->assertOk();

        $lockedFullHtml = $this->get('/projects/baseline-setup?projectId='.self::DRAFT_PROJECT_ID)
            ->assertOk()
            ->getContent();
        preg_match('/<main[^>]*>.*<\/main>/s', $lockedFullHtml, $lockedMainMatch);
        $lockedHtml = $lockedMainMatch[0] ?? '';

        $this->assertMatchesRegularExpression('/id="btnAddScopeRow"[^>]*\sdisabled(?:[\s=>]|$)/', $lockedHtml);
        $this->assertMatchesRegularExpression('/id="btnAddDeliverableRow"[^>]*\sdisabled(?:[\s=>]|$)/', $lockedHtml);
        $this->assertMatchesRegularExpression('/id="btnAddTimelineRow"[^>]*\sdisabled(?:[\s=>]|$)/', $lockedHtml);
        $this->assertSame(3, preg_match_all('/<button[^>]*\sdisabled(?:\s|=|>)[^>]*class="btn-delete-row/', $lockedHtml));
    }

    /** @return array<string, string> */
    private function authHeaders(): array
    {
        return [
            'Authorization' => 'Bearer '.config('services.auth.mock_token', 'mock-token'),
        ];
    }
}
