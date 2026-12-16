@extends('layouts.app', ['title' => 'Agenda dan Materi Kickoff | PT Anaheim Nimbus Universal'])

@section('content')
    @php
        $project = $state['project'] ?? [];
        $hasProjectPlan = ($kickoff['hasProjectPlan'] ?? false) === true;
        $agendaItems = $kickoff['agendaItems'] ?? [];
        $materialPoints = $kickoff['materialPoints'] ?? [];
    @endphp

    <div>
        <h1 class="text-[20px] sm:text-[23px] lg:text-[25px] font-display font-extrabold text-nimbus-ink tracking-tight">
            Agenda dan Materi Kickoff
        </h1>
        @if ($canWrite ?? false)
        <p class="text-[13px] sm:text-[13.5px] text-nimbus-slate leading-relaxed mt-1.5">
            Project Manager menyiapkan agenda dan 10 poin materi presentasi kickoff SOP Level 1 agar seluruh stakeholder memiliki pemahaman awal yang sama.
        </p>
        @endif
    </div>

    @if ($hasProjectPlan)
        @if ($canWrite ?? false)
        <div class="mt-4 rounded-xl border border-[#a7f3d0] bg-[#f0fdf4] px-4 py-3 text-[12.5px] text-[#047857]">
            Project plan sudah tersimpan. Agenda dan materi kickoff dapat disusun.
        </div>
        @endif
    @else
        <div class="mt-4 rounded-xl border border-[#fecaca] bg-[#fee2e2] px-4 py-3 text-[12.5px] text-[#b91c1c]">
            Project plan belum tersimpan. Simpan project plan terlebih dahulu pada halaman <a href="{{ route('projects.planned-date', $pq) }}" class="underline font-bold">Tanggal Rencana</a>.
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 mt-5 items-start">
        <!-- LEFT 7 COLS: AGENDA -->
        <section class="lg:col-span-7 bg-white border border-nimbus-border rounded-xl p-5 shadow-card">
            <h2 class="text-[15px] font-display font-bold text-nimbus-ink">Agenda Kickoff</h2>
            <p class="text-[12px] text-nimbus-muted mt-0.5">Daftar topik pembahasan dan penyaji saat kickoff meeting.</p>

            <div class="mt-4 overflow-x-auto">
                <table class="w-full border-collapse">
                    <thead>
                        <tr class="bg-[#eef4ff] text-left text-[10.5px] font-bold tracking-wider text-[#334155] uppercase">
                            <th class="py-2.5 px-3 rounded-l-lg w-[48px]">No</th>
                            <th class="py-2.5 px-3">Topik *</th>
                            <th class="py-2.5 px-3 w-[120px]">Penyaji</th>
                            @if ($canWrite ?? false)
                            <th class="py-2.5 px-3 rounded-r-lg w-[65px] text-center">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody id="agendaTableBody" class="divide-y divide-[#f1f5f9] text-[13px]">
                        @foreach ($agendaItems as $idx => $item)
                        <tr>
                            <td class="py-3 px-3 font-mono text-nimbus-slate align-top">{{ $idx + 1 }}</td>
                            <td class="py-3 px-2">
                                @if ($canWrite ?? false)
                                <textarea rows="2" class="ag-topic w-full rounded-lg border border-[#dce4f0] px-3 py-2 text-[12.5px] resize-none">{{ $item['topic'] }}</textarea>
                                @else
                                <p class="ag-topic whitespace-pre-line break-words text-[12.5px] text-nimbus-ink">{{ $item['topic'] }}</p>
                                @endif
                            </td>
                            <td class="py-3 px-2 align-top">
                                @if ($canWrite ?? false)
                                <input type="text" value="{{ $item['presenter'] }}"
                                    class="ag-presenter w-full rounded-lg border border-[#dce4f0] px-3 py-2 text-[12.5px]">
                                @else
                                <p class="ag-presenter break-words text-[12.5px] text-nimbus-ink">{{ $item['presenter'] }}</p>
                                @endif
                            </td>
                            @if ($canWrite ?? false)
                            <td class="py-3 px-2 text-center align-top">
                                <button type="button" class="btn-ag-del text-red-600 text-[12px] font-semibold hover:underline">Hapus</button>
                            </td>
                            @endif
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($canWrite ?? false)
            <button type="button" id="btnAddAgenda" class="mt-4 px-3.5 py-2 rounded-lg bg-[#e8f0fe] hover:bg-[#dbeafe] text-nimbus-primary text-[12px] font-bold">
                + Tambah agenda
            </button>
            @endif
        </section>

        <!-- RIGHT 5 COLS: 10 POIN MATERI SOP LEVEL 1 -->
        <section class="lg:col-span-5 bg-white border border-nimbus-border rounded-xl p-5 shadow-card">
            <h2 class="text-[15px] font-display font-bold text-nimbus-ink">Materi Kickoff</h2>
            @if ($canWrite ?? false)
            <p class="text-[12px] text-nimbus-muted mt-0.5">Klik setiap poin untuk menandai status Terisi atau Kosong.</p>
            @endif

            <div id="materialGrid" class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 mt-4">
                @foreach ($materialPoints as $pt)
                @if ($canWrite ?? false)
                <label class="flex items-center justify-between gap-2 p-2.5 rounded-lg border border-[#e6ecf5] bg-[#f8fafc] cursor-pointer text-[12px]">
                    <span class="flex items-center gap-2 min-w-0">
                        <input type="checkbox" class="mat-check w-4 h-4 rounded text-nimbus-primary"
                            data-point-no="{{ $pt['pointNo'] }}"
                            data-title="{{ $pt['title'] }}"
                            @checked($pt['filled'])>
                        <span class="font-semibold text-nimbus-ink break-words">Poin {{ $pt['pointNo'] }}: {{ $pt['title'] }}</span>
                    </span>
                    <span class="mat-badge px-2 py-0.5 rounded-full text-[10px] font-bold shrink-0 {{ $pt['filled'] ? 'bg-[#d1fae5] text-[#047857]' : 'bg-[#fef3c7] text-[#b45309]' }}">
                        {{ $pt['filled'] ? 'Terisi' : 'Kosong' }}
                    </span>
                </label>
                @else
                <div class="flex items-center justify-between gap-2 p-2.5 rounded-lg border border-[#e6ecf5] bg-[#f8fafc] text-[12px]">
                    <span class="font-semibold text-nimbus-ink break-words">Poin {{ $pt['pointNo'] }}: {{ $pt['title'] }}</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold shrink-0 {{ $pt['filled'] ? 'bg-[#d1fae5] text-[#047857]' : 'bg-[#fef3c7] text-[#b45309]' }}">
                        {{ $pt['filled'] ? 'Terisi' : 'Kosong' }}
                    </span>
                </div>
                @endif
                @endforeach
            </div>
        </section>
    </div>

    <p id="kickoffAgendaFeedback" class="hidden mt-4 text-[12px] font-semibold px-3 py-2 rounded-lg"></p>

    @if ($canWrite ?? false)
    <section class="bg-white border border-nimbus-border rounded-xl px-5 py-4 mt-5 shadow-card flex items-center justify-between">
        <span class="text-[12px] text-nimbus-muted">Minimal 1 agenda harus terisi sebelum disimpan.</span>
        <button type="button" id="btnSaveKickoffAgenda" @disabled(! $hasProjectPlan)
            class="px-5 py-2.5 rounded-lg bg-nimbus-primary hover:bg-nimbus-primaryHover text-white text-[12.5px] font-bold shadow-xs transition-colors disabled:bg-slate-200 disabled:text-slate-400">
            Simpan Agenda dan Materi
        </button>
    </section>
    @else
    <section class="bg-white border border-nimbus-border rounded-xl px-5 py-4 mt-5 shadow-card flex items-center justify-end">
        <span class="text-[12px] font-semibold text-amber-800 bg-amber-50 border border-amber-200 px-3 py-1.5 rounded-lg">Mode baca saja</span>
    </section>
    @endif
@endsection

@push('scripts')
<script>
    (function () {
        const PROJECT_ID = @json($state['project']['projectId'] ?? '01924b1e-7f32-7a81-9b12-45e8a1234567');
        const CAN_WRITE = @json($canWrite ?? false);
        const tbody = document.getElementById('agendaTableBody');
        const btnAdd = document.getElementById('btnAddAgenda');
        const btnSave = document.getElementById('btnSaveKickoffAgenda');
        const feedback = document.getElementById('kickoffAgendaFeedback');

        function renumberAgenda() {
            tbody?.querySelectorAll('tr').forEach((tr, i) => {
                tr.querySelector('td:first-child').textContent = String(i + 1);
            });
        }

        btnAdd?.addEventListener('click', () => {
            if (!CAN_WRITE) return;
            const count = tbody.querySelectorAll('tr').length + 1;
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td class="py-3 px-3 font-mono text-nimbus-slate">${count}</td>
                <td class="py-3 px-2"><input type="text" value="" placeholder="Topik pembahasan baru" class="ag-topic w-full rounded-lg border border-[#dce4f0] px-3 py-2 text-[12.5px]"></td>
                <td class="py-3 px-2"><input type="text" value="PM" class="ag-presenter w-full rounded-lg border border-[#dce4f0] px-3 py-2 text-[12.5px]"></td>
                <td class="py-3 px-2 text-center"><button type="button" class="btn-ag-del text-red-600 text-[12px] font-semibold hover:underline">Hapus</button></td>
            `;
            tbody.appendChild(tr);
            tr.querySelector('.ag-topic')?.focus();
        });

        tbody?.addEventListener('click', (e) => {
            const btn = e.target.closest('.btn-ag-del');
            if (!btn) return;
            if (tbody.querySelectorAll('tr').length <= 1) {
                window.e3Alert({
                    type: 'warning',
                    title: 'Minimal 1 Agenda',
                    message: 'Minimal harus ada 1 topik agenda kickoff.',
                });
                return;
            }
            btn.closest('tr').remove();
            renumberAgenda();
        });

        document.querySelectorAll('.mat-check').forEach((cb) => {
            cb.addEventListener('change', () => {
                const badge = cb.closest('label')?.querySelector('.mat-badge');
                if (!badge) return;
                badge.textContent = cb.checked ? 'Terisi' : 'Kosong';
                badge.className = cb.checked
                    ? 'mat-badge px-2 py-0.5 rounded-full text-[10px] font-bold shrink-0 bg-[#d1fae5] text-[#047857]'
                    : 'mat-badge px-2 py-0.5 rounded-full text-[10px] font-bold shrink-0 bg-[#fef3c7] text-[#b45309]';
            });
        });

        btnSave?.addEventListener('click', async () => {
            const agendaItems = [];
            tbody.querySelectorAll('tr').forEach((tr) => {
                const topicEl = tr.querySelector('.ag-topic');
                const presenterEl = tr.querySelector('.ag-presenter');
                agendaItems.push({
                    topic: topicEl ? (topicEl.value ?? topicEl.textContent ?? '').trim() : '',
                    presenter: presenterEl ? (presenterEl.value ?? presenterEl.textContent ?? 'PM').trim() : 'PM',
                });
            });
            const materialPoints = [];
            document.querySelectorAll('.mat-check').forEach((cb) => {
                materialPoints.push({
                    pointNo: parseInt(cb.getAttribute('data-point-no'), 10),
                    title: cb.getAttribute('data-title'),
                    filled: cb.checked,
                    notes: cb.checked ? 'Siap dipresentasikan' : '',
                });
            });

            const filledTopics = agendaItems.filter((a) => a.topic.trim() !== '').length;
            const filledPoints = materialPoints.filter((m) => m.filled).length;
            if (filledTopics > 0) {
                const confirmed = await window.e3Confirm({
                    type: 'info',
                    title: 'Simpan Agenda & Materi Kickoff?',
                    message: 'Pastikan daftar topik agenda dan kelengkapan 10 poin materi SOP Level 1 sudah diperiksa sebelum disimpan.',
                    detail: `Agenda: ${filledTopics} topik | Materi SOP terisi: ${filledPoints}/10 poin`,
                    confirmText: 'Ya, Simpan Agenda',
                    cancelText: 'Periksa Lagi',
                });
                if (!confirmed) return;
            }

            btnSave.disabled = true;
            btnSave.textContent = 'Menyimpan...';

            try {
                const res = await fetch(`/api/v1/projects/${PROJECT_ID}/kickoff-agenda`, {
                    method: 'POST',
                    headers: {
                        ...window.e3AuthHeaders(),
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({ agendaItems, materialPoints }),
                });
                const payload = await res.json().catch(() => ({}));
                const msg = res.ok
                    ? (payload.message || 'Agenda dan materi tersimpan.')
                    : window.e3ExtractError(payload, 'Gagal menyimpan agenda.');
                feedback.textContent = msg;
                feedback.className = res.ok
                    ? 'mt-4 text-[12px] font-semibold px-3 py-2 rounded-lg bg-[#d1fae5] text-[#047857]'
                    : 'mt-4 text-[12px] font-semibold px-3 py-2 rounded-lg bg-[#fee2e2] text-[#b91c1c]';
                await window.e3Alert({
                    type: res.ok ? 'success' : 'error',
                    title: res.ok ? 'Agenda & Materi Tersimpan' : 'Gagal Menyimpan Agenda',
                    message: msg,
                });
            } catch (e) {
                feedback.textContent = 'Data belum tersimpan. Coba lagi.';
                feedback.className = 'mt-4 text-[12px] font-semibold px-3 py-2 rounded-lg bg-[#fee2e2] text-[#b91c1c]';
                await window.e3Alert({
                    type: 'error',
                    title: 'Gagal Menghubungi Server',
                    message: 'Agenda kickoff belum tersimpan. Periksa koneksi lalu coba lagi.',
                });
            } finally {
                btnSave.disabled = false;
                btnSave.textContent = 'Simpan Agenda dan Materi';
            }
        });
    })();
</script>
@endpush
