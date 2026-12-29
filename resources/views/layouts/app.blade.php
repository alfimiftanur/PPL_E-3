<!DOCTYPE html>
<html lang="id" class="h-full antialiased">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'PT Anaheim Nimbus Universal | Nimbus Core ERP' }}</title>

    <!-- Google Fonts: Plus Jakarta Sans, Inter & JetBrains Mono -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">

    <!-- Vite Compiled Global Tailwind CSS & JS -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- Header autentikasi untuk fetch ke API E-3.
         F1_MODE=real: memakai sesi server dan X-CSRF-TOKEN tanpa Bearer token di JavaScript.
         F1_MODE=mock: memakai token tiruan seperti sebelumnya. -->
    <script>
        window.E3_AUTH = {
            csrf: @json(csrf_token()),
            mockToken: @json(config('services.f1.mode') === 'real' ? null : config('services.auth.mock_token')),
        };
        window.e3AuthHeaders = function () {
            const headers = { 'X-CSRF-TOKEN': window.E3_AUTH.csrf };
            if (window.E3_AUTH.mockToken) {
                headers['Authorization'] = 'Bearer ' + window.E3_AUTH.mockToken;
            }
            return headers;
        };
    </script>
</head>
<body class="min-h-screen flex bg-nimbus-bg text-nimbus-ink font-sans selection:bg-nimbus-primary selection:text-white overflow-x-hidden">

    <!-- MOBILE/TABLET SIDEBAR BACKDROP -->
    <div id="sidebarBackdrop" class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs z-40 hidden lg:hidden transition-opacity"></div>

    <!-- LEFT SIDEBAR (Drawer on Mobile/Tablet, Sticky on Desktop) -->
    <aside id="appSidebar" class="w-[260px] shrink-0 bg-white border-r border-nimbus-border flex flex-col justify-between fixed inset-y-0 left-0 z-50 -translate-x-full lg:translate-x-0 lg:sticky lg:top-0 h-screen overflow-y-auto select-none transition-transform duration-200 ease-in-out">
        <div>
            <!-- Brand Header -->
            <div class="h-[64px] px-5 flex items-center justify-between gap-3 border-b border-nimbus-border">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-8 h-8 rounded-lg bg-nimbus-primary text-white font-display font-bold text-sm flex items-center justify-center shadow-xs shrink-0">
                        N
                    </div>
                    <div class="leading-tight truncate">
                        <div class="text-[13px] font-display font-bold text-nimbus-ink tracking-tight truncate">PT Anaheim Nimbus Universal</div>
                        <div class="text-[10px] font-semibold tracking-[0.08em] text-nimbus-muted uppercase mt-0.5">NIMBUS CORE ERP</div>
                    </div>
                </div>

                <!-- Close Sidebar Button (Mobile/Tablet Only) -->
                <button type="button" id="btnCloseSidebar" class="lg:hidden p-1.5 rounded-lg text-nimbus-slate hover:bg-slate-100 transition-colors" aria-label="Tutup Menu">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="18" y1="6" x2="6" y2="18"/>
                        <line x1="6" y1="6" x2="18" y2="18"/>
                    </svg>
                </button>
            </div>

            <!-- Group Label -->
            <div class="px-5 py-3.5 border-b border-nimbus-border">
                <span class="text-[10.5px] font-bold tracking-[0.07em] text-nimbus-muted uppercase">MODUL MANAJEMEN PROYEK</span>
            </div>

            <!-- Navigation Items -->
            @php
                $sidebarRole = (string) request()->attributes->get('actor_role', config('services.auth.mock_role', 'PM'));
                $allPermissions = config('e3_access.permissions', []);
                $canMenu = fn (string $perm) => in_array($sidebarRole, $allPermissions[$perm] ?? [], true);
            @endphp
            <nav class="p-3 space-y-1">
                @if($canMenu('plan.read'))
                <!-- Initial Analysis -->
                @php $isInitialAnalysis = ($activeMenu ?? '') === 'initial-analysis'; @endphp
                <a href="{{ route('projects.initial-analysis', $pq) }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-[13px] transition-colors {{ $isInitialAnalysis ? 'bg-nimbus-primary text-white font-semibold shadow-xs' : 'font-medium text-[#334155] hover:bg-slate-100/80' }}">
                    <svg class="w-4 h-4 {{ $isInitialAnalysis ? 'text-white' : 'text-[#475569]' }} shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="4" y="3" width="16" height="18" rx="2"/>
                        <path d="M8 14v3"/>
                        <path d="M12 11v6"/>
                        <path d="M16 8v9"/>
                    </svg>
                    <span>Analisis Awal</span>
                </a>

                <!-- Baseline Setup -->
                @php $isBaselineSetup = ($activeMenu ?? '') === 'baseline-setup'; @endphp
                <a href="{{ route('projects.baseline-setup', $pq) }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-[13px] transition-colors {{ $isBaselineSetup ? 'bg-nimbus-primary text-white font-semibold shadow-xs' : 'font-medium text-[#334155] hover:bg-slate-100/80' }}">
                    <svg class="w-4 h-4 {{ $isBaselineSetup ? 'text-white' : 'text-[#475569]' }} shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="4" y="3" width="16" height="18" rx="2"/>
                        <path d="m9 12 2 2 4-4"/>
                    </svg>
                    <span>Penyusunan Baseline</span>
                </a>

                <!-- Planned Date & Project Plan -->
                @php $isPlannedDate = ($activeMenu ?? '') === 'planned-date'; @endphp
                <a href="{{ route('projects.planned-date', $pq) }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-[13px] transition-colors {{ $isPlannedDate ? 'bg-nimbus-primary text-white font-semibold shadow-xs' : 'font-medium text-[#334155] hover:bg-slate-100/80' }}">
                    <svg class="w-4 h-4 {{ $isPlannedDate ? 'text-white' : 'text-[#475569]' }} shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
                        <line x1="16" y1="2" x2="16" y2="6"/>
                        <line x1="8" y1="2" x2="8" y2="6"/>
                        <line x1="3" y1="10" x2="21" y2="10"/>
                        <path d="m9 16 2 2 4-4"/>
                    </svg>
                    <span>Tanggal Rencana</span>
                </a>

                <!-- Baseline Review & Approval -->
                @php $isBaselineReview = ($activeMenu ?? '') === 'baseline-review'; @endphp
                <a href="{{ route('projects.baseline-review', $pq) }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-[13px] transition-colors {{ $isBaselineReview ? 'bg-nimbus-primary text-white font-semibold shadow-xs' : 'font-medium text-[#334155] hover:bg-slate-100/80' }}">
                    <svg class="w-4 h-4 {{ $isBaselineReview ? 'text-white' : 'text-[#475569]' }} shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 22c5.523 0 10-4.477 10-10S17.523 2 12 2 2 6.477 2 12s4.477 10 10 10z"/>
                        <path d="m9 12 2 2 4-4"/>
                    </svg>
                    <span>Tinjau &amp; Persetujuan</span>
                </a>
                @endif

                @if($canMenu('estimate.read'))
                <!-- Technical Plan -->
                @php $isTechnicalPlan = ($activeMenu ?? '') === 'technical-plan'; @endphp
                <a href="{{ route('projects.technical-plan', $pq) }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-[13px] transition-colors {{ $isTechnicalPlan ? 'bg-nimbus-primary text-white font-semibold shadow-xs' : 'font-medium text-[#334155] hover:bg-slate-100/80' }}">
                    <svg class="w-4 h-4 {{ $isTechnicalPlan ? 'text-white' : 'text-[#475569]' }} shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"/>
                        <polyline points="12 6 12 12 16 14"/>
                    </svg>
                    <span>Technical Plan</span>
                </a>
                @endif

                @if($canMenu('resource.read'))
                <!-- Resource Matrix -->
                @php $isResourceMatrix = ($activeMenu ?? '') === 'resource-matrix'; @endphp
                <a href="{{ route('projects.resource-matrix', $pq) }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-[13px] transition-colors {{ $isResourceMatrix ? 'bg-nimbus-primary text-white font-semibold shadow-xs' : 'font-medium text-[#334155] hover:bg-slate-100/80' }}">
                    <svg class="w-4 h-4 {{ $isResourceMatrix ? 'text-white' : 'text-[#475569]' }} shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                        <circle cx="9" cy="7" r="4"/>
                        <path d="M22 21v-2a4 4 0 0 0-3-3.87"/>
                        <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                    </svg>
                    <span>Resource Matrix</span>
                </a>
                @endif

                @if($canMenu('raci.read'))
                <!-- Matriks RACI -->
                @php $isRaciMatrix = ($activeMenu ?? '') === 'raci-matrix'; @endphp
                <a href="{{ route('projects.raci-matrix', $pq) }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-[13px] transition-colors {{ $isRaciMatrix ? 'bg-nimbus-primary text-white font-semibold shadow-xs' : 'font-medium text-[#334155] hover:bg-slate-100/80' }}">
                    <svg class="w-4 h-4 {{ $isRaciMatrix ? 'text-white' : 'text-[#475569]' }} shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="3" width="18" height="18" rx="2"/>
                        <line x1="3" y1="9" x2="21" y2="9"/>
                        <line x1="9" y1="21" x2="9" y2="9"/>
                    </svg>
                    <span>Matriks RACI</span>
                </a>
                @endif

                @if($canMenu('kickoff.read'))
                <!-- Agenda Kickoff -->
                @php $isKickoffAgenda = ($activeMenu ?? '') === 'kickoff-agenda'; @endphp
                <a href="{{ route('projects.kickoff-agenda', $pq) }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-[13px] transition-colors {{ $isKickoffAgenda ? 'bg-nimbus-primary text-white font-semibold shadow-xs' : 'font-medium text-[#334155] hover:bg-slate-100/80' }}">
                    <svg class="w-4 h-4 {{ $isKickoffAgenda ? 'text-white' : 'text-[#475569]' }} shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                        <polyline points="14 2 14 8 20 8"/>
                        <line x1="8" y1="13" x2="16" y2="13"/>
                        <line x1="8" y1="17" x2="13" y2="17"/>
                    </svg>
                    <span>Agenda Kickoff</span>
                </a>
                @endif

                @if($canMenu('mom.read'))
                <!-- MoM Kickoff -->
                @php $isMomKickoff = ($activeMenu ?? '') === 'mom-kickoff'; @endphp
                <a href="{{ route('projects.mom-kickoff', $pq) }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-[13px] transition-colors {{ $isMomKickoff ? 'bg-nimbus-primary text-white font-semibold shadow-xs' : 'font-medium text-[#334155] hover:bg-slate-100/80' }}">
                    <svg class="w-4 h-4 {{ $isMomKickoff ? 'text-white' : 'text-[#475569]' }} shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M9 11l3 3L22 4"/>
                        <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>
                    </svg>
                    <span>MoM Kickoff</span>
                </a>
                @endif

                @if($canMenu('plan.read'))
                <!-- Ringkasan Data -->
                @php $isOverview = ($activeMenu ?? '') === 'overview'; @endphp
                <a href="{{ route('projects.overview', $pq) }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-[13px] transition-colors {{ $isOverview ? 'bg-nimbus-primary text-white font-semibold shadow-xs' : 'font-medium text-[#334155] hover:bg-slate-100/80' }}">
                    <svg class="w-4 h-4 {{ $isOverview ? 'text-white' : 'text-[#475569]' }} shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M8 6h13"/>
                        <path d="M8 12h13"/>
                        <path d="M8 18h13"/>
                        <path d="M3 6h.01"/>
                        <path d="M3 12h.01"/>
                        <path d="M3 18h.01"/>
                    </svg>
                    <span>Ringkasan Data</span>
                </a>
                @endif

                @if($canMenu('audit.read'))
                <!-- Log Audit -->
                @php $isAuditLog = ($activeMenu ?? '') === 'audit-log'; @endphp
                <a href="{{ route('projects.audit-log', $pq) }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-[13px] transition-colors {{ $isAuditLog ? 'bg-nimbus-primary text-white font-semibold shadow-xs' : 'font-medium text-[#334155] hover:bg-slate-100/80' }}">
                    <svg class="w-4 h-4 {{ $isAuditLog ? 'text-white' : 'text-[#475569]' }} shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 8v4l3 3"/>
                        <circle cx="12" cy="12" r="9"/>
                    </svg>
                    <span>Log Audit</span>
                </a>
                @endif
            </nav>
        </div>

        <!-- Bottom Sidebar Divider Area -->
        <div class="h-14 border-t border-nimbus-border"></div>
    </aside>

    <!-- MAIN CONTENT WRAPPER -->
    <div class="flex-1 flex flex-col min-w-0">
        <!-- TOPBAR -->
        <header class="h-[64px] bg-white border-b border-nimbus-border px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-3 shrink-0 sticky top-0 z-20">
            <!-- Left: Hamburger (Mobile/Tablet) + Breadcrumb -->
            <div class="flex items-center gap-2 sm:gap-2.5 text-[13px] min-w-0">
                <button type="button" id="btnOpenSidebar" class="lg:hidden p-2 -ml-1 rounded-lg text-nimbus-ink hover:bg-slate-100 transition-colors shrink-0" aria-label="Buka Menu">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="3" y1="6" x2="21" y2="6"/>
                        <line x1="3" y1="12" x2="21" y2="12"/>
                        <line x1="3" y1="18" x2="21" y2="18"/>
                    </svg>
                </button>

                <span class="hidden sm:inline-flex items-center gap-2 text-[#475569] font-medium shrink-0">
                    <svg class="w-4 h-4 text-[#64748b]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="3" width="18" height="18" rx="2"/>
                        <path d="M9 9h6v6H9z"/>
                    </svg>
                    <span>Perencanaan Proyek (E-3)</span>
                </span>

                <span class="hidden sm:inline text-slate-400 font-normal px-0.5">/</span>

                <span class="inline-flex items-center px-2.5 sm:px-3 py-1 rounded-full bg-nimbus-primary text-white text-[11.5px] sm:text-[12px] font-semibold tracking-tight truncate">
                    {{ $breadcrumb ?? 'Analisis Awal' }}
                </span>

                @isset($state['project']['projectName'])
                    @if($canMenu('plan.read'))
                        <div class="relative hidden md:block" id="projectSwitcherWrap">
                            <button type="button" id="btnProjectSwitcher"
                                    aria-haspopup="listbox" aria-expanded="false"
                                    title="{{ $state['project']['projectId'] }}"
                                    class="inline-flex items-center gap-1.5 max-w-[280px] px-2.5 py-1 rounded-lg border border-transparent hover:border-nimbus-border hover:bg-slate-50 text-[12.5px] font-medium text-[#334155] transition-colors">
                                <span class="truncate">{{ $state['project']['projectName'] }}</span>
                                <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="6 9 12 15 18 9"/>
                                </svg>
                            </button>

                            <div id="projectSwitcherPanel" hidden
                                 class="hidden absolute left-0 mt-2 w-[360px] max-w-[90vw] rounded-xl bg-white border border-nimbus-border shadow-[0_16px_40px_-10px_rgba(15,23,42,0.18)] z-50 overflow-hidden">
                                <div class="p-3 border-b border-nimbus-border bg-[#f8fafc]">
                                    <div class="flex items-center justify-between gap-2 mb-2">
                                        <span class="text-[11px] font-bold tracking-wider uppercase text-nimbus-muted">Pilih Proyek</span>
                                        <span id="projectSwitcherSource" class="font-mono text-[10.5px] font-semibold px-2 py-0.5 rounded-full bg-slate-200/70 text-slate-700">memuat...</span>
                                    </div>
                                    <input type="search" id="projectSwitcherSearch" placeholder="Cari nama proyek atau klien..."
                                           class="w-full rounded-lg border border-[#dce4f0] bg-white px-3 py-1.5 text-[12.5px] text-nimbus-ink focus:outline-none focus:border-nimbus-primary" />
                                    <p id="projectSwitcherWarning" class="hidden mt-2 text-[11px] text-amber-800 bg-amber-50 border border-amber-200 rounded-md px-2 py-1"></p>
                                </div>
                                <div id="projectSwitcherList" role="listbox" class="max-h-[300px] overflow-y-auto divide-y divide-[#f1f5f9]">
                                    <div class="px-4 py-5 text-center text-[12px] text-nimbus-muted">Buka dropdown untuk memuat daftar proyek.</div>
                                </div>
                            </div>
                        </div>
                    @else
                        <span class="hidden md:inline truncate max-w-[260px] text-[12.5px] text-[#475569]"
                              title="{{ $state['project']['projectId'] }}">
                            {{ $state['project']['projectName'] }}
                        </span>
                    @endif
                @endisset
            </div>

            <!-- Right User Profile -->
            @php($f1User = session('f1'))
            @if ($f1User)
                <!-- Login lewat form E-3 (F1_MODE=real): identitas dari JWT F-1 -->
                <div class="flex items-center gap-2.5 sm:gap-3 shrink-0">
                    <div class="hidden sm:block text-right leading-tight">
                        <div class="text-[13px] font-bold text-nimbus-ink truncate max-w-[200px]">{{ $f1User['name'] ?: $f1User['accountId'] }}</div>
                        <div class="text-[11px] font-semibold text-[#059669]">{{ $f1User['roleCode'] }}</div>
                    </div>
                    <div class="w-9 h-9 rounded-full bg-nimbus-primary text-white font-display font-bold text-xs flex items-center justify-center ring-2 ring-[#dbeafe]">
                        {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($f1User['name'] ?: $f1User['roleCode'], 0, 2)) }}
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="px-3 py-1.5 rounded-lg border border-nimbus-border text-[12px] font-semibold text-nimbus-slate hover:bg-slate-100 transition-colors">Keluar</button>
                    </form>
                </div>
            @else
                <div class="flex items-center gap-2.5 sm:gap-3 shrink-0">
                    <div class="hidden sm:block text-right leading-tight">
                        <div class="inline-flex items-center gap-1.5 text-[13px] font-bold text-nimbus-ink">
                            <span>Project Manager</span>
                            <svg class="w-4 h-4 text-nimbus-primary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                                <path d="m9 12 2 2 4-4"/>
                            </svg>
                        </div>
                        <div class="text-[11px] font-semibold text-[#059669]">Project Manager</div>
                    </div>
                    <div class="w-9 h-9 rounded-full bg-nimbus-primary text-white font-display font-bold text-xs flex items-center justify-center ring-2 ring-[#dbeafe]">
                        PM
                    </div>
                </div>
            @endif
        </header>

        <!-- PAGE CONTENT -->
        <main class="flex-1 px-4 py-5 sm:px-6 sm:py-6 lg:px-8 lg:py-7 w-full">
            @yield('content')
        </main>
    </div>

    <!-- GLOBAL CENTERED MODAL (ALERT & CONFIRMATION) -->
    <div id="e3ModalBackdrop" hidden class="fixed inset-0 z-[100] hidden items-center justify-center bg-slate-900/50 backdrop-blur-[2px] p-4" role="dialog" aria-modal="true" aria-labelledby="e3ModalTitle" aria-describedby="e3ModalMessage">
        <div id="e3ModalCard" class="relative w-full max-w-[420px] rounded-2xl bg-white border border-[#e2e8f0] shadow-[0_20px_50px_-12px_rgba(15,23,42,0.22)] overflow-hidden transition-all duration-150">
            <div id="e3ModalAccentBar" class="h-1 w-full bg-nimbus-primary"></div>
            <button type="button" id="e3ModalCloseBtn" aria-label="Tutup" class="absolute top-3.5 right-3.5 w-8 h-8 rounded-lg inline-flex items-center justify-center text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition-colors">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="18" y1="6" x2="6" y2="18"/>
                    <line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
            </button>
            <div class="px-6 pt-7 pb-6 text-center">
                <div id="e3ModalIconWrap" class="mx-auto w-12 h-12 rounded-full flex items-center justify-center ring-8 bg-[#e8f0fe] text-nimbus-primary ring-[#f4f8ff]"></div>
                <div>
                    <span id="e3ModalBadge" class="mt-4 inline-flex items-center px-2.5 py-0.5 rounded-full text-[10.5px] font-bold tracking-wider uppercase border bg-[#eef4ff] text-nimbus-primary border-[#cfe0ff]">Informasi</span>
                </div>
                <h3 id="e3ModalTitle" class="mt-2.5 text-[16.5px] font-display font-bold text-nimbus-ink tracking-tight leading-snug"></h3>
                <p id="e3ModalMessage" class="mt-1.5 text-[13px] text-nimbus-slate leading-relaxed whitespace-pre-line"></p>
                <div id="e3ModalMeta" hidden class="hidden mt-4 rounded-xl bg-[#f8fafc] border border-[#e6ecf5] px-3.5 py-2.5 text-[11.5px] font-mono text-nimbus-ink leading-relaxed break-words"></div>
            </div>
            <div class="px-6 py-4 bg-[#f8fafc] border-t border-[#eef2f7] flex flex-col-reverse sm:flex-row items-stretch sm:items-center gap-2.5">
                <button type="button" id="e3ModalCancelBtn" hidden class="hidden flex-1 justify-center items-center px-4 py-2.5 rounded-xl border border-[#dce4f0] bg-white hover:bg-slate-50 text-nimbus-ink text-[13px] font-semibold shadow-xs transition-colors">Batal</button>
                <a id="e3ModalActionLink" href="#" hidden class="hidden flex-1 justify-center items-center px-4 py-2.5 rounded-xl bg-red-600 hover:bg-red-700 text-white text-[13px] font-bold shadow-xs transition-colors"></a>
                <button type="button" id="e3ModalConfirmBtn" class="flex-1 justify-center inline-flex items-center px-5 py-2.5 rounded-xl bg-nimbus-primary hover:bg-nimbus-primaryHover text-white text-[13px] font-bold shadow-xs transition-colors">OK</button>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const btnSwitcher = document.getElementById('btnProjectSwitcher');
            const panel = document.getElementById('projectSwitcherPanel');
            const wrap = document.getElementById('projectSwitcherWrap');
            const searchInput = document.getElementById('projectSwitcherSearch');
            const sourceBadge = document.getElementById('projectSwitcherSource');
            const warningEl = document.getElementById('projectSwitcherWarning');
            const listEl = document.getElementById('projectSwitcherList');
            const currentProjectId = @json($state['project']['projectId'] ?? '');
            const optionsUrl = @json(route('projects.options'));
            let searchTimer = null;

            function escapeHtml(text) {
                const div = document.createElement('div');
                div.textContent = text == null ? '' : String(text);
                return div.innerHTML;
            }

            async function loadOptions(query) {
                if (!listEl) return;
                listEl.innerHTML = '<div class="px-4 py-5 text-center text-[12px] text-nimbus-muted">Memuat daftar proyek...</div>';
                try {
                    const url = new URL(optionsUrl, window.location.origin);
                    if (query && query.trim() !== '') {
                        url.searchParams.set('q', query.trim());
                    }
                    const res = await fetch(url.toString(), {
                        headers: { 'Accept': 'application/json' },
                    });
                    const payload = await res.json().catch(() => ({}));
                    if (sourceBadge) {
                        sourceBadge.textContent = payload.sourceLabel || 'data lokal';
                        sourceBadge.className = 'font-mono text-[10.5px] font-semibold px-2 py-0.5 rounded-full ' + (
                            payload.source === 'd1' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'
                        );
                    }
                    if (warningEl) {
                        if (payload.warning) {
                            warningEl.textContent = payload.warning;
                            warningEl.classList.remove('hidden');
                        } else {
                            warningEl.classList.add('hidden');
                        }
                    }

                    const options = Array.isArray(payload.options) ? payload.options : [];
                    if (options.length === 0) {
                        listEl.innerHTML = '<div class="px-4 py-5 text-center text-[12px] text-nimbus-muted">Tidak ada proyek ditemukan.</div>';
                        return;
                    }

                    listEl.innerHTML = options.map((opt) => {
                        const isActive = opt.projectId === currentProjectId;
                        const disabledAttr = opt.selectable ? '' : 'disabled';
                        const rowClass = opt.selectable
                            ? (isActive ? 'bg-[#eef4ff]' : 'hover:bg-slate-50 cursor-pointer')
                            : 'bg-slate-50/70 opacity-60 cursor-not-allowed';
                        const statusClass = opt.selectable
                            ? 'bg-emerald-100 text-emerald-800'
                            : 'bg-amber-100 text-amber-800';
                        const mineBadge = opt.isMine
                            ? '<span class="px-1.5 py-0.5 rounded bg-blue-100 text-blue-800 text-[10px] font-bold">Proyek Saya</span>'
                            : '';
                        return `
                            <button type="button" data-project-id="${escapeHtml(opt.projectId)}" ${disabledAttr}
                                class="w-full text-left px-3.5 py-2.5 transition-colors ${rowClass}">
                                <div class="flex items-start justify-between gap-2">
                                    <span class="text-[12.5px] font-semibold text-nimbus-ink leading-snug">${escapeHtml(opt.projectName)}</span>
                                    <span class="shrink-0 font-mono text-[10px] font-bold px-2 py-0.5 rounded-full ${statusClass}">${escapeHtml(opt.status)}</span>
                                </div>
                                <div class="mt-1 flex items-center gap-2 text-[11.5px] text-nimbus-muted">
                                    <span class="truncate">${escapeHtml(opt.clientName)}</span>
                                    ${mineBadge}
                                </div>
                            </button>
                        `;
                    }).join('');
                } catch (err) {
                    listEl.innerHTML = '<div class="px-4 py-5 text-center text-[12px] text-red-700">Gagal memuat daftar proyek.</div>';
                }
            }

            function closePanel() {
                if (!panel || !btnSwitcher) return;
                panel.hidden = true;
                panel.classList.add('hidden');
                btnSwitcher.setAttribute('aria-expanded', 'false');
            }

            btnSwitcher?.addEventListener('click', () => {
                if (!panel) return;
                const willOpen = panel.classList.contains('hidden');
                if (willOpen) {
                    panel.hidden = false;
                    panel.classList.remove('hidden');
                    btnSwitcher.setAttribute('aria-expanded', 'true');
                    loadOptions(searchInput?.value || '');
                    setTimeout(() => searchInput?.focus(), 0);
                } else {
                    closePanel();
                }
            });

            listEl?.addEventListener('click', (e) => {
                const btn = e.target.closest('button[data-project-id]');
                if (!btn || btn.disabled) return;
                const nextId = btn.getAttribute('data-project-id');
                if (!nextId) return;
                const url = new URL(window.location.href);
                url.searchParams.set('projectId', nextId);
                window.location.href = url.toString();
            });

            searchInput?.addEventListener('input', () => {
                clearTimeout(searchTimer);
                searchTimer = setTimeout(() => loadOptions(searchInput.value), 250);
            });

            document.addEventListener('click', (e) => {
                if (wrap && !wrap.contains(e.target)) {
                    closePanel();
                }
            });

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    closePanel();
                }
            });
        })();

        (function () {
            const sidebar = document.getElementById('appSidebar');
            const backdrop = document.getElementById('sidebarBackdrop');
            const btnOpen = document.getElementById('btnOpenSidebar');
            const btnClose = document.getElementById('btnCloseSidebar');

            function openSidebar() {
                sidebar?.classList.remove('-translate-x-full');
                backdrop?.classList.remove('hidden');
            }

            function closeSidebar() {
                sidebar?.classList.add('-translate-x-full');
                backdrop?.classList.add('hidden');
            }

            btnOpen?.addEventListener('click', openSidebar);
            btnClose?.addEventListener('click', closeSidebar);
            backdrop?.addEventListener('click', closeSidebar);
        })();

        (function () {
            const modalBackdrop = document.getElementById('e3ModalBackdrop');
            const accentBar = document.getElementById('e3ModalAccentBar');
            const closeBtn = document.getElementById('e3ModalCloseBtn');
            const iconWrap = document.getElementById('e3ModalIconWrap');
            const badgeEl = document.getElementById('e3ModalBadge');
            const titleEl = document.getElementById('e3ModalTitle');
            const messageEl = document.getElementById('e3ModalMessage');
            const metaEl = document.getElementById('e3ModalMeta');
            const cancelBtn = document.getElementById('e3ModalCancelBtn');
            const actionLink = document.getElementById('e3ModalActionLink');
            const confirmBtn = document.getElementById('e3ModalConfirmBtn');

            const ICON_SVGS = {
                success: '<svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>',
                error: '<svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>',
                warning: '<svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>',
                info: '<svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>',
            };

            const ACCENT_CLASSES = {
                success: 'h-1 w-full bg-emerald-500',
                error: 'h-1 w-full bg-red-500',
                warning: 'h-1 w-full bg-amber-500',
                info: 'h-1 w-full bg-nimbus-primary',
            };

            const ICON_WRAP_CLASSES = {
                success: 'mx-auto w-12 h-12 rounded-full flex items-center justify-center ring-8 bg-emerald-100 text-emerald-600 ring-emerald-50',
                error: 'mx-auto w-12 h-12 rounded-full flex items-center justify-center ring-8 bg-red-100 text-red-600 ring-red-50',
                warning: 'mx-auto w-12 h-12 rounded-full flex items-center justify-center ring-8 bg-amber-100 text-amber-600 ring-amber-50',
                info: 'mx-auto w-12 h-12 rounded-full flex items-center justify-center ring-8 bg-[#e8f0fe] text-nimbus-primary ring-[#f4f8ff]',
            };

            const BADGE_CLASSES = {
                success: 'mt-4 inline-flex items-center px-2.5 py-0.5 rounded-full text-[10.5px] font-bold tracking-wider uppercase border bg-emerald-50 text-emerald-700 border-emerald-200',
                error: 'mt-4 inline-flex items-center px-2.5 py-0.5 rounded-full text-[10.5px] font-bold tracking-wider uppercase border bg-red-50 text-red-700 border-red-200',
                warning: 'mt-4 inline-flex items-center px-2.5 py-0.5 rounded-full text-[10.5px] font-bold tracking-wider uppercase border bg-amber-50 text-amber-700 border-amber-200',
                info: 'mt-4 inline-flex items-center px-2.5 py-0.5 rounded-full text-[10.5px] font-bold tracking-wider uppercase border bg-[#eef4ff] text-nimbus-primary border-[#cfe0ff]',
            };

            const BADGE_LABELS = {
                success: 'Berhasil',
                error: 'Gagal',
                warning: 'Peringatan',
                info: 'Informasi',
            };

            const CONFIRM_BTN_CLASSES = {
                success: 'flex-1 justify-center inline-flex items-center px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-[13px] font-bold shadow-xs transition-colors',
                error: 'flex-1 justify-center inline-flex items-center px-5 py-2.5 rounded-xl bg-red-600 hover:bg-red-700 text-white text-[13px] font-bold shadow-xs transition-colors',
                warning: 'flex-1 justify-center inline-flex items-center px-5 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-[13px] font-bold shadow-xs transition-colors',
                info: 'flex-1 justify-center inline-flex items-center px-5 py-2.5 rounded-xl bg-nimbus-primary hover:bg-nimbus-primaryHover text-white text-[13px] font-bold shadow-xs transition-colors',
                secondary: 'flex-1 justify-center inline-flex items-center px-4 py-2.5 rounded-xl border border-[#dce4f0] bg-white hover:bg-slate-50 text-nimbus-ink text-[13px] font-semibold shadow-xs transition-colors',
            };

            function setVisible(el, show, displayClass = 'inline-flex') {
                if (!el) return;
                if (show) {
                    el.hidden = false;
                    el.classList.remove('hidden');
                    if (displayClass) el.classList.add(displayClass);
                } else {
                    el.hidden = true;
                    if (displayClass) el.classList.remove(displayClass);
                    el.classList.add('hidden');
                }
            }

            let activeResolver = null;
            let activeMode = 'alert';

            function closeModal(result) {
                if (!modalBackdrop) return;
                setVisible(modalBackdrop, false, 'flex');
                const resolver = activeResolver;
                activeResolver = null;
                if (typeof resolver === 'function') {
                    resolver(result);
                }
            }

            confirmBtn?.addEventListener('click', () => {
                closeModal(activeMode === 'confirm' ? true : undefined);
            });

            cancelBtn?.addEventListener('click', () => {
                closeModal(activeMode === 'confirm' ? false : undefined);
            });

            closeBtn?.addEventListener('click', () => {
                closeModal(activeMode === 'confirm' ? false : undefined);
            });

            modalBackdrop?.addEventListener('click', (e) => {
                if (e.target === modalBackdrop) {
                    closeModal(activeMode === 'confirm' ? false : undefined);
                }
            });

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && modalBackdrop && !modalBackdrop.classList.contains('hidden')) {
                    closeModal(activeMode === 'confirm' ? false : undefined);
                }
            });

            function openModal({ mode, type, title, message, detail, confirmText, cancelText, danger, actionUrl, actionLabel }) {
                if (!modalBackdrop) {
                    return Promise.resolve(mode === 'confirm' ? true : undefined);
                }

                if (typeof activeResolver === 'function') {
                    const prevResolver = activeResolver;
                    const prevMode = activeMode;
                    activeResolver = null;
                    prevResolver(prevMode === 'confirm' ? false : undefined);
                }

                activeMode = mode;
                const resolvedType = ICON_SVGS[type] ? type : 'info';

                if (accentBar) {
                    accentBar.className = ACCENT_CLASSES[resolvedType];
                }
                if (iconWrap) {
                    iconWrap.className = ICON_WRAP_CLASSES[resolvedType];
                    iconWrap.innerHTML = ICON_SVGS[resolvedType];
                }
                if (badgeEl) {
                    badgeEl.className = BADGE_CLASSES[resolvedType];
                    badgeEl.textContent = mode === 'confirm' ? 'Konfirmasi' : BADGE_LABELS[resolvedType];
                }
                if (titleEl) {
                    titleEl.textContent = title || (mode === 'confirm' ? 'Konfirmasi Tindakan' : 'Informasi');
                }
                if (messageEl) {
                    messageEl.textContent = message || '';
                }
                if (metaEl) {
                    metaEl.textContent = detail || '';
                    setVisible(metaEl, Boolean(detail), 'block');
                }
                const hasActionLink = Boolean(actionUrl && actionLabel);
                if (actionLink) {
                    actionLink.href = hasActionLink ? actionUrl : '#';
                    actionLink.textContent = hasActionLink ? actionLabel : '';
                    setVisible(actionLink, hasActionLink, 'inline-flex');
                }
                if (cancelBtn) {
                    cancelBtn.textContent = cancelText || 'Batal';
                    setVisible(cancelBtn, mode === 'confirm', 'inline-flex');
                }
                if (confirmBtn) {
                    const baseConfirmText = confirmText || (mode === 'confirm' ? 'Lanjutkan' : 'OK');
                    if (mode === 'confirm') {
                        confirmBtn.textContent = baseConfirmText;
                        confirmBtn.className = danger ? CONFIRM_BTN_CLASSES.error : CONFIRM_BTN_CLASSES.info;
                    } else if (hasActionLink) {
                        confirmBtn.textContent = baseConfirmText === 'OK' ? 'Tutup' : baseConfirmText;
                        confirmBtn.className = CONFIRM_BTN_CLASSES.secondary;
                    } else {
                        confirmBtn.textContent = baseConfirmText;
                        confirmBtn.className = CONFIRM_BTN_CLASSES[resolvedType];
                    }
                }

                setVisible(modalBackdrop, true, 'flex');
                setTimeout(() => confirmBtn?.focus(), 0);

                return new Promise((resolve) => {
                    activeResolver = resolve;
                });
            }

            window.e3ExtractError = function (payload, fallbackMessage = 'Terjadi kesalahan. Coba lagi.') {
                if (payload && payload.errors && typeof payload.errors === 'object') {
                    const vals = Object.values(payload.errors);
                    if (vals.length > 0) {
                        const first = vals[0];
                        if (typeof first === 'string' && first.trim() !== '') {
                            return first;
                        }
                        if (Array.isArray(first) && typeof first[0] === 'string' && first[0].trim() !== '') {
                            return first[0];
                        }
                    }
                }
                if (payload && typeof payload.message === 'string' && payload.message.trim() !== '') {
                    return payload.message;
                }
                return fallbackMessage;
            };

            window.e3Alert = function (options = {}) {
                return openModal({
                    mode: 'alert',
                    type: options.type || 'info',
                    title: options.title || 'Informasi',
                    message: options.message || '',
                    detail: options.detail || '',
                    confirmText: options.confirmText || 'OK',
                    actionUrl: options.actionUrl || null,
                    actionLabel: options.actionLabel || null,
                });
            };

            window.e3Confirm = function (options = {}) {
                return openModal({
                    mode: 'confirm',
                    type: options.type || 'warning',
                    title: options.title || 'Konfirmasi Tindakan',
                    message: options.message || '',
                    detail: options.detail || '',
                    confirmText: options.confirmText || 'Lanjutkan',
                    cancelText: options.cancelText || 'Batal',
                    danger: Boolean(options.danger),
                });
            };
        })();
    </script>

    @stack('scripts')
</body>
</html>
