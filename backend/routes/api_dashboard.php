<?php

use App\Http\Controllers\Api\Dashboard\AnalyticsController;
use App\Http\Controllers\Api\Dashboard\Admin\GatewayAccountController as AdminGatewayAccountController;
use App\Http\Controllers\Api\Dashboard\Admin\MerchantController as AdminMerchantController;
use App\Http\Controllers\Api\Dashboard\Admin\TransactionController as AdminTransactionController;
use App\Http\Controllers\Api\Dashboard\ApiKeyController;
use App\Http\Controllers\Api\Dashboard\BalanceController;
use App\Http\Controllers\Api\Dashboard\CustomerController;
use App\Http\Controllers\Api\Dashboard\DashboardController;
use App\Http\Controllers\Api\Dashboard\ExportController;
use App\Http\Controllers\Api\Dashboard\IntegrationController;
use App\Http\Controllers\Api\Dashboard\InvoiceController;
use App\Http\Controllers\Api\Dashboard\PaymentLinkController;
use App\Http\Controllers\Api\Dashboard\PlanController;
use App\Http\Controllers\Api\Dashboard\SettingsController;
use App\Http\Controllers\Api\Dashboard\SubscriptionController;
use App\Http\Controllers\Api\Dashboard\TransactionController;
use App\Http\Controllers\Api\Dashboard\WebhookEndpointController;
use Illuminate\Support\Facades\Route;

Route::get('/overview', [DashboardController::class, 'overview']);

Route::apiResource('customers', CustomerController::class)->only(['index', 'store', 'show']);
Route::apiResource('plans', PlanController::class)->only(['index', 'store', 'show']);
Route::get('/subscriptions', [SubscriptionController::class, 'index']);
Route::get('/subscriptions/{subscription}', [SubscriptionController::class, 'show']);
Route::post('/subscriptions', [SubscriptionController::class, 'store'])->middleware('merchant.payments.enabled');

Route::apiResource('invoices', InvoiceController::class)->only(['index', 'show']);
Route::get('/payment-links', [PaymentLinkController::class, 'index']);
Route::get('/payment-links/{paymentLink}', [PaymentLinkController::class, 'show']);
Route::post('/payment-links', [PaymentLinkController::class, 'store'])->middleware('merchant.payments.enabled');

Route::apiResource('transactions', TransactionController::class)->only(['index', 'show']);
Route::apiResource('api-keys', ApiKeyController::class)->only(['index', 'store']);
Route::post('/api-keys/{merchantApiKey}/rotate', [ApiKeyController::class, 'rotate']);
Route::post('/api-keys/{merchantApiKey}/revoke', [ApiKeyController::class, 'revoke']);
Route::apiResource('webhooks', WebhookEndpointController::class)->only(['index', 'store', 'show']);

Route::get('/balances', [BalanceController::class, 'index']);
Route::get('/analytics', [AnalyticsController::class, 'index']);
Route::get('/integrations', [IntegrationController::class, 'index']);
Route::get('/settings', [SettingsController::class, 'show']);
Route::put('/settings', [SettingsController::class, 'update']);

Route::get('/exports/invoices', [ExportController::class, 'invoices']);
Route::get('/exports/subscriptions', [ExportController::class, 'subscriptions']);
Route::get('/exports/transactions', [ExportController::class, 'transactions']);

Route::middleware('platform.admin')->prefix('admin')->group(function (): void {
    Route::get('/merchants', [AdminMerchantController::class, 'index']);
    Route::post('/merchants', [AdminMerchantController::class, 'store']);
    Route::patch('/merchants/{organization}', [AdminMerchantController::class, 'update']);
    Route::get('/transactions', [AdminTransactionController::class, 'index']);
    Route::get('/gateway-accounts', [AdminGatewayAccountController::class, 'index']);
    Route::post('/gateway-accounts', [AdminGatewayAccountController::class, 'store']);
    Route::patch('/gateway-accounts/{gatewayAccount}', [AdminGatewayAccountController::class, 'update']);
});
