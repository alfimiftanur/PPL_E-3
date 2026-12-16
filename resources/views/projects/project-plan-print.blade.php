<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Project Plan — {{ $state['project']['projectName'] ?? 'Proyek' }}</title>
    @vite(['resources/css/app.css'])
    <style>
        @page { size: A4; margin: 2cm; }
        @media print {
            .print-hidden { display: none !important; }
            body { background: #fff !important; }
            .section-block { break-inside: avoid; }
            .doc-header { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .section-header { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .meta-card { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body class="bg-nimbus-bg min-h-screen font-sans">

    {{-- Topbar --}}
    <div class="print-hidden bg-white border-b border-nimbus-border px-6 py-3.5 flex items-center justify-between sticky top-0 z-10 shadow-card">
        <div class="flex items-center gap-3">
            <div class="w-7 h-7 rounded-lg bg-nimbus-primary flex items-center justify-center shrink-0">
                <svg class="w-4 h-4 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                    <polyline points="14 2 14 8 20 8"/>
                    <line x1="16" y1="13" x2="8" y2="13"/>
                    <line x1="16" y1="17" x2="8" y2="17"/>
                </svg>
            </div>
            <div>
                <p class="text-[11px] font-bold text-nimbus-muted uppercase tracking-wider leading-none">Dokumen Resmi</p>
                <p class="text-[13.5px] font-extrabold text-nimbus-ink font-display leading-tight mt-0.5">Project Plan</p>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" onclick="if(window.opener||window.history.length<=1){window.close()}else{history.back()}"
               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-nimbus-subtle hover:bg-nimbus-border text-nimbus-ink text-[11.5px] font-bold transition-colors border border-nimbus-border">
                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="15 18 9 12 15 6"/>
                </svg>
                Kembali
            </button>
            <button type="button" onclick="window.print()"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-nimbus-primary hover:bg-nimbus-primaryHover text-white text-[11.5px] font-bold transition-colors shadow-sm">
                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="6 9 6 2 18 2 18 9"/>
                    <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
                    <rect x="6" y="14" width="12" height="8"/>
                </svg>
                Cetak / Simpan PDF
            </button>
        </div>
    </div>

    @php
        $project  = $state['project'] ?? [];
        $plan     = $state['projectPlan'] ?? [];
        $baseline = $state['baseline'] ?? [];
        $hasPlan  = ! empty($plan['planId']);

        // Kode proyek dari D-1 (canonicalCode), versi dari baseline, nama dari pmName
        $kodeProyek    = $project['canonicalCode'] ?? '-';
        $versiBaseline = $baseline['versionLabel'] ?? '-';
        $disahkanOleh  = $project['pmName'] ?? 'Project Manager';
    @endphp

    <div class="max-w-3xl mx-auto px-6 py-8">

        @if (! $hasPlan)
            {{-- State kosong --}}
            <div class="bg-white border border-nimbus-warningBorder rounded-xl p-8 flex flex-col items-center text-center shadow-card">
                <div class="w-11 h-11 rounded-full bg-nimbus-warningBg flex items-center justify-center mb-3">
                    <svg class="w-5 h-5 text-nimbus-warningText" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
                        <line x1="12" y1="9" x2="12" y2="13"/>
                        <line x1="12" y1="17" x2="12.01" y2="17"/>
                    </svg>
                </div>
                <p class="text-[14.5px] font-extrabold text-nimbus-ink font-display">Project plan belum tersedia</p>
                <p class="text-[12.5px] text-nimbus-slate mt-1">Simpan project plan terlebih dahulu dari halaman <span class="font-semibold text-nimbus-ink">Penentuan Tanggal Rencana</span>.</p>
            </div>

        @else

            {{-- Header dokumen --}}
            <div class="mb-6">
                <div class="doc-header bg-[#eef4ff] border border-[#c7d9ff] rounded-xl px-6 py-5 flex items-start justify-between">
                    <div class="flex items-start gap-4">
                        <div class="w-10 h-10 rounded-lg bg-nimbus-primary flex items-center justify-center shrink-0 mt-0.5">
                            <svg class="w-5 h-5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                                <polyline points="14 2 14 8 20 8"/>
                                <line x1="16" y1="13" x2="8" y2="13"/>
                                <line x1="16" y1="17" x2="8" y2="17"/>
                            </svg>
                        </div>
                        <div>
                            <p class="text-[10.5px] font-bold tracking-widest text-nimbus-primary uppercase">Dokumen Resmi · PT Anaheim Nimbus Universal</p>
                            <h1 class="text-[20px] font-extrabold text-nimbus-ink font-display leading-tight mt-0.5">
                                {{ $project['projectName'] ?? '-' }}
                            </h1>
                            <p class="text-[12px] text-nimbus-slate mt-1">
                                {{ $kodeProyek }}
                                @if (!empty($project['clientName']))
                                    · {{ $project['clientName'] }}
                                @endif
                            </p>
                        </div>
                    </div>
                    <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-nimbus-primary text-white text-[10.5px] font-bold shrink-0 mt-1">
                        Project Plan
                    </span>
                </div>
                <div class="mt-4 h-px bg-nimbus-border"></div>
            </div>

            {{-- Metadata --}}
            <div class="meta-card bg-white border border-nimbus-border rounded-xl shadow-card mb-6 overflow-hidden">
                <div class="grid grid-cols-2 sm:grid-cols-3 divide-x divide-y divide-nimbus-border">
                    @php
                        $meta = [
                            ['label' => 'Tanggal Rencana',   'value' => $plan['plannedDate'] ?? '-'],
                            ['label' => 'Tenggat H-1',       'value' => $plan['dueDateH1']
                                ? ($plan['dueDayName'] . ', ' . $plan['dueDateH1'] . ' · ' . $plan['cutoffTime'])
                                : '-'],
                            ['label' => 'Versi Baseline',    'value' => $versiBaseline],
                            ['label' => 'Disahkan oleh',     'value' => $disahkanOleh],
                            ['label' => 'Terakhir disimpan', 'value' => $plan['lastSavedAt']
                                ? \Carbon\Carbon::parse($plan['lastSavedAt'])->setTimezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB'
                                : '-'],
                        ];
                    @endphp
                    @foreach ($meta as $item)
                        <div class="px-4 py-3">
                            <p class="text-[10px] font-bold tracking-wider text-nimbus-muted uppercase">{{ $item['label'] }}</p>
                            <p class="text-[12px] font-semibold text-nimbus-ink mt-0.5 leading-snug">{{ $item['value'] }}</p>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Empat bagian --}}
            @php
                $sections = [
                    ['no' => '1', 'title' => 'Scope',       'key' => 'scopeSection'],
                    ['no' => '2', 'title' => 'Deliverable', 'key' => 'deliverableSection'],
                    ['no' => '3', 'title' => 'Timeline',    'key' => 'timelineSection'],
                    ['no' => '4', 'title' => 'Roadmap',     'key' => 'roadmapSection'],
                ];
            @endphp

            <div class="flex flex-col gap-4">
                @foreach ($sections as $sec)
                    <div class="section-block bg-white border border-nimbus-border rounded-xl shadow-card overflow-hidden">
                        <div class="section-header px-5 py-3 border-b border-nimbus-border flex items-center gap-2.5 bg-[#eef4ff]">
                            <span class="w-5 h-5 rounded-full bg-nimbus-primarySoft text-nimbus-primary text-[10.5px] font-extrabold flex items-center justify-center shrink-0">
                                {{ $sec['no'] }}
                            </span>
                            <h2 class="text-[13px] font-extrabold text-nimbus-ink font-display">{{ $sec['title'] }}</h2>
                        </div>
                        <div class="px-5 py-4 text-[12.5px] text-nimbus-ink leading-relaxed">
                            @if (! empty($plan[$sec['key']]))
                                <div class="whitespace-pre-wrap">{!! nl2br(e($plan[$sec['key']])) !!}</div>
                            @else
                                <span class="text-nimbus-muted italic text-[12px]">— Belum diisi —</span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Footer --}}
            <div class="mt-6 pt-4 border-t border-nimbus-border flex items-center justify-between">
                <p class="text-[10.5px] text-nimbus-muted">
                    Dicetak dari sistem E-3 · {{ now()->setTimezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
                </p>
                <p class="text-[10.5px] text-nimbus-muted font-mono truncate max-w-xs text-right">
                    {{ $plan['planId'] ?? '' }}
                </p>
            </div>

        @endif
    </div>

</body>
</html>
