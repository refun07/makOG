<?php

use App\Http\Controllers\Api\AuthController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function (): void {
    Route::post('/login', [AuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
    });
});

Route::middleware(['auth:sanctum'])
    ->prefix('dashboard/onboarding')
    ->group(base_path('routes/api_onboarding.php'));

Route::middleware(['auth:sanctum', 'dashboard.organization'])
    ->prefix('dashboard')
    ->group(base_path('routes/api_dashboard.php'));

Route::prefix('v1/merchant')
    ->middleware(['merchant.api', 'throttle:merchant-api', 'merchant.api.log'])
    ->group(base_path('routes/api_merchant.php'));
