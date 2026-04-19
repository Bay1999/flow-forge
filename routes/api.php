<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\WorkflowController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Rute Publik
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Rute Terproteksi
Route::middleware(['auth.jwt', 'tenant.active'])->group(function () {
    Route::get('/me', [AuthController::class, 'me']);

    Route::resource('/workflow', WorkflowController::class);
    Route::post('/workflow/{id}/run', [WorkflowController::class, 'runWorkflow']);
});