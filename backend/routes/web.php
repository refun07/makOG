<?php

use App\Http\Controllers\Checkout\HostedCheckoutController;
use App\Http\Controllers\Checkout\MockGatewayController;
use App\Http\Controllers\Checkout\PaymentCallbackController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'name' => 'BD Billing Platform API',
        'status' => 'ok',
        'time' => now()->toIso8601String(),
    ]);
});

Route::get('/login', function () {
    $frontendUrl = rtrim((string) config('app.frontend_url', 'http://127.0.0.1:5173'), '/');

    return redirect()->away($frontendUrl.'/login');
})->name('dashboard.login');

Route::get('/checkout/{token}', [HostedCheckoutController::class, 'show'])->name('checkout.show');
Route::post('/checkout/{token}/start', [HostedCheckoutController::class, 'start'])->name('checkout.start');

Route::get('/payments/mock/{token}', [MockGatewayController::class, 'show'])->name('payments.mock');

Route::match(['get', 'post'], '/payments/sslcommerz/success', [PaymentCallbackController::class, 'success'])->name('payments.ssl.success');
Route::match(['get', 'post'], '/payments/sslcommerz/fail', [PaymentCallbackController::class, 'fail'])->name('payments.ssl.fail');
Route::match(['get', 'post'], '/payments/sslcommerz/cancel', [PaymentCallbackController::class, 'cancel'])->name('payments.ssl.cancel');
Route::post('/payments/sslcommerz/ipn', [PaymentCallbackController::class, 'ipn'])->name('payments.ssl.ipn');
