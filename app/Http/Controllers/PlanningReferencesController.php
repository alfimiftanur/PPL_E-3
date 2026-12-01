<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

/** Returns latest approved baseline ID and project plan ID for a project. */
class PlanningReferencesController extends ProjectEndpoint
{
    public function __invoke(string $projectId): JsonResponse
    {
        if ($error = $this->guard($projectId)) {
            if ($this->data->usedFallback()) {
                $error->headers->set('X-Data-Source', 'fallback-json');
            }

            return $error;
        }

        $payload = $this->data->planningReferences($projectId);
        $response = response()->json($payload);

        if ($this->data->usedFallback()) {
            $response->headers->set('X-Data-Source', 'fallback-json');
        }

        return $response;
    }
}
