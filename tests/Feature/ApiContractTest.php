<?php

namespace Tests\Feature;

use App\Models\Baseline;
use App\Models\Kickoff;
use App\Models\MomKickoff;
use App\Models\ProjectPlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Memverifikasi respons API sesuai kontrak OpenAPI dan struktur file di examples/. */
class ApiContractTest extends TestCase
{
    use RefreshDatabase;

    private const READY = '01924b1e-7f32-7a81-9b12-45e8a1234567';

    private const NO_KICKOFF = '01924b1e-7f32-7a81-9b12-45e8a1234568';

    private const UNKNOWN = '01924b1e-7f32-7a81-9b12-45e8a9999999';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function example(string $file): array
    {
        return json_decode(file_get_contents(base_path("examples/$file")), true, 512, JSON_THROW_ON_ERROR);
    }

    private function api(string $id, string $path, bool $auth = true)
    {
        $headers = $auth ? ['Authorization' => 'Bearer mock-token'] : [];

        return $this->getJson("/api/v1/projects/$id/$path", $headers);
    }

    public function test_api01_200_ready(): void
    {
        $kickoff = Kickoff::where('project_id', self::READY)->latest('kickoff_id')->firstOrFail();
        $mom = MomKickoff::where('kickoff_id', $kickoff->kickoff_id)->latest('mom_id')->firstOrFail();
        $baseline = Baseline::where('project_id', self::READY)->where('status', 'APPROVED')->orderByDesc('version')->firstOrFail();

        $expected = $this->example('success.json');
        $expected['kickoffId'] = (string) $kickoff->kickoff_id;
        $expected['momId'] = (string) $mom->mom_id;
        $expected['baselineId'] = (string) $baseline->baseline_id;
        $expected['baselineVersion'] = (int) $baseline->version;

        $this->api(self::READY, 'execution-readiness')->assertOk()->assertExactJson($expected);
    }

    public function test_api01_200_without_kickoff_and_mom(): void
    {
        $this->api(self::NO_KICKOFF, 'execution-readiness')->assertOk()->assertExactJson($this->example('success-no-mom.json'));
    }

    public function test_api01_404_not_found(): void
    {
        $this->api(self::UNKNOWN, 'execution-readiness')->assertNotFound()->assertExactJson($this->example('error.json'));
    }

    public function test_api01_400_invalid_uuid_v7(): void
    {
        $this->api('INVALID-UUID', 'execution-readiness')->assertStatus(400)
            ->assertJsonPath('code', 'INVALID_PROJECT_ID_FORMAT')
            ->assertJsonStructure(['code', 'message', 'details']);
    }

    public function test_api01_401_missing_token(): void
    {
        $this->api(self::READY, 'execution-readiness', false)->assertUnauthorized()->assertJsonPath('code', 'UNAUTHENTICATED');
    }

    public function test_api02_200_complete(): void
    {
        $baseline = Baseline::where('project_id', self::READY)->where('status', 'APPROVED')->orderByDesc('version')->firstOrFail();
        $plan = ProjectPlan::where('project_id', self::READY)->latest('plan_id')->firstOrFail();

        $expected = $this->example('planning-references.json');
        $expected['baselineId'] = (string) $baseline->baseline_id;
        $expected['planId'] = (string) $plan->plan_id;

        $this->api(self::READY, 'planning-references')->assertOk()->assertExactJson($expected);
    }

    public function test_api02_200_empty_when_baseline_is_draft(): void
    {
        $this->api(self::NO_KICKOFF, 'planning-references')->assertOk()->assertExactJson($this->example('planning-references-empty.json'));
    }

    public function test_api02_404_not_found(): void
    {
        $this->api(self::UNKNOWN, 'planning-references')->assertNotFound()->assertExactJson($this->example('error.json'));
    }

    public function test_api02_400_invalid_uuid_v7(): void
    {
        $this->api('INVALID-UUID', 'planning-references')->assertStatus(400)->assertJsonPath('code', 'INVALID_PROJECT_ID_FORMAT');
    }

    public function test_api02_401_missing_token(): void
    {
        $this->api(self::READY, 'planning-references', false)->assertUnauthorized();
    }

    public function test_api02_memuat_baseline_items_dan_target_progress_untuk_e5(): void
    {
        $response = $this->api(self::READY, 'planning-references')->assertOk();

        $response->assertJsonStructure([
            'projectId',
            'baselineId',
            'baselineVersion',
            'approvedAt',
            'planId',
            'baselineItems' => [
                '*' => ['baselineItemId', 'name', 'type'],
            ],
            'targetProgress' => [
                '*' => ['date', 'progress'],
            ],
        ]);

        $items = $response->json('baselineItems');
        $this->assertNotEmpty($items);
        $this->assertContains('SCOPE', array_column($items, 'type'));
        $this->assertContains('TIMELINE', array_column($items, 'type'));

        $targets = $response->json('targetProgress');
        $this->assertNotEmpty($targets);
        $this->assertSame(100, end($targets)['progress']);
    }
}
