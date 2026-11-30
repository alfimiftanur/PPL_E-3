<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\ExecutionReadinessController;
use App\Http\Controllers\PlanningReferencesController;
use App\Http\Controllers\ProjectWorkflowController;
use App\Http\Middleware\StartSessionWhenCookiePresent;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Support\Facades\Route;

// Laravel prefixes API routes with /api, resulting in: /api/v1/projects/{projectId}/...
// Cookie dan sesi hanya aktif bila browser membawa cookie sesi (login lewat form E-3);
// konsumen lain (E-4, E-5, Postman) tetap memakai header Bearer.
Route::prefix('v1/projects/{projectId}')->middleware([
    EncryptCookies::class,
    AddQueuedCookiesToResponse::class,
    StartSessionWhenCookiePresent::class,
    'correlation.id',
    'mock.token',
])->group(function () {
    // Cross-service contract endpoints (openapi.yaml)
    Route::get('execution-readiness', ExecutionReadinessController::class);
    Route::get('planning-references', PlanningReferencesController::class);

    // Module workflow endpoints (used by the web interface & API clients)
    Route::get('overview', [ProjectWorkflowController::class, 'overview']);
    Route::post('initial-analysis', [ProjectWorkflowController::class, 'storeInitialAnalysis']);
    Route::delete('initial-analysis', [ProjectWorkflowController::class, 'clearInitialAnalysis']);
    Route::post('baselines', [ProjectWorkflowController::class, 'storeBaseline']);
    Route::post('baselines/approve', [ProjectWorkflowController::class, 'approveBaseline']);
    Route::post('baselines/revisions', [ProjectWorkflowController::class, 'createBaselineRevision']);
    Route::post('planned-date', [ProjectWorkflowController::class, 'storePlannedDate']);
    Route::post('project-plan-detail', [ProjectWorkflowController::class, 'storeProjectPlanDetail']);
    Route::post('technical-plan', [ProjectWorkflowController::class, 'storeTechnicalPlan']);
    Route::post('resource-matrix', [ProjectWorkflowController::class, 'storeResourceMatrix']);
    Route::post('kickoff-agenda', [ProjectWorkflowController::class, 'storeKickoffAgenda']);
    Route::post('mom-kickoff', [ProjectWorkflowController::class, 'storeMomKickoff']);

    // Audit trail endpoint (read-only; PUT/PATCH/DELETE intentionally omitted -> 405)
    Route::get('audit-logs', [AuditLogController::class, 'index']);
});
