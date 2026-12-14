@extends('layouts.app', ['title' => 'MoM Kickoff dan Status Siap Eksekusi | PT Anaheim Nimbus Universal'])

@section('content')
    @php
        $project = $state['project'] ?? [];
        $hasKickoff = ($kickoff['hasKickoff'] ?? false) === true;
        $momAttachment = $kickoff['momAttachment'] ?? '';
        $isCompleted = ($kickoff['status'] ?? 'IN_PROGRESS') === 'COMPLETED';
        $approvals = $kickoff['approvals'] ?? [];
        $approvedCount = collect($approvals)->where('isApproved', true)->count();
        $totalCount = count($approvals);
    @endphp

    <div>
        <h1 class="text-[20px] sm:text-[23px] lg:text-[25px] font-display font-extrabold text-nimbus-ink tracking-tight">
            MoM Kickoff dan Status Siap Eksekusi
        </h1>
        <p class="text-[13px] sm:text-[13.5px] text-nimbus-slate leading-relaxed mt-1.5">
            Project Manager melampirkan MoM, mencatat persetujuan seluruh stakeholder, lalu menetapkan kickoff selesai (diteruskan ke E-4).
        </p>
    </div>

    @if ($isCompleted)
        <div class="mt-4 rounded-xl border border-[#a7f3d0] bg-[#f0fdf4] px-4 py-3 text-[12.5px] text-[#047857]">
            <strong>Kickoff ditetapkan selesai.</strong> MoM terlampir, persetujuan seluruh stakeholder tercatat, status siap eksekusi aktif untuk E-4.
        </div>
    @elseif ($hasKickoff)
        <div class="mt-4 rounded-xl border border-[#cfe0ff] bg-[#eef4ff] px-4 py-3 text-[12.5px] text-nimbus-primary">
            Agenda dan materi kickoff tersimpan. Lengkapi lampiran MoM dan persetujuan stakeholder di bawah.
        </div>
    @else
        <div class="mt-4 rounded-xl border border-[#fecaca] bg-[#fee2e2] px-4 py-3 text-[12.5px] text-[#b91c1c]">
            Agenda kickoff belum tersimpan. Isi terlebih dahulu pada halaman <a href="{{ route('projects.kickoff-agenda', $pq) }}" class="underline font-bold">Agenda Kickoff</a>.
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 mt-5 items-stretch">
        <!-- LEFT 5 COLS: LAMPIRAN & STATUS -->
        <section class="lg:col-span-5 bg-white border border-nimbus-border rounded-xl p-5 shadow-card flex flex-col justify-between gap-5">
            <div>
                <h2 class="text-[15px] font-display font-bold text-nimbus-ink">Lampiran MoM</h2>
                <p class="text-[12px] text-nimbus-muted mt-0.5">Unggah dokumen MoM (PDF, DOC/DOCX, atau gambar, maks. 10 MB).</p>
                <input type="hidden" id="momAttachmentExisting" value="{{ $momAttachment }}">
                <input type="file" id="momAttachmentFile" name="momFile" accept=".pdf,.doc,.docx,.png,.jpg,.jpeg" @disabled(! ($canWrite ?? true))
                    class="mt-3 block w-full text-[12.5px] text-nimbus-slate file:mr-3 file:py-2 file:px-3.5 file:rounded-lg file:border-0 file:text-[12px] file:font-semibold file:bg-[#e8f0fe] file:text-nimbus-primary hover:file:bg-[#dbeafe] border border-[#dce4f0] rounded-lg p-1.5 bg-white cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
                <div id="momAttachmentCurrent" class="mt-2.5 text-[12px] text-nimbus-slate bg-[#f8fafc] border border-[#e6ecf5] rounded-lg px-3 py-2 flex items-center justify-between gap-2">
                    @if ($momAttachment !== '')
                        <span>Berkas terlampir: <span id="momAttachmentName" class="font-mono font-semibold text-nimbus-ink">{{ basename($momAttachment) }}</span></span>
                    @else
                        <span id="momAttachmentName">Belum ada berkas MoM terlampir.</span>
                    @endif
                </div>
            </div>

            <div class="border-t border-[#f1f5f9] pt-4">
                <h3 class="text-[13.5px] font-display font-bold text-nimbus-ink mb-2">Status</h3>
                <div class="flex items-center justify-between text-[12.5px] py-1">
                    <span class="text-nimbus-slate">Status kickoff:</span>
                    <span id="momStatusBadge" class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $isCompleted ? 'bg-[#d1fae5] text-[#047857]' : 'bg-[#fef3c7] text-[#b45309]' }}">
                        {{ $isCompleted ? 'Kickoff selesai' : 'Belum selesai' }}
                    </span>
                </div>
                <div class="flex items-center justify-between text-[12.5px] py-1">
                    <span class="text-nimbus-slate">Siap eksekusi (E-4):</span>
                    <span id="execReadyBadge" class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $isCompleted ? 'bg-[#d1fae5] text-[#047857]' : 'bg-[#f1f5f9] text-nimbus-slate' }}">
                        {{ $isCompleted ? 'Siap eksekusi (true)' : 'Belum siap (false)' }}
                    </span>
                </div>
            </div>
        </section>

        <!-- RIGHT 7 COLS: PERSETUJUAN STAKEHOLDER -->
        <section class="lg:col-span-7 bg-white border border-nimbus-border rounded-xl p-5 shadow-card">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-[15px] font-display font-bold text-nimbus-ink">Persetujuan Stakeholder</h2>
                    <p class="text-[12px] text-nimbus-muted mt-0.5">Seluruh stakeholder wajib menyetujui MoM sebelum kickoff ditetapkan selesai.</p>
                </div>
                <span id="approvalProgressLabel" class="font-mono text-[11.5px] font-bold text-nimbus-primary">
                    {{ $approvedCount }} dari {{ $totalCount }} tercatat
                </span>
            </div>

            <div id="stakeholderList" class="mt-4 divide-y divide-[#f1f5f9]">
                @foreach ($approvals as $ap)
                <label class="flex items-center justify-between gap-3 py-3 cursor-pointer">
                    <span class="flex items-center gap-3">
                        <input type="checkbox" class="ap-check w-4 h-4 rounded text-nimbus-primary"
                            data-name="{{ $ap['participantName'] }}"
                            data-role="{{ $ap['participantRole'] }}"
                            @checked($ap['isApproved'])>
                        <span>
                            <span class="block text-[13px] font-semibold text-nimbus-ink">{{ $ap['participantName'] }}</span>
                            <span class="block text-[11px] text-nimbus-muted">{{ $ap['participantRole'] }}</span>
                        </span>
                    </span>
                    <span class="ap-badge px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $ap['isApproved'] ? 'bg-[#d1fae5] text-[#047857]' : 'bg-[#fef3c7] text-[#b45309]' }}">
                        {{ $ap['isApproved'] ? 'Tercatat' : 'Belum' }}
                    </span>
                </label>
                @endforeach
            </div>
        </section>
    </div>

    <p id="momFeedback" class="hidden mt-4 text-[12px] font-semibold px-3 py-2 rounded-lg"></p>

    <section class="bg-white border border-nimbus-border rounded-xl px-5 py-4 mt-5 shadow-card flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <span class="text-[12px] text-nimbus-muted">Hanya PM proyek yang dapat menetapkan kickoff selesai.</span>
        @if ($canWrite ?? true)
        <div class="flex flex-wrap items-center gap-2.5">
            <button type="button" id="btnSaveMomDraft" @disabled(! $hasKickoff || $isCompleted) @if ($isCompleted) hidden @endif
                class="px-4 py-2.5 rounded-lg bg-[#e8f0fe] hover:bg-[#dbeafe] text-nimbus-primary text-[12.5px] font-bold transition-colors disabled:opacity-50 {{ $isCompleted ? 'hidden' : '' }}">
                Simpan Progres MoM
            </button>
            <button type="button" id="btnCompleteKickoff" @disabled(! $hasKickoff)
                class="px-5 py-2.5 rounded-lg bg-nimbus-primary hover:bg-nimbus-primaryHover text-white text-[12.5px] font-bold shadow-xs transition-colors disabled:bg-slate-200 disabled:text-slate-400">
                {{ $isCompleted ? 'Kickoff Sudah Ditetapkan Selesai' : 'Tetapkan Kickoff Selesai' }}
            </button>
        </div>
        @else
        <span class="text-[12px] font-semibold text-amber-800 bg-amber-50 border border-amber-200 px-3 py-1.5 rounded-lg">Mode baca saja</span>
        @endif
    </section>
@endsection

@push('scripts')
<script>
    (function () {
        const PROJECT_ID = @json($state['project']['projectId'] ?? '01924b1e-7f32-7a81-9b12-45e8a1234567');
        const feedback = document.getElementById('momFeedback');
        const progressLabel = document.getElementById('approvalProgressLabel');
        const statusBadge = document.getElementById('momStatusBadge');
        const readyBadge = document.getElementById('execReadyBadge');
        const btnDraft = document.getElementById('btnSaveMomDraft');
        const btnComplete = document.getElementById('btnCompleteKickoff');

        function updateProgress() {
            const checks = document.querySelectorAll('.ap-check');
            let approved = 0;
            checks.forEach((cb) => {
                if (cb.checked) approved++;
                const badge = cb.closest('label')?.querySelector('.ap-badge');
                if (badge) {
                    badge.textContent = cb.checked ? 'Tercatat' : 'Belum';
                    badge.className = cb.checked
                        ? 'ap-badge px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#d1fae5] text-[#047857]'
                        : 'ap-badge px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#fef3c7] text-[#b45309]';
                }
            });
            if (progressLabel) progressLabel.textContent = `${approved} dari ${checks.length} tercatat`;
        }

        document.querySelectorAll('.ap-check').forEach((cb) => cb.addEventListener('change', updateProgress));

        const fileInput = document.getElementById('momAttachmentFile');
        const existingInput = document.getElementById('momAttachmentExisting');
        const currentAttachmentBox = document.getElementById('momAttachmentCurrent');

        function renderAttachmentInfo(label, fileName = null) {
            if (!currentAttachmentBox) return;
            currentAttachmentBox.innerHTML = '';
            if (fileName) {
                const span = document.createElement('span');
                span.textContent = label + ' ';
                const strong = document.createElement('span');
                strong.id = 'momAttachmentName';
                strong.className = 'font-mono font-semibold text-nimbus-ink';
                strong.textContent = fileName;
                span.appendChild(strong);
                currentAttachmentBox.appendChild(span);
            } else {
                const span = document.createElement('span');
                span.id = 'momAttachmentName';
                span.textContent = label;
                currentAttachmentBox.appendChild(span);
            }
        }

        fileInput?.addEventListener('change', () => {
            const file = fileInput.files?.[0];
            if (file) {
                const sizeKb = Math.max(1, Math.round(file.size / 1024));
                renderAttachmentInfo('Berkas siap diunggah:', `${file.name} (${sizeKb} KB)`);
            } else if (existingInput?.value) {
                const base = existingInput.value.split(/[\\/]/).pop();
                renderAttachmentInfo('Berkas terlampir:', base);
            } else {
                renderAttachmentInfo('Belum ada berkas MoM terlampir.');
            }
        });

        async function submitMom(completeKickoff) {
            const approvals = [];
            document.querySelectorAll('.ap-check').forEach((cb) => {
                approvals.push({
                    participantName: cb.getAttribute('data-name'),
                    participantRole: cb.getAttribute('data-role'),
                    isApproved: cb.checked,
                });
            });

            const formData = new FormData();
            if (fileInput?.files?.[0]) {
                formData.append('momFile', fileInput.files[0]);
            }
            formData.append('momAttachment', existingInput?.value || '');
            formData.append('approvals', JSON.stringify(approvals));
            formData.append('completeKickoff', completeKickoff ? '1' : '0');

            if (btnDraft) btnDraft.disabled = true;
            if (btnComplete) btnComplete.disabled = true;

            try {
                const res = await fetch(`/api/v1/projects/${PROJECT_ID}/mom-kickoff`, {
                    method: 'POST',
                    headers: {
                        ...window.e3AuthHeaders(),
                        'Accept': 'application/json',
                    },
                    body: formData,
                });
                const payload = await res.json().catch(() => ({}));
                const msg = res.ok
                    ? (payload.message || 'Tersimpan.')
                    : window.e3ExtractError(payload, 'Gagal menyimpan MoM kickoff.');
                feedback.textContent = msg;
                feedback.className = res.ok
                    ? 'mt-4 text-[12px] font-semibold px-3 py-2 rounded-lg bg-[#d1fae5] text-[#047857]'
                    : 'mt-4 text-[12px] font-semibold px-3 py-2 rounded-lg bg-[#fee2e2] text-[#b91c1c]';

                if (res.ok && payload.kickoff?.momAttachment) {
                    if (existingInput) existingInput.value = payload.kickoff.momAttachment;
                    const base = String(payload.kickoff.momAttachment).split(/[\\/]/).pop();
                    renderAttachmentInfo('Berkas terlampir:', base);
                    if (fileInput) fileInput.value = '';
                }

                if (res.ok && payload.kickoff?.readyForExecution) {
                    statusBadge.textContent = 'Kickoff selesai';
                    statusBadge.className = 'px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#d1fae5] text-[#047857]';
                    readyBadge.textContent = 'Siap eksekusi (true)';
                    readyBadge.className = 'px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#d1fae5] text-[#047857]';
                    btnComplete.textContent = 'Kickoff Sudah Ditetapkan Selesai';
                    if (btnDraft) {
                        btnDraft.classList.add('hidden');
                        btnDraft.hidden = true;
                        btnDraft.disabled = true;
                    }
                }

                await window.e3Alert({
                    type: res.ok ? 'success' : 'error',
                    title: res.ok
                        ? (completeKickoff ? 'Kickoff Ditetapkan Selesai' : 'Progres MoM Tersimpan')
                        : 'Gagal Menyimpan MoM',
                    message: msg,
                });
            } catch (e) {
                feedback.textContent = 'Data belum tersimpan. Coba lagi.';
                feedback.className = 'mt-4 text-[12px] font-semibold px-3 py-2 rounded-lg bg-[#fee2e2] text-[#b91c1c]';
                await window.e3Alert({
                    type: 'error',
                    title: 'Gagal Menghubungi Server',
                    message: 'Data MoM kickoff belum tersimpan. Periksa koneksi lalu coba lagi.',
                });
            } finally {
                if (btnDraft) btnDraft.disabled = false;
                if (btnComplete) btnComplete.disabled = false;
            }
        }

        btnDraft?.addEventListener('click', () => submitMom(false));
        btnComplete?.addEventListener('click', async () => {
            const checks = document.querySelectorAll('.ap-check');
            let approvedCount = 0;
            checks.forEach((cb) => {
                if (cb.checked) approvedCount++;
            });
            const pickedFile = fileInput?.files?.[0]?.name || '';
            const existingFile = existingInput?.value ? String(existingInput.value).split(/[\\/]/).pop() : '';
            const attachmentSummary = pickedFile || existingFile || 'Belum dipilih';

            const confirmed = await window.e3Confirm({
                type: 'info',
                title: 'Tetapkan Kickoff Selesai?',
                message: 'Status kickoff akan diselesaikan dan proyek ditandai siap eksekusi (readyForExecution = true) untuk modul E-4.',
                detail: `Persetujuan: ${approvedCount} dari ${checks.length} stakeholder | Lampiran: ${attachmentSummary}`,
                confirmText: 'Ya, Tetapkan Selesai',
                cancelText: 'Batal',
            });
            if (confirmed) {
                await submitMom(true);
            }
        });
    })();
</script>
@endpush
