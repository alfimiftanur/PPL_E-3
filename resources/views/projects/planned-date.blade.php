@extends('layouts.app', ['title' => 'Penentuan Tanggal Rencana Project Plan | PT Anaheim Nimbus Universal'])

@section('content')
    @php
        $plan = $state['projectPlan'] ?? [];
        $hasApprovedBaseline = ($plan['hasApprovedBaseline'] ?? false) === true;
        $initialPlannedDate = $plan['plannedDate'] ?? '';
        $initialDueDateH1 = $plan['dueDateH1'] ?? '-';
        $initialDueDayName = $plan['dueDayName'] ?? '';
        $initialLastSavedAt = $plan['lastSavedAt'] ?? '-';
    @endphp

    <!-- PAGE HEADER -->
    <div>
        <h1 class="text-[20px] sm:text-[23px] lg:text-[25px] font-display font-extrabold text-nimbus-ink tracking-tight">
            Penentuan Tanggal Rencana Project Plan
        </h1>
        <p class="text-[13px] sm:text-[13.5px] text-nimbus-slate leading-relaxed mt-1.5">
            Konfigurasi jadwal rencana pelaksanaan proyek oleh Project Manager dan perhitungan otomatis dengan tenggat H-1 berbasis hari kerja.
        </p>
    </div>

    <!-- TOP 2-COLUMN GRID -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 sm:gap-6 mt-5 sm:mt-6 items-start">
        <!-- LEFT COLUMN: SCHEDULE CONFIGURATION -->
        <section class="lg:col-span-7 bg-white border border-nimbus-border rounded-xl p-4 sm:p-6 shadow-card">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-lg bg-[#eef4ff] text-nimbus-primary flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
                        <line x1="16" y1="2" x2="16" y2="6"/>
                        <line x1="8" y1="2" x2="8" y2="6"/>
                        <line x1="3" y1="10" x2="21" y2="10"/>
                        <path d="m9 16 2 2 4-4"/>
                    </svg>
                </div>
                <h2 class="text-[15.5px] font-display font-bold text-nimbus-ink">
                    Konfigurasi Jadwal Pelaksanaan
                </h2>
            </div>

            <div class="mt-6">
                <label for="plannedDateInput" class="block text-[12.5px] font-bold text-nimbus-ink">
                    Tanggal Rencana PM <span class="text-red-600">*</span>
                </label>

                <div class="mt-2">
                    <input
                        type="date"
                        id="plannedDateInput"
                        name="plannedDate"
                        value="{{ $initialPlannedDate }}"
                        @disabled(! ($canWrite ?? true))
                        class="w-full rounded-lg border border-[#e2e8f0] bg-[#fcfdff] px-4 py-3 text-[14px] font-mono font-medium text-nimbus-ink focus:outline-none focus:border-nimbus-primary focus:ring-2 focus:ring-nimbus-primary/15 transition-all disabled:bg-slate-100 disabled:text-slate-500 disabled:cursor-not-allowed"
                    />
                </div>
                <p id="dateErrorMsg" class="hidden text-[12px] font-semibold text-red-600 mt-1.5">Tanggal rencana tidak valid.</p>
                <p class="text-[11.5px] text-nimbus-muted mt-2">
                    Tetapkan tanggal mulai pelaksanaan resmi.
                </p>
            </div>

            <!-- Action Buttons -->
            <div class="mt-6 flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 sm:gap-3">
                @if ($canWrite ?? true)
                <button type="button" id="btnSaveDate" class="w-full sm:w-auto justify-center inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-nimbus-primary hover:bg-nimbus-primaryHover text-white text-[13px] font-semibold shadow-xs transition-colors">
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/>
                        <polyline points="17 21 17 13 7 13 7 21"/>
                        <polyline points="7 3 7 8 15 8"/>
                    </svg>
                    <span>Simpan Tanggal</span>
                </button>

                <button type="button" id="btnResetDate" class="w-full sm:w-auto justify-center inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-[#e8f0fe] hover:bg-[#dbeafe] text-nimbus-ink text-[12.5px] font-semibold transition-colors">
                    <svg class="w-3.5 h-3.5 text-nimbus-slate shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/>
                        <path d="M3 3v5h5"/>
                    </svg>
                    <span>Reset / Hitung Ulang</span>
                </button>
                @else
                <span class="text-[12px] font-semibold text-amber-800 bg-amber-50 border border-amber-200 px-3 py-1.5 rounded-lg">Mode baca saja</span>
                @endif
            </div>

            <!-- Timestamp Footer -->
            <div class="mt-7 pt-4 border-t border-[#f1f5f9] flex items-start sm:items-center gap-2 text-[11.5px] text-nimbus-slate">
                <svg class="w-3.5 h-3.5 text-nimbus-muted shrink-0 mt-0.5 sm:mt-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/>
                    <path d="M3 3v5h5"/>
                    <path d="M12 7v5l4 2"/>
                </svg>
                <span class="leading-relaxed">
                    Terakhir disimpan: <strong id="lastSavedTime" class="font-mono font-bold text-nimbus-ink">{{ $initialLastSavedAt }}</strong> • Otorisasi: <strong class="font-bold text-nimbus-ink">Project Manager</strong>
                </span>
            </div>
        </section>

        <!-- RIGHT COLUMN: AUTOMATIC H-1 DEADLINE -->
        <section class="lg:col-span-5 bg-[#eef4ff] border border-[#d8e6ff] rounded-xl p-4 sm:p-6">
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-lg bg-nimbus-primary text-white flex items-center justify-center shrink-0 shadow-xs">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"/>
                            <polyline points="12 6 12 12 16 14"/>
                        </svg>
                    </div>
                    <h2 class="text-[15.5px] font-display font-bold text-nimbus-ink">
                        Tenggat H-1 Otomatis
                    </h2>
                </div>

                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-white border border-[#cfe0ff] text-nimbus-primary text-[10px] font-bold tracking-wider uppercase">
                    <svg class="w-2.5 h-2.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                    </svg>
                    <span>AUTO-CALCULATED</span>
                </span>
            </div>

            <!-- Inner White Card -->
            <div class="mt-5 bg-white border border-[#dbeafe] rounded-xl p-5">
                <div class="text-[12px] font-medium text-nimbus-slate">
                    Tenggat Waktu Efektif:
                </div>

                <div class="mt-2 flex items-baseline gap-2">
                    <span id="dueDateDisplay" class="text-[28px] font-display font-extrabold text-nimbus-primary tracking-tight">{{ $initialDueDateH1 }}</span>
                    <span id="dueDayName" class="text-[16px] font-semibold text-nimbus-slate">{{ $initialDueDayName !== '' ? '(' . $initialDueDayName . ')' : '' }}</span>
                </div>

                <div class="mt-3.5 flex items-center gap-2 text-[12.5px] text-nimbus-slate font-mono">
                    <svg class="w-3.5 h-3.5 text-nimbus-primary shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="13" r="8"/>
                        <path d="M12 9v4l2 2"/>
                        <path d="M5 3 2 6"/>
                        <path d="m22 6-3-3"/>
                    </svg>
                    <span>Batas Waktu:</span>
                    <span class="px-2 py-0.5 rounded bg-[#e8f0fe] text-nimbus-ink font-mono font-bold text-[12px]">23:59:59 WIB</span>
                </div>
            </div>

            <div class="mt-4 flex items-center justify-between text-[11.5px]">
                <span class="inline-flex items-center gap-2 font-medium text-nimbus-ink">
                    <span class="w-2 h-2 rounded-full bg-nimbus-primary"></span>
                    <span>Kalender Kerja Standar ANU (ID-JKT)</span>
                </span>
                <span class="font-mono text-nimbus-muted">UTC+07:00</span>
            </div>
        </section>
    </div>

    <!-- BOTTOM SECTION: PROJECT PLAN DETAIL (FTR-K-E3-05) -->
    <section class="mt-10 pt-6 border-t border-nimbus-border">
        <div class="flex flex-col md:flex-row md:items-start justify-between gap-4">
            <div>
                <h2 class="text-[15.5px] font-display font-bold text-nimbus-ink">
                    Project Plan Detail (Scope, Deliverable, Timeline, Roadmap)
                </h2>
                <p class="text-[12.5px] text-nimbus-slate mt-1 leading-relaxed">
                    Penyusunan rincian 4 bagian project plan oleh Project Manager setelah baseline resmi disetujui.
                </p>
            </div>

            @if ($hasApprovedBaseline)
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md bg-[#d1fae5] text-[#047857] text-[11px] font-bold shrink-0">
                    <span class="w-2 h-2 rounded-full bg-[#059669]"></span>
                    <span>Terbuka: Baseline Disetujui</span>
                </span>
            @else
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md bg-[#e8eef7] text-[#334155] text-[11px] font-bold shrink-0">
                    <svg class="w-3.5 h-3.5 text-[#475569]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                    </svg>
                    <span>Terkunci: Menunggu Pengesahan Baseline</span>
                </span>
            @endif
        </div>

        @if ($hasApprovedBaseline)
            <div class="mt-4 rounded-xl border border-[#a7f3d0] bg-[#f0fdf4] px-4 py-3 text-[12.5px] text-[#047857] font-medium">
                Baseline berstatus <strong>Disetujui</strong>. Empat bagian Project Plan di bawah aktif dan siap diisi.
            </div>

            <div class="mt-5 bg-white border border-nimbus-border rounded-xl shadow-card overflow-hidden">
                <div class="px-4 sm:px-6 pt-3 bg-[#f8fafc] border-b border-nimbus-border flex items-center gap-4 overflow-x-auto no-scrollbar">
                    <button type="button" data-plan-tab="scope" class="plan-tab-btn pb-3 border-b-2 border-nimbus-primary text-nimbus-primary font-display font-bold text-[12.5px] flex items-center gap-2 whitespace-nowrap shrink-0">
                        <span>1. Scope</span>
                        <span id="badgePlanScope" class="px-2 py-0.5 rounded-full bg-[#e8f0fe] text-nimbus-primary text-[10.5px] font-bold">Siap</span>
                    </button>
                    <button type="button" data-plan-tab="deliverable" class="plan-tab-btn pb-3 border-b-2 border-transparent text-nimbus-slate hover:text-nimbus-ink font-display font-semibold text-[12.5px] flex items-center gap-2 whitespace-nowrap shrink-0">
                        <span>2. Deliverable</span>
                        <span id="badgePlanDeliverable" class="px-2 py-0.5 rounded-full bg-[#e8f0fe] text-nimbus-slate text-[10.5px] font-bold">Siap</span>
                    </button>
                    <button type="button" data-plan-tab="timeline" class="plan-tab-btn pb-3 border-b-2 border-transparent text-nimbus-slate hover:text-nimbus-ink font-display font-semibold text-[12.5px] flex items-center gap-2 whitespace-nowrap shrink-0">
                        <span>3. Timeline</span>
                        <span id="badgePlanTimeline" class="px-2 py-0.5 rounded-full bg-[#e8f0fe] text-nimbus-slate text-[10.5px] font-bold">Siap</span>
                    </button>
                    <button type="button" data-plan-tab="roadmap" class="plan-tab-btn pb-3 border-b-2 border-transparent text-nimbus-slate hover:text-nimbus-ink font-display font-semibold text-[12.5px] flex items-center gap-2 whitespace-nowrap shrink-0">
                        <span>4. Roadmap</span>
                        <span id="badgePlanRoadmap" class="px-2 py-0.5 rounded-full bg-[#e8f0fe] text-nimbus-slate text-[10.5px] font-bold">Siap</span>
                    </button>
                </div>

                <div class="p-4 sm:p-6">
                    <div id="plan-panel-scope" class="plan-tab-panel">
                        <label for="scopeSectionInput" class="block text-[12.5px] font-bold text-nimbus-ink mb-2">Rincian Scope Detail Matrix</label>
                        <textarea id="scopeSectionInput" rows="4" class="w-full rounded-lg border border-[#dce4f0] px-4 py-3 text-[13px] text-nimbus-ink focus:outline-none focus:border-nimbus-primary">{{ $plan['scopeSection'] ?? '' }}</textarea>
                    </div>
                    <div id="plan-panel-deliverable" class="plan-tab-panel hidden">
                        <label for="deliverableSectionInput" class="block text-[12.5px] font-bold text-nimbus-ink mb-2">Rincian Deliverable Specifications</label>
                        <textarea id="deliverableSectionInput" rows="4" class="w-full rounded-lg border border-[#dce4f0] px-4 py-3 text-[13px] text-nimbus-ink focus:outline-none focus:border-nimbus-primary">{{ $plan['deliverableSection'] ?? '' }}</textarea>
                    </div>
                    <div id="plan-panel-timeline" class="plan-tab-panel hidden">
                        <label for="timelineSectionInput" class="block text-[12.5px] font-bold text-nimbus-ink mb-2">Rincian Timeline &amp; Milestone</label>
                        <textarea id="timelineSectionInput" rows="4" class="w-full rounded-lg border border-[#dce4f0] px-4 py-3 text-[13px] text-nimbus-ink focus:outline-none focus:border-nimbus-primary">{{ $plan['timelineSection'] ?? '' }}</textarea>
                    </div>
                    <div id="plan-panel-roadmap" class="plan-tab-panel hidden">
                        <label for="roadmapSectionInput" class="block text-[12.5px] font-bold text-nimbus-ink mb-2">Strategic Architecture Roadmap</label>
                        <textarea id="roadmapSectionInput" rows="4" class="w-full rounded-lg border border-[#dce4f0] px-4 py-3 text-[13px] text-nimbus-ink focus:outline-none focus:border-nimbus-primary">{{ $plan['roadmapSection'] ?? '' }}</textarea>
                    </div>

                    <p id="planDetailFeedback" class="hidden mt-3 text-[12px] font-semibold px-3 py-2 rounded-lg"></p>

                    <div class="mt-5 pt-4 border-t border-[#f1f5f9] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <span class="text-[11.5px] text-nimbus-muted">Keempat bagian wajib diisi lengkap. Berpindah tab tidak menghapus isian.</span>
                        <div class="flex flex-wrap items-center gap-2">
                            @if (! empty($plan['planId']))
                            <a href="{{ route('projects.project-plan-print', request()->only('projectId')) }}"
                               target="_blank"
                               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-[#e8f0fe] hover:bg-[#dbeafe] text-nimbus-ink text-[12.5px] font-bold transition-colors">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                                    <polyline points="14 2 14 8 20 8"/>
                                    <line x1="16" y1="13" x2="8" y2="13"/>
                                    <line x1="16" y1="17" x2="8" y2="17"/>
                                    <polyline points="10 9 9 9 8 9"/>
                                </svg>
                                Lihat sebagai dokumen
                            </a>
                            @endif
                            @if ($canWrite ?? true)
                            <button type="button" id="btnSaveProjectPlanDetail" class="px-5 py-2.5 rounded-lg bg-nimbus-primary hover:bg-nimbus-primaryHover text-white text-[12.5px] font-bold shadow-xs transition-colors">
                                Simpan Project Plan
                            </button>
                            @else
                            <span class="text-[12px] font-semibold text-amber-800 bg-amber-50 border border-amber-200 px-3 py-1.5 rounded-lg">Mode baca saja</span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @else
            <div class="mt-4 rounded-xl border border-[#e2e8f0] bg-[#f8fafc] px-4 py-3 text-[12.5px] text-nimbus-slate">
                Empat bagian Project Plan tetap terkunci sampai baseline disetujui melalui halaman <a href="{{ route('projects.baseline-review', $pq) }}" class="text-nimbus-primary font-semibold underline">Tinjau &amp; Persetujuan</a>.
            </div>
        @endif
    </section>
@endsection

@push('scripts')
<script>
    (function () {
        const PROJECT_ID = @json($state['project']['projectId'] ?? '01924b1e-7f32-7a81-9b12-45e8a1234567');
        const API_BASE = `/api/v1/projects/${PROJECT_ID}`;
        const HEADERS = {
            ...window.e3AuthHeaders(),
            'Content-Type': 'application/json',
            'Accept': 'application/json',
        };

        const input = document.getElementById('plannedDateInput');
        const errorMsg = document.getElementById('dateErrorMsg');
        const dueDateDisplay = document.getElementById('dueDateDisplay');
        const dueDayName = document.getElementById('dueDayName');
        const lastSavedTime = document.getElementById('lastSavedTime');
        const btnSave = document.getElementById('btnSaveDate');
        const btnReset = document.getElementById('btnResetDate');

        function renderPlanState(plan) {
            if (!plan) return;
            if (input) {
                input.value = plan.plannedDate || '';
            }
            if (plan.dueDateH1 && dueDateDisplay) {
                dueDateDisplay.textContent = plan.dueDateH1;
            }
            if (plan.dueDayName && dueDayName) {
                dueDayName.textContent = `(${plan.dueDayName})`;
            }
            if (plan.lastSavedAt && lastSavedTime) {
                lastSavedTime.textContent = plan.lastSavedAt;
            }
        }

        function computeH1Summary(isoDate) {
            if (!isoDate || !/^\d{4}-\d{2}-\d{2}$/.test(isoDate)) return null;
            const d = new Date(isoDate + 'T00:00:00');
            if (Number.isNaN(d.getTime())) return null;
            d.setDate(d.getDate() - 1);
            while (d.getDay() === 0 || d.getDay() === 6) {
                d.setDate(d.getDate() - 1);
            }
            const yyyy = d.getFullYear();
            const mm = String(d.getMonth() + 1).padStart(2, '0');
            const dd = String(d.getDate()).padStart(2, '0');
            const dayNames = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
            return {
                dueDateH1: `${yyyy}-${mm}-${dd}`,
                dueDayName: dayNames[d.getDay()],
            };
        }

        function previewH1FromIso(isoDate) {
            const summary = computeH1Summary(isoDate);
            if (!summary) return;
            if (dueDateDisplay) dueDateDisplay.textContent = summary.dueDateH1;
            if (dueDayName) dueDayName.textContent = `(${summary.dueDayName})`;
        }

        // Load initial state from API
        fetch(`${API_BASE}/overview`, { headers: HEADERS })
            .then((r) => r.json())
            .then((data) => {
                if (data?.state?.projectPlan) {
                    renderPlanState(data.state.projectPlan);
                }
            })
            .catch(() => {});

        async function saveDateViaApi(dateStr, successTitle = 'Tanggal Rencana Tersimpan') {
            errorMsg.classList.add('hidden');
            const trimmed = String(dateStr || '').trim();
            if (!trimmed) {
                errorMsg.textContent = 'Pilih tanggal rencana pelaksanaan terlebih dahulu.';
                errorMsg.classList.remove('hidden');
                await window.e3Alert({
                    type: 'warning',
                    title: 'Tanggal Belum Dipilih',
                    message: 'Pilih tanggal rencana pelaksanaan terlebih dahulu.',
                });
                return;
            }

            const saveLabel = btnSave?.querySelector('span');
            if (btnSave) btnSave.disabled = true;
            if (saveLabel) saveLabel.textContent = 'Menyimpan...';
            if (btnReset) btnReset.disabled = true;

            try {
                const res = await fetch(`${API_BASE}/planned-date`, {
                    method: 'POST',
                    headers: HEADERS,
                    body: JSON.stringify({ plannedDate: trimmed }),
                });
                const payload = await res.json().catch(() => ({}));
                if (!res.ok) {
                    const errText = window.e3ExtractError(payload, 'Tanggal rencana tidak valid.');
                    errorMsg.textContent = errText;
                    errorMsg.classList.remove('hidden');
                    await window.e3Alert({
                        type: 'error',
                        title: 'Gagal Menyimpan Tanggal',
                        message: errText,
                    });
                    return;
                }
                renderPlanState(payload.projectPlan);
                await window.e3Alert({
                    type: 'success',
                    title: successTitle,
                    message: payload.message || 'Tanggal rencana berhasil disimpan dan tenggat H-1 telah dihitung otomatis.',
                    detail: `Tanggal Rencana: ${payload.projectPlan?.plannedDate || trimmed} | Tenggat H-1: ${payload.projectPlan?.dueDateH1 || '-'} (${payload.projectPlan?.dueDayName || '-'})`,
                });
            } catch (e) {
                errorMsg.textContent = 'Data belum tersimpan. Coba lagi.';
                errorMsg.classList.remove('hidden');
                await window.e3Alert({
                    type: 'error',
                    title: 'Gagal Menghubungi Server',
                    message: 'Tanggal rencana belum tersimpan. Periksa koneksi lalu coba lagi.',
                });
            } finally {
                if (btnSave) btnSave.disabled = false;
                if (saveLabel) saveLabel.textContent = 'Simpan Tanggal';
                if (btnReset) btnReset.disabled = false;
            }
        }

        const presets = @json($state['plannedDatePresets'] ?? []);
        let presetIndex = 0;

        btnSave?.addEventListener('click', async () => {
            const trimmed = String(input?.value || '').trim();
            if (trimmed !== '') {
                const h1 = computeH1Summary(trimmed);
                const confirmed = await window.e3Confirm({
                    type: 'info',
                    title: 'Simpan Tanggal Rencana?',
                    message: 'Pastikan tanggal mulai pelaksanaan dan tenggat H-1 otomatis sudah sesuai sebelum disimpan.',
                    detail: h1
                        ? `Tanggal Rencana: ${trimmed} | Tenggat H-1: ${h1.dueDateH1} (${h1.dueDayName})`
                        : `Tanggal Rencana: ${trimmed}`,
                    confirmText: 'Ya, Simpan Tanggal',
                    cancelText: 'Periksa Lagi',
                });
                if (!confirmed) return;
            }
            await saveDateViaApi(trimmed);
        });
        input?.addEventListener('change', () => {
            errorMsg.classList.add('hidden');
            previewH1FromIso(input.value);
        });

        btnReset?.addEventListener('click', async () => {
            const nextIndex = presets.length ? (presetIndex + 1) % presets.length : 0;
            const nextDate = presets.length ? (presets[nextIndex].plannedDate || '2026-10-19') : '2026-10-19';
            const h1 = computeH1Summary(nextDate);
            const confirmed = await window.e3Confirm({
                type: 'warning',
                title: 'Reset & Hitung Ulang Tanggal?',
                message: 'Tanggal rencana saat ini akan diganti dengan jadwal preset berikutnya dan tenggat H-1 akan dihitung ulang.',
                detail: h1
                    ? `Tanggal Baru: ${nextDate} | Tenggat H-1: ${h1.dueDateH1} (${h1.dueDayName})`
                    : `Tanggal Baru: ${nextDate}`,
                confirmText: 'Ya, Reset Tanggal',
                cancelText: 'Batal',
            });
            if (!confirmed) return;

            presetIndex = nextIndex;
            if (input) input.value = nextDate;
            await saveDateViaApi(nextDate, 'Tanggal Direset & Dihitung Ulang');
        });

        // Project Plan Detail 4-tab switching & save
        const planTabs = document.querySelectorAll('.plan-tab-btn');
        const planPanels = {
            scope: document.getElementById('plan-panel-scope'),
            deliverable: document.getElementById('plan-panel-deliverable'),
            timeline: document.getElementById('plan-panel-timeline'),
            roadmap: document.getElementById('plan-panel-roadmap'),
        };
        const btnSaveDetail = document.getElementById('btnSaveProjectPlanDetail');
        const detailFeedback = document.getElementById('planDetailFeedback');

        planTabs.forEach((btn) => {
            btn.addEventListener('click', () => {
                const target = btn.getAttribute('data-plan-tab');
                planTabs.forEach((b) => {
                    const active = b.getAttribute('data-plan-tab') === target;
                    b.classList.toggle('border-nimbus-primary', active);
                    b.classList.toggle('text-nimbus-primary', active);
                    b.classList.toggle('font-bold', active);
                    b.classList.toggle('border-transparent', !active);
                    b.classList.toggle('text-nimbus-slate', !active);
                    b.classList.toggle('font-semibold', !active);
                });
                Object.keys(planPanels).forEach((k) => {
                    planPanels[k]?.classList.toggle('hidden', k !== target);
                });
            });
        });

        btnSaveDetail?.addEventListener('click', async () => {
            const scopeVal = document.getElementById('scopeSectionInput')?.value || '';
            const delivVal = document.getElementById('deliverableSectionInput')?.value || '';
            const timeVal = document.getElementById('timelineSectionInput')?.value || '';
            const roadVal = document.getElementById('roadmapSectionInput')?.value || '';

            if (scopeVal.trim() && delivVal.trim() && timeVal.trim() && roadVal.trim()) {
                const confirmed = await window.e3Confirm({
                    type: 'info',
                    title: 'Simpan Project Plan?',
                    message: 'Pastikan seluruh bagian Scope, Deliverable, Timeline, dan Roadmap sudah terisi dengan tepat sebelum disimpan.',
                    detail: '4 dari 4 bagian terisi (Scope, Deliverable, Timeline, Roadmap)',
                    confirmText: 'Ya, Simpan Plan',
                    cancelText: 'Periksa Lagi',
                });
                if (!confirmed) return;
            }

            btnSaveDetail.disabled = true;
            btnSaveDetail.textContent = 'Menyimpan...';
            try {
                const res = await fetch(`${API_BASE}/project-plan-detail`, {
                    method: 'POST',
                    headers: HEADERS,
                    body: JSON.stringify({
                        scopeSection: scopeVal,
                        deliverableSection: delivVal,
                        timelineSection: timeVal,
                        roadmapSection: roadVal,
                    }),
                });
                const payload = await res.json().catch(() => ({}));
                const msg = res.ok
                    ? (payload.message || 'Project plan tersimpan.')
                    : window.e3ExtractError(payload, 'Gagal menyimpan project plan.');
                if (detailFeedback) {
                    detailFeedback.textContent = msg;
                    detailFeedback.className = res.ok
                        ? 'mt-3 text-[12px] font-semibold px-3 py-2 rounded-lg bg-[#d1fae5] text-[#047857]'
                        : 'mt-3 text-[12px] font-semibold px-3 py-2 rounded-lg bg-[#fee2e2] text-[#b91c1c]';
                }
                await window.e3Alert({
                    type: res.ok ? 'success' : 'error',
                    title: res.ok ? 'Project Plan Tersimpan' : 'Gagal Menyimpan Project Plan',
                    message: msg,
                });
            } catch (e) {
                if (detailFeedback) {
                    detailFeedback.textContent = 'Data belum tersimpan. Coba lagi.';
                    detailFeedback.className = 'mt-3 text-[12px] font-semibold px-3 py-2 rounded-lg bg-[#fee2e2] text-[#b91c1c]';
                }
                await window.e3Alert({
                    type: 'error',
                    title: 'Gagal Menghubungi Server',
                    message: 'Project plan belum tersimpan. Periksa koneksi lalu coba lagi.',
                });
            } finally {
                btnSaveDetail.disabled = false;
                btnSaveDetail.textContent = 'Simpan Project Plan';
            }
        });
    })();
</script>
@endpush
