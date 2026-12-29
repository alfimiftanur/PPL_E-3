@extends('layouts.app', ['title' => 'Penyusunan Baseline Proyek | PT Anaheim Nimbus Universal'])

@section('content')
    <!-- PAGE HEADER -->
    <div>
        <div class="flex items-center gap-2.5">
            <div class="w-6 h-6 rounded-md bg-[#e8f0fe] text-nimbus-primary flex items-center justify-center shrink-0">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="3" width="18" height="18" rx="3"/>
                    <path d="m9 12 2 2 4-4"/>
                </svg>
            </div>
            <h1 class="text-[20px] sm:text-[23px] lg:text-[25px] font-display font-extrabold text-nimbus-ink tracking-tight">
                Penyusunan Baseline Proyek
            </h1>
        </div>
        <p class="text-[13px] sm:text-[13.5px] text-nimbus-slate leading-relaxed mt-1.5">
            Perumusan baseline terpadu ruang lingkup (Scope), artefak serah terima (Deliverable), dan linimasa eksekusi (Timeline) sebelum penguncian formal.
        </p>
    </div>

    @php
        $baselineState = $state['baseline'] ?? [];
        $baselineStatus = (string) ($baselineState['status'] ?? 'DRAFT');
        $isBaselineLocked = $baselineStatus === 'APPROVED';
        $baselineVersion = $baselineState['version'] ?? null;
        $baselineVersionLabel = (string) ($baselineState['versionLabel'] ?? 'v1.0');
        $baselineStatusLabel = (string) ($baselineState['statusLabel'] ?? 'Draf Baru Siap');
        $baselineDateText = (string) ($baselineState['createdAt'] ?? 'Otomatis saat simpan');
        $baselineCompletenessLabel = (string) ($baselineState['completenessLabel'] ?? 'Belum Lengkap (0/3 Matriks)');
        $baselineCompletenessSub = (string) ($baselineState['completenessSub'] ?? 'Scope, Deliverable, Timeline belum diisi');
        $isBaselineComplete = ($baselineState['isComplete'] ?? false) === true;
        $reviewRoute = route('projects.baseline-review', $pq);
        $intakeAllowed = ($intakeCheck['allowed'] ?? true) === true;
        $intakeBlockReason = $intakeCheck['message'] ?? null;
        $intakeWarning = $intakeCheck['warning'] ?? null;
        $intakeStatusLabel = $intakeCheck['intakeStatus'] ?? '-';
    @endphp

    @if (! $intakeAllowed)
        <div id="intakeBlockedBanner" class="mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-[12.5px] text-red-900" role="alert">
            <div class="font-bold">Baseline belum dapat disimpan (Status intake D-1: {{ $intakeStatusLabel }})</div>
            <p class="mt-1 text-red-800 leading-relaxed">{{ $intakeBlockReason }}</p>
        </div>
    @elseif (! empty($intakeWarning))
        <div id="intakeWarningBanner" class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-[12.5px] text-amber-900" role="status">
            <div class="font-bold">Peringatan verifikasi D-1</div>
            <p class="mt-1 text-amber-800 leading-relaxed">{{ $intakeWarning }}</p>
        </div>
    @endif

    @if ($isBaselineLocked)
        <div id="baselineLockedBanner" class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-[12.5px] text-amber-900 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <span class="font-bold">Baseline {{ $baselineVersionLabel }} sudah disetujui dan terkunci.</span>
                <span class="block sm:inline text-amber-800">Perubahan langsung ditolak oleh aturan BR-02. Buat revisi baru di halaman Peninjauan Baseline untuk mengubah matriks.</span>
            </div>
            <a href="{{ $reviewRoute }}" class="shrink-0 inline-flex items-center px-3 py-1.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-[12px] font-bold transition-colors">
                Buka Peninjauan & Revisi
            </a>
        </div>
    @endif

    <!-- TOP BASELINE METADATA CARD -->
    <section class="bg-white border border-nimbus-border rounded-xl px-4 sm:px-6 py-4 sm:py-5 mt-5 sm:mt-6 shadow-card">
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 sm:gap-6">
            <!-- 1. Baseline Version -->
            <div>
                <div class="text-[10.5px] font-bold tracking-wider text-nimbus-muted uppercase">VERSI BASELINE</div>
                <div class="flex items-center gap-2.5 mt-2">
                    <span id="baselineVersionBadge" class="inline-flex items-center px-2.5 py-1 rounded-md bg-[#e8f0fe] text-nimbus-ink font-display font-extrabold text-[13.5px]">
                        {{ $baselineVersionLabel }}
                    </span>
                    <span id="baselineDraftStatus" class="text-[12px] font-medium text-nimbus-slate">{{ $baselineStatusLabel }}</span>
                </div>
            </div>

            <!-- 2. Baseline Date -->
            <div>
                <div class="text-[10.5px] font-bold tracking-wider text-nimbus-muted uppercase">TANGGAL BASELINE</div>
                <div id="baselineDateMain" class="text-[13.5px] font-display font-bold text-nimbus-ink mt-1.5">
                    {{ $baselineDateText }}
                </div>
                <div class="text-[11px] text-nimbus-muted mt-0.5">
                    Stempel waktu kanonis server
                </div>
            </div>

            <!-- 3. Baseline Readiness Status -->
            <div>
                <div class="text-[10.5px] font-bold tracking-wider text-nimbus-muted uppercase">STATUS KESIAPAN BASELINE</div>
                <div class="mt-1.5">
                    <span id="baselineCompletenessBadge" class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $isBaselineComplete ? 'bg-[#d1fae5] text-[#047857]' : 'bg-amber-100 text-amber-800' }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $isBaselineComplete ? 'bg-[#059669]' : 'bg-amber-500' }}"></span>
                        <span>{{ $baselineCompletenessLabel }}</span>
                    </span>
                </div>
                <div id="baselineCompletenessSub" class="text-[11px] text-nimbus-muted mt-1">
                    {{ $isBaselineComplete ? 'Validasi struktur baseline lulus' : $baselineCompletenessSub }}
                </div>
            </div>

            <!-- 4. Authority Info -->
            <div>
                <div class="text-[10.5px] font-bold tracking-wider text-nimbus-muted uppercase">KETERANGAN OTORITAS</div>
                <div class="text-[13.5px] font-display font-bold text-nimbus-ink mt-1.5">
                    Baseline Proyek
                </div>
                <div class="text-[11px] text-nimbus-muted mt-0.5">
                    Project Manager
                </div>
            </div>
        </div>
    </section>

    @php
        $scopeRows = $state['baseline']['matrices']['scope'] ?? [];
        $deliverableRows = $state['baseline']['matrices']['deliverable'] ?? [];
        $timelineRows = $state['baseline']['matrices']['timeline'] ?? [];
    @endphp

    <!-- BASELINE MATRICES TAB CARD -->
    <section class="bg-white border border-nimbus-border rounded-xl mt-5 sm:mt-6 shadow-card overflow-hidden">
        <!-- Tab Navigation Bar -->
        <div class="px-4 sm:px-6 pt-3 border-b border-nimbus-border flex items-center gap-4 sm:gap-7 overflow-x-auto no-scrollbar">
            <button type="button" data-tab="scope" class="matrix-tab-btn pb-3 border-b-2 border-nimbus-primary text-nimbus-primary font-display font-bold text-[12.5px] sm:text-[13px] flex items-center gap-2 whitespace-nowrap shrink-0 transition-colors">
                <span>1. Scope Matrix</span>
                <span id="countBadgeScope" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-[#d1fae5] text-[#047857] text-[10.5px] font-bold">
                    <svg class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                    <span>{{ count($scopeRows) }} Modul</span>
                </span>
            </button>

            <button type="button" data-tab="deliverable" class="matrix-tab-btn pb-3 border-b-2 border-transparent text-nimbus-slate hover:text-nimbus-ink font-display font-semibold text-[12.5px] sm:text-[13px] flex items-center gap-2 whitespace-nowrap shrink-0 transition-colors">
                <span>2. Deliverable Matrix</span>
                <span id="countBadgeDeliverable" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10.5px] font-bold {{ count($deliverableRows) > 0 ? 'bg-[#d1fae5] text-[#047857]' : 'bg-amber-100 text-amber-800' }}">
                    <svg class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                    <span>{{ count($deliverableRows) }} Artefak</span>
                </span>
            </button>

            <button type="button" data-tab="timeline" class="matrix-tab-btn pb-3 border-b-2 border-transparent text-nimbus-slate hover:text-nimbus-ink font-display font-semibold text-[12.5px] sm:text-[13px] flex items-center gap-2 whitespace-nowrap shrink-0 transition-colors">
                <span>3. Timeline Matrix</span>
                <span id="countBadgeTimeline" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10.5px] font-bold {{ count($timelineRows) > 0 ? 'bg-[#d1fae5] text-[#047857]' : 'bg-amber-100 text-amber-800' }}">
                    <svg class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                    <span>{{ count($timelineRows) }} Jadwal</span>
                </span>
            </button>
        </div>

        <!-- TAB 1: SCOPE MATRIX -->
        <div id="tab-scope" class="matrix-tab-panel p-4 sm:p-6">
            <div>
                <h2 class="text-[15px] sm:text-[15.5px] font-display font-bold text-nimbus-ink">
                    Spesifikasi Ruang Lingkup Proyek (Scope Matrix)
                </h2>
                <p class="text-[12px] sm:text-[12.5px] text-nimbus-muted mt-0.5">
                    Definisikan batasan modul, fungsionalitas inti, dan penanggung jawab teknis.
                </p>
            </div>

            <div class="mt-5 overflow-x-auto">
                <table class="w-full min-w-[680px] border-collapse">
                    <thead>
                        <tr class="bg-[#eef4ff] text-left text-[10.5px] font-bold tracking-wider text-[#334155] uppercase">
                            <th class="py-3 px-4 rounded-l-lg w-[72px]">NO</th>
                            <th class="py-3 px-4 w-[280px]">MODULE</th>
                            <th class="py-3 px-4">SCOPE DESCRIPTION</th>
                            <th class="py-3 px-4 w-[180px] text-center">PIC</th>
                            <th class="py-3 px-4 rounded-r-lg w-[80px] text-center">AKSI</th>
                        </tr>
                    </thead>
                    <tbody id="scopeTableBody" class="divide-y divide-[#f1f5f9] text-[13px]">
                        @foreach($scopeRows as $idx => $row)
                        <tr class="group" data-code="{{ $row['code'] ?? '' }}">
                            <td class="py-4 px-4 font-mono text-[12.5px] font-semibold text-nimbus-slate">#{{ str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT) }}</td>
                            <td class="py-4 px-4">
                                <input type="text" value="{{ $row['module'] }}" @disabled($isBaselineLocked) class="w-full rounded-lg border border-[#eef2f7] bg-[#fcfdff] px-3.5 py-2.5 text-[13px] font-medium text-nimbus-ink focus:outline-none focus:border-nimbus-primary disabled:bg-slate-50 disabled:text-nimbus-slate disabled:cursor-not-allowed" />
                            </td>
                            <td class="py-4 px-4">
                                <input type="text" value="{{ $row['description'] }}" @disabled($isBaselineLocked) class="w-full rounded-lg border border-[#eef2f7] bg-[#fcfdff] px-3.5 py-2.5 text-[13px] font-medium text-nimbus-ink focus:outline-none focus:border-nimbus-primary disabled:bg-slate-50 disabled:text-nimbus-slate disabled:cursor-not-allowed" />
                            </td>
                            <td class="py-4 px-4">
                                <input type="text" value="{{ $row['picRole'] }}" @disabled($isBaselineLocked) class="w-full rounded-lg border border-[#eef2f7] bg-[#fcfdff] px-3.5 py-2.5 text-[13px] font-medium text-nimbus-ink text-center focus:outline-none focus:border-nimbus-primary disabled:bg-slate-50 disabled:text-nimbus-slate disabled:cursor-not-allowed" />
                            </td>
                            <td class="py-4 px-4 text-center">
                                <button type="button" @disabled($isBaselineLocked) class="btn-delete-row inline-flex items-center justify-center p-2 rounded-lg text-red-600 hover:bg-red-50 transition-colors disabled:opacity-40 disabled:cursor-not-allowed disabled:pointer-events-none" title="Hapus Baris">
                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M3 6h18"/>
                                        <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/>
                                        <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/>
                                        <line x1="10" y1="11" x2="10" y2="17"/>
                                        <line x1="14" y1="11" x2="14" y2="17"/>
                                    </svg>
                                </button>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-4 pt-3 border-t border-[#f1f5f9]">
                <button type="button" id="btnAddScopeRow" @disabled($isBaselineLocked) class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-[#e8f0fe] hover:bg-[#dbeafe] text-nimbus-primary text-[12.5px] font-bold transition-colors disabled:opacity-50 disabled:cursor-not-allowed disabled:pointer-events-none">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"/>
                        <line x1="12" y1="8" x2="12" y2="16"/>
                        <line x1="8" y1="12" x2="16" y2="12"/>
                    </svg>
                    <span>+ Tambah Baris Scope</span>
                </button>
            </div>
        </div>

        <!-- TAB 2: DELIVERABLE MATRIX -->
        <div id="tab-deliverable" class="matrix-tab-panel hidden p-4 sm:p-6">
            <div>
                <h2 class="text-[15px] sm:text-[15.5px] font-display font-bold text-nimbus-ink">
                    Spesifikasi Artefak Serah Terima (Deliverable Matrix)
                </h2>
                <p class="text-[12px] sm:text-[12.5px] text-nimbus-muted mt-0.5">
                    Daftar luaran dokumen dan artefak teknis per modul.
                </p>
            </div>
            <div class="mt-5 overflow-x-auto">
                <table class="w-full min-w-[680px] border-collapse">
                    <thead>
                        <tr class="bg-[#eef4ff] text-left text-[10.5px] font-bold tracking-wider text-[#334155] uppercase">
                            <th class="py-3 px-4 rounded-l-lg w-[72px]">NO</th>
                            <th class="py-3 px-4 w-[280px]">MODULE</th>
                            <th class="py-3 px-4">DELIVERABLE SPECIFICATION</th>
                            <th class="py-3 px-4 w-[180px] text-center">PIC</th>
                            <th class="py-3 px-4 rounded-r-lg w-[80px] text-center">AKSI</th>
                        </tr>
                    </thead>
                    <tbody id="deliverableTableBody" class="divide-y divide-[#f1f5f9] text-[13px]">
                        @foreach($deliverableRows as $idx => $row)
                        <tr data-code="{{ $row['code'] ?? '' }}">
                            <td class="py-4 px-4 font-mono text-[12.5px] font-semibold text-nimbus-slate">#{{ str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT) }}</td>
                            <td class="py-4 px-4"><input type="text" value="{{ $row['module'] }}" @disabled($isBaselineLocked) class="w-full rounded-lg border border-[#eef2f7] bg-[#fcfdff] px-3.5 py-2.5 text-[13px] font-medium text-nimbus-ink disabled:bg-slate-50 disabled:text-nimbus-slate disabled:cursor-not-allowed" /></td>
                            <td class="py-4 px-4"><input type="text" value="{{ $row['description'] }}" @disabled($isBaselineLocked) class="w-full rounded-lg border border-[#eef2f7] bg-[#fcfdff] px-3.5 py-2.5 text-[13px] font-medium text-nimbus-ink disabled:bg-slate-50 disabled:text-nimbus-slate disabled:cursor-not-allowed" /></td>
                            <td class="py-4 px-4"><input type="text" value="{{ $row['picRole'] }}" @disabled($isBaselineLocked) class="w-full rounded-lg border border-[#eef2f7] bg-[#fcfdff] px-3.5 py-2.5 text-[13px] font-medium text-nimbus-ink text-center disabled:bg-slate-50 disabled:text-nimbus-slate disabled:cursor-not-allowed" /></td>
                            <td class="py-4 px-4 text-center">
                                <button type="button" @disabled($isBaselineLocked) class="btn-delete-row inline-flex items-center justify-center p-2 rounded-lg text-red-600 hover:bg-red-50 transition-colors disabled:opacity-40 disabled:cursor-not-allowed disabled:pointer-events-none" title="Hapus Baris">
                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/><line x1="10" y1="11" x2="10" y2="17"/><line x1="14" y1="11" x2="14" y2="17"/></svg>
                                </button>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-4 pt-3 border-t border-[#f1f5f9]">
                <button type="button" id="btnAddDeliverableRow" @disabled($isBaselineLocked) class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-[#e8f0fe] hover:bg-[#dbeafe] text-nimbus-primary text-[12.5px] font-bold transition-colors disabled:opacity-50 disabled:cursor-not-allowed disabled:pointer-events-none">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"/>
                        <line x1="12" y1="8" x2="12" y2="16"/>
                        <line x1="8" y1="12" x2="16" y2="12"/>
                    </svg>
                    <span>+ Tambah Baris Deliverable</span>
                </button>
            </div>
        </div>

        <!-- TAB 3: TIMELINE MATRIX -->
        <div id="tab-timeline" class="matrix-tab-panel hidden p-4 sm:p-6">
            <div>
                <h2 class="text-[15px] sm:text-[15.5px] font-display font-bold text-nimbus-ink">
                    Linimasa Eksekusi Modul (Timeline Matrix)
                </h2>
                <p class="text-[12px] sm:text-[12.5px] text-nimbus-muted mt-0.5">
                    Rentang tanggal mulai dan selesai setiap modul pada baseline proyek.
                </p>
            </div>
            <div class="mt-5 overflow-x-auto">
                <table class="w-full min-w-[680px] border-collapse">
                    <thead>
                        <tr class="bg-[#eef4ff] text-left text-[10.5px] font-bold tracking-wider text-[#334155] uppercase">
                            <th class="py-3 px-4 rounded-l-lg w-[72px]">NO</th>
                            <th class="py-3 px-4 w-[280px]">MODULE</th>
                            <th class="py-3 px-4">TIMELINE SCHEDULE</th>
                            <th class="py-3 px-4 w-[210px] text-center">PIC</th>
                            <th class="py-3 px-4 rounded-r-lg w-[80px] text-center">AKSI</th>
                        </tr>
                    </thead>
                    <tbody id="timelineTableBody" class="divide-y divide-[#f1f5f9] text-[13px]">
                        @foreach($timelineRows as $idx => $row)
                        @php
                            $startVal = (string) ($row['startDate'] ?? '');
                            $endVal = (string) ($row['endDate'] ?? '');
                            if (($startVal === '' || $endVal === '') && preg_match_all('/\d{4}-\d{2}-\d{2}/', (string) ($row['description'] ?? ''), $dateMatches)) {
                                $startVal = $startVal !== '' ? $startVal : ($dateMatches[0][0] ?? '');
                                $endVal = $endVal !== '' ? $endVal : ($dateMatches[0][1] ?? '');
                            }
                        @endphp
                        <tr data-code="{{ $row['code'] ?? '' }}">
                            <td class="py-4 px-4 font-mono text-[12.5px] font-semibold text-nimbus-slate">#{{ str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT) }}</td>
                            <td class="py-4 px-4"><input type="text" value="{{ $row['module'] }}" @disabled($isBaselineLocked) class="timeline-module w-full rounded-lg border border-[#eef2f7] bg-[#fcfdff] px-3.5 py-2.5 text-[13px] font-medium text-nimbus-ink disabled:bg-slate-50 disabled:text-nimbus-slate disabled:cursor-not-allowed" /></td>
                            <td class="py-4 px-4">
                                <div class="flex flex-wrap sm:flex-nowrap items-center gap-2">
                                    <input type="date" value="{{ $startVal }}" aria-label="Tanggal mulai" @disabled($isBaselineLocked) class="timeline-start flex-1 min-w-[135px] rounded-lg border border-[#eef2f7] bg-[#fcfdff] px-2.5 py-2 text-[12.5px] font-mono font-medium text-nimbus-ink focus:outline-none focus:border-nimbus-primary disabled:bg-slate-50 disabled:text-nimbus-slate disabled:cursor-not-allowed" />
                                    <span class="text-[11.5px] font-semibold text-nimbus-muted shrink-0">s/d</span>
                                    <input type="date" value="{{ $endVal }}" aria-label="Tanggal selesai" @disabled($isBaselineLocked) class="timeline-end flex-1 min-w-[135px] rounded-lg border border-[#eef2f7] bg-[#fcfdff] px-2.5 py-2 text-[12.5px] font-mono font-medium text-nimbus-ink focus:outline-none focus:border-nimbus-primary disabled:bg-slate-50 disabled:text-nimbus-slate disabled:cursor-not-allowed" />
                                    <span class="timeline-duration inline-flex items-center px-2 py-1 rounded-md bg-[#eef4ff] text-nimbus-primary font-mono text-[11px] font-semibold whitespace-nowrap shrink-0">-</span>
                                </div>
                            </td>
                            <td class="py-4 px-4"><input type="text" value="{{ $row['picRole'] }}" @disabled($isBaselineLocked) class="timeline-pic w-full rounded-lg border border-[#eef2f7] bg-[#fcfdff] px-3.5 py-2.5 text-[13px] font-medium text-nimbus-ink text-center disabled:bg-slate-50 disabled:text-nimbus-slate disabled:cursor-not-allowed" /></td>
                            <td class="py-4 px-4 text-center">
                                <button type="button" @disabled($isBaselineLocked) class="btn-delete-row inline-flex items-center justify-center p-2 rounded-lg text-red-600 hover:bg-red-50 transition-colors disabled:opacity-40 disabled:cursor-not-allowed disabled:pointer-events-none" title="Hapus Baris">
                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/><line x1="10" y1="11" x2="10" y2="17"/><line x1="14" y1="11" x2="14" y2="17"/></svg>
                                </button>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-4 pt-3 border-t border-[#f1f5f9]">
                <button type="button" id="btnAddTimelineRow" @disabled($isBaselineLocked) class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-[#e8f0fe] hover:bg-[#dbeafe] text-nimbus-primary text-[12.5px] font-bold transition-colors disabled:opacity-50 disabled:cursor-not-allowed disabled:pointer-events-none">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"/>
                        <line x1="12" y1="8" x2="12" y2="16"/>
                        <line x1="8" y1="12" x2="16" y2="12"/>
                    </svg>
                    <span>+ Tambah Baris Timeline</span>
                </button>
            </div>
        </div>
    </section>

    @if ($isBaselineLocked)
        <div id="baselineSetupFeedback" class="mt-5 rounded-xl border border-red-200 bg-red-50 text-red-900 px-4 py-3 text-[12.5px] font-medium flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2" role="status" aria-live="polite">
            <span>Baseline versi {{ $baselineVersion ?? $baselineVersionLabel }} sudah disetujui dan terkunci. Buat revisi untuk mengubah.</span>
            <a href="{{ $reviewRoute }}" class="shrink-0 inline-flex items-center px-3 py-1.5 rounded-lg bg-red-700 hover:bg-red-800 text-white text-[12px] font-bold transition-colors">
                Buat Revisi di Peninjauan Baseline
            </a>
        </div>
    @else
        <div id="baselineSetupFeedback" class="hidden mt-5 rounded-xl border px-4 py-3 text-[12.5px] font-medium flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2" role="status" aria-live="polite"></div>
    @endif

    <!-- BOTTOM ACTION FOOTER -->
    <section class="bg-white border border-nimbus-border rounded-xl px-4 sm:px-6 py-4 mt-5 shadow-card flex flex-col sm:flex-row items-stretch sm:items-center justify-end gap-2.5 sm:gap-3">
        @if (($canWrite ?? true) && $intakeAllowed)
        <button type="button" id="btnResetBaseline" @disabled($isBaselineLocked) class="w-full sm:w-auto px-4 py-2.5 rounded-lg bg-[#f1f5f9] hover:bg-[#e2e8f0] text-nimbus-ink text-[12.5px] font-bold transition-colors disabled:opacity-50 disabled:cursor-not-allowed disabled:pointer-events-none">
            Reset / Batal
        </button>
        <button type="button" id="btnSaveDraft" @disabled($isBaselineLocked) class="w-full sm:w-auto px-4 py-2.5 rounded-lg bg-[#e8f0fe] hover:bg-[#dbeafe] text-nimbus-primary text-[12.5px] font-bold transition-colors disabled:opacity-50 disabled:cursor-not-allowed disabled:pointer-events-none">
            Simpan sebagai Draf
        </button>
        <button type="button" id="btnSaveBaseline" @disabled($isBaselineLocked) class="w-full sm:w-auto justify-center inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-nimbus-primary hover:bg-nimbus-primaryHover text-white text-[12.5px] font-bold shadow-xs transition-colors disabled:opacity-50 disabled:cursor-not-allowed disabled:pointer-events-none">
            <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
            </svg>
            <span>Simpan Baseline</span>
        </button>
        @elseif (! ($canWrite ?? true))
        <span class="text-[12px] font-semibold text-amber-800 bg-amber-50 border border-amber-200 px-3 py-1.5 rounded-lg">Mode baca saja</span>
        @else
        <span class="text-[12px] font-semibold text-red-800 bg-red-50 border border-red-200 px-3 py-1.5 rounded-lg">Penyimpanan baseline dinonaktifkan karena status intake D-1 belum diizinkan</span>
        @endif
    </section>
@endsection

@push('scripts')
<script>
    (function () {
        // Tab Switching
        const tabButtons = document.querySelectorAll('.matrix-tab-btn');
        const tabPanels = {
            scope: document.getElementById('tab-scope'),
            deliverable: document.getElementById('tab-deliverable'),
            timeline: document.getElementById('tab-timeline')
        };

        tabButtons.forEach((btn) => {
            btn.addEventListener('click', () => {
                const target = btn.getAttribute('data-tab');
                tabButtons.forEach((b) => {
                    b.classList.remove('border-nimbus-primary', 'text-nimbus-primary', 'font-bold');
                    b.classList.add('border-transparent', 'text-nimbus-slate', 'font-semibold');
                });
                btn.classList.add('border-nimbus-primary', 'text-nimbus-primary', 'font-bold');
                btn.classList.remove('border-transparent', 'text-nimbus-slate', 'font-semibold');

                Object.keys(tabPanels).forEach((k) => {
                    tabPanels[k].classList.toggle('hidden', k !== target);
                });
            });
        });

        // Add & Delete Matrix Rows (Scope, Deliverable, Timeline)
        const scopeBody = document.getElementById('scopeTableBody');
        const deliverableBody = document.getElementById('deliverableTableBody');
        const timelineBody = document.getElementById('timelineTableBody');
        const btnAddScopeRow = document.getElementById('btnAddScopeRow');
        const btnAddDeliverableRow = document.getElementById('btnAddDeliverableRow');
        const btnAddTimelineRow = document.getElementById('btnAddTimelineRow');
        const countBadgeScope = document.getElementById('countBadgeScope');
        const countBadgeDeliverable = document.getElementById('countBadgeDeliverable');
        const countBadgeTimeline = document.getElementById('countBadgeTimeline');
        const completenessBadge = document.getElementById('baselineCompletenessBadge');
        const completenessSub = document.getElementById('baselineCompletenessSub');

        function renumberMatrix(tbody, badgeEl, unitLabel) {
            if (!tbody) return;
            const rows = tbody.querySelectorAll('tr');
            rows.forEach((tr, idx) => {
                const numCell = tr.querySelector('td:first-child');
                if (numCell) {
                    numCell.textContent = '#' + String(idx + 1).padStart(2, '0');
                }
            });
            if (badgeEl) {
                const hasRows = rows.length > 0;
                badgeEl.className = 'inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10.5px] font-bold ' + (
                    hasRows ? 'bg-[#d1fae5] text-[#047857]' : 'bg-amber-100 text-amber-800'
                );
                badgeEl.innerHTML = `
                    <svg class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                    <span>${rows.length} ${unitLabel}</span>
                `;
            }
        }

        function renumberRows() {
            renumberMatrix(scopeBody, countBadgeScope, 'Modul');
            renumberMatrix(deliverableBody, countBadgeDeliverable, 'Artefak');
            renumberMatrix(timelineBody, countBadgeTimeline, 'Jadwal');
        }

        function updateCompletenessUI(baseline) {
            if (!baseline) return;
            const isComplete = baseline.isComplete === true;
            if (completenessBadge) {
                completenessBadge.className = 'inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold ' + (
                    isComplete ? 'bg-[#d1fae5] text-[#047857]' : 'bg-amber-100 text-amber-800'
                );
                completenessBadge.innerHTML = `
                    <span class="w-1.5 h-1.5 rounded-full ${isComplete ? 'bg-[#059669]' : 'bg-amber-500'}"></span>
                    <span>${baseline.completenessLabel || (isComplete ? 'Lengkap (3/3 Matriks)' : 'Belum Lengkap')}</span>
                `;
            }
            if (completenessSub) {
                completenessSub.textContent = isComplete
                    ? 'Validasi struktur baseline lulus'
                    : (baseline.completenessSub || 'Scope, Deliverable, Timeline belum lengkap');
            }
            renumberRows();
        }

        const feedbackEl = document.getElementById('baselineSetupFeedback');
        const reviewUrl = @json($reviewRoute);
        const isInitiallyLocked = @json($isBaselineLocked);

        function lockBaselineForm() {
            ['btnResetBaseline', 'btnSaveDraft', 'btnSaveBaseline', 'btnAddScopeRow', 'btnAddDeliverableRow', 'btnAddTimelineRow'].forEach((id) => {
                const el = document.getElementById(id);
                if (el) el.disabled = true;
            });
            document.querySelectorAll('.matrix-tab-panel input, .matrix-tab-panel select, .btn-delete-row').forEach((el) => {
                el.disabled = true;
            });
        }

        function countWorkDays(startStr, endStr) {
            if (!startStr || !endStr) return null;
            const start = new Date(startStr + 'T00:00:00');
            const end = new Date(endStr + 'T00:00:00');
            if (Number.isNaN(start.getTime()) || Number.isNaN(end.getTime()) || end < start) {
                return null;
            }
            let days = 0;
            const cur = new Date(start);
            while (cur <= end) {
                const day = cur.getDay();
                if (day !== 0 && day !== 6) days++;
                cur.setDate(cur.getDate() + 1);
            }
            return days;
        }

        function updateTimelineDuration(tr) {
            const badge = tr.querySelector('.timeline-duration');
            if (!badge) return;
            const startStr = tr.querySelector('.timeline-start')?.value || '';
            const endStr = tr.querySelector('.timeline-end')?.value || '';
            if (startStr && endStr && endStr < startStr) {
                badge.textContent = 'Tanggal tidak valid';
                badge.className = 'timeline-duration inline-flex items-center px-2 py-1 rounded-md bg-red-100 text-red-700 font-mono text-[11px] font-semibold whitespace-nowrap shrink-0';
                return;
            }
            const days = countWorkDays(startStr, endStr);
            badge.className = 'timeline-duration inline-flex items-center px-2 py-1 rounded-md bg-[#eef4ff] text-nimbus-primary font-mono text-[11px] font-semibold whitespace-nowrap shrink-0';
            badge.textContent = days !== null ? `${days} Hari Kerja` : '-';
        }

        if (timelineBody) {
            timelineBody.querySelectorAll('tr').forEach(updateTimelineDuration);
            timelineBody.addEventListener('change', (e) => {
                const tr = e.target.closest('tr');
                if (tr) updateTimelineDuration(tr);
            });
        }

        function readMatrixRows(tbody) {
            const rows = [];
            if (!tbody) return rows;
            tbody.querySelectorAll('tr').forEach((tr, idx) => {
                const inputs = tr.querySelectorAll('input');
                rows.push({
                    rowId: idx + 1,
                    code: tr.dataset.code || null,
                    module: inputs[0]?.value || '',
                    description: inputs[1]?.value || '',
                    picRole: inputs[2]?.value || '',
                });
            });

            return rows;
        }

        function readTimelineRows(tbody) {
            const rows = [];
            if (!tbody) return { rows, error: null };
            let error = null;

            tbody.querySelectorAll('tr').forEach((tr, idx) => {
                const moduleVal = tr.querySelector('.timeline-module')?.value || '';
                const startVal = tr.querySelector('.timeline-start')?.value || '';
                const endVal = tr.querySelector('.timeline-end')?.value || '';
                const picVal = tr.querySelector('.timeline-pic')?.value || '';

                if (startVal && endVal && endVal < startVal && !error) {
                    error = `Tanggal selesai timeline baris #${idx + 1} harus sama atau setelah tanggal mulai.`;
                }

                const days = countWorkDays(startVal, endVal);
                let description = '';
                if (startVal && endVal) {
                    description = `${startVal} s/d ${endVal}` + (days !== null ? ` (${days} Hari Kerja)` : '');
                } else if (startVal || endVal) {
                    description = startVal || endVal;
                }

                rows.push({
                    rowId: idx + 1,
                    code: tr.dataset.code || null,
                    module: moduleVal,
                    description,
                    startDate: startVal || null,
                    endDate: endVal || null,
                    picRole: picVal,
                });
            });

            return { rows, error };
        }

        function collectMatricesPayload() {
            const matrices = { scope: readMatrixRows(scopeBody) };
            if (deliverableBody) {
                matrices.deliverable = readMatrixRows(deliverableBody);
            }
            if (timelineBody) {
                const timelineResult = readTimelineRows(timelineBody);
                if (timelineResult.error) {
                    return { matrices: null, error: timelineResult.error };
                }
                matrices.timeline = timelineResult.rows;
            }

            return { matrices, error: null };
        }

        function firstPayloadError(payload, fallbackMessage) {
            if (payload && payload.errors && typeof payload.errors === 'object') {
                const vals = Object.values(payload.errors);
                if (vals.length > 0 && typeof vals[0] === 'string') {
                    return vals[0];
                }
            }

            return (payload && payload.message) ? payload.message : fallbackMessage;
        }

        function showSetupFeedback(kind, message, actionUrl = null, actionLabel = null, modalTitle = null) {
            if (feedbackEl) {
                feedbackEl.className = 'mt-5 rounded-xl border px-4 py-3 text-[12.5px] font-medium flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 ' + (
                    kind === 'success'
                        ? 'border-emerald-200 bg-emerald-50 text-emerald-900'
                        : 'border-red-200 bg-red-50 text-red-900'
                );
                feedbackEl.innerHTML = '';

                const textSpan = document.createElement('span');
                textSpan.textContent = message;
                feedbackEl.appendChild(textSpan);

                if (actionUrl && actionLabel) {
                    const link = document.createElement('a');
                    link.href = actionUrl;
                    link.className = 'shrink-0 inline-flex items-center px-3 py-1.5 rounded-lg bg-red-700 hover:bg-red-800 text-white text-[12px] font-bold transition-colors';
                    link.textContent = actionLabel;
                    feedbackEl.appendChild(link);
                }
            }

            if (typeof window.e3Alert === 'function') {
                window.e3Alert({
                    type: kind === 'success' ? 'success' : 'error',
                    title: modalTitle || (kind === 'success' ? 'Berhasil Disimpan' : 'Gagal Menyimpan Baseline'),
                    message,
                    actionUrl,
                    actionLabel,
                });
            }
        }

        const btnResetBaseline = document.getElementById('btnResetBaseline');
        btnResetBaseline?.addEventListener('click', async () => {
            if (isInitiallyLocked || btnResetBaseline.disabled) return;
            const confirmed = await window.e3Confirm({
                type: 'warning',
                danger: true,
                title: 'Batalkan Perubahan Baseline?',
                message: 'Semua perubahan pada Scope, Deliverable, dan Timeline yang belum disimpan akan dibatalkan.',
                confirmText: 'Ya, Reset Formulir',
                cancelText: 'Batal',
            });
            if (confirmed) {
                window.location.reload();
            }
        });

        btnAddScopeRow?.addEventListener('click', () => {
            if (isInitiallyLocked || btnAddScopeRow.disabled) return;
            const count = scopeBody.querySelectorAll('tr').length + 1;
            const tr = document.createElement('tr');
            tr.className = 'group';
            tr.innerHTML = `
                <td class="py-4 px-4 font-mono text-[12.5px] font-semibold text-nimbus-slate">#${String(count).padStart(2, '0')}</td>
                <td class="py-4 px-4">
                    <input type="text" value="" placeholder="Modul Pelaporan / MOD-0${count}" class="w-full rounded-lg border border-[#eef2f7] bg-[#fcfdff] px-3.5 py-2.5 text-[13px] font-medium text-nimbus-ink focus:outline-none focus:border-nimbus-primary" />
                </td>
                <td class="py-4 px-4">
                    <input type="text" value="" placeholder="Agregasi laporan eksekutif dan ekspor audit regulasi" class="w-full rounded-lg border border-[#eef2f7] bg-[#fcfdff] px-3.5 py-2.5 text-[13px] font-medium text-nimbus-ink focus:outline-none focus:border-nimbus-primary" />
                </td>
                <td class="py-4 px-4">
                    <input type="text" value="" placeholder="Technical Lead" class="w-full rounded-lg border border-[#eef2f7] bg-[#fcfdff] px-3.5 py-2.5 text-[13px] font-medium text-nimbus-ink text-center focus:outline-none focus:border-nimbus-primary" />
                </td>
                <td class="py-4 px-4 text-center">
                    <button type="button" class="btn-delete-row inline-flex items-center justify-center p-2 rounded-lg text-red-600 hover:bg-red-50 transition-colors" title="Hapus Baris">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/><line x1="10" y1="11" x2="10" y2="17"/><line x1="14" y1="11" x2="14" y2="17"/>
                        </svg>
                    </button>
                </td>
            `;
            scopeBody.appendChild(tr);
            renumberRows();
            tr.querySelector('input[type="text"]')?.focus();
        });

        btnAddDeliverableRow?.addEventListener('click', () => {
            if (isInitiallyLocked || btnAddDeliverableRow.disabled) return;
            const count = deliverableBody.querySelectorAll('tr').length + 1;
            const tr = document.createElement('tr');
            tr.className = 'group';
            tr.innerHTML = `
                <td class="py-4 px-4 font-mono text-[12.5px] font-semibold text-nimbus-slate">#${String(count).padStart(2, '0')}</td>
                <td class="py-4 px-4">
                    <input type="text" value="" placeholder="Deliverable / DEL-0${count}" class="w-full rounded-lg border border-[#eef2f7] bg-[#fcfdff] px-3.5 py-2.5 text-[13px] font-medium text-nimbus-ink focus:outline-none focus:border-nimbus-primary" />
                </td>
                <td class="py-4 px-4">
                    <input type="text" value="" placeholder="Spesifikasi artefak atau dokumen serah terima" class="w-full rounded-lg border border-[#eef2f7] bg-[#fcfdff] px-3.5 py-2.5 text-[13px] font-medium text-nimbus-ink focus:outline-none focus:border-nimbus-primary" />
                </td>
                <td class="py-4 px-4">
                    <input type="text" value="" placeholder="Technical Lead" class="w-full rounded-lg border border-[#eef2f7] bg-[#fcfdff] px-3.5 py-2.5 text-[13px] font-medium text-nimbus-ink text-center focus:outline-none focus:border-nimbus-primary" />
                </td>
                <td class="py-4 px-4 text-center">
                    <button type="button" class="btn-delete-row inline-flex items-center justify-center p-2 rounded-lg text-red-600 hover:bg-red-50 transition-colors" title="Hapus Baris">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/><line x1="10" y1="11" x2="10" y2="17"/><line x1="14" y1="11" x2="14" y2="17"/>
                        </svg>
                    </button>
                </td>
            `;
            deliverableBody.appendChild(tr);
            renumberRows();
            tr.querySelector('input[type="text"]')?.focus();
        });

        btnAddTimelineRow?.addEventListener('click', () => {
            if (isInitiallyLocked || btnAddTimelineRow.disabled) return;
            const count = timelineBody.querySelectorAll('tr').length + 1;
            const tr = document.createElement('tr');
            tr.className = 'group';
            tr.innerHTML = `
                <td class="py-4 px-4 font-mono text-[12.5px] font-semibold text-nimbus-slate">#${String(count).padStart(2, '0')}</td>
                <td class="py-4 px-4">
                    <input type="text" value="" placeholder="Fase / Modul Jadwal #${count}" class="timeline-module w-full rounded-lg border border-[#eef2f7] bg-[#fcfdff] px-3.5 py-2.5 text-[13px] font-medium text-nimbus-ink focus:outline-none focus:border-nimbus-primary" />
                </td>
                <td class="py-4 px-4">
                    <div class="flex flex-wrap sm:flex-nowrap items-center gap-2">
                        <input type="date" value="" aria-label="Tanggal mulai" class="timeline-start flex-1 min-w-[135px] rounded-lg border border-[#eef2f7] bg-[#fcfdff] px-2.5 py-2 text-[12.5px] font-mono font-medium text-nimbus-ink focus:outline-none focus:border-nimbus-primary" />
                        <span class="text-[11.5px] font-semibold text-nimbus-muted shrink-0">s/d</span>
                        <input type="date" value="" aria-label="Tanggal selesai" class="timeline-end flex-1 min-w-[135px] rounded-lg border border-[#eef2f7] bg-[#fcfdff] px-2.5 py-2 text-[12.5px] font-mono font-medium text-nimbus-ink focus:outline-none focus:border-nimbus-primary" />
                        <span class="timeline-duration inline-flex items-center px-2 py-1 rounded-md bg-[#eef4ff] text-nimbus-primary font-mono text-[11px] font-semibold whitespace-nowrap shrink-0">-</span>
                    </div>
                </td>
                <td class="py-4 px-4">
                    <input type="text" value="" placeholder="Technical Lead" class="timeline-pic w-full rounded-lg border border-[#eef2f7] bg-[#fcfdff] px-3.5 py-2.5 text-[13px] font-medium text-nimbus-ink text-center focus:outline-none focus:border-nimbus-primary" />
                </td>
                <td class="py-4 px-4 text-center">
                    <button type="button" class="btn-delete-row inline-flex items-center justify-center p-2 rounded-lg text-red-600 hover:bg-red-50 transition-colors" title="Hapus Baris">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/><line x1="10" y1="11" x2="10" y2="17"/><line x1="14" y1="11" x2="14" y2="17"/>
                        </svg>
                    </button>
                </td>
            `;
            timelineBody.appendChild(tr);
            renumberRows();
            tr.querySelector('.timeline-module')?.focus();
        });

        [scopeBody, deliverableBody, timelineBody].forEach((tbody) => {
            tbody?.addEventListener('click', (e) => {
                const btn = e.target.closest('.btn-delete-row');
                if (!btn || btn.disabled || isInitiallyLocked) return;
                btn.closest('tr')?.remove();
                renumberRows();
            });
        });

        const btnSaveBaseline = document.getElementById('btnSaveBaseline');
        const btnSaveDraft = document.getElementById('btnSaveDraft');

        btnSaveBaseline?.addEventListener('click', async () => {
            const PROJECT_ID = @json($state['project']['projectId'] ?? '01924b1e-7f32-7a81-9b12-45e8a1234567');
            const collected = collectMatricesPayload();
            if (collected.error) {
                showSetupFeedback('error', collected.error, null, null, 'Validasi Matriks Gagal');
                return;
            }

            const scopeCount = collected.matrices.scope ? collected.matrices.scope.length : 0;
            const delivCount = collected.matrices.deliverable ? collected.matrices.deliverable.length : 0;
            const timeCount = collected.matrices.timeline ? collected.matrices.timeline.length : 0;
            const confirmed = await window.e3Confirm({
                type: 'info',
                title: 'Simpan Versi Baseline?',
                message: 'Perubahan pada Scope, Deliverable, dan Timeline akan disimpan sebagai versi baseline terbaru untuk ditinjau dan disetujui.',
                detail: `Scope: ${scopeCount} baris | Deliverable: ${delivCount} baris | Timeline: ${timeCount} baris`,
                confirmText: 'Ya, Simpan Baseline',
                cancelText: 'Periksa Lagi',
            });
            if (!confirmed) return;

            let lockedAfterResponse = isInitiallyLocked;
            btnSaveBaseline.disabled = true;
            if (btnSaveDraft) btnSaveDraft.disabled = true;

            try {
                const res = await fetch(`/api/v1/projects/${PROJECT_ID}/baselines`, {
                    method: 'POST',
                    headers: {
                        ...window.e3AuthHeaders(),
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        incrementVersion: true,
                        matrices: collected.matrices,
                    }),
                });
                const payload = await res.json().catch(() => ({}));
                if (res.ok && payload.baseline) {
                    document.getElementById('baselineDateMain').textContent = payload.baseline.createdAt || '2026-10-12 09:40:00 WIB';
                    document.getElementById('baselineVersionBadge').textContent = payload.baseline.versionLabel || 'v1.0';
                    document.getElementById('baselineDraftStatus').textContent = 'Baseline ' + (payload.baseline.versionLabel || 'v1.0') + ' Tersimpan';
                    updateCompletenessUI(payload.baseline);
                    showSetupFeedback('success', payload.message || 'Baseline berhasil disimpan.', null, null, 'Baseline Tersimpan');
                } else if (payload.code === 'BASELINE_LOCKED') {
                    lockedAfterResponse = true;
                    lockBaselineForm();
                    showSetupFeedback(
                        'error',
                        payload.message || 'Baseline sudah disetujui dan terkunci. Buat revisi baru terlebih dahulu.',
                        reviewUrl,
                        'Buat Revisi di Peninjauan Baseline',
                        'Baseline Terkunci'
                    );
                } else {
                    showSetupFeedback('error', firstPayloadError(payload, 'Gagal menyimpan baseline (HTTP ' + res.status + ').'), null, null, 'Gagal Menyimpan Baseline');
                }
            } catch (e) {
                showSetupFeedback('error', 'Terjadi kesalahan jaringan saat menyimpan baseline.', null, null, 'Gagal Menghubungi Server');
            } finally {
                if (!lockedAfterResponse) {
                    btnSaveBaseline.disabled = false;
                    if (btnSaveDraft) btnSaveDraft.disabled = false;
                }
            }
        });

        btnSaveDraft?.addEventListener('click', async () => {
            const PROJECT_ID = @json($state['project']['projectId'] ?? '01924b1e-7f32-7a81-9b12-45e8a1234567');
            const collected = collectMatricesPayload();
            if (collected.error) {
                showSetupFeedback('error', collected.error, null, null, 'Validasi Matriks Gagal');
                return;
            }

            let lockedAfterResponse = isInitiallyLocked;
            btnSaveDraft.disabled = true;
            if (btnSaveBaseline) btnSaveBaseline.disabled = true;

            try {
                const res = await fetch(`/api/v1/projects/${PROJECT_ID}/baselines`, {
                    method: 'POST',
                    headers: {
                        ...window.e3AuthHeaders(),
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({ incrementVersion: false, matrices: collected.matrices }),
                });
                const payload = await res.json().catch(() => ({}));
                if (res.ok && payload.baseline) {
                    document.getElementById('baselineDateMain').textContent = payload.baseline.createdAt;
                    document.getElementById('baselineDraftStatus').textContent = 'Draf Tersimpan';
                    updateCompletenessUI(payload.baseline);
                    showSetupFeedback('success', payload.message || 'Draf baseline berhasil disimpan.', null, null, 'Draf Baseline Tersimpan');
                } else if (payload.code === 'BASELINE_LOCKED') {
                    lockedAfterResponse = true;
                    lockBaselineForm();
                    showSetupFeedback(
                        'error',
                        payload.message || 'Baseline sudah disetujui dan terkunci. Buat revisi baru terlebih dahulu.',
                        reviewUrl,
                        'Buat Revisi di Peninjauan Baseline',
                        'Baseline Terkunci'
                    );
                } else {
                    showSetupFeedback('error', firstPayloadError(payload, 'Gagal menyimpan draf baseline (HTTP ' + res.status + ').'), null, null, 'Gagal Menyimpan Draf');
                }
            } catch (e) {
                showSetupFeedback('error', 'Terjadi kesalahan jaringan saat menyimpan draf baseline.', null, null, 'Gagal Menghubungi Server');
            } finally {
                if (!lockedAfterResponse) {
                    btnSaveDraft.disabled = false;
                    if (btnSaveBaseline) btnSaveBaseline.disabled = false;
                }
            }
        });
    })();
</script>
@endpush
