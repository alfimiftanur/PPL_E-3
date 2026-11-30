<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

/** Returns project execution readiness status. */
class ExecutionReadinessController extends ProjectEndpoint
{
    public function __invoke(string $projectId): JsonResponse
    {
        if ($error = $this->guard($projectId)) {
            if ($this->data->usedFallback()) {
                $error->headers->set('X-Data-Source', 'fallback-json');
            }

            return $error;
        }

        $payload = $this->data->executionReadiness($projectId);
        $response = response()->json($payload);

        if ($this->data->usedFallback()) {
            $response->headers->set('X-Data-Source', 'fallback-json');
        }

        return $response;
    }
}
