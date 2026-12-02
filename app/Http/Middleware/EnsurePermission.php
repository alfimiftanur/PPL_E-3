<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menegakkan matriks hak akses per aksi berdasarkan peran aktor dari F-1 (atau MOCK_ROLE pada mode mock).
 */
class EnsurePermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $role = (string) $request->attributes->get('actor_role', '');
        $allowed = config('e3_access.permissions', [])[$permission] ?? [];

        if (! in_array($role, $allowed, true)) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'code' => 'FORBIDDEN',
                    'message' => "Peran {$role} tidak memiliki izin {$permission}.",
                    'permission' => $permission,
                ], 403);
            }

            abort(403, "Peran {$role} tidak memiliki akses ke halaman ini.");
        }

        return $next($request);
    }
}
