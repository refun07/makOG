<?php

use App\Http\Controllers\Api\Dashboard\OnboardingController;
use Illuminate\Support\Facades\Route;

Route::get('/status', [OnboardingController::class, 'status']);
Route::post('/complete', [OnboardingController::class, 'complete']);

