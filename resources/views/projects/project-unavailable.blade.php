@extends('layouts.app', ['title' => ($heading ?? 'Proyek Tidak Tersedia').' | PT Anaheim Nimbus Universal'])

@section('content')
    <div class="max-w-2xl mx-auto mt-6">
        <section class="bg-white border border-amber-200 rounded-2xl p-6 sm:p-8 shadow-card">
            <div class="flex items-start gap-4">
                <div class="w-12 h-12 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center shrink-0">
                    <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/>
                        <line x1="12" y1="9" x2="12" y2="13"/>
                        <line x1="12" y1="17" x2="12.01" y2="17"/>
                    </svg>
                </div>
                <div class="flex-1 min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[11px] font-bold">
                            HTTP {{ $httpStatus ?? 422 }}
                        </span>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-slate-100 border border-slate-200 text-nimbus-slate font-mono text-[11px] font-semibold">
                            {{ $badgeCode ?? 'PROJECT_UNAVAILABLE' }}
                        </span>
                    </div>

                    <h1 class="mt-3 text-[19px] sm:text-[21px] font-display font-extrabold text-nimbus-ink tracking-tight">
                        {{ $heading ?? 'Proyek Belum Dapat Dibuka' }}
                    </h1>

                    <p class="mt-2 text-[13.5px] text-nimbus-slate leading-relaxed">
                        {{ $reasonMessage ?? 'Proyek ini belum memenuhi syarat untuk dibuka di modul perencanaan E-3.' }}
                    </p>

                    @if (! empty($projectMeta))
                        <div class="mt-4 rounded-xl bg-[#f8fafc] border border-[#e6ecf5] px-4 py-3 text-[12.5px] space-y-1.5">
                            @if (! empty($projectMeta['projectName']))
                                <div>
                                    <span class="text-nimbus-muted">Nama Proyek:</span>
                                    <span class="font-semibold text-nimbus-ink">{{ $projectMeta['projectName'] }}</span>
                                </div>
                            @endif
                            @if (! empty($projectMeta['projectId']))
                                <div>
                                    <span class="text-nimbus-muted">Project ID:</span>
                                    <span class="font-mono text-nimbus-ink break-all">{{ $projectMeta['projectId'] }}</span>
                                </div>
                            @endif
                            @if (! empty($projectMeta['status']))
                                <div>
                                    <span class="text-nimbus-muted">Status D-1:</span>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-slate-200 text-slate-800 font-mono text-[11px] font-bold">{{ $projectMeta['status'] }}</span>
                                </div>
                            @endif
                        </div>
                    @endif

                    <div class="mt-6 flex flex-wrap items-center gap-3">
                        <a href="{{ $cleanUrl ?? route('projects.initial-analysis') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-nimbus-primary hover:bg-nimbus-primaryHover text-white text-[13px] font-semibold shadow-xs transition-colors">
                            <span>Buka Proyek Default</span>
                        </a>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection
