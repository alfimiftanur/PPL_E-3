<?php

namespace App\Http\Controllers;

use App\Services\F1AuthClient;
use App\Services\F1JwtVerifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Form login E-3. Tampilan milik E-3; pemeriksaan kredensial dan penerbitan JWT tetap oleh F-1.
 * JWT disimpan di sesi server (tidak dikirim ke JavaScript).
 */
class LoginController extends Controller
{
    private const MAX_ATTEMPTS = 5;

    private const DECAY_SECONDS = 60;

    public function __construct(
        private readonly F1AuthClient $f1,
        private readonly F1JwtVerifier $verifier,
    ) {
    }

    public function show(Request $request): View|RedirectResponse
    {
        $realMode = config('services.f1.mode') === 'real';

        if ($realMode) {
            $payload = $this->verifier->verify((string) $request->session()->get('f1.jwt', ''));
            if ($payload !== null) {
                return redirect()->to($this->defaultRouteForRole((string) ($payload['roleCode'] ?? '')));
            }
        }

        return view('auth.login', ['mockMode' => ! $realMode]);
    }

    public function login(Request $request): RedirectResponse
    {
        if (config('services.f1.mode') !== 'real') {
            return back()->withErrors([
                'login' => 'Login dinonaktifkan pada mode tiruan (F1_MODE=mock). Halaman proyek dapat dibuka tanpa login.',
            ]);
        }

        $data = $request->validate([
            'emailOrUsername' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ], [
            'emailOrUsername.required' => 'Email atau username wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $key = 'login:'.Str::lower($data['emailOrUsername']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($key);

            return $this->fail($request, "Terlalu banyak percobaan. Coba lagi dalam {$seconds} detik.");
        }

        RateLimiter::hit($key, self::DECAY_SECONDS);

        $result = $this->f1->login($data['emailOrUsername'], $data['password'], $request->boolean('rememberMe'));

        if (! $result['ok']) {
            return $this->fail($request, $this->messageFor($result['status'], $result['code']));
        }

        $token = (string) ($result['data']['accessToken'] ?? '');
        $payload = $this->verifier->verify($token);

        if ($payload === null) {
            return $this->fail($request, 'Token dari F-1 tidak dapat diverifikasi. Periksa kesamaan F1_JWT_SECRET dengan F-1.');
        }

        $role = (string) ($payload['roleCode'] ?? '');
        if (! F1JwtVerifier::roleAllowed($role)) {
            return $this->fail($request, "Peran Anda ({$role}) tidak memiliki akses ke modul ini.");
        }

        RateLimiter::clear($key);

        $request->session()->regenerate();
        $request->session()->put('f1', [
            'jwt' => $token,
            'accountId' => (string) ($payload['accountId'] ?? ''),
            'employeeId' => (string) ($payload['employeeId'] ?? ($result['data']['account']['employeeId'] ?? '')),
            'roleCode' => $role,
            'name' => (string) ($result['data']['account']['name'] ?? ''),
            'expiresAt' => isset($payload['exp']) && is_numeric($payload['exp']) ? (int) $payload['exp'] : null,
        ]);

        $defaultRoute = $this->defaultRouteForRole($role);
        $intended = (string) $request->session()->get('url.intended', '');
        if ($intended !== '' && ! $this->canAccessIntendedUrl($role, $intended)) {
            $request->session()->forget('url.intended');
        }

        return redirect()->intended($defaultRoute);
    }

    private function defaultRouteForRole(string $role): string
    {
        $planReaders = config('e3_access.permissions', [])['plan.read'] ?? [];

        return in_array($role, $planReaders, true)
            ? route('projects.initial-analysis')
            : route('projects.raci-matrix');
    }

    private function canAccessIntendedUrl(string $role, string $intendedUrl): bool
    {
        $rawPath = (string) parse_url($intendedUrl, PHP_URL_PATH);
        $path = rtrim($rawPath, '/') ?: '/';

        $routePermissions = [
            '/' => null,
            '/overview' => 'plan.read',
            '/projects/overview' => 'plan.read',
            '/projects/initial-analysis' => 'plan.read',
            '/projects/baseline-setup' => 'plan.read',
            '/projects/planned-date' => 'plan.read',
            '/projects/baseline-review' => 'plan.read',
            '/projects/technical-plan' => 'estimate.read',
            '/projects/resource-matrix' => 'resource.read',
            '/projects/raci-matrix' => 'raci.read',
            '/projects/kickoff-agenda' => 'kickoff.read',
            '/projects/mom-kickoff' => 'mom.read',
            '/projects/audit-log' => 'audit.read',
        ];

        if (! array_key_exists($path, $routePermissions)) {
            return false;
        }

        $permission = $routePermissions[$path];
        if ($permission === null) {
            return true;
        }

        $allowedRoles = config('e3_access.permissions', [])[$permission] ?? [];

        return in_array($role, $allowedRoles, true);
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->forget('f1');
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Anda telah keluar.');
    }

    private function messageFor(int $status, ?string $code): string
    {
        return match (true) {
            $code === 'F1_UNREACHABLE' => 'Layanan login (F-1) sedang tidak dapat dihubungi.',
            $code === 'ACCOUNT_INACTIVE' => 'Akun tidak aktif. Hubungi admin F-1.',
            $code === 'ACCOUNT_LOCKED' => 'Akun terkunci sementara. Coba lagi nanti.',
            $status === 401 => 'Email/username atau kata sandi salah.',
            default => 'Login gagal (F-1 menjawab '.$status.($code ? ' '.$code : '').').',
        };
    }

    private function fail(Request $request, string $message): RedirectResponse
    {
        return back()
            ->withInput($request->only('emailOrUsername', 'rememberMe'))
            ->withErrors(['login' => $message]);
    }
}
