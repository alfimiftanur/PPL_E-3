<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuditLogController extends ProjectEndpoint
{
    public function index(Request $request, string $projectId): JsonResponse
    {
        if ($error = $this->guard($projectId)) {
            return $error;
        }

        $query = AuditLog::where('project_id', $projectId);

        if ($request->filled('action')) {
            $query->where('action', (string) $request->query('action'));
        }

        if ($request->filled('result')) {
            $query->where('result', (string) $request->query('result'));
        }

        if ($request->filled('from')) {
            $query->where('occurred_at', '>=', (string) $request->query('from'));
        }

        if ($request->filled('to')) {
            $query->where('occurred_at', '<=', (string) $request->query('to'));
        }

        $limit = (int) $request->query('limit', 50);
        if ($limit < 1) {
            $limit = 1;
        } elseif ($limit > 200) {
            $limit = 200;
        }

        $logs = $query->orderByDesc('occurred_at')
            ->orderByDesc('event_id')
            ->limit($limit)
            ->get()
            ->map(fn (AuditLog $log) => [
                'eventId' => $log->event_id,
                'occurredAt' => $log->occurred_at
                    ? $log->occurred_at->setTimezone('Asia/Jakarta')->format('Y-m-d\TH:i:sP')
                    : null,
                'service' => $log->service,
                'serviceVersion' => $log->service_version,
                'actorId' => $log->actor_id,
                'actorRole' => $log->actor_role,
                'action' => $log->action,
                'entityType' => $log->entity_type,
                'entityId' => $log->entity_id,
                'projectId' => $log->project_id,
                'result' => $log->result,
                'reason' => $log->reason,
                'before' => $log->before,
                'after' => $log->after,
                'correlationId' => $log->correlation_id,
                'requestMethod' => $log->request_method,
                'requestPath' => $log->request_path,
            ])
            ->values()
            ->all();

        return response()->json([
            'projectId' => $projectId,
            'count' => count($logs),
            'auditLogs' => $logs,
        ]);
    }
}
