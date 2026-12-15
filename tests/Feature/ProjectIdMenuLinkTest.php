<?php

namespace Tests\Feature;

use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectIdMenuLinkTest extends TestCase
{
    use RefreshDatabase;

    private const P2 = '01924b1e-7f32-7a81-9b12-45e8a1234002';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function loginSebagaiPm(): void
    {
        config(['services.auth.mock_role' => 'PM']);
    }

    private function linkProyek(string $html): array
    {
        $dom = new DOMDocument();
        @$dom->loadHTML($html);
        $xpath = new DOMXPath($dom);

        $links = [];
        foreach ($xpath->query('//a[@href]') as $a) {
            $href = html_entity_decode($a->getAttribute('href'));
            $path = parse_url($href, PHP_URL_PATH) ?? '';
            if (str_starts_with($path, '/projects/')) {
                $links[] = $href;
            }
        }

        return array_values(array_unique($links));
    }

    public function test_semua_link_menu_membawa_project_id_yang_sama(): void
    {
        $this->loginSebagaiPm();

        $html = $this->get('/projects/baseline-setup?projectId='.self::P2)
            ->assertOk()
            ->getContent();

        $links = $this->linkProyek($html);

        $this->assertGreaterThanOrEqual(11, count($links), 'Menu sidebar kurang dari 11 link');

        foreach ($links as $href) {
            parse_str(parse_url($href, PHP_URL_QUERY) ?? '', $query);
            $this->assertSame(
                self::P2,
                $query['projectId'] ?? null,
                "Link tidak membawa projectId yang sama: {$href}"
            );
        }
    }

    public function test_header_menampilkan_nama_proyek_aktif(): void
    {
        $this->loginSebagaiPm();

        $this->get('/projects/baseline-setup?projectId='.self::P2)
            ->assertOk()
            ->assertSee('Integrasi Sistem Gudang');
    }

    public function test_tanpa_project_id_link_menu_tetap_tanpa_query(): void
    {
        $this->loginSebagaiPm();

        $html = $this->get('/projects/baseline-setup')->assertOk()->getContent();

        foreach ($this->linkProyek($html) as $href) {
            $this->assertStringNotContainsString('projectId=', $href, "Link berubah: {$href}");
        }
    }

    public function test_project_id_tidak_valid_menghasilkan_400(): void
    {
        $this->loginSebagaiPm();

        $this->get('/projects/baseline-setup?projectId=123')->assertStatus(400);
    }
}
