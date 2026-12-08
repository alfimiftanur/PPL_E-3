@extends('layouts.app', ['title' => 'Technical Plan: Estimasi Jam Kerja | PT Anaheim Nimbus Universal'])

@section('content')
    @php
        $project = $state['project'] ?? [];
        $items = $technicalPlan['items'] ?? [];
        $version = $technicalPlan['baselineVersion'] ?? null;
        $status = $technicalPlan['baselineStatus'] ?? null;
    @endphp

    <div>
        <h1 class="text-[20px] sm:text-[23px] lg:text-[25px] font-display font-extrabold text-nimbus-ink tracking-tight">
            Technical Plan: Estimasi Jam Kerja
        </h1>
        <p class="text-[13px] sm:text-[13.5px] text-nimbus-slate leading-relaxed mt-1.5">
            Tech Lead (TL) memberi estimasi jam kerja pada setiap pekerjaan yang diturunkan dari Deliverable Matrix pada baseline.
        </p>
    </div>

    <!-- PROJECT HEADER CARD -->
    <section class="bg-white border border-nimbus-border rounded-xl px-5 py-4 mt-5 shadow-card flex flex-wrap items-center justify-between gap-3">
        <div>
            <div class="text-[10.5px] font-bold tracking-wider text-nimbus-muted uppercase">PROYEK</div>
            <div class="text-[14px] font-display font-bold text-nimbus-ink mt-0.5">
                {{ $project['projectName'] ?? 'Proyek' }}
                <span class="font-mono text-[12px] text-nimbus-primary ml-1.5">{{ $project['canonicalCode'] ?? '' }}</span>
            </div>
        </div>
        @if ($version)
            <span class="px-3 py-1 rounded-full text-[11.5px] font-semibold {{ $status === 'APPROVED' ? 'bg-[#d1fae5] text-[#047857]' : 'bg-[#fef3c7] text-[#b45309]' }}">
                Baseline v{{ $version }} {{ $status === 'APPROVED' ? 'disetujui' : 'draf' }}
            </span>
        @endif
    </section>

    <div class="mt-4 rounded-xl border border-[#cfe0ff] bg-[#eef4ff] px-4 py-3 text-[12.5px] text-nimbus-primary">
        Daftar pekerjaan berasal dari Deliverable Matrix pada baseline (asumsi). Estimasi berupa perkiraan lama pengerjaan dalam satuan jam.
    </div>

    <!-- TABLE CARD -->
    <section class="bg-white border border-nimbus-border rounded-xl mt-5 shadow-card overflow-hidden">
        <div class="px-5 py-4 border-b border-nimbus-border">
            <h2 class="text-[15px] font-display font-bold text-nimbus-ink">Estimasi Jam Kerja pada Technical Plan</h2>
            <p class="text-[12px] text-nimbus-muted mt-0.5">Diisi oleh Tech Lead</p>
        </div>

        <div class="p-5 overflow-x-auto">
            @if (empty($items))
                <p class="text-[13px] text-nimbus-slate">
                    Belum ada pekerjaan untuk diestimasi. Susun Deliverable Matrix pada baseline terlebih dahulu.
                </p>
            @else
                <table class="w-full min-w-[640px] border-collapse">
                    <thead>
                        <tr class="bg-[#eef4ff] text-left text-[10.5px] font-bold tracking-wider text-[#334155] uppercase">
                            <th class="py-3 px-4 rounded-l-lg">Pekerjaan (Deliverable)</th>
                            <th class="py-3 px-4 w-[240px]">Module</th>
                            <th class="py-3 px-4 w-[180px] rounded-r-lg">Estimasi (jam) *</th>
                        </tr>
                    </thead>
                    <tbody id="technicalPlanBody" class="divide-y divide-[#f1f5f9] text-[13px]">
                        @foreach ($items as $item)
                        <tr data-row-id="{{ $item['rowId'] }}">
                            <td class="py-3.5 px-4 font-medium text-nimbus-ink">{{ $item['description'] ?: $item['module'] }}</td>
                            <td class="py-3.5 px-4 text-nimbus-slate">{{ $item['module'] }}</td>
                            <td class="py-3.5 px-4">
                                <input type="number" min="1" step="0.5" value="{{ $item['estimateHours'] ?? '' }}"
                                    placeholder="contoh: 24"
                                    class="estimate-input w-full rounded-lg border border-[#dce4f0] px-3 py-2 text-[13px] font-mono text-nimbus-ink focus:outline-none focus:border-nimbus-primary">
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            <p id="techPlanFeedback" class="hidden mt-4 text-[12px] font-semibold px-3 py-2 rounded-lg"></p>

            <div class="mt-5 pt-4 border-t border-[#f1f5f9] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <span class="text-[11.5px] text-nimbus-muted">Estimasi harus berupa angka lebih dari 0.</span>
                @if ($canWrite ?? true)
                <button type="button" id="btnSaveTechnicalPlan" @disabled(empty($items))
                    class="px-5 py-2.5 rounded-lg bg-nimbus-primary hover:bg-nimbus-primaryHover text-white text-[12.5px] font-bold shadow-xs transition-colors disabled:bg-slate-200 disabled:text-slate-400">
                    Simpan Estimasi
                </button>
                @else
                <span class="text-[12px] font-semibold text-amber-800 bg-amber-50 border border-amber-200 px-3 py-1.5 rounded-lg">Mode baca saja</span>
                @endif
            </div>
        </div>
    </section>
@endsection

@push('scripts')
<script>
    (function () {
        const PROJECT_ID = @json($state['project']['projectId'] ?? '01924b1e-7f32-7a81-9b12-45e8a1234567');
        const btnSave = document.getElementById('btnSaveTechnicalPlan');
        const feedback = document.getElementById('techPlanFeedback');

        btnSave?.addEventListener('click', async () => {
            const estimates = [];
            document.querySelectorAll('#technicalPlanBody tr').forEach((tr) => {
                estimates.push({
                    rowId: tr.getAttribute('data-row-id') || '',
                    estimateHours: tr.querySelector('.estimate-input')?.value || '',
                });
            });

            const allPositive = estimates.length > 0 && estimates.every((item) => Number(item.estimateHours) > 0);
            if (allPositive) {
                const totalHours = estimates.reduce((sum, item) => sum + Number(item.estimateHours), 0);
                const confirmed = await window.e3Confirm({
                    type: 'info',
                    title: 'Simpan Estimasi Jam Kerja?',
                    message: 'Pastikan angka estimasi jam kerja setiap pekerjaan sudah sesuai hasil analisis teknis.',
                    detail: `Jumlah pekerjaan: ${estimates.length} item | Total estimasi: ${totalHours} jam`,
                    confirmText: 'Ya, Simpan Estimasi',
                    cancelText: 'Periksa Lagi',
                });
                if (!confirmed) return;
            }

            btnSave.disabled = true;
            btnSave.textContent = 'Menyimpan...';

            try {
                const res = await fetch(`/api/v1/projects/${PROJECT_ID}/technical-plan`, {
                    method: 'POST',
                    headers: {
                        ...window.e3AuthHeaders(),
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({ estimates }),
                });
                const payload = await res.json().catch(() => ({}));
                const msg = res.ok
                    ? (payload.message || 'Estimasi tersimpan.')
                    : window.e3ExtractError(payload, 'Estimasi tidak valid.');
                feedback.textContent = msg;
                feedback.className = res.ok
                    ? 'mt-4 text-[12px] font-semibold px-3 py-2 rounded-lg bg-[#d1fae5] text-[#047857]'
                    : 'mt-4 text-[12px] font-semibold px-3 py-2 rounded-lg bg-[#fee2e2] text-[#b91c1c]';
                await window.e3Alert({
                    type: res.ok ? 'success' : 'error',
                    title: res.ok ? 'Estimasi Tersimpan' : 'Gagal Menyimpan Estimasi',
                    message: msg,
                });
            } catch (e) {
                feedback.textContent = 'Data belum tersimpan. Coba lagi.';
                feedback.className = 'mt-4 text-[12px] font-semibold px-3 py-2 rounded-lg bg-[#fee2e2] text-[#b91c1c]';
                await window.e3Alert({
                    type: 'error',
                    title: 'Gagal Menghubungi Server',
                    message: 'Estimasi belum tersimpan. Periksa koneksi lalu coba lagi.',
                });
            } finally {
                btnSave.disabled = false;
                btnSave.textContent = 'Simpan Estimasi';
            }
        });
    })();
</script>
@endpush
