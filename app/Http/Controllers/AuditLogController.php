<?php

namespace App\Http\Controllers;

use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuditLogController extends ProjectEndpoint
{
    public function __construct(
        \App\Services\ProjectData $data,
        private readonly AuditLogger $auditLogger
    ) {
        parent::__construct($data);
    }

    public function index(Request $request, string $projectId): JsonResponse
    {
        if ($error = $this->guard($projectId)) {
            return $error;
        }

        $logs = collect($this->auditLogger->queryLogs($projectId, $request->query()))
            ->map(function (array $entry): array {
                unset($entry['occurredAtWib']);

                return $entry;
            })
            ->values()
            ->all();

        return response()->json([
            'projectId' => $projectId,
            'count' => count($logs),
            'auditLogs' => $logs,
        ]);
    }
}
