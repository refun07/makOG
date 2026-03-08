<?php

use App\Http\Controllers\Api\V1\Merchant\AccountController;
use App\Http\Controllers\Api\V1\Merchant\ApiKeyController;
use App\Http\Controllers\Api\V1\Merchant\CustomerController;
use App\Http\Controllers\Api\V1\Merchant\InvoiceController;
use App\Http\Controllers\Api\V1\Merchant\PaymentLinkController;
use App\Http\Controllers\Api\V1\Merchant\PlanController;
use App\Http\Controllers\Api\V1\Merchant\SubscriptionController;
use App\Http\Controllers\Api\V1\Merchant\TransactionController;
use App\Http\Controllers\Api\V1\Merchant\WebhookController;
use Illuminate\Support\Facades\Route;

Route::get('/account/status', [AccountController::class, 'status']);

Route::apiResource('customers', CustomerController::class)->only(['index', 'store', 'show']);
Route::apiResource('plans', PlanController::class)->only(['index', 'store', 'show']);
Route::get('/subscriptions', [SubscriptionController::class, 'index']);
Route::get('/subscriptions/{subscription}', [SubscriptionController::class, 'show']);
Route::post('/subscriptions', [SubscriptionController::class, 'store'])->middleware('merchant.payments.enabled');

Route::get('/payment-links', [PaymentLinkController::class, 'index']);
Route::get('/payment-links/{paymentLink}', [PaymentLinkController::class, 'show']);
Route::post('/payment-links', [PaymentLinkController::class, 'store'])->middleware('merchant.payments.enabled');
Route::post('/payment-links/renewal/{invoice}', [PaymentLinkController::class, 'createRenewalLink'])->middleware('merchant.payments.enabled');

Route::apiResource('invoices', InvoiceController::class)->only(['index', 'show']);
Route::apiResource('transactions', TransactionController::class)->only(['index', 'show']);

Route::get('/webhooks', [WebhookController::class, 'index']);
Route::post('/webhooks', [WebhookController::class, 'upsert']);

Route::apiResource('api-keys', ApiKeyController::class)->only(['index', 'store']);
Route::post('/api-keys/{apiKey}/rotate', [ApiKeyController::class, 'rotate']);
Route::post('/api-keys/{apiKey}/revoke', [ApiKeyController::class, 'revoke']);
