<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\TaskController;
use App\Http\Controllers\Api\TaskInsightsController;
use Illuminate\Support\Facades\Route;

// ── Public endpoints ──────────────────────────────────────────────────────────

Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register'])->name('auth.register');
    Route::post('/login',    [AuthController::class, 'login'])->name('auth.login');
});

// ── Authenticated endpoints ───────────────────────────────────────────────────

Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {

    Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');

    // IMPORTANT: /tasks/insights MUST be declared before the {task} wildcard route.
    // If the wildcard is first, Laravel matches "insights" as a task ID and throws 404.
    Route::get('/tasks/insights', TaskInsightsController::class)->name('tasks.insights');

    Route::apiResource('/tasks', TaskController::class);
});
