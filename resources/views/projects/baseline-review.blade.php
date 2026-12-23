@extends('layouts.app', ['title' => 'Peninjauan dan Persetujuan Baseline Proyek | PT Anaheim Nimbus Universal'])

@section('content')
    @php
        $bState = $state['baseline'] ?? [];
        $bStatus = $bState['status'] ?? 'DRAFT';
        $bComplete = ($bState['isComplete'] ?? false) === true;
        $bMissing = $bState['missingMatrices'] ?? [];
        $bVersionLabel = $bState['versionLabel'] ?? 'v1.0';
        $bCreatedAt = $bState['createdAt'] ?? '-';
        $bApprovedBy = $bState['approvedByName'] ?? ($bState['approvedBy'] ?? null);
        $bApprovedAt = $bState['approvedAt'] ?? null;
        $isApproved = $bStatus === 'APPROVED';
    @endphp

    <!-- PAGE HEADER & EXPORT BUTTONS -->
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
        <div>
            <h1 class="text-[20px] sm:text-[23px] lg:text-[25px] font-display font-extrabold text-nimbus-ink tracking-tight">
                Peninjauan dan Persetujuan Baseline Proyek
            </h1>
            <p class="text-[13px] sm:text-[13.5px] text-nimbus-slate leading-relaxed mt-1.5">
                Evaluasi kelengkapan tiga matriks kerja (Scope, Deliverables, Timeline) dan pengesahan formal sebelum penentuan tanggal rencana operasional.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <button type="button" onclick="window.print()" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-[#e8f0fe] hover:bg-[#dbeafe] text-nimbus-ink text-[11.5px] font-bold transition-colors">
                <svg class="w-3.5 h-3.5 text-nimbus-slate" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="6 9 6 2 18 2 18 9"/>
                    <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
                    <rect x="6" y="14" width="12" height="8"/>
                </svg>
                <span>Cetak Dokumen</span>
            </button>

            <button type="button" id="btnExportJson" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-[#e8f0fe] hover:bg-[#dbeafe] text-nimbus-ink text-[11.5px] font-bold transition-colors">
                <svg class="w-3.5 h-3.5 text-nimbus-slate" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                    <polyline points="7 10 12 15 17 10"/>
                    <line x1="12" y1="15" x2="12" y2="3"/>
                </svg>
                <span>Ekspor JSON/PDF</span>
            </button>
        </div>
    </div>

    <!-- TOP 4 SUMMARY METRIC CARDS -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3.5 sm:gap-4 mt-5 sm:mt-6">
        <!-- 1. Versi & Dibuat -->
        <div class="bg-white border border-nimbus-border rounded-xl p-4 shadow-card flex flex-col justify-between min-h-[112px]">
            <div class="flex items-center justify-between">
                <span class="text-[10.5px] font-bold tracking-wider text-nimbus-muted uppercase">VERSI &amp; DIBUAT</span>
                <svg class="w-4 h-4 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/>
                    <path d="M3 3v5h5"/><path d="M12 7v5l4 2"/>
                </svg>
            </div>
            <div class="mt-2">
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-md bg-[#e8f0fe] text-nimbus-ink font-display font-extrabold text-[14px]">
                    {{ $bVersionLabel }}
                </span>
            </div>
            <div class="font-mono text-[11px] text-nimbus-slate mt-2.5">
                {{ $bCreatedAt }}
            </div>
        </div>

        <!-- 2. Status Dokumen -->
        <div class="bg-white border border-nimbus-border rounded-xl p-4 shadow-card flex flex-col justify-between min-h-[112px]">
            <div class="flex items-center justify-between">
                <span class="text-[10.5px] font-bold tracking-wider text-nimbus-muted uppercase">STATUS DOKUMEN</span>
                <svg class="w-4 h-4 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                    <path d="m9 12 2 2 4-4"/>
                </svg>
            </div>
            <div class="mt-2" id="docStatusBadgeWrap">
                @if ($isApproved)
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-[#d1fae5] text-[#047857] text-[11px] font-bold">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#059669]"></span>
                        <span>{{ $bState['statusLabel'] ?? 'Disetujui (APPROVED)' }}</span>
                    </span>
                @elseif ($bComplete)
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-[#e0e7ff] text-[#3730a3] text-[11px] font-bold">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#4338ca]"></span>
                        <span>{{ $bState['statusLabel'] ?? 'Draf Baseline' }}</span>
                    </span>
                @else
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-[#fef3c7] text-[#b45309] text-[11px] font-bold">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#d97706]"></span>
                        <span>{{ $bState['statusLabel'] ?? 'Draf Belum Lengkap' }}</span>
                    </span>
                @endif
            </div>
            <div id="docStatusSub" class="text-[11.5px] text-nimbus-slate mt-2.5">
                {{ $bState['statusSub'] ?? 'Belum difinalisasi' }}
            </div>
        </div>

        <!-- 3. Kelengkapan Matriks -->
        <div class="bg-white border border-nimbus-border rounded-xl p-4 shadow-card flex flex-col justify-between min-h-[112px]">
            <div class="flex items-center justify-between">
                <span class="text-[10.5px] font-bold tracking-wider text-nimbus-muted uppercase">KELENGKAPAN MATRIKS</span>
                <svg class="w-4 h-4 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="m3 8 2 2 4-4"/><path d="M13 6h8"/><path d="m3 16 2 2 4-4"/><path d="M13 14h8"/>
                </svg>
            </div>
            <div class="mt-2" id="completenessBadgeWrap">
                @if ($bComplete)
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-[#e0ebff] text-nimbus-primary text-[11px] font-bold">
                        <span class="w-1.5 h-1.5 rounded-full bg-nimbus-primary"></span>
                        <span>{{ $bState['completenessLabel'] ?? 'Lengkap (3/3 Matriks)' }}</span>
                    </span>
                @else
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-[#fee2e2] text-[#dc2626] text-[11px] font-bold">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#dc2626]"></span>
                        <span>{{ $bState['completenessLabel'] ?? 'Belum Lengkap' }}</span>
                    </span>
                @endif
            </div>
            <div id="completenessSub" class="text-[11.5px] text-nimbus-slate mt-2.5">
                {{ $bState['completenessSub'] ?? 'Scope, Deliverables, Timeline' }}
            </div>
        </div>

        <!-- 4. Penanggung Jawab Otoritas -->
        <div class="bg-white border border-nimbus-border rounded-xl p-4 shadow-card flex flex-col justify-between min-h-[112px]">
            <div class="flex items-center justify-between">
                <span class="text-[10.5px] font-bold tracking-wider text-nimbus-muted uppercase leading-tight">PENANGGUNG JAWAB<br>OTORITAS</span>
                <svg class="w-4 h-4 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="4" width="18" height="16" rx="2"/>
                    <circle cx="9" cy="10" r="2"/>
                    <path d="M15 8h2"/><path d="M15 12h2"/><path d="M7 16h10"/>
                </svg>
            </div>
            <div class="text-[14.5px] font-display font-bold text-nimbus-ink mt-1.5">
                Project Manager
            </div>
            <div class="text-[11.5px] text-nimbus-muted mt-1">
                Project Manager
            </div>
        </div>
    </div>

    <!-- MAIN GRID (LEFT 8 COLS, RIGHT 4 COLS) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 mt-5 items-stretch">
        <!-- LEFT COLUMN (8 COLS) -->
        <div class="lg:col-span-8 flex flex-col gap-5">
            @php
                $reviewScopeRows = $state['baseline']['matrices']['scope'] ?? [];
                $reviewDeliverableRows = $state['baseline']['matrices']['deliverable'] ?? [];
                $reviewTimelineRows = $state['baseline']['matrices']['timeline'] ?? [];
            @endphp

            <!-- Matrices Table Card -->
            <section class="bg-white border border-nimbus-border rounded-xl shadow-card overflow-hidden">
                <!-- Baris Tab -->
                <div class="px-4 sm:px-5 pt-3 bg-[#f4f7fb] border-b border-nimbus-border flex items-center gap-2 sm:gap-4 overflow-x-auto no-scrollbar">
                    <button type="button" data-review-tab="scope" class="review-tab-btn px-3 sm:px-3.5 py-2.5 rounded-t-lg bg-white border-t border-x border-nimbus-border text-nimbus-primary font-display font-bold text-[12px] inline-flex items-center gap-2 whitespace-nowrap shrink-0 -mb-px">
                        <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="3"/><path d="M3 7V5a2 2 0 0 1 2-2h2"/><path d="M17 3h2a2 2 0 0 1 2 2v2"/><path d="M21 17v2a2 2 0 0 1-2 2h-2"/><path d="M7 21H5a2 2 0 0 1-2-2v-2"/>
                        </svg>
                        <span>Scope Matrix</span>
                        <span class="px-2 py-0.5 rounded-full bg-[#e8f0fe] text-nimbus-ink text-[10.5px] font-bold">{{ count($reviewScopeRows) }} Modul</span>
                    </button>

                    <button type="button" data-review-tab="deliverable" class="review-tab-btn px-3 py-2.5 text-nimbus-slate hover:text-nimbus-ink font-display font-semibold text-[12px] inline-flex items-center gap-2 whitespace-nowrap shrink-0">
                        <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="4" width="18" height="16" rx="2"/><line x1="7" y1="9" x2="17" y2="9"/><line x1="7" y1="13" x2="13" y2="13"/>
                        </svg>
                        <span>Deliverable Matrix</span>
                        <span class="px-2 py-0.5 rounded-full bg-[#e8eef7] text-nimbus-slate text-[10.5px] font-bold">{{ count($reviewDeliverableRows) }} Artefak</span>
                    </button>

                    <button type="button" data-review-tab="timeline" class="review-tab-btn px-3 py-2.5 text-nimbus-slate hover:text-nimbus-ink font-display font-semibold text-[12px] inline-flex items-center gap-2 whitespace-nowrap shrink-0">
                        <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>
                        </svg>
                        <span>Timeline Matrix</span>
                        <span class="px-2 py-0.5 rounded-full bg-[#e8eef7] text-nimbus-slate text-[10.5px] font-bold">{{ count($reviewTimelineRows) }} Fase</span>
                    </button>
                </div>

                @php
                    $complexityBadge = function (?string $value): array {
                        return match (strtoupper(trim((string) $value))) {
                            'HIGH' => ['label' => 'High', 'class' => 'bg-[#fbd5d5] text-[#b91c1c]'],
                            'MEDIUM_HIGH' => ['label' => 'Medium-High', 'class' => 'bg-[#e0e7ff] text-[#3730a3]'],
                            'MEDIUM' => ['label' => 'Medium', 'class' => 'bg-[#d1fae5] text-[#047857]'],
                            'LOW' => ['label' => 'Low', 'class' => 'bg-[#e0f2fe] text-[#0369a1]'],
                            default => ['label' => 'Belum dinilai', 'class' => 'bg-slate-100 text-slate-600'],
                        };
                    };
                @endphp

                <!-- Isi Tabel Cakupan (Scope) -->
                <div id="review-panel-scope" class="review-tab-panel p-4 sm:p-6">
                    <h2 class="text-[14.5px] font-display font-bold text-nimbus-ink">
                        Cakupan Modul Inti &amp; Arsitektur
                    </h2>
                    <p class="text-[12px] text-nimbus-muted mt-0.5">
                        Spesifikasi batas operasional sistem terpadu Nimbus Core.
                    </p>

                    <div class="mt-4 overflow-x-auto">
                        <table class="w-full min-w-[640px] border-collapse">
                            <thead>
                                <tr class="bg-[#e3edff] text-left text-[10px] font-bold tracking-wider text-[#1e293b] uppercase">
                                    <th class="py-3 px-4 rounded-l-lg w-[185px]">KODE &amp; MODUL</th>
                                    <th class="py-3 px-4">DESKRIPSI FUNGSIONAL</th>
                                    <th class="py-3 px-4 w-[145px] text-center">PIC</th>
                                    <th class="py-3 px-4 rounded-r-lg w-[150px] text-center">TINGKAT<br>KOMPLEKSITAS</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#eef2f7] text-[12.5px]">
                                @foreach($reviewScopeRows as $row)
                                <tr>
                                    <td class="py-3.5 px-4 align-middle">
                                        <div class="font-display font-bold text-nimbus-ink leading-snug">{{ $row['moduleTitle'] ?? $row['module'] }}</div>
                                        <div class="font-mono text-[11px] text-nimbus-muted mt-0.5">{{ $row['code'] ?? 'MOD-CORE' }}</div>
                                    </td>
                                    <td class="py-3.5 px-4 text-nimbus-slate leading-relaxed">
                                        {{ $row['reviewDescription'] ?? $row['description'] }}
                                    </td>
                                    <td class="py-3.5 px-4 text-center font-semibold text-nimbus-ink">
                                        {{ $row['picRole'] }}
                                    </td>
                                    <td class="py-3.5 px-4 text-center">
                                        @php $badge = $complexityBadge($row['complexity'] ?? null); @endphp
                                        <span class="inline-flex items-center justify-center px-3.5 py-1 rounded-full text-[11px] font-bold {{ $badge['class'] }}">
                                            {{ $badge['label'] }}
                                        </span>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Isi Tabel Deliverable -->
                <div id="review-panel-deliverable" class="review-tab-panel hidden p-4 sm:p-6">
                    <h2 class="text-[14.5px] font-display font-bold text-nimbus-ink">
                        Daftar Artefak Serah Terima (Deliverables)
                    </h2>
                    <p class="text-[12px] text-nimbus-muted mt-0.5">
                        Artefak teknis dan dokumen pengujian per modul.
                    </p>
                    <div class="mt-4 overflow-x-auto">
                        <table class="w-full min-w-[640px] border-collapse">
                            <thead>
                                <tr class="bg-[#e3edff] text-left text-[10px] font-bold tracking-wider text-[#1e293b] uppercase">
                                    <th class="py-3 px-4 rounded-l-lg w-[185px]">KODE &amp; MODUL</th>
                                    <th class="py-3 px-4">SPESIFIKASI ARTEFAK</th>
                                    <th class="py-3 px-4 w-[145px] text-center">PIC</th>
                                    <th class="py-3 px-4 rounded-r-lg w-[150px] text-center">KOMPLEKSITAS</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#eef2f7] text-[12.5px]">
                                @foreach($reviewDeliverableRows as $row)
                                <tr>
                                    <td class="py-3.5 px-4 align-middle">
                                        <div class="font-display font-bold text-nimbus-ink leading-snug">{{ $row['module'] }}</div>
                                        <div class="font-mono text-[11px] text-nimbus-muted mt-0.5">{{ $row['code'] ?? 'DEL-CORE' }}</div>
                                    </td>
                                    <td class="py-3.5 px-4 text-nimbus-slate leading-relaxed">{{ $row['description'] }}</td>
                                    <td class="py-3.5 px-4 text-center font-semibold text-nimbus-ink">{{ $row['picRole'] }}</td>
                                    <td class="py-3.5 px-4 text-center">
                                        @php $badge = $complexityBadge($row['complexity'] ?? null); @endphp
                                        <span class="inline-flex items-center justify-center px-3.5 py-1 rounded-full text-[11px] font-bold {{ $badge['class'] }}">
                                            {{ $badge['label'] }}
                                        </span>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Isi Tabel Timeline -->
                <div id="review-panel-timeline" class="review-tab-panel hidden p-4 sm:p-6">
                    <h2 class="text-[14.5px] font-display font-bold text-nimbus-ink">
                        Linimasa Eksekusi Baseline (Timeline)
                    </h2>
                    <p class="text-[12px] text-nimbus-muted mt-0.5">
                        Jadwal mulai dan selesai setiap modul kerja.
                    </p>
                    <div class="mt-4 overflow-x-auto">
                        <table class="w-full min-w-[640px] border-collapse">
                            <thead>
                                <tr class="bg-[#e3edff] text-left text-[10px] font-bold tracking-wider text-[#1e293b] uppercase">
                                    <th class="py-3 px-4 rounded-l-lg w-[185px]">KODE &amp; MODUL</th>
                                    <th class="py-3 px-4">JADWAL PELAKSANAAN</th>
                                    <th class="py-3 px-4 rounded-r-lg w-[145px] text-center">PIC</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#eef2f7] text-[12.5px]">
                                @foreach($reviewTimelineRows as $row)
                                <tr>
                                    <td class="py-3.5 px-4 align-middle">
                                        <div class="font-display font-bold text-nimbus-ink leading-snug">{{ $row['module'] }}</div>
                                        <div class="font-mono text-[11px] text-nimbus-muted mt-0.5">{{ $row['code'] ?? 'TML-CORE' }}</div>
                                    </td>
                                    <td class="py-3.5 px-4 font-mono text-nimbus-slate leading-relaxed">{{ $row['description'] }}</td>
                                    <td class="py-3.5 px-4 text-center font-semibold text-nimbus-ink">{{ $row['picRole'] }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            @php
                $timelineRowsForWorkload = $bState['matrices']['timeline'] ?? [];
                $workloadPalette = ['#1546c8', '#094e6b', '#525b6c', '#0f766e', '#6366f1'];
                $workloadItems = [];
                $totalWorkDays = 0;

                foreach ($timelineRowsForWorkload as $tRow) {
                    $startStr = (string) ($tRow['startDate'] ?? '');
                    $endStr = (string) ($tRow['endDate'] ?? '');
                    if (($startStr === '' || $endStr === '') && preg_match_all('/\d{4}-\d{2}-\d{2}/', (string) ($tRow['description'] ?? ''), $dateMatches)) {
                        $startStr = $startStr !== '' ? $startStr : ($dateMatches[0][0] ?? '');
                        $endStr = $endStr !== '' ? $endStr : ($dateMatches[0][1] ?? '');
                    }
                    if ($startStr === '' || $endStr === '') {
                        continue;
                    }
                    try {
                        $cur = \Carbon\Carbon::parse($startStr)->startOfDay();
                        $end = \Carbon\Carbon::parse($endStr)->startOfDay();
                        if ($end->lt($cur)) {
                            continue;
                        }
                        $days = 0;
                        while ($cur->lte($end)) {
                            if (! $cur->isWeekend()) {
                                $days++;
                            }
                            $cur->addDay();
                        }
                        if ($days > 0) {
                            $workloadItems[] = [
                                'label' => trim((string) ($tRow['module'] ?? '')) !== '' ? (string) $tRow['module'] : 'Fase',
                                'days' => $days,
                                'color' => $workloadPalette[count($workloadItems) % count($workloadPalette)],
                            ];
                            $totalWorkDays += $days;
                        }
                    } catch (\Throwable) {
                        continue;
                    }
                }
            @endphp

            @if ($totalWorkDays > 0)
            <!-- Kartu Distribusi Beban Kerja Baseline -->
            <section class="bg-white border border-nimbus-border rounded-xl p-5 shadow-card">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-nimbus-primary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 12a9 9 0 1 1-6.219-8.56"/>
                        </svg>
                        <h3 class="text-[13.5px] font-display font-bold text-nimbus-ink">
                            Distribusi Beban Kerja Baseline
                        </h3>
                    </div>
                    <span class="font-mono text-[11.5px] text-nimbus-slate">Total: {{ $totalWorkDays }} Hari Kerja</span>
                </div>

                <!-- Segmented Bar -->
                <div class="mt-3.5 h-3 w-full rounded-full overflow-hidden flex">
                    @foreach ($workloadItems as $item)
                        @php $pct = round(($item['days'] / $totalWorkDays) * 100, 1); @endphp
                        <div style="width: {{ $pct }}%; background-color: {{ $item['color'] }};"></div>
                    @endforeach
                </div>

                <!-- Fase Cards -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mt-4">
                    @foreach ($workloadItems as $item)
                        @php $pct = round(($item['days'] / $totalWorkDays) * 100, 1); @endphp
                        <div class="bg-[#f4f7fb] border border-[#e6ecf5] rounded-lg py-3 px-4 text-center">
                            <div class="inline-flex items-center gap-1.5 text-[11.5px] font-bold text-nimbus-ink">
                                <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background-color: {{ $item['color'] }};"></span>
                                <span>{{ $item['label'] }}</span>
                            </div>
                            <div class="font-mono text-[11.5px] text-nimbus-slate mt-1">{{ $pct }}% ({{ $item['days'] }} Hari)</div>
                        </div>
                    @endforeach
                </div>
            </section>
            @endif
        </div>

        <!-- RIGHT COLUMN (4 COLS): APPROVAL HISTORY -->
        <aside class="lg:col-span-4 bg-white border border-nimbus-border rounded-xl p-5 shadow-card flex flex-col">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4 text-nimbus-primary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="4" y="3" width="16" height="18" rx="2"/>
                        <path d="m9 12 2 2 4-4"/>
                    </svg>
                    <h2 class="text-[14.5px] font-display font-bold text-nimbus-ink">
                        Riwayat Persetujuan
                    </h2>
                </div>
                <span class="font-mono text-[10.5px] font-bold tracking-wider text-nimbus-muted uppercase">AUDIT-LOG</span>
            </div>

            <div id="approvalHistoryPanel" class="mt-5 flex-1 bg-[#f0f4fa] border border-[#e2e8f0] rounded-xl p-6 flex flex-col items-center justify-center text-center">
                @if ($isApproved)
                    <div class="w-12 h-12 rounded-xl bg-[#d1fae5] text-[#059669] flex items-center justify-center">
                        <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/>
                        </svg>
                    </div>
                    <h3 class="text-[14px] font-display font-bold text-nimbus-ink mt-4">
                        Baseline Disetujui
                    </h3>
                    <p class="text-[11.5px] text-nimbus-slate leading-relaxed mt-1.5 max-w-[260px]">
                        Baseline {{ $bVersionLabel }} disetujui oleh <strong>{{ $bApprovedBy ?? '-' }}</strong> pada <span class="font-mono">{{ $bApprovedAt ?? '-' }}</span>.
                    </p>
                    <div class="mt-5 w-full bg-white border border-[#a7f3d0] rounded-lg px-4 py-2.5 flex items-center justify-center gap-2.5">
                        <span class="w-2 h-2 rounded-full bg-[#059669] shrink-0"></span>
                        <span class="font-mono text-[11px] font-semibold text-[#047857] leading-snug">
                            Status Sesi: Terotorisasi Resmi
                        </span>
                    </div>
                @elseif (! $bComplete)
                    <div class="w-12 h-12 rounded-xl bg-[#fee2e2] text-[#dc2626] flex items-center justify-center">
                        <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
                        </svg>
                    </div>
                    <h3 class="text-[14px] font-display font-bold text-nimbus-ink mt-4">
                        Baseline Belum Lengkap
                    </h3>
                    <p class="text-[11.5px] text-nimbus-slate leading-relaxed mt-1.5 max-w-[260px]">
                        Persetujuan ditolak sampai seluruh matriks (scope, deliverable, timeline) terisi minimal 1 baris.
                    </p>
                    <div class="mt-5 w-full bg-white border border-[#fecaca] rounded-lg px-4 py-2.5 flex items-center justify-center gap-2.5">
                        <span class="w-2 h-2 rounded-full bg-red-600 shrink-0"></span>
                        <span class="font-mono text-[11px] font-medium text-red-700 leading-snug">
                            Belum Lengkap ({{ implode(', ', $bMissing) }})
                        </span>
                    </div>
                @else
                    <div class="w-12 h-12 rounded-xl bg-[#e2e8f0]/70 text-[#64748b] flex items-center justify-center">
                        <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/>
                            <rect x="8" y="2" width="8" height="4" rx="1" ry="1"/>
                            <circle cx="12" cy="14" r="4"/>
                            <path d="M12 12v2l1 1"/>
                        </svg>
                    </div>
                    <h3 class="text-[14px] font-display font-bold text-nimbus-ink mt-4">
                        Belum Ada Persetujuan
                    </h3>
                    <p class="text-[11.5px] text-nimbus-slate leading-relaxed mt-1.5 max-w-[260px]">
                        Baseline {{ $bVersionLabel }} berada dalam tahap draf lengkap dan siap disetujui oleh Project Manager.
                    </p>
                    <div class="mt-5 w-full bg-white border border-[#e2e8f0] rounded-lg px-4 py-2.5 flex items-center justify-center gap-2.5">
                        <span class="w-2 h-2 rounded-full bg-[#334155] shrink-0"></span>
                        <span class="font-mono text-[11px] font-medium text-nimbus-ink leading-snug">
                            Status Sesi: Menunggu Konfirmasi
                        </span>
                    </div>
                @endif
            </div>
            <p id="reviewFeedback" class="hidden mt-3 text-[12px] font-semibold px-3 py-2 rounded-lg"></p>
        </aside>
    </div>

    <!-- BOTTOM ACTION FOOTER -->
    <section class="bg-white border border-nimbus-border rounded-xl px-4 sm:px-6 py-4 mt-5 shadow-card flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4">
        <a href="{{ route('projects.baseline-setup', $pq) }}" class="w-full sm:w-auto justify-center inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-[#e8eef7] hover:bg-[#dbeafe] text-nimbus-ink text-[12px] font-bold transition-colors">
            <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="19" y1="12" x2="5" y2="12"/>
                <polyline points="12 19 5 12 12 5"/>
            </svg>
            <span>Kembali ke Penyusunan Baseline</span>
        </a>

        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 sm:gap-3">
            @if ($isApproved && ($canCreateRevision ?? true))
                <button type="button" id="btnCreateRevision" class="w-full sm:w-auto justify-center inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-[#e8f0fe] hover:bg-[#dbeafe] text-nimbus-primary text-[12.5px] font-bold transition-all">
                    <span>Buat Revisi Baru</span>
                </button>
            @endif

            @if ($canWrite ?? true)
            <button type="button" id="btnApproveBaseline" @disabled($isApproved) class="w-full sm:w-auto justify-center inline-flex items-center gap-2 px-5 py-2.5 rounded-lg text-[12.5px] font-bold transition-all {{ $isApproved ? 'bg-slate-200 text-slate-500 cursor-not-allowed' : 'bg-nimbus-primary hover:bg-nimbus-primaryHover text-white shadow-xs' }}">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="20 6 9 17 4 12"/>
                </svg>
                <span>Setujui Baseline</span>
            </button>
            @else
            <span class="text-[12px] font-semibold text-amber-800 bg-amber-50 border border-amber-200 px-3 py-1.5 rounded-lg">Mode baca saja</span>
            @endif

            <a id="btnNextProjectPlan" href="{{ route('projects.planned-date', $pq) }}" class="w-full sm:w-auto justify-center inline-flex items-center gap-2 px-4 py-2.5 rounded-lg text-[12.5px] font-bold transition-all {{ $isApproved ? 'bg-nimbus-primary hover:bg-nimbus-primaryHover text-white shadow-xs' : 'bg-[#e8eef7] text-[#64748b]' }}">
                <span>Lanjut ke Project Plan</span>
                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="5" y1="12" x2="19" y2="12"/>
                    <polyline points="12 5 19 12 12 19"/>
                </svg>
            </a>
        </div>
    </section>
@endsection

@push('scripts')
<script>
    (function () {
        const docStatusBadgeWrap = document.getElementById('docStatusBadgeWrap');
        const docStatusSub = document.getElementById('docStatusSub');
        const completenessBadgeWrap = document.getElementById('completenessBadgeWrap');
        const completenessSub = document.getElementById('completenessSub');
        const approvalHistoryPanel = document.getElementById('approvalHistoryPanel');
        const reviewFeedback = document.getElementById('reviewFeedback');
        const btnApprove = document.getElementById('btnApproveBaseline');
        const btnCreateRevision = document.getElementById('btnCreateRevision');
        const btnNext = document.getElementById('btnNextProjectPlan');
        const PROJECT_ID = @json($state['project']['projectId'] ?? '01924b1e-7f32-7a81-9b12-45e8a1234567');

        function showFeedback(text, isError) {
            if (!reviewFeedback) return;
            reviewFeedback.textContent = text;
            reviewFeedback.className = isError
                ? 'mt-3 text-[12px] font-semibold px-3 py-2 rounded-lg bg-[#fee2e2] text-[#b91c1c]'
                : 'mt-3 text-[12px] font-semibold px-3 py-2 rounded-lg bg-[#d1fae5] text-[#047857]';
        }

        function renderApprovedState(baseline) {
            docStatusBadgeWrap.innerHTML = `<span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-[#d1fae5] text-[#047857] text-[11px] font-bold"><span class="w-1.5 h-1.5 rounded-full bg-[#059669]"></span><span>Disetujui (APPROVED)</span></span>`;
            docStatusSub.textContent = 'Acuan resmi terkunci';
            completenessBadgeWrap.innerHTML = `<span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-[#e0ebff] text-nimbus-primary text-[11px] font-bold"><span class="w-1.5 h-1.5 rounded-full bg-nimbus-primary"></span><span>Lengkap (3/3 Matriks)</span></span>`;
            completenessSub.textContent = 'Scope, Deliverables, Timeline';

            approvalHistoryPanel.innerHTML = `
                <div class="w-12 h-12 rounded-xl bg-[#d1fae5] text-[#059669] flex items-center justify-center">
                    <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/>
                    </svg>
                </div>
                <h3 class="text-[14px] font-display font-bold text-nimbus-ink mt-4">Baseline Disetujui</h3>
                <p class="text-[11.5px] text-nimbus-slate leading-relaxed mt-1.5 max-w-[260px]">
                    Baseline ${baseline.versionLabel || 'v1.0'} disetujui oleh <strong>${baseline.approvedByName || baseline.approvedBy || '-'}</strong> pada <span class="font-mono">${baseline.approvedAt || '-'}</span>.
                </p>
                <div class="mt-5 w-full bg-white border border-[#a7f3d0] rounded-lg px-4 py-2.5 flex items-center justify-center gap-2.5">
                    <span class="w-2 h-2 rounded-full bg-[#059669] shrink-0"></span>
                    <span class="font-mono text-[11px] font-semibold text-[#047857] leading-snug">Status Sesi: Terotorisasi Resmi</span>
                </div>
            `;
            btnApprove.disabled = true;
            btnApprove.className = 'w-full sm:w-auto justify-center inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-slate-200 text-slate-500 cursor-not-allowed text-[12.5px] font-bold transition-all';
            btnNext.className = 'w-full sm:w-auto justify-center inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-nimbus-primary hover:bg-nimbus-primaryHover text-white text-[12.5px] font-bold shadow-xs transition-all';
        }

        // Review Matrix Tab Switching
        const reviewTabBtns = document.querySelectorAll('.review-tab-btn');
        const reviewPanels = {
            scope: document.getElementById('review-panel-scope'),
            deliverable: document.getElementById('review-panel-deliverable'),
            timeline: document.getElementById('review-panel-timeline'),
        };
        reviewTabBtns.forEach((btn) => {
            btn.addEventListener('click', () => {
                const target = btn.getAttribute('data-review-tab');
                reviewTabBtns.forEach((b) => {
                    if (b.getAttribute('data-review-tab') === target) {
                        b.className = 'review-tab-btn shrink-0 whitespace-nowrap px-3.5 py-2.5 rounded-t-lg bg-white border-t border-x border-nimbus-border text-nimbus-primary font-display font-bold text-[12px] inline-flex items-center gap-2 -mb-px';
                    } else {
                        b.className = 'review-tab-btn shrink-0 whitespace-nowrap px-3 py-2.5 text-nimbus-slate hover:text-nimbus-ink font-display font-semibold text-[12px] inline-flex items-center gap-2';
                    }
                });
                Object.keys(reviewPanels).forEach((k) => {
                    reviewPanels[k]?.classList.toggle('hidden', k !== target);
                });
            });
        });

        btnApprove?.addEventListener('click', async () => {
            const confirmed = await window.e3Confirm({
                type: 'info',
                title: 'Setujui Baseline Proyek?',
                message: 'Setelah disetujui, baseline akan dikunci secara resmi sebagai acuan Project Plan dan referensi lintas modul.',
                confirmText: 'Ya, Setujui Baseline',
                cancelText: 'Batal',
            });
            if (!confirmed) return;

            btnApprove.disabled = true;
            try {
                const res = await fetch(`/api/v1/projects/${PROJECT_ID}/baselines/approve`, {
                    method: 'POST',
                    headers: {
                        ...window.e3AuthHeaders(),
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                    },
                });
                const payload = await res.json().catch(() => ({}));
                if (res.ok && payload.baseline) {
                    renderApprovedState(payload.baseline);
                    const msg = payload.message || 'Baseline disetujui.';
                    showFeedback(msg, false);
                    await window.e3Alert({
                        type: 'success',
                        title: 'Baseline Disetujui',
                        message: msg,
                        detail: 'Versi: ' + (payload.baseline.versionLabel || '-'),
                    });
                } else {
                    btnApprove.disabled = false;
                    const missing = Array.isArray(payload.missingMatrices) && payload.missingMatrices.length
                        ? ` (${payload.missingMatrices.join(', ')})`
                        : '';
                    const errMsg = window.e3ExtractError(payload, 'Persetujuan baseline ditolak.') + missing;
                    showFeedback(errMsg, true);
                    await window.e3Alert({
                        type: 'error',
                        title: 'Persetujuan Baseline Ditolak',
                        message: errMsg,
                    });
                }
            } catch (e) {
                btnApprove.disabled = false;
                const errMsg = 'Gagal menghubungi server persetujuan baseline.';
                showFeedback(errMsg, true);
                await window.e3Alert({
                    type: 'error',
                    title: 'Gagal Menghubungi Server',
                    message: errMsg,
                });
            }
        });

        if (btnCreateRevision) {
            btnCreateRevision.addEventListener('click', async () => {
                const confirmed = await window.e3Confirm({
                    type: 'warning',
                    title: 'Buat Revisi Baseline Baru?',
                    message: 'Sistem akan membuat draf versi baru dari baseline yang sedang aktif agar matriks dapat diperbarui.',
                    confirmText: 'Ya, Buat Revisi',
                    cancelText: 'Batal',
                });
                if (!confirmed) return;

                btnCreateRevision.disabled = true;
                try {
                    const res = await fetch(`/api/v1/projects/${PROJECT_ID}/baselines/revisions`, {
                        method: 'POST',
                        headers: {
                            ...window.e3AuthHeaders(),
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                        },
                    });
                    const payload = await res.json().catch(() => ({}));
                    if (res.ok) {
                        await window.e3Alert({
                            type: 'success',
                            title: 'Revisi Baseline Dibuat',
                            message: payload.message || 'Draf revisi baseline baru berhasil dibuat. Halaman akan dimuat ulang.',
                        });
                        window.location.reload();
                    } else {
                        btnCreateRevision.disabled = false;
                        const errMsg = window.e3ExtractError(payload, 'Gagal membuat revisi baseline.');
                        showFeedback(errMsg, true);
                        await window.e3Alert({
                            type: 'error',
                            title: 'Gagal Membuat Revisi',
                            message: errMsg,
                        });
                    }
                } catch (e) {
                    btnCreateRevision.disabled = false;
                    const errMsg = 'Gagal menghubungi server revisi baseline.';
                    showFeedback(errMsg, true);
                    await window.e3Alert({
                        type: 'error',
                        title: 'Gagal Menghubungi Server',
                        message: errMsg,
                    });
                }
            });
        }

        const btnExportJson = document.getElementById('btnExportJson');
        if (btnExportJson) {
            btnExportJson.addEventListener('click', async () => {
                const PROJECT_ID = @json($state['project']['projectId'] ?? '01924b1e-7f32-7a81-9b12-45e8a1234567');
                try {
                    const [planRes, execRes] = await Promise.all([
                        fetch(`/api/v1/projects/${PROJECT_ID}/planning-references`, {
                            headers: { ...window.e3AuthHeaders(), 'Accept': 'application/json' },
                        }),
                        fetch(`/api/v1/projects/${PROJECT_ID}/execution-readiness`, {
                            headers: { ...window.e3AuthHeaders(), 'Accept': 'application/json' },
                        }),
                    ]);
                    if (!planRes.ok || !execRes.ok) {
                        throw new Error('HTTP_ERROR');
                    }
                    const exportData = {
                        planningReferences: await planRes.json(),
                        executionReadiness: await execRes.json(),
                    };
                    const fileName = `baseline-export-${PROJECT_ID}.json`;
                    const blob = new Blob([JSON.stringify(exportData, null, 2)], { type: 'application/json' });
                    const url = URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = url;
                    a.download = fileName;
                    a.click();
                    URL.revokeObjectURL(url);
                    await window.e3Alert({
                        type: 'success',
                        title: 'Ekspor JSON Berhasil',
                        message: 'Berkas JSON referensi perencanaan dan kesiapan eksekusi berhasil diunduh.',
                        detail: fileName,
                    });
                } catch (e) {
                    await window.e3Alert({
                        type: 'error',
                        title: 'Gagal Mengekspor JSON',
                        message: 'Tidak dapat mengunduh data referensi proyek. Coba lagi.',
                    });
                }
            });
        }
    })();
</script>
@endpush
