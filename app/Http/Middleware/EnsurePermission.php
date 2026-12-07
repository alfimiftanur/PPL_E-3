<?php

namespace App\Http\Middleware;

use App\Services\AuditLogger;
use App\Services\ProjectData;
use App\Services\ProjectWorkflowService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menegakkan matriks hak akses per aksi berdasarkan peran aktor dari F-1 (atau MOCK_ROLE pada mode mock).
 */
class EnsurePermission
{
    public function __construct(private readonly AuditLogger $auditLogger)
    {
    }

    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $role = (string) $request->attributes->get('actor_role', '');
        $allowed = config('e3_access.permissions', [])[$permission] ?? [];

        if (! in_array($role, $allowed, true)) {
            $this->recordAccessDenied($request, $role, $permission);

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

    private function recordAccessDenied(Request $request, string $role, string $permission): void
    {
        $rawProjectId = $request->route('projectId') ?? $request->query('projectId');
        $projectId = is_string($rawProjectId) && ProjectData::isValidId($rawProjectId)
            ? $rawProjectId
            : null;

        $f1 = $request->attributes->get('f1_account');
        $candidateActor = is_array($f1) ? (string) ($f1['accountId'] ?? '') : '';
        $actorId = $candidateActor !== '' && Str::isUuid($candidateActor)
            ? $candidateActor
            : ProjectWorkflowService::DEFAULT_PM_USER_ID;

        $correlationId = ((string) $request->attributes->get('correlation_id', '')) ?: Str::uuid7()->toString();

        try {
            $this->auditLogger->record([
                'actor_id' => $actorId,
                'actor_role' => $role !== '' ? $role : 'UNKNOWN',
                'action' => 'ACCESS_DENIED',
                'entity_type' => 'authorization',
                'entity_id' => null,
                'project_id' => $projectId,
                'result' => 'DITOLAK',
                'reason' => 'FORBIDDEN',
                'before' => null,
                'after' => ['requiredPermission' => $permission],
                'correlation_id' => $correlationId,
                'request_method' => $request->method(),
                'request_path' => '/'.$request->path(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Gagal mencatat audit ACCESS_DENIED: '.$e->getMessage());
        }
    }
}
