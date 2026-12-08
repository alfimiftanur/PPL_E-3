@extends('layouts.app', ['title' => 'Format ID Proyek Tidak Valid | PT Anaheim Nimbus Universal'])

@section('content')
    <div class="max-w-2xl mx-auto mt-6">
        <section class="bg-white border border-red-200 rounded-2xl p-6 sm:p-8 shadow-card">
            <div class="flex items-start gap-4">
                <div class="w-12 h-12 rounded-xl bg-red-100 text-red-600 flex items-center justify-center shrink-0">
                    <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/>
                        <line x1="12" y1="9" x2="12" y2="13"/>
                        <line x1="12" y1="17" x2="12.01" y2="17"/>
                    </svg>
                </div>
                <div class="flex-1 min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-red-100 text-red-700 text-[11px] font-bold">
                            HTTP 400
                        </span>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-slate-100 border border-slate-200 text-nimbus-slate font-mono text-[11px] font-semibold">
                            INVALID_PROJECT_ID_FORMAT
                        </span>
                    </div>

                    <h1 class="mt-3 text-[19px] sm:text-[21px] font-display font-extrabold text-nimbus-ink tracking-tight">
                        Format projectId Tidak Valid
                    </h1>

                    <p class="mt-2 text-[13.5px] text-nimbus-slate leading-relaxed">
                        Format <span class="font-mono font-semibold text-nimbus-ink">projectId</span> tidak valid (<span class="font-mono font-semibold text-red-700">INVALID_PROJECT_ID_FORMAT</span>).
                        Parameter <span class="font-mono font-semibold text-nimbus-ink">projectId</span> harus berformat UUID v7 yang sah.
                    </p>

                    <div class="mt-4 rounded-xl bg-[#f8fafc] border border-[#e6ecf5] px-4 py-3 text-[12.5px]">
                        <div class="text-[10.5px] font-bold uppercase tracking-wider text-nimbus-muted">Parameter Diterima</div>
                        <div class="mt-1 font-mono text-red-700 break-all">{{ $invalidProjectId }}</div>
                    </div>

                    <div class="mt-6 flex flex-wrap items-center gap-3">
                        <a href="{{ $cleanUrl }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-nimbus-primary hover:bg-nimbus-primaryHover text-white text-[13px] font-semibold shadow-xs transition-colors">
                            <span>Buka Proyek Default</span>
                        </a>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection
