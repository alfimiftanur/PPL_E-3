<?php

namespace Database\Seeders;

use App\Models\Baseline;
use App\Models\BaselineItem;
use App\Models\BaselineMatrixRow;
use App\Models\InitialAnalysis;
use App\Models\Kickoff;
use App\Models\MomKickoff;
use App\Models\Project;
use App\Models\ProjectPlan;
use App\Models\RaciTemplate;
use App\Models\ResourceMatrix;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    private const MAIN_PROJECT_ID = '01924b1e-7f32-7a81-9b12-45e8a1234567';

    private const SEED_PM_USER_ID = '01929b4a-e567-73bb-8c78-6a7b8c9d0e14';

    private const SEED_PM_EMPLOYEE_ID = '01929b4a-5f10-7a22-9d44-3c8f1b2e7a98';

    public function run(): void
    {
        $seed = json_decode((string) file_get_contents(base_path('data/seed.json')), true, 512, JSON_THROW_ON_ERROR);
        $uiSeed = json_decode((string) file_get_contents(base_path('data/ui_seed.json')), true, 512, JSON_THROW_ON_ERROR);

        // 1. Projects
        $catalog = $uiSeed['projectsCatalog'] ?? [];
        $known = $seed['knownProjects'] ?? [];

        foreach ($catalog as $p) {
            Project::updateOrCreate(
                ['project_id' => $p['projectId']],
                [
                    'canonical_code' => $p['canonicalCode'] ?? null,
                    'project_name' => $p['projectName'] ?? 'Project',
                    'client_name' => $p['clientName'] ?? 'Client',
                    'client_division' => $p['clientDivision'] ?? null,
                    'intake_status' => $p['intakeStatus'] ?? 'diterima PM',
                    'handover_date' => $p['handoverDate'] ?? null,
                    'pm_name' => $p['pmName'] ?? 'Project Manager',
                    'pm_employee_id' => $p['pmEmployeeId'] ?? self::SEED_PM_EMPLOYEE_ID,
                    'pm_user_id' => $p['pmUserId'] ?? self::SEED_PM_USER_ID,
                    'active' => true,
                ]
            );
        }

        foreach ($known as $kId) {
            if (! Project::where('project_id', $kId)->exists()) {
                Project::create([
                    'project_id' => $kId,
                    'project_name' => 'Proyek Terdaftar '.$kId,
                    'client_name' => 'PT Mitra Terdaftar',
                    'intake_status' => 'diterima PM',
                    'active' => true,
                ]);
            }
        }

        // 2. Initial Analysis (tanpa mematok analysis_id statis)
        $analysesByProject = [];
        $init = $uiSeed['initialAnalysis'] ?? [];
        if (! empty($init['projectId'])) {
            $isSaved = ($init['isSaved'] ?? false) === true;
            $analysis = InitialAnalysis::updateOrCreate(
                ['project_id' => $init['projectId']],
                [
                    'project_need' => $init['projectNeed'] ?? '',
                    'project_condition' => $init['projectCondition'] ?? '',
                    'status' => $init['status'] ?? 'Belum dicatat',
                    'is_saved' => $isSaved,
                    'created_by' => $isSaved ? ($init['createdBy'] ?? self::SEED_PM_USER_ID) : null,
                    'updated_by' => $isSaved ? ($init['updatedBy'] ?? self::SEED_PM_USER_ID) : null,
                ]
            );
            $analysesByProject[$init['projectId']] = $analysis;
        }

        // 3. Baselines & Baseline Items (memakai ID auto-increment dari model)
        $baselinesBySeedRef = [];
        foreach ($seed['baselines'] ?? [] as $b) {
            $analysis = $analysesByProject[$b['projectId']] ?? null;
            $isApproved = ($b['status'] ?? 'DRAFT') === 'APPROVED';

            $baseline = Baseline::updateOrCreate(
                [
                    'project_id' => $b['projectId'],
                    'version' => (int) $b['version'],
                ],
                [
                    'analysis_id' => $analysis?->analysis_id,
                    'baseline_date' => Carbon::now('Asia/Jakarta')->format('Y-m-d'),
                    'status' => $b['status'] ?? 'DRAFT',
                    'approved_by' => $isApproved ? self::SEED_PM_USER_ID : null,
                    'approved_at' => ! empty($b['approvedAt']) ? Carbon::parse($b['approvedAt']) : null,
                    'is_complete' => $isApproved,
                    'created_by' => self::SEED_PM_USER_ID,
                ]
            );

            $baselinesBySeedRef[$b['id']] = $baseline;

            if (! empty($b['items']) && is_array($b['items'])) {
                BaselineItem::where('baseline_id', $baseline->baseline_id)->delete();
                foreach ($b['items'] as $item) {
                    BaselineItem::create([
                        'baseline_item_id' => $item['baselineItemId'],
                        'baseline_id' => $baseline->baseline_id,
                        'project_id' => $b['projectId'],
                        'name' => $item['name'],
                        'type' => $item['type'],
                    ]);
                }
            }
        }

        // 4. Baseline Matrix Rows untuk proyek utama (merujuk baseline hasil insert model)
        $mainBaseline = Baseline::where('project_id', self::MAIN_PROJECT_ID)
            ->orderByDesc('version')
            ->first();
        $matrices = $uiSeed['baseline']['matrices'] ?? [];

        if ($mainBaseline && ! empty($matrices)) {
            BaselineMatrixRow::where('baseline_id', $mainBaseline->baseline_id)->delete();
            $filledTypes = 0;

            foreach (['scope', 'deliverable', 'timeline'] as $type) {
                $rows = $matrices[$type] ?? [];
                $hasModule = false;
                foreach ($rows as $row) {
                    $module = (string) ($row['module'] ?? '');
                    if (trim($module) !== '') {
                        $hasModule = true;
                    }
                    BaselineMatrixRow::create([
                        'baseline_id' => $mainBaseline->baseline_id,
                        'item_code' => $row['code'] ?? null,
                        'matrix_type' => $type,
                        'module' => $module,
                        'description' => $row['description'] ?? null,
                        'start_date' => $row['startDate'] ?? null,
                        'end_date' => $row['endDate'] ?? null,
                        'pic_role' => $row['picRole'] ?? 'TL',
                    ]);
                }
                if ($hasModule) {
                    $filledTypes++;
                }
            }

            $mainBaseline->update(['is_complete' => $filledTypes === 3]);
        }

        // 5. Project Plans (tanpa mematok plan_id atau baseline_id statis)
        $plansByProject = [];
        foreach ($seed['plans'] ?? [] as $p) {
            $linkedBaseline = $baselinesBySeedRef[$p['baselineId']] ?? null;

            $plan = ProjectPlan::updateOrCreate(
                ['project_id' => $p['projectId']],
                [
                    'planned_date' => '2026-10-19',
                    'due_date_h1' => '2026-10-16',
                    'baseline_id' => $linkedBaseline?->baseline_id,
                    'scope_section' => 'Ruang lingkup proyek resmi',
                    'deliverable_section' => 'Daftar hasil kerja terdefinisi',
                    'timeline_section' => 'Jadwal implementasi fase 1-3',
                    'roadmap_section' => 'Peta jalan milestone Q4',
                    'target_progress' => $p['targetProgress'] ?? [],
                    'updated_by' => self::SEED_PM_USER_ID,
                ]
            );

            $plansByProject[$p['projectId']] = $plan;
        }

        // 6. Kickoffs & MoM (tanpa mematok kickoff_id / mom_id / plan_id statis)
        $kickoffsBySeedRef = [];
        foreach (array_values($seed['kickoffs'] ?? []) as $index => $k) {
            usleep(2000);
            $linkedPlan = $plansByProject[$k['projectId']] ?? null;
            $materialLabel = 'Slide presentasi kick-off meeting sesi '.($index + 1).'.';

            $kickoff = Kickoff::updateOrCreate(
                [
                    'project_id' => $k['projectId'],
                    'material' => $materialLabel,
                ],
                [
                    'plan_id' => $linkedPlan?->plan_id,
                    'agenda' => 'Pembukaan, pembahasan scope, timeline, dan alokasi peran.',
                    'created_by' => self::SEED_PM_USER_ID,
                ]
            );

            $kickoffsBySeedRef[$k['id']] = $kickoff;
        }

        foreach (array_values($seed['moms'] ?? []) as $index => $m) {
            $linkedKickoff = $kickoffsBySeedRef[$m['kickoffId']] ?? null;
            if (! $linkedKickoff) {
                continue;
            }

            MomKickoff::updateOrCreate(
                ['kickoff_id' => $linkedKickoff->kickoff_id],
                [
                    'mom_attachment' => 'mom-kickoff-sesi-'.($index + 1).'.pdf',
                    'status' => $m['status'],
                    'completed_at' => ! empty($m['completedAt']) ? Carbon::parse($m['completedAt']) : null,
                    'recorded_by' => self::SEED_PM_USER_ID,
                ]
            );
        }

        // 6b. Kickoff Approvals untuk tiap MoM (agar halaman UI-K-E3-09 memiliki daftar stakeholder)
        foreach ($seed['moms'] ?? [] as $m) {
            $linkedKickoff = $kickoffsBySeedRef[$m['kickoffId']] ?? null;
            if (! $linkedKickoff) {
                continue;
            }
            $momModel = MomKickoff::where('kickoff_id', $linkedKickoff->kickoff_id)->first();
            if (! $momModel) {
                continue;
            }

            $allApproved = ($m['status'] ?? 'IN_PROGRESS') === 'COMPLETED';
            $stakeholders = [
                ['participant_name' => 'Perwakilan Klien (dummy)', 'participant_role' => 'Client Representative', 'is_approved' => true],
                ['participant_name' => 'Project Manager', 'participant_role' => 'PM', 'is_approved' => true],
                ['participant_name' => 'Tech Lead', 'participant_role' => 'TL', 'is_approved' => true],
                ['participant_name' => 'Perwakilan Divisi Keuangan (dummy)', 'participant_role' => 'Finance Division', 'is_approved' => $allApproved],
            ];

            foreach ($stakeholders as $s) {
                \App\Models\KickoffApproval::updateOrCreate(
                    ['mom_id' => $momModel->mom_id, 'participant_name' => $s['participant_name']],
                    [
                        'participant_role' => $s['participant_role'],
                        'user_id' => self::SEED_PM_USER_ID,
                        'is_approved' => $s['is_approved'],
                        'approved_at' => $s['is_approved'] ? Carbon::now('Asia/Jakarta') : null,
                    ]
                );
            }
        }

        // 7. Resource Matrices
        $resources = $uiSeed['dummyResources'] ?? [];
        ResourceMatrix::where('project_id', self::MAIN_PROJECT_ID)->delete();
        foreach ($resources as $res) {
            ResourceMatrix::create([
                'project_id' => self::MAIN_PROJECT_ID,
                'role' => $res['role'],
                'person_name' => $res['personName'],
                'is_dummy' => $res['isDummy'] ?? true,
                'employee_id' => $res['employeeId'] ?? null,
                'module' => $res['module'],
                'allocation_percent' => $res['allocationPercent'] ?? 100,
                'start_date' => $res['startDate'],
                'end_date' => $res['endDate'],
                'updated_by' => self::SEED_PM_USER_ID,
            ]);
        }

        // 8. RACI Templates (7 peran SOP tetap untuk UI-K-E3-07)
        $raciProcesses = [
            1 => ['Initial project analysis', ['AM' => 'I', 'PMO' => '-', 'PM' => 'A', 'TL' => 'R', 'Developer' => 'C', 'TW' => '-', 'User' => '-']],
            2 => ['Baseline (scope, deliverable, timeline)', ['AM' => 'I', 'PMO' => '-', 'PM' => 'A', 'TL' => 'R', 'Developer' => 'C', 'TW' => '-', 'User' => 'C']],
            3 => ['Technical plan dan estimasi', ['AM' => '-', 'PMO' => 'I', 'PM' => 'A', 'TL' => 'R', 'Developer' => 'C', 'TW' => '-', 'User' => '-']],
            4 => ['Project plan dan roadmap', ['AM' => 'I', 'PMO' => 'C', 'PM' => 'A', 'TL' => 'R', 'Developer' => 'I', 'TW' => '-', 'User' => 'I']],
            5 => ['Resource matrix', ['AM' => '-', 'PMO' => 'C', 'PM' => 'A', 'TL' => 'R', 'Developer' => 'I', 'TW' => '-', 'User' => '-']],
            6 => ['Kickoff dan MoM', ['AM' => 'I', 'PMO' => 'C', 'PM' => 'A', 'TL' => 'C', 'Developer' => 'I', 'TW' => 'R', 'User' => 'C']],
        ];

        foreach ($raciProcesses as $pNo => $pData) {
            [$pName, $roles] = $pData;
            foreach ($roles as $rCode => $rVal) {
                RaciTemplate::updateOrCreate(
                    ['process_no' => $pNo, 'role_code' => $rCode],
                    [
                        'process_name' => $pName,
                        'raci_value' => $rVal,
                    ]
                );
            }
        }
    }
}
