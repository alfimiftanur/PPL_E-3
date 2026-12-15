@extends('layouts.app', ['title' => 'Resource Matrix | PT Anaheim Nimbus Universal'])

@section('content')
    @php
        $project = $state['project'] ?? [];
        $rows = $resourceMatrix['rows'] ?? [];
        $isWritable = ($canWrite ?? true) === true;
    @endphp

    <div>
        <h1 class="text-[20px] sm:text-[23px] lg:text-[25px] font-display font-extrabold text-nimbus-ink tracking-tight">
            Resource Matrix
        </h1>
        <p class="text-[13px] sm:text-[13.5px] text-nimbus-slate leading-relaxed mt-1.5">
            Alokasi peran dan tim proyek (sementara menggunakan data dummy).
        </p>
    </div>

    <div class="mt-4 rounded-xl border border-[#f59e0b]/60 bg-[#fef3c7] px-4 py-3 text-[12.5px] text-[#b45309]">
        <strong>Data dummy.</strong> Seluruh identitas pada matriks ini adalah data dummy dan belum memakai data karyawan riil F-2.
    </div>

    <section class="bg-white border border-nimbus-border rounded-xl mt-5 shadow-card overflow-hidden">
        <div class="px-5 py-4 border-b border-nimbus-border flex items-center justify-between">
            <div>
                <h2 class="text-[15px] font-display font-bold text-nimbus-ink">Alokasi Tim Proyek</h2>
                <p class="text-[12px] text-nimbus-muted mt-0.5">Diisi PM atau TL</p>
            </div>
        </div>

        <div class="p-5 overflow-x-auto">
            <table class="w-full min-w-[780px] border-collapse">
                <thead>
                    <tr class="bg-[#eef4ff] text-left text-[10.5px] font-bold tracking-wider text-[#334155] uppercase">
                        <th class="py-3 px-3 rounded-l-lg">Role</th>
                        <th class="py-3 px-3">Name (DUMMY)</th>
                        <th class="py-3 px-3">Module</th>
                        <th class="py-3 px-3 w-[110px]">Allocation (%)</th>
                        <th class="py-3 px-3 w-[135px]">Start</th>
                        <th class="py-3 px-3 w-[135px] {{ ! $isWritable ? 'rounded-r-lg' : '' }}">End</th>
                        @if ($isWritable)
                        <th class="py-3 px-3 rounded-r-lg w-[70px] text-center">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody id="resourceMatrixBody" class="divide-y divide-[#f1f5f9] text-[13px]">
                    @forelse ($rows as $row)
                    <tr>
                        <td class="py-3 px-2"><input type="text" value="{{ $row['role'] }}" @disabled(! $isWritable) class="rm-role w-full rounded-lg border border-[#dce4f0] px-2.5 py-2 text-[12.5px] disabled:bg-slate-100 disabled:text-slate-500 disabled:cursor-not-allowed"></td>
                        <td class="py-3 px-2">
                            <input type="text" value="{{ $row['personName'] }}" @disabled(! $isWritable) class="rm-name w-full rounded-lg border border-[#dce4f0] px-2.5 py-2 text-[12.5px] disabled:bg-slate-100 disabled:text-slate-500 disabled:cursor-not-allowed">
                            <span class="inline-block mt-1 px-1.5 py-0.5 rounded bg-[#fef3c7] text-[#b45309] text-[10px] font-bold">DUMMY</span>
                        </td>
                        <td class="py-3 px-2"><input type="text" value="{{ $row['module'] }}" @disabled(! $isWritable) class="rm-module w-full rounded-lg border border-[#dce4f0] px-2.5 py-2 text-[12.5px] disabled:bg-slate-100 disabled:text-slate-500 disabled:cursor-not-allowed"></td>
                        <td class="py-3 px-2"><input type="number" min="1" max="100" value="{{ $row['allocationPercent'] }}" @disabled(! $isWritable) class="rm-alloc w-full rounded-lg border border-[#dce4f0] px-2.5 py-2 text-[12.5px] font-mono disabled:bg-slate-100 disabled:text-slate-500 disabled:cursor-not-allowed"></td>
                        <td class="py-3 px-2"><input type="date" value="{{ $row['startDate'] }}" @disabled(! $isWritable) class="rm-start w-full rounded-lg border border-[#dce4f0] px-2 py-2 text-[12px] font-mono disabled:bg-slate-100 disabled:text-slate-500 disabled:cursor-not-allowed"></td>
                        <td class="py-3 px-2"><input type="date" value="{{ $row['endDate'] }}" @disabled(! $isWritable) class="rm-end w-full rounded-lg border border-[#dce4f0] px-2 py-2 text-[12px] font-mono disabled:bg-slate-100 disabled:text-slate-500 disabled:cursor-not-allowed"></td>
                        @if ($isWritable)
                        <td class="py-3 px-2 text-center"><button type="button" class="btn-rm-delete text-red-600 text-[12px] font-semibold hover:underline">Hapus</button></td>
                        @endif
                    </tr>
                    @empty
                    <tr>
                        <td class="py-3 px-2"><input type="text" value="" placeholder="Developer/TA" @disabled(! $isWritable) class="rm-role w-full rounded-lg border border-[#dce4f0] px-2.5 py-2 text-[12.5px] disabled:bg-slate-100 disabled:text-slate-500 disabled:cursor-not-allowed"></td>
                        <td class="py-3 px-2">
                            <input type="text" value="Tenaga Ahli Dummy 01" @disabled(! $isWritable) class="rm-name w-full rounded-lg border border-[#dce4f0] px-2.5 py-2 text-[12.5px] disabled:bg-slate-100 disabled:text-slate-500 disabled:cursor-not-allowed">
                            <span class="inline-block mt-1 px-1.5 py-0.5 rounded bg-[#fef3c7] text-[#b45309] text-[10px] font-bold">DUMMY</span>
                        </td>
                        <td class="py-3 px-2"><input type="text" value="" placeholder="Semua modul" @disabled(! $isWritable) class="rm-module w-full rounded-lg border border-[#dce4f0] px-2.5 py-2 text-[12.5px] disabled:bg-slate-100 disabled:text-slate-500 disabled:cursor-not-allowed"></td>
                        <td class="py-3 px-2"><input type="number" min="1" max="100" value="" placeholder="80" @disabled(! $isWritable) class="rm-alloc w-full rounded-lg border border-[#dce4f0] px-2.5 py-2 text-[12.5px] font-mono disabled:bg-slate-100 disabled:text-slate-500 disabled:cursor-not-allowed"></td>
                        <td class="py-3 px-2"><input type="date" value="" @disabled(! $isWritable) class="rm-start w-full rounded-lg border border-[#dce4f0] px-2 py-2 text-[12px] font-mono disabled:bg-slate-100 disabled:text-slate-500 disabled:cursor-not-allowed"></td>
                        <td class="py-3 px-2"><input type="date" value="" @disabled(! $isWritable) class="rm-end w-full rounded-lg border border-[#dce4f0] px-2 py-2 text-[12px] font-mono disabled:bg-slate-100 disabled:text-slate-500 disabled:cursor-not-allowed"></td>
                        @if ($isWritable)
                        <td class="py-3 px-2 text-center"><button type="button" class="btn-rm-delete text-red-600 text-[12px] font-semibold hover:underline">Hapus</button></td>
                        @endif
                    </tr>
                    @endforelse
                </tbody>
            </table>

            @if ($canWrite ?? true)
            <div class="mt-4">
                <button type="button" id="btnAddResourceRow" class="px-3.5 py-2 rounded-lg bg-[#e8f0fe] hover:bg-[#dbeafe] text-nimbus-primary text-[12px] font-bold">
                    + Tambah baris
                </button>
            </div>
            @endif

            <p id="resourceFeedback" class="hidden mt-4 text-[12px] font-semibold px-3 py-2 rounded-lg"></p>

            <div class="mt-5 pt-4 border-t border-[#f1f5f9] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <span class="text-[11.5px] text-nimbus-muted">Tanggal End tidak boleh lebih awal dari Start.</span>
                @if ($canWrite ?? true)
                <button type="button" id="btnSaveResourceMatrix" class="px-5 py-2.5 rounded-lg bg-nimbus-primary hover:bg-nimbus-primaryHover text-white text-[12.5px] font-bold shadow-xs transition-colors">
                    Simpan Resource Matrix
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
        const tbody = document.getElementById('resourceMatrixBody');
        const btnAdd = document.getElementById('btnAddResourceRow');
        const btnSave = document.getElementById('btnSaveResourceMatrix');
        const feedback = document.getElementById('resourceFeedback');

        btnAdd?.addEventListener('click', () => {
            const count = tbody.querySelectorAll('tr').length + 1;
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td class="py-3 px-2"><input type="text" value="" placeholder="Developer/TA" class="rm-role w-full rounded-lg border border-[#dce4f0] px-2.5 py-2 text-[12.5px]"></td>
                <td class="py-3 px-2"><input type="text" value="Tenaga Ahli Dummy ${String(count).padStart(2, '0')}" class="rm-name w-full rounded-lg border border-[#dce4f0] px-2.5 py-2 text-[12.5px]"><span class="inline-block mt-1 px-1.5 py-0.5 rounded bg-[#fef3c7] text-[#b45309] text-[10px] font-bold">DUMMY</span></td>
                <td class="py-3 px-2"><input type="text" value="" placeholder="Semua modul" class="rm-module w-full rounded-lg border border-[#dce4f0] px-2.5 py-2 text-[12.5px]"></td>
                <td class="py-3 px-2"><input type="number" min="1" max="100" value="" placeholder="80" class="rm-alloc w-full rounded-lg border border-[#dce4f0] px-2.5 py-2 text-[12.5px] font-mono"></td>
                <td class="py-3 px-2"><input type="date" value="" class="rm-start w-full rounded-lg border border-[#dce4f0] px-2 py-2 text-[12px] font-mono"></td>
                <td class="py-3 px-2"><input type="date" value="" class="rm-end w-full rounded-lg border border-[#dce4f0] px-2 py-2 text-[12px] font-mono"></td>
                <td class="py-3 px-2 text-center"><button type="button" class="btn-rm-delete text-red-600 text-[12px] font-semibold hover:underline">Hapus</button></td>
            `;
            tbody.appendChild(tr);
            tr.querySelector('.rm-role')?.focus();
        });

        const isWritable = @json($isWritable);

        tbody?.addEventListener('click', (e) => {
            if (!isWritable) return;
            const btn = e.target.closest('.btn-rm-delete');
            if (!btn) return;
            if (tbody.querySelectorAll('tr').length <= 1) {
                window.e3Alert({
                    type: 'warning',
                    title: 'Minimal 1 Baris',
                    message: 'Minimal harus ada 1 baris alokasi pada Resource Matrix.',
                });
                return;
            }
            btn.closest('tr').remove();
        });

        btnSave?.addEventListener('click', async () => {
            const rows = [];
            tbody.querySelectorAll('tr').forEach((tr) => {
                rows.push({
                    role: tr.querySelector('.rm-role')?.value || '',
                    personName: tr.querySelector('.rm-name')?.value || '',
                    module: tr.querySelector('.rm-module')?.value || '',
                    allocationPercent: tr.querySelector('.rm-alloc')?.value || '',
                    startDate: tr.querySelector('.rm-start')?.value || '',
                    endDate: tr.querySelector('.rm-end')?.value || '',
                });
            });

            const looksValid = rows.length > 0 && rows.every((r) =>
                r.role.trim() !== '' &&
                r.personName.trim() !== '' &&
                r.startDate &&
                r.endDate &&
                r.endDate >= r.startDate &&
                Number(r.allocationPercent) >= 1 &&
                Number(r.allocationPercent) <= 100
            );
            if (looksValid) {
                const confirmed = await window.e3Confirm({
                    type: 'info',
                    title: 'Simpan Resource Matrix?',
                    message: 'Pastikan peran, persentase alokasi, dan rentang tanggal tim proyek sudah sesuai sebelum disimpan.',
                    detail: `Total alokasi tersusun: ${rows.length} baris`,
                    confirmText: 'Ya, Simpan Matrix',
                    cancelText: 'Periksa Lagi',
                });
                if (!confirmed) return;
            }

            btnSave.disabled = true;
            btnSave.textContent = 'Menyimpan...';

            try {
                const res = await fetch(`/api/v1/projects/${PROJECT_ID}/resource-matrix`, {
                    method: 'POST',
                    headers: {
                        ...window.e3AuthHeaders(),
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({ rows }),
                });
                const payload = await res.json().catch(() => ({}));
                const msg = res.ok
                    ? (payload.message || 'Resource matrix tersimpan.')
                    : window.e3ExtractError(payload, 'Gagal menyimpan resource matrix.');
                feedback.textContent = msg;
                feedback.className = res.ok
                    ? 'mt-4 text-[12px] font-semibold px-3 py-2 rounded-lg bg-[#d1fae5] text-[#047857]'
                    : 'mt-4 text-[12px] font-semibold px-3 py-2 rounded-lg bg-[#fee2e2] text-[#b91c1c]';
                await window.e3Alert({
                    type: res.ok ? 'success' : 'error',
                    title: res.ok ? 'Resource Matrix Tersimpan' : 'Gagal Menyimpan Resource Matrix',
                    message: msg,
                });
            } catch (e) {
                feedback.textContent = 'Data belum tersimpan. Coba lagi.';
                feedback.className = 'mt-4 text-[12px] font-semibold px-3 py-2 rounded-lg bg-[#fee2e2] text-[#b91c1c]';
                await window.e3Alert({
                    type: 'error',
                    title: 'Gagal Menghubungi Server',
                    message: 'Resource matrix belum tersimpan. Periksa koneksi lalu coba lagi.',
                });
            } finally {
                btnSave.disabled = false;
                btnSave.textContent = 'Simpan Resource Matrix';
            }
        });
    })();
</script>
@endpush
