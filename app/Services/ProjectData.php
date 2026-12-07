<?php

namespace App\Services;

use App\Models\Baseline;
use App\Models\BaselineItem;
use App\Models\Kickoff;
use App\Models\MomKickoff;
use App\Models\Project;
use App\Models\ProjectPlan;
use Illuminate\Support\Facades\Log;

/**
 * Data provider for cross-service OpenAPI endpoints.
 * Reads directly from MySQL via Eloquent; optional JSON fallback is gated by E3_JSON_FALLBACK.
 */
class ProjectData
{
    public const UUID_V7 = '/^[0-9a-f]{8}-[0-9a-f]{4}-7[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/';

    private ?string $fallbackPath;

    private bool $usedFallback = false;

    public function __construct(?string $path = null)
    {
        $this->fallbackPath = $path ?? base_path('data/seed.json');
    }

    public static function isValidId(string $id): bool
    {
        return preg_match(self::UUID_V7, $id) === 1;
    }

    public function usedFallback(): bool
    {
        return $this->usedFallback;
    }

    public function exists(string $projectId): bool
    {
        $this->usedFallback = false;

        try {
            return Project::where('project_id', $projectId)->exists();
        } catch (\Throwable $e) {
            Log::error('ProjectData::exists gagal mengakses basis data: '.$e->getMessage(), ['exception' => $e]);

            if (! $this->isJsonFallbackEnabled()) {
                throw $e;
            }

            $this->usedFallback = true;
            $data = $this->readFallbackData();

            return in_array($projectId, $data['knownProjects'] ?? [], true);
        }
    }

    /** Returns project execution readiness status. */
    public function executionReadiness(string $projectId): array
    {
        $this->usedFallback = false;

        try {
            $kickoff = Kickoff::where('project_id', $projectId)->latest('kickoff_id')->first();
            $mom = $kickoff ? MomKickoff::where('kickoff_id', $kickoff->kickoff_id)->latest('mom_id')->first() : null;
            $baseline = $this->latestApprovedBaseline($projectId);
            $done = $mom !== null && $mom->status === 'COMPLETED';

            return [
                'projectId' => $projectId,
                'kickoffId' => $kickoff ? (string) $kickoff->kickoff_id : null,
                'momId' => $mom ? (string) $mom->mom_id : null,
                'status' => $mom->status ?? null,
                'completedAt' => $done && $mom->completed_at
                    ? $mom->completed_at->setTimezone('Asia/Jakarta')->format('Y-m-d\TH:i:sP')
                    : null,
                'readyForExecution' => $done,
                'baselineId' => $baseline ? (string) $baseline->baseline_id : null,
                'baselineVersion' => $baseline ? (int) $baseline->version : null,
            ];
        } catch (\Throwable $e) {
            Log::error('ProjectData::executionReadiness gagal mengakses basis data: '.$e->getMessage(), ['exception' => $e]);

            if (! $this->isJsonFallbackEnabled()) {
                throw $e;
            }

            $this->usedFallback = true;
            $data = $this->readFallbackData();

            $kickoff = $this->last($data['kickoffs'] ?? [], fn ($k) => $k['projectId'] === $projectId);
            $mom = $kickoff
                ? $this->last($data['moms'] ?? [], fn ($m) => $m['kickoffId'] === $kickoff['id'])
                : null;
            $baseline = $this->latestApprovedBaselineFallback($data, $projectId);
            $done = $mom !== null && $mom['status'] === 'COMPLETED';

            return [
                'projectId' => $projectId,
                'kickoffId' => $kickoff ? (string) $kickoff['id'] : null,
                'momId' => $mom ? (string) $mom['id'] : null,
                'status' => $mom['status'] ?? null,
                'completedAt' => $done ? ($mom['completedAt'] ?? null) : null,
                'readyForExecution' => $done,
                'baselineId' => $baseline ? (string) $baseline['id'] : null,
                'baselineVersion' => isset($baseline['version']) ? (int) $baseline['version'] : null,
            ];
        }
    }

    /** Returns latest APPROVED baseline and project plan references; DRAFT baselines are excluded. */
    public function planningReferences(string $projectId): array
    {
        $this->usedFallback = false;

        try {
            $baseline = $this->latestApprovedBaseline($projectId);

            $plan = ProjectPlan::where('project_id', $projectId)->latest('plan_id')->first();

            $items = [];
            if ($baseline) {
                $dbItems = BaselineItem::where('baseline_id', $baseline->baseline_id)->get();
                foreach ($dbItems as $item) {
                    $items[] = [
                        'baselineItemId' => $item->baseline_item_id,
                        'name' => $item->name,
                        'type' => $item->type,
                    ];
                }
            }

            return [
                'projectId' => $projectId,
                'baselineId' => $baseline ? (string) $baseline->baseline_id : null,
                'baselineVersion' => $baseline->version ?? null,
                'approvedAt' => $baseline && $baseline->approved_at
                    ? $baseline->approved_at->setTimezone('Asia/Jakarta')->format('Y-m-d\TH:i:sP')
                    : null,
                'planId' => $plan ? (string) $plan->plan_id : null,
                'baselineItems' => $items,
                'targetProgress' => $plan->target_progress ?? [],
            ];
        } catch (\Throwable $e) {
            Log::error('ProjectData::planningReferences gagal mengakses basis data: '.$e->getMessage(), ['exception' => $e]);

            if (! $this->isJsonFallbackEnabled()) {
                throw $e;
            }

            $this->usedFallback = true;
            $data = $this->readFallbackData();

            $baseline = $this->latestApprovedBaselineFallback($data, $projectId);
            $plan = $this->last($data['plans'] ?? [], fn ($p) => $p['projectId'] === $projectId);

            return [
                'projectId' => $projectId,
                'baselineId' => $baseline ? (string) $baseline['id'] : null,
                'baselineVersion' => $baseline['version'] ?? null,
                'approvedAt' => $baseline['approvedAt'] ?? null,
                'planId' => $plan ? (string) $plan['id'] : null,
                'baselineItems' => $baseline['items'] ?? [],
                'targetProgress' => $plan['targetProgress'] ?? [],
            ];
        }
    }

    private function latestApprovedBaseline(string $projectId): ?Baseline
    {
        return Baseline::where('project_id', $projectId)
            ->where('status', 'APPROVED')
            ->orderByDesc('version')
            ->first();
    }

    private function latestApprovedBaselineFallback(array $data, string $projectId): ?array
    {
        $approved = array_filter(
            $data['baselines'] ?? [],
            fn ($b) => $b['projectId'] === $projectId && $b['status'] === 'APPROVED'
        );
        usort($approved, fn ($a, $b) => $b['version'] <=> $a['version']);

        return $approved[0] ?? null;
    }

    private function isJsonFallbackEnabled(): bool
    {
        return (bool) config('services.e3.json_fallback', false);
    }

    private function readFallbackData(): array
    {
        return json_decode((string) file_get_contents($this->fallbackPath), true, 512, JSON_THROW_ON_ERROR);
    }

    private function last(array $rows, callable $match): ?array
    {
        $found = array_values(array_filter($rows, $match));

        return $found ? $found[count($found) - 1] : null;
    }
}
