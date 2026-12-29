<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\ProjectPlan;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pengujian validasi tanggal rencana (FM-03 / UAT-03b):
 * tanggal sebelum hari ini (WIB) wajib ditolak 422 INVALID_PLANNED_DATE tanpa mengubah data lama.
 */
class PlannedDateValidationTest extends TestCase
{
    use RefreshDatabase;

    private const PROJECT_ID = '01924b1e-7f32-7a81-9b12-45e8a1234567';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        config(['services.auth.mock_role' => 'PM']);
        // 2026-12-21 00:30 WIB (2026-12-20 17:30 UTC) untuk memastikan acuan memakai WIB, bukan UTC.
        Carbon::setTestNow(Carbon::create(2026, 12, 21, 0, 30, 0, 'Asia/Jakarta'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_yesterday_wib_is_rejected_422_and_existing_data_is_unchanged(): void
    {
        $before = ProjectPlan::where('project_id', self::PROJECT_ID)->latest('plan_id')->firstOrFail();
        $beforePlannedDate = $before->planned_date?->format('Y-m-d');
        $beforeDueDateH1 = $before->due_date_h1?->format('Y-m-d');

        $resIso = $this->postJson('/api/v1/projects/'.self::PROJECT_ID.'/planned-date', [
            'plannedDate' => '2026-12-20',
        ], $this->authHeaders('corr-past-iso'))
            ->assertStatus(422)
            ->assertJsonPath('code', 'INVALID_PLANNED_DATE');

        $this->assertStringContainsString('tidak boleh sebelum hari ini', (string) $resIso->json('message'));

        $this->postJson('/api/v1/projects/'.self::PROJECT_ID.'/planned-date', [
            'plannedDate' => '12/20/2026',
        ], $this->authHeaders('corr-past-mdy'))
            ->assertStatus(422)
            ->assertJsonPath('code', 'INVALID_PLANNED_DATE');

        $after = ProjectPlan::where('project_id', self::PROJECT_ID)->latest('plan_id')->firstOrFail();
        $this->assertSame($beforePlannedDate, $after->planned_date?->format('Y-m-d'));
        $this->assertSame($beforeDueDateH1, $after->due_date_h1?->format('Y-m-d'));

        $log = AuditLog::where('correlation_id', 'corr-past-iso')->firstOrFail();
        $this->assertSame('SAVE_PLANNED_DATE', $log->action);
        $this->assertSame('DITOLAK', $log->result);
        $this->assertSame('INVALID_PLANNED_DATE', $log->reason);
    }

    public function test_today_wib_is_accepted(): void
    {
        $this->postJson('/api/v1/projects/'.self::PROJECT_ID.'/planned-date', [
            'plannedDate' => '2026-12-21',
        ], $this->authHeaders('corr-today'))
            ->assertOk()
            ->assertJsonPath('projectPlan.plannedDate', '2026-12-21')
            ->assertJsonPath('projectPlan.dueDateH1', '2026-12-18')
            ->assertJsonPath('projectPlan.dueDayName', 'Jumat');

        $saved = ProjectPlan::where('project_id', self::PROJECT_ID)->latest('plan_id')->firstOrFail();
        $this->assertSame('2026-12-21', $saved->planned_date?->format('Y-m-d'));
        $this->assertSame('2026-12-18', $saved->due_date_h1?->format('Y-m-d'));
    }

    public function test_tomorrow_wib_is_accepted(): void
    {
        $this->postJson('/api/v1/projects/'.self::PROJECT_ID.'/planned-date', [
            'plannedDate' => '2026-12-22',
        ], $this->authHeaders('corr-tomorrow'))
            ->assertOk()
            ->assertJsonPath('projectPlan.plannedDate', '2026-12-22')
            ->assertJsonPath('projectPlan.dueDateH1', '2026-12-21')
            ->assertJsonPath('projectPlan.dueDayName', 'Senin');

        $saved = ProjectPlan::where('project_id', self::PROJECT_ID)->latest('plan_id')->firstOrFail();
        $this->assertSame('2026-12-22', $saved->planned_date?->format('Y-m-d'));
        $this->assertSame('2026-12-21', $saved->due_date_h1?->format('Y-m-d'));
    }

    public function test_invalid_calendar_date_is_rejected_422(): void
    {
        $this->postJson('/api/v1/projects/'.self::PROJECT_ID.'/planned-date', [
            'plannedDate' => '2026-02-31',
        ], $this->authHeaders('corr-invalid-cal'))
            ->assertStatus(422)
            ->assertJsonPath('code', 'INVALID_PLANNED_DATE')
            ->assertJsonPath('message', 'Tanggal rencana tidak valid.');
    }

    /** @return array<string, string> */
    private function authHeaders(string $correlationId): array
    {
        return [
            'Authorization' => 'Bearer '.config('services.auth.mock_token', 'mock-token'),
            'X-Correlation-Id' => $correlationId,
        ];
    }
}
