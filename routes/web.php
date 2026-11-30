<?php

use App\Http\Controllers\LoginController;
use App\Http\Controllers\ProjectWorkflowController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/projects/initial-analysis');

// Form login E-3: kredensial diperiksa F-1 (POST /auth/login); JWT disimpan di sesi server.
Route::get('/login', [LoginController::class, 'show'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->name('login.attempt');
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

Route::prefix('projects')->name('projects.')->middleware('f1.session')->group(function () {
    Route::get('/initial-analysis', [ProjectWorkflowController::class, 'showInitialAnalysis'])->name('initial-analysis');
    Route::get('/baseline-setup', [ProjectWorkflowController::class, 'showBaselineSetup'])->name('baseline-setup');
    Route::get('/planned-date', [ProjectWorkflowController::class, 'showPlannedDate'])->name('planned-date');
    Route::get('/baseline-review', [ProjectWorkflowController::class, 'showBaselineReview'])->name('baseline-review');
    Route::get('/technical-plan', [ProjectWorkflowController::class, 'showTechnicalPlan'])->name('technical-plan');
    Route::get('/resource-matrix', [ProjectWorkflowController::class, 'showResourceMatrix'])->name('resource-matrix');
    Route::get('/raci-matrix', [ProjectWorkflowController::class, 'showRaciMatrix'])->name('raci-matrix');
    Route::get('/kickoff-agenda', [ProjectWorkflowController::class, 'showKickoffAgenda'])->name('kickoff-agenda');
    Route::get('/mom-kickoff', [ProjectWorkflowController::class, 'showMomKickoff'])->name('mom-kickoff');
    Route::get('/overview', [ProjectWorkflowController::class, 'showOverview'])->name('overview');
});
