@extends('layouts.app')

@section('title', 'Log Audit Proyek')

@section('content')
    @php
        $project = $state['project'] ?? [];
        $activeProjectId = $projectId ?? ($project['projectId'] ?? '');
        $filterSearch = $filters['search'] ?? '';
        $filterAction = $filters['action'] ?? '';
        $filterResult = $filters['result'] ?? '';
        $filterFrom = $filters['from'] ?? '';
        $filterTo = $filters['to'] ?? '';
        $filterActorRole = $filters['actorRole'] ?? '';
        $filterCorrelationId = $filters['correlationId'] ?? '';
        $filterPerPage = (int) ($perPage ?? ($filters['perPage'] ?? 25));
        $perPageOptions = $perPageOptions ?? [25, 50, 100];
        $roleOptions = $roleOptions ?? [];

        $formatSnapshotSummary = function (?array $snap, string $entityType): string {
            if (! $snap) {
                return 'Belum ada data';
            }
            if ($entityType === 'authorization') {
                return 'Izin dibutuhkan: '.($snap['requiredPermission'] ?? '-');
            }
            if ($entityType === 'baseline') {
                if (isset($snap['invalidFields']) && ! isset($snap['status'])) {
                    return 'Field tidak valid: '.implode(', ', (array) $snap['invalidFields']);
                }
                $status = $snap['status'] ?? '-';
                $version = isset($snap['version']) ? 'v'.$snap['version'] : '-';
                $complete = array_key_exists('isComplete', $snap)
                    ? ($snap['isComplete'] ? 'Lengkap' : 'Belum lengkap')
                    : '-';
                $counts = $snap['matrixCounts'] ?? [];
                $s = (int) ($counts['scope'] ?? 0);
                $d = (int) ($counts['deliverable'] ?? 0);
                $t = (int) ($counts['timeline'] ?? 0);
                $summary = "{$status} {$version} ({$complete}; Scope {$s}, Deliverable {$d}, Timeline {$t})";
                if (! empty($snap['complexityCounts']) && is_array($snap['complexityCounts'])) {
                    $cxParts = [];
                    foreach ($snap['complexityCounts'] as $cxKey => $cxVal) {
                        $cxParts[] = "{$cxKey} ".(int) $cxVal;
                    }
                    if (! empty($cxParts)) {
                        $summary .= ' | Kompleksitas: '.implode(', ', $cxParts);
                    }
                }
                if (! empty($snap['changeRequestId'])) {
                    $summary .= ' | CR: '.$snap['changeRequestId'];
                }
                if (! empty($snap['reason'])) {
                    $summary .= ' | Alasan: '.$snap['reason'];
                }

                return $summary;
            }
            if ($entityType === 'kickoff') {
                if (array_key_exists('participantCount', $snap)) {
                    $status = $snap['status'] ?? '-';
                    $approved = (int) ($snap['approvedCount'] ?? 0);
                    $total = (int) ($snap['participantCount'] ?? 0);
                    $ready = ! empty($snap['readyForExecution']) ? 'Siap eksekusi' : 'Belum siap';

                    return "{$status} (Persetujuan {$approved} dari {$total}; {$ready})";
                }
                $agenda = (int) ($snap['agendaCount'] ?? 0);
                $pts = (int) ($snap['filledMaterialPoints'] ?? 0);
                $totalPts = (int) ($snap['totalMaterialPoints'] ?? 10);

                return "Agenda {$agenda} item; Materi {$pts} dari {$totalPts}";
            }
            if ($entityType === 'technical_plan') {
                $v = isset($snap['baselineVersion']) ? 'v'.$snap['baselineVersion'] : '-';
                $cnt = (int) ($snap['itemCount'] ?? 0);
                $hrs = (float) ($snap['totalHours'] ?? 0);

                return "Baseline {$v}; {$cnt} item terisi; Total {$hrs} jam";
            }
            if ($entityType === 'resource_matrix') {
                $cnt = (int) ($snap['rowCount'] ?? 0);

                return "{$cnt} baris alokasi";
            }
            if ($entityType === 'project_plan') {
                if (array_key_exists('filledCount', $snap)) {
                    $cnt = (int) ($snap['filledCount'] ?? 0);
                    $secs = ! empty($snap['filledSections']) ? implode(', ', $snap['filledSections']) : '-';

                    return "{$cnt} dari 4 bagian ({$secs})";
                }
                $pd = $snap['plannedDate'] ?? '-';
                $h1 = $snap['dueDateH1'] ?? '-';

                return "Rencana {$pd} (H-1: {$h1})";
            }
            if ($entityType === 'initial_analysis') {
                $status = $snap['status'] ?? '-';
                $needLen = (int) ($snap['needLength'] ?? 0);
                $condLen = (int) ($snap['conditionLength'] ?? 0);

                return "{$status} (panjang teks {$needLen} / {$condLen})";
            }

            return json_encode($snap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '-';
        };
    @endphp

    <!-- Page Heading -->
    <div class="mb-5">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h1 class="text-[20px] sm:text-[22px] font-display font-bold text-nimbus-ink tracking-tight">
                    Log Audit Aktivitas Proyek
                </h1>
                <p class="text-[13px] text-nimbus-slate mt-1">
                    Jejak audit bersifat kekal (baca saja) untuk seluruh perubahan data dan penolakan aturan bisnis.
                </p>
            </div>
            <span class="inline-flex items-center self-start sm:self-auto px-3 py-1 rounded-full bg-slate-100 border border-slate-200 text-[11.5px] font-semibold text-nimbus-slate">
                Mode Baca Saja (Append-Only)
            </span>
        </div>
    </div>

    <!-- Project Banner -->
    <div class="bg-white border border-nimbus-border rounded-xl px-4 sm:px-5 py-3.5 mb-5 shadow-card flex flex-col sm:flex-row sm:items-center justify-between gap-2">
        <div>
            <span class="text-[10.5px] font-bold uppercase tracking-wider text-nimbus-muted">PROYEK AKTIF</span>
            <div class="text-[14px] font-bold text-nimbus-ink mt-0.5">{{ $project['projectName'] ?? 'Proyek E-3' }}</div>
        </div>
        <div class="font-mono text-[11.5px] text-nimbus-slate break-all">
            {{ $project['canonicalCode'] ?? $activeProjectId }}
        </div>
    </div>

    <!-- Summary Cards -->
    <section class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mb-5">
        <div class="bg-white border border-nimbus-border rounded-xl p-4 shadow-card">
            <div class="text-[10.5px] font-bold uppercase tracking-wider text-nimbus-muted">Total Entri (Filter)</div>
            <div class="text-[22px] font-display font-bold text-nimbus-ink mt-1">{{ $summary['total'] ?? 0 }}</div>
        </div>
        <div class="bg-white border border-nimbus-border rounded-xl p-4 shadow-card">
            <div class="text-[10.5px] font-bold uppercase tracking-wider text-emerald-700">Jumlah Berhasil</div>
            <div class="text-[22px] font-display font-bold text-emerald-700 mt-1">{{ $summary['berhasil'] ?? 0 }}</div>
        </div>
        <div class="bg-white border border-nimbus-border rounded-xl p-4 shadow-card">
            <div class="text-[10.5px] font-bold uppercase tracking-wider text-rose-700">Jumlah Ditolak</div>
            <div class="text-[22px] font-display font-bold text-rose-700 mt-1">{{ $summary['ditolak'] ?? 0 }}</div>
        </div>
        <div class="bg-white border border-nimbus-border rounded-xl p-4 shadow-card">
            <div class="text-[10.5px] font-bold uppercase tracking-wider text-nimbus-muted">Entri Terakhir (WIB)</div>
            <div class="text-[12.5px] sm:text-[13px] font-mono font-semibold text-nimbus-ink mt-2">{{ $summary['latestAt'] ?? '-' }}</div>
        </div>
    </section>

    <!-- Filter Form (GET query string) -->
    <section class="bg-white border border-nimbus-border rounded-xl p-4 sm:p-5 mb-5 shadow-card">
        <form id="auditFilterForm" method="GET" action="{{ route('projects.audit-log') }}">
            @if (request()->filled('projectId'))
                <input type="hidden" name="projectId" value="{{ $activeProjectId }}">
            @endif
            @if ($filterCorrelationId !== '')
                <input type="hidden" name="correlationId" value="{{ $filterCorrelationId }}">
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
                <div class="sm:col-span-2 lg:col-span-5">
                    <label for="filterSearch" class="block text-[11px] font-bold uppercase tracking-wider text-nimbus-muted mb-1">Pencarian</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-nimbus-muted">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="11" cy="11" r="8"/>
                                <line x1="21" y1="21" x2="16.65" y2="16.65"/>
                            </svg>
                        </span>
                        <input id="filterSearch" type="search" name="search" value="{{ $filterSearch }}" placeholder="Cari aktivitas, peran, alasan, atau Correlation ID..." class="w-full rounded-lg border border-[#dce4f0] bg-white pl-9 pr-3 py-2 text-[12.5px] text-nimbus-ink focus:outline-none focus:border-nimbus-primary">
                    </div>
                </div>

                <div class="lg:col-span-3">
                    <label for="filterAction" class="block text-[11px] font-bold uppercase tracking-wider text-nimbus-muted mb-1">Aksi</label>
                    <select id="filterAction" name="action" class="w-full rounded-lg border border-[#dce4f0] bg-white px-3 py-2 text-[12.5px] text-nimbus-ink focus:outline-none focus:border-nimbus-primary">
                        <option value="">Semua Aksi</option>
                        @foreach ($actionLabels as $code => $label)
                            <option value="{{ $code }}" @selected($filterAction === $code)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-2">
                    <label for="filterResult" class="block text-[11px] font-bold uppercase tracking-wider text-nimbus-muted mb-1">Hasil</label>
                    <select id="filterResult" name="result" class="w-full rounded-lg border border-[#dce4f0] bg-white px-3 py-2 text-[12.5px] text-nimbus-ink focus:outline-none focus:border-nimbus-primary">
                        <option value="">Semua Hasil</option>
                        <option value="BERHASIL" @selected($filterResult === 'BERHASIL')>Berhasil</option>
                        <option value="DITOLAK" @selected($filterResult === 'DITOLAK')>Ditolak</option>
                    </select>
                </div>

                <div class="lg:col-span-2">
                    <label for="filterActorRole" class="block text-[11px] font-bold uppercase tracking-wider text-nimbus-muted mb-1">Peran</label>
                    <select id="filterActorRole" name="actorRole" class="w-full rounded-lg border border-[#dce4f0] bg-white px-3 py-2 text-[12.5px] text-nimbus-ink focus:outline-none focus:border-nimbus-primary">
                        <option value="">Semua Peran</option>
                        @foreach ($roleOptions as $roleOpt)
                            <option value="{{ $roleOpt }}" @selected(strtoupper($filterActorRole) === $roleOpt)>{{ $roleOpt }}</option>
                        @endforeach
                        @if ($filterActorRole !== '' && ! in_array(strtoupper($filterActorRole), $roleOptions, true))
                            <option value="{{ strtoupper($filterActorRole) }}" selected>{{ strtoupper($filterActorRole) }}</option>
                        @endif
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end pt-3 mt-3 border-t border-[#f1f5f9]">
                <div class="lg:col-span-3">
                    <label for="filterFrom" class="block text-[11px] font-bold uppercase tracking-wider text-nimbus-muted mb-1">Dari Tanggal</label>
                    <input id="filterFrom" type="date" name="from" value="{{ $filterFrom }}" class="w-full rounded-lg border border-[#dce4f0] bg-white px-3 py-2 text-[12.5px] text-nimbus-ink focus:outline-none focus:border-nimbus-primary">
                </div>

                <div class="lg:col-span-3">
                    <label for="filterTo" class="block text-[11px] font-bold uppercase tracking-wider text-nimbus-muted mb-1">Sampai Tanggal</label>
                    <input id="filterTo" type="date" name="to" value="{{ $filterTo }}" class="w-full rounded-lg border border-[#dce4f0] bg-white px-3 py-2 text-[12.5px] text-nimbus-ink focus:outline-none focus:border-nimbus-primary">
                </div>

                <div class="lg:col-span-2">
                    <label for="filterPerPage" class="block text-[11px] font-bold uppercase tracking-wider text-nimbus-muted mb-1">Tampilkan</label>
                    <select id="filterPerPage" name="perPage" class="w-full rounded-lg border border-[#dce4f0] bg-white px-3 py-2 text-[12.5px] text-nimbus-ink focus:outline-none focus:border-nimbus-primary">
                        @foreach ($perPageOptions as $opt)
                            <option value="{{ $opt }}" @selected($filterPerPage === $opt)>{{ $opt }} baris</option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-2 lg:col-span-4 flex flex-wrap items-center justify-end gap-2">
                    <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-nimbus-primary hover:bg-nimbus-primaryHover text-white text-[12.5px] font-semibold shadow-xs transition-colors">
                        Terapkan
                    </button>
                    <a href="{{ route('projects.audit-log', request()->filled('projectId') ? ['projectId' => $activeProjectId] : []) }}" class="inline-flex items-center px-3.5 py-2 rounded-lg border border-[#dce4f0] bg-white hover:bg-slate-50 text-nimbus-slate text-[12.5px] font-semibold transition-colors">
                        Reset
                    </a>
                </div>
            </div>

            @if ($filterCorrelationId !== '')
                <div class="mt-3 pt-2.5 border-t border-[#f1f5f9] flex items-center justify-between gap-2 text-[12px] text-nimbus-slate">
                    <span>Filter Correlation ID aktif: <span class="font-mono font-semibold text-nimbus-ink">{{ $filterCorrelationId }}</span></span>
                    <a href="{{ route('projects.audit-log', array_filter(['projectId' => request()->filled('projectId') ? $activeProjectId : null, 'perPage' => $filterPerPage])) }}" class="text-nimbus-primary font-semibold hover:underline">Hapus filter ID</a>
                </div>
            @endif
        </form>
    </section>

    <!-- Audit Table -->
    <section class="bg-white border border-nimbus-border rounded-xl shadow-card overflow-hidden">
        @if (empty($logs))
            <div class="px-6 py-10 text-center">
                <p class="text-[13.5px] font-semibold text-nimbus-ink">Belum ada entri log untuk filter ini.</p>
                <p class="text-[12px] text-nimbus-muted mt-1">Ubah filter atau lakukan aktivitas perencanaan untuk menghasilkan catatan audit.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[760px] text-left border-collapse">
                    <thead>
                        <tr class="bg-[#f8fafc] border-b border-[#e2e8f0] text-[10.5px] font-bold uppercase tracking-wider text-nimbus-muted">
                            <th class="py-3 px-4">Waktu (WIB)</th>
                            <th class="py-3 px-4">Pelaku</th>
                            <th class="py-3 px-4">Aksi</th>
                            <th class="py-3 px-4">Objek</th>
                            <th class="py-3 px-4">Hasil</th>
                            <th class="py-3 px-4">Alasan</th>
                            <th class="py-3 px-4 text-right">Rincian</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#f1f5f9] text-[12.5px]">
                        @foreach ($logs as $idx => $log)
                            @php
                                $actionCode = (string) ($log['action'] ?? '');
                                $actionLabel = $actionLabels[$actionCode] ?? $actionCode;
                                $reasonCode = (string) ($log['reason'] ?? '');
                                $reasonLabel = $reasonCode !== '' ? ($reasonLabels[$reasonCode] ?? $reasonCode) : '';
                                $entityType = (string) ($log['entityType'] ?? '');
                                $entityLabel = $entityLabels[$entityType] ?? ($entityType !== '' ? $entityType : '-');
                                $version = $log['after']['version'] ?? ($log['before']['version'] ?? null);
                                if ($version !== null) {
                                    $entityLabel .= ' v'.$version;
                                }
                                $actorId = (string) ($log['actorId'] ?? '');
                                $actorShort = strlen($actorId) > 8 ? substr($actorId, 0, 8) : $actorId;
                                $isSuccess = ($log['result'] ?? '') === 'BERHASIL';
                                $beforeText = $formatSnapshotSummary($log['before'] ?? null, $entityType);
                                $afterText = $formatSnapshotSummary($log['after'] ?? null, $entityType);
                                $corrId = (string) ($log['correlationId'] ?? '-');
                                $detailId = 'audit-detail-'.$idx;
                            @endphp
                            <tr class="hover:bg-[#f8fafc]/80 align-top">
                                <td class="py-3 px-4 font-mono text-[11.5px] text-nimbus-ink whitespace-nowrap">
                                    {{ $log['occurredAtWib'] ?? $log['occurredAt'] }}
                                </td>
                                <td class="py-3 px-4">
                                    <div class="flex items-center gap-1.5">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded bg-slate-100 border border-slate-200 text-[11px] font-bold text-nimbus-ink">
                                            {{ $log['actorRole'] ?? '-' }}
                                        </span>
                                        <span class="font-mono text-[11.5px] text-nimbus-slate cursor-help" title="{{ $actorId }}">
                                            {{ $actorShort }}
                                        </span>
                                    </div>
                                </td>
                                <td class="py-3 px-4">
                                    <div class="font-semibold text-nimbus-ink">{{ $actionLabel }}</div>
                                </td>
                                <td class="py-3 px-4 text-nimbus-ink whitespace-nowrap">
                                    {{ $entityLabel }}
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap">
                                    @if ($isSuccess)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-[#d1fae5] text-[#047857] text-[11px] font-bold">
                                            Berhasil
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-rose-100 text-rose-700 text-[11px] font-bold">
                                            Ditolak
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 px-4">
                                    @if ($isSuccess || $reasonCode === '')
                                        <span class="text-nimbus-muted">-</span>
                                    @else
                                        <div class="text-rose-800 font-medium">{{ $reasonLabel }}</div>
                                        <div class="font-mono text-[10.5px] text-rose-600/80 mt-0.5">{{ $reasonCode }}</div>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-right whitespace-nowrap">
                                    <button type="button" class="btn-toggle-detail px-2.5 py-1 rounded-lg bg-[#e8f0fe] hover:bg-[#dbeafe] text-nimbus-primary text-[11.5px] font-semibold transition-colors" data-target="{{ $detailId }}">
                                        Detail
                                    </button>
                                </td>
                            </tr>
                            <tr id="{{ $detailId }}" class="hidden bg-[#f8fafc]">
                                <td colspan="7" class="px-4 py-3.5 border-b border-[#e2e8f0]">
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-[12px]">
                                        <div class="bg-white border border-[#e2e8f0] rounded-lg p-3">
                                            <div class="text-[10.5px] font-bold uppercase tracking-wider text-nimbus-muted mb-1">Perubahan Status</div>
                                            <div class="text-nimbus-slate"><span class="font-semibold text-nimbus-ink">Sebelum:</span> {{ $beforeText }}</div>
                                            <div class="text-nimbus-slate mt-1"><span class="font-semibold text-nimbus-ink">Sesudah:</span> {{ $afterText }}</div>
                                        </div>
                                        <div class="bg-white border border-[#e2e8f0] rounded-lg p-3 space-y-1.5">
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <div>
                                                    <span class="text-[10.5px] font-bold uppercase tracking-wider text-nimbus-muted">Correlation ID:</span>
                                                    <span class="font-mono text-[11.5px] text-nimbus-ink break-all">{{ $corrId }}</span>
                                                </div>
                                                <button type="button" class="btn-copy-corr px-2 py-0.5 rounded bg-slate-100 hover:bg-slate-200 text-[11px] font-semibold text-nimbus-ink" data-copy="{{ $corrId }}">
                                                    Salin
                                                </button>
                                            </div>
                                            <div class="text-[11.5px] text-nimbus-slate">
                                                <span class="font-semibold text-nimbus-ink">Permintaan:</span>
                                                <span class="font-mono break-all">{{ ($log['requestMethod'] ?? '-') }} {{ ($log['requestPath'] ?? '-') }}</span>
                                            </div>
                                            <div class="text-[11px] font-mono text-nimbus-muted break-all">
                                                Event: {{ $log['eventId'] ?? '-' }} | Layanan: {{ $log['service'] ?? '-' }} (v{{ $log['serviceVersion'] ?? '-' }})
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if (isset($paginator) && $paginator->total() > 0)
                @php
                    $currentPage = $paginator->currentPage();
                    $lastPage = $paginator->lastPage();
                    $windowPages = [];
                    for ($p = 1; $p <= $lastPage; $p++) {
                        if ($p === 1 || $p === $lastPage || ($p >= $currentPage - 1 && $p <= $currentPage + 1)) {
                            $windowPages[] = $p;
                        }
                    }
                @endphp
                <div id="auditPaginationBar" class="px-4 sm:px-5 py-3.5 bg-[#f8fafc] border-t border-[#e2e8f0] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="text-[12px] text-nimbus-slate">
                        Menampilkan <strong class="font-semibold text-nimbus-ink">{{ $paginator->firstItem() }}-{{ $paginator->lastItem() }}</strong> dari <strong class="font-semibold text-nimbus-ink">{{ $paginator->total() }}</strong> entri
                        <span class="text-nimbus-muted">(Halaman {{ $currentPage }} dari {{ $lastPage }})</span>
                    </div>

                    <nav aria-label="Navigasi halaman log audit" class="flex flex-wrap items-center gap-1.5">
                        @if ($paginator->onFirstPage())
                            <span class="px-3 py-1.5 rounded-lg border border-[#e2e8f0] bg-slate-100 text-slate-400 text-[12px] font-semibold cursor-not-allowed">Sebelumnya</span>
                        @else
                            <a href="{{ $paginator->previousPageUrl() }}" class="px-3 py-1.5 rounded-lg border border-[#dce4f0] bg-white hover:bg-slate-100 text-nimbus-ink text-[12px] font-semibold transition-colors">Sebelumnya</a>
                        @endif

                        @php $prevPage = null; @endphp
                        @foreach ($windowPages as $pageNo)
                            @if ($prevPage !== null && $pageNo - $prevPage > 1)
                                <span class="px-2 py-1 text-[12px] text-nimbus-muted">...</span>
                            @endif
                            @if ($pageNo === $currentPage)
                                <span aria-current="page" class="min-w-[32px] text-center px-2.5 py-1.5 rounded-lg border border-nimbus-primary bg-nimbus-primary text-white text-[12px] font-bold">{{ $pageNo }}</span>
                            @else
                                <a href="{{ $paginator->url($pageNo) }}" class="min-w-[32px] text-center px-2.5 py-1.5 rounded-lg border border-[#dce4f0] bg-white hover:bg-slate-100 text-nimbus-ink text-[12px] font-semibold transition-colors">{{ $pageNo }}</a>
                            @endif
                            @php $prevPage = $pageNo; @endphp
                        @endforeach

                        @if ($paginator->hasMorePages())
                            <a href="{{ $paginator->nextPageUrl() }}" class="px-3 py-1.5 rounded-lg border border-[#dce4f0] bg-white hover:bg-slate-100 text-nimbus-ink text-[12px] font-semibold transition-colors">Berikutnya</a>
                        @else
                            <span class="px-3 py-1.5 rounded-lg border border-[#e2e8f0] bg-slate-100 text-slate-400 text-[12px] font-semibold cursor-not-allowed">Berikutnya</span>
                        @endif
                    </nav>
                </div>
            @endif
        @endif
    </section>
@endsection

@push('scripts')
<script>
    (function () {
        const filterForm = document.getElementById('auditFilterForm');
        const perPageSelect = document.getElementById('filterPerPage');
        perPageSelect?.addEventListener('change', () => {
            filterForm?.submit();
        });

        document.querySelectorAll('.btn-toggle-detail').forEach((btn) => {
            btn.addEventListener('click', () => {
                const target = document.getElementById(btn.dataset.target);
                if (!target) return;
                const willShow = target.classList.contains('hidden');
                target.classList.toggle('hidden', !willShow);
                btn.textContent = willShow ? 'Tutup' : 'Detail';
            });
        });

        document.querySelectorAll('.btn-copy-corr').forEach((btn) => {
            btn.addEventListener('click', async () => {
                const val = btn.dataset.copy || '';
                if (!val) return;
                try {
                    await navigator.clipboard.writeText(val);
                    const prev = btn.textContent;
                    btn.textContent = 'Tersalin';
                    setTimeout(() => { btn.textContent = prev; }, 1500);
                } catch (_) {
                    // Abaikan bila clipboard tidak tersedia di konteks non-HTTPS
                }
            });
        });
    })();
</script>
@endpush
