<?php

use App\Http\Controllers\LoginController;
use App\Http\Controllers\ProjectWorkflowController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function (Request $request) {
    $role = (string) $request->attributes->get('actor_role', '');
    $planReaders = config('e3_access.permissions', [])['plan.read'] ?? [];
    $canPlanRead = in_array($role, $planReaders, true);

    return redirect()->route($canPlanRead ? 'projects.initial-analysis' : 'projects.raci-matrix');
})->middleware('f1.session');

Route::get('/overview', fn () => redirect()->route('projects.overview'))->middleware('f1.session');

// Form login E-3: kredensial diperiksa F-1 (POST /auth/login); JWT disimpan di sesi server.
Route::get('/login', [LoginController::class, 'show'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->name('login.attempt');
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

Route::prefix('projects')->name('projects.')->middleware(['correlation.id', 'f1.session'])->group(function () {
    Route::get('/options', [ProjectWorkflowController::class, 'projectOptions'])
        ->middleware('perm:plan.read')->name('options');
    Route::get('/initial-analysis', [ProjectWorkflowController::class, 'showInitialAnalysis'])
        ->middleware('perm:plan.read')->name('initial-analysis');
    Route::get('/baseline-setup', [ProjectWorkflowController::class, 'showBaselineSetup'])
        ->middleware('perm:plan.read')->name('baseline-setup');
    Route::get('/planned-date', [ProjectWorkflowController::class, 'showPlannedDate'])
        ->middleware('perm:plan.read')->name('planned-date');
    Route::get('/project-plan/print', [ProjectWorkflowController::class, 'showProjectPlanPrint'])
        ->middleware('perm:plan.read')->name('project-plan-print');
    Route::get('/baseline-review', [ProjectWorkflowController::class, 'showBaselineReview'])
        ->middleware('perm:plan.read')->name('baseline-review');
    Route::get('/technical-plan', [ProjectWorkflowController::class, 'showTechnicalPlan'])
        ->middleware('perm:estimate.read')->name('technical-plan');
    Route::get('/resource-matrix', [ProjectWorkflowController::class, 'showResourceMatrix'])
        ->middleware('perm:resource.read')->name('resource-matrix');
    Route::get('/raci-matrix', [ProjectWorkflowController::class, 'showRaciMatrix'])
        ->middleware('perm:raci.read')->name('raci-matrix');
    Route::get('/kickoff-agenda', [ProjectWorkflowController::class, 'showKickoffAgenda'])
        ->middleware('perm:kickoff.read')->name('kickoff-agenda');
    Route::get('/mom-kickoff', [ProjectWorkflowController::class, 'showMomKickoff'])
        ->middleware('perm:mom.read')->name('mom-kickoff');
    Route::get('/audit-log', [ProjectWorkflowController::class, 'showAuditLog'])
        ->middleware('perm:audit.read')->name('audit-log');
    Route::get('/overview', [ProjectWorkflowController::class, 'showOverview'])
        ->middleware('perm:plan.read')->name('overview');
});
