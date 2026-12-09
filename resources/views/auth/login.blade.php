<!DOCTYPE html>
<html lang="id" class="h-full antialiased">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk | PT Anaheim Nimbus Universal | Nimbus Core ERP</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-nimbus-bg text-nimbus-ink font-sans flex items-center justify-center px-4 py-10">
    <main class="w-full max-w-[420px]">
        <!-- Identitas aplikasi -->
        <div class="flex items-center gap-3 mb-6">
            <div class="w-10 h-10 rounded-lg bg-nimbus-primary text-white font-display font-bold text-sm flex items-center justify-center shadow-xs shrink-0">AN</div>
            <div class="min-w-0">
                <div class="text-[14px] font-display font-bold tracking-tight">PT Anaheim Nimbus Universal</div>
                <div class="text-[10.5px] font-semibold tracking-[0.08em] text-nimbus-muted uppercase mt-0.5">Nimbus Core ERP - Perencanaan Proyek (E-3)</div>
            </div>
        </div>

        <section class="bg-white border border-nimbus-border rounded-xl shadow-xs p-6 sm:p-7">
            <h1 class="text-[20px] font-display font-bold tracking-tight">Masuk</h1>
            <p class="text-[13px] text-nimbus-slate mt-1">Akun dikelola oleh layanan Identitas dan Hak Akses (F-1).</p>

            @if ($mockMode)
                <div class="mt-4 rounded-lg border border-nimbus-warningBorder bg-nimbus-warningBg text-nimbus-warningText text-[12.5px] px-3.5 py-2.5" role="status">
                    Mode tiruan (F1_MODE=mock): login dinonaktifkan. Halaman proyek dapat dibuka tanpa login.
                    <a href="{{ route('projects.initial-analysis') }}" class="font-semibold underline">Buka halaman proyek</a>
                </div>
            @endif

            @if (session('status'))
                <div class="mt-4 rounded-lg bg-nimbus-primarySoft text-nimbus-primary text-[12.5px] font-medium px-3.5 py-2.5" role="status">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mt-4 rounded-lg bg-nimbus-dangerBg text-nimbus-dangerText text-[12.5px] font-medium px-3.5 py-2.5" role="alert">
                    {{ $errors->first('login') ?: $errors->first() }}
                </div>
            @endif

            <form id="loginForm" method="POST" action="{{ route('login.attempt') }}" class="mt-5 space-y-4" novalidate>
                @csrf

                <div>
                    <label for="emailOrUsername" class="block text-[12.5px] font-semibold mb-1.5">Email atau username</label>
                    <input id="emailOrUsername" name="emailOrUsername" type="text" autocomplete="username" required
                        value="{{ old('emailOrUsername') }}" @disabled($mockMode) autofocus
                        placeholder="Masukkan email atau username"
                        class="w-full h-10 px-3 rounded-lg border border-nimbus-border bg-white text-[13.5px] focus:outline-none focus:ring-2 focus:ring-nimbus-primary/30 focus:border-nimbus-primary disabled:bg-nimbus-subtle disabled:text-nimbus-muted">
                </div>

                <div>
                    <label for="password" class="block text-[12.5px] font-semibold mb-1.5">Kata sandi</label>
                    <div class="relative">
                        <input id="password" name="password" type="password" autocomplete="current-password" required
                            @disabled($mockMode)
                            placeholder="Masukkan kata sandi"
                            class="w-full h-10 pl-3 pr-24 rounded-lg border border-nimbus-border bg-white text-[13.5px] focus:outline-none focus:ring-2 focus:ring-nimbus-primary/30 focus:border-nimbus-primary disabled:bg-nimbus-subtle disabled:text-nimbus-muted">
                        <button type="button" id="btnTogglePassword" @disabled($mockMode)
                            class="absolute inset-y-0 right-0 px-3 text-[12px] font-semibold text-nimbus-primary hover:text-nimbus-primaryHover disabled:text-nimbus-muted"
                            aria-controls="password" aria-pressed="false">Tampilkan</button>
                    </div>
                </div>

                <label class="flex items-center gap-2 text-[12.5px] text-nimbus-slate select-none">
                    <input type="checkbox" name="rememberMe" value="1" @checked(old('rememberMe')) @disabled($mockMode)
                        class="w-4 h-4 rounded border-nimbus-border text-nimbus-primary">
                    Ingat saya
                </label>

                <button type="submit" id="btnLogin" @disabled($mockMode)
                    class="w-full h-10 inline-flex items-center justify-center gap-2 rounded-lg bg-nimbus-primary hover:bg-nimbus-primaryHover text-white text-[13px] font-bold shadow-xs transition-colors disabled:bg-slate-200 disabled:text-slate-400 disabled:cursor-not-allowed">
                    <span id="btnLoginText">Masuk</span>
                </button>
            </form>

            <p class="text-[12px] text-nimbus-muted mt-5 text-center">Belum punya akun? Hubungi admin.</p>
        </section>
    </main>

    <script>
        (function () {
            const pwd = document.getElementById('password');
            const toggle = document.getElementById('btnTogglePassword');
            toggle?.addEventListener('click', function () {
                const show = pwd.type === 'password';
                pwd.type = show ? 'text' : 'password';
                toggle.textContent = show ? 'Sembunyikan' : 'Tampilkan';
                toggle.setAttribute('aria-pressed', show ? 'true' : 'false');
            });

            const form = document.getElementById('loginForm');
            const btn = document.getElementById('btnLogin');
            form?.addEventListener('submit', function () {
                btn.disabled = true;
                document.getElementById('btnLoginText').textContent = 'Memproses...';
            });
        })();
    </script>
</body>
</html>
