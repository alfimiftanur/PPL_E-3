<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\ExecutionReadinessController;
use App\Http\Controllers\PlanningReferencesController;
use App\Http\Controllers\ProjectWorkflowController;
use App\Http\Middleware\StartSessionWhenCookiePresent;
use App\Services\AuditLogger;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Support\Facades\Route;

// Public health check endpoint (no auth required) for orchestration & integration verification.
Route::get('health', function () {
    return response()->json([
        'status' => 'ok',
        'service' => AuditLogger::SERVICE_NAME,
        'version' => (string) config('services.e3.version', '0.5.0'),
    ]);
})->middleware(['correlation.id', 'api.access.log']);

// Laravel prefixes API routes with /api, resulting in: /api/v1/projects/{projectId}/...
// Cookie dan sesi hanya aktif bila browser membawa cookie sesi (login lewat form E-3);
// konsumen lain (E-4, E-5, Postman) tetap memakai header Bearer.
Route::prefix('v1/projects/{projectId}')->middleware([
    EncryptCookies::class,
    AddQueuedCookiesToResponse::class,
    StartSessionWhenCookiePresent::class,
    'correlation.id',
    'api.access.log',
    'mock.token',
])->group(function () {
    // Cross-service contract endpoints (openapi.yaml)
    Route::get('execution-readiness', ExecutionReadinessController::class)->middleware('perm:plan.read');
    Route::get('planning-references', PlanningReferencesController::class)->middleware('perm:plan.read');

    // Module workflow endpoints (used by the web interface & API clients)
    Route::get('overview', [ProjectWorkflowController::class, 'overview'])->middleware('perm:plan.read');

    Route::middleware('perm:plan.write')->group(function () {
        Route::post('initial-analysis', [ProjectWorkflowController::class, 'storeInitialAnalysis']);
        Route::delete('initial-analysis', [ProjectWorkflowController::class, 'clearInitialAnalysis']);
        Route::post('baselines', [ProjectWorkflowController::class, 'storeBaseline']);
        Route::post('baselines/revisions', [ProjectWorkflowController::class, 'createBaselineRevision']);
        Route::post('planned-date', [ProjectWorkflowController::class, 'storePlannedDate']);
        Route::post('project-plan-detail', [ProjectWorkflowController::class, 'storeProjectPlanDetail']);
    });

    Route::post('baselines/approve', [ProjectWorkflowController::class, 'approveBaseline'])->middleware('perm:baseline.approve');
    Route::post('technical-plan', [ProjectWorkflowController::class, 'storeTechnicalPlan'])->middleware('perm:estimate.write');
    Route::post('resource-matrix', [ProjectWorkflowController::class, 'storeResourceMatrix'])->middleware('perm:resource.write');
    Route::post('kickoff-agenda', [ProjectWorkflowController::class, 'storeKickoffAgenda'])->middleware('perm:kickoff.write');
    Route::post('mom-kickoff', [ProjectWorkflowController::class, 'storeMomKickoff'])->middleware('perm:mom.write');

    // Audit trail endpoint (read-only; PUT/PATCH/DELETE intentionally omitted -> 405)
    Route::get('audit-logs', [AuditLogController::class, 'index'])->middleware('perm:audit.read');
});
