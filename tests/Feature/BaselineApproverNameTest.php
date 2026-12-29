<?php

namespace Tests\Feature;

use App\Models\ProjectPlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pengujian ISS-11: nama/peran penyetuju baseline harus menampilkan penyetuju sebenarnya
 * (misal COO) pada respons API, halaman peninjauan, ringkasan, dan PDF project plan.
 */
class BaselineApproverNameTest extends TestCase
{
    use RefreshDatabase;

    private const DRAFT_PROJECT_ID = '01924b1e-7f32-7a81-9b12-45e8a1234002';

    private const F1_SECRET = 'ganti-dengan-rahasia-acak-minimal-32-karakter';

    private const COO_UUID = '01924b1e-7f32-7c40-8a01-9c0010100888';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        config([
            'services.f1.mode' => 'real',
            'services.f1.jwt_secret' => self::F1_SECRET,
        ]);
    }

    public function test_coo_approval_without_name_shows_coo_role_across_api_review_and_pdf(): void
    {
        $jwt = $this->createJwt([
            'accountId' => self::COO_UUID,
            'roleCode' => 'COO',
        ]);
        $headers = ['Authorization' => "Bearer {$jwt}"];
        $url = '/api/v1/projects/'.self::DRAFT_PROJECT_ID;

        $this->seedCompleteDraftAndPlan($url, $headers);

        $approved = $this->postJson($url.'/baselines/approve', [], $headers)
            ->assertOk()
            ->assertJsonPath('baseline.approvedBy', self::COO_UUID)
            ->assertJsonPath('baseline.approvedByName', 'COO');

        $this->assertStringContainsString('disetujui oleh COO', (string) $approved->json('message'));

        // Halaman web memakai sesi login F-1
        $session = [
            'f1' => [
                'accountId' => self::COO_UUID,
                'roleCode' => 'COO',
                'name' => 'COO Uji',
            ],
            'f1.jwt' => $jwt,
        ];

        $this->withSession($session)
            ->get('/projects/baseline-review?projectId='.self::DRAFT_PROJECT_ID)
            ->assertOk()
            ->assertSee('disetujui oleh <strong>COO</strong>', false);

        $this->withSession($session)
            ->get('/projects/overview?projectId='.self::DRAFT_PROJECT_ID)
            ->assertOk()
            ->assertSee('COO');

        // Buat draf revisi v2 -> PDF tetap mencantumkan pengesah baseline APPROVED v1 (COO)
        $this->postJson($url.'/baselines/revisions', [], $headers)->assertStatus(201);

        $printHtml = $this->withSession($session)
            ->get('/projects/project-plan/print?projectId='.self::DRAFT_PROJECT_ID)
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('Disahkan oleh', $printHtml);
        $this->assertMatchesRegularExpression('/Disahkan oleh<\/p>\s*<p[^>]*>\s*COO\s*<\/p>/s', $printHtml);
    }

    public function test_coo_approval_with_name_shows_actual_name_across_api_review_and_pdf(): void
    {
        $jwt = $this->createJwt([
            'accountId' => self::COO_UUID,
            'roleCode' => 'COO',
            'name' => 'Yuril Salsabila',
        ]);
        $headers = ['Authorization' => "Bearer {$jwt}"];
        $url = '/api/v1/projects/'.self::DRAFT_PROJECT_ID;

        $this->seedCompleteDraftAndPlan($url, $headers);

        $approved = $this->postJson($url.'/baselines/approve', [], $headers)
            ->assertOk()
            ->assertJsonPath('baseline.approvedBy', self::COO_UUID)
            ->assertJsonPath('baseline.approvedByName', 'Yuril Salsabila');

        $this->assertStringContainsString('disetujui oleh Yuril Salsabila', (string) $approved->json('message'));

        $session = [
            'f1' => [
                'accountId' => self::COO_UUID,
                'roleCode' => 'COO',
                'name' => 'Yuril Salsabila',
            ],
            'f1.jwt' => $jwt,
        ];

        $this->withSession($session)
            ->get('/projects/baseline-review?projectId='.self::DRAFT_PROJECT_ID)
            ->assertOk()
            ->assertSee('disetujui oleh <strong>Yuril Salsabila</strong>', false);

        $this->withSession($session)
            ->get('/projects/overview?projectId='.self::DRAFT_PROJECT_ID)
            ->assertOk()
            ->assertSee('Yuril Salsabila');

        $printHtml = $this->withSession($session)
            ->get('/projects/project-plan/print?projectId='.self::DRAFT_PROJECT_ID)
            ->assertOk()
            ->getContent();

        $this->assertMatchesRegularExpression('/Disahkan oleh<\/p>\s*<p[^>]*>\s*Yuril Salsabila\s*<\/p>/s', $printHtml);
    }

    /** @param array<string, string> $headers */
    private function seedCompleteDraftAndPlan(string $url, array $headers): void
    {
        $this->postJson($url.'/baselines', [
            'matrices' => [
                'scope' => [['module' => 'Modul Core', 'description' => 'Ruang lingkup', 'picRole' => 'TL']],
                'deliverable' => [['module' => 'Deliverable Core', 'description' => 'Dokumen', 'picRole' => 'TL']],
                'timeline' => [[
                    'module' => 'Fase 1',
                    'description' => '2026-12-21 s/d 2026-12-25',
                    'startDate' => '2026-12-21',
                    'endDate' => '2026-12-25',
                    'picRole' => 'TL',
                ]],
            ],
        ], $headers)->assertOk();

        ProjectPlan::updateOrCreate(
            ['project_id' => self::DRAFT_PROJECT_ID],
            [
                'planned_date' => '2026-12-28',
                'due_date_h1' => '2026-12-25',
                'scope_section' => 'Scope test',
                'deliverable_section' => 'Deliverable test',
                'timeline_section' => 'Timeline test',
                'roadmap_section' => 'Roadmap test',
                'updated_by' => self::COO_UUID,
            ]
        );
    }

    /** @param array<string, mixed> $claims */
    private function createJwt(array $claims): string
    {
        $header = $this->base64Url((string) json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
        $payload = $this->base64Url((string) json_encode(array_merge([
            'iat' => time(),
            'exp' => time() + 3600,
        ], $claims)));
        $sig = $this->base64Url(hash_hmac('sha256', "{$header}.{$payload}", self::F1_SECRET, true));

        return "{$header}.{$payload}.{$sig}";
    }

    private function base64Url(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
