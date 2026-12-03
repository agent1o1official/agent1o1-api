<?php

use App\Http\Controllers\Api\Internal\V1\Runs\NodeRunController;
use App\Http\Controllers\Api\Internal\V1\Runs\RunController;
use App\Http\Controllers\Api\Internal\V1\Runs\RunCostController;
use App\Http\Controllers\Api\Internal\V1\Runs\RunShareController;
use App\Http\Controllers\Api\Internal\V1\Runs\WorkflowApprovalController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:api', 'workspace.context'])
    ->prefix('workspaces/{workspace}')
    ->scopeBindings()
    ->as('runs.')
    ->group(function () {
        Route::post('workflows/{workflow}/runs', [RunController::class, 'store'])->name('store');
        Route::get('runs', [RunController::class, 'index'])->name('index');
        Route::get('runs/{run}', [RunController::class, 'show'])->name('show');
        Route::get('runs/{run}/cost', RunCostController::class)->name('cost');
        Route::post('runs/{run}/cancel', [RunController::class, 'cancel'])->name('cancel');
        Route::post('runs/{run}/retry', [RunController::class, 'retry'])->name('retry');
        Route::post('runs/{run}/continue', [RunController::class, 'continue'])->name('continue');

        Route::get('runs/{run}/share', [RunShareController::class, 'show'])->name('share.show');
        Route::put('runs/{run}/share', [RunShareController::class, 'update'])->name('share.update');
        Route::delete('runs/{run}/share', [RunShareController::class, 'destroy'])->name('share.destroy');

        Route::get('runs/{run}/node-runs', [NodeRunController::class, 'index'])->name('node-runs.index');
        Route::get('runs/{run}/node-runs/{nodeRun}', [NodeRunController::class, 'show'])->name('node-runs.show');

        Route::post('runs/{run}/approvals/{approval}/decide', [WorkflowApprovalController::class, 'decide'])->name('approvals.decide');
    });
