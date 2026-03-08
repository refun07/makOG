<?php

namespace App\Services\Gateway;

use App\Models\Transaction;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Throwable;

class SslCommerzGateway implements PaymentGatewayInterface
{
    public function createCheckoutSession(Transaction $transaction, array $context = []): array
    {
        $mockRedirect = route('payments.mock', ['token' => $context['checkout_token']]);

        if ($this->useMockMode()) {
            return [
                'gateway_session_id' => 'mock_'.strtolower(str()->random(18)),
                'redirect_url' => $mockRedirect,
                'payload' => [
                    'mode' => 'mock',
                    'supported_methods' => $this->getSupportedMethods(),
                ],
            ];
        }

        try {
            // TODO: Finalize SSLCommerz live payload mapping for product metadata, shipping fields,
            // and customer identity based on latest API spec.
            $response = Http::asForm()
                ->timeout(20)
                ->post(config('services.sslcommerz.session_url'), [
                    'store_id' => config('services.sslcommerz.store_id'),
                    'store_passwd' => config('services.sslcommerz.store_password'),
                    'total_amount' => $transaction->amount,
                    'currency' => $transaction->currency,
                    'tran_id' => $transaction->transaction_reference,
                    'value_a' => $transaction->transaction_reference,
                    'value_b' => (string) $transaction->organization_id,
                    'success_url' => $context['success_url'],
                    'fail_url' => $context['fail_url'],
                    'cancel_url' => $context['cancel_url'],
                    'ipn_url' => $context['ipn_url'],
                    'product_name' => $context['product_name'] ?? 'Subscription payment',
                    'product_category' => 'SaaS',
                    'product_profile' => 'general',
                    'cus_name' => $context['customer_name'] ?? 'Customer',
                    'cus_email' => $context['customer_email'] ?? 'customer@example.com',
                    'cus_phone' => $context['customer_phone'] ?? '00000000000',
                    'shipping_method' => 'NO',
                    'multi_card_name' => implode(',', $this->getSupportedMethods()),
                ]);

            $body = $response->json() ?? [];
            $redirectUrl = $body['GatewayPageURL'] ?? $body['redirectGatewayURL'] ?? $body['directPaymentURL'] ?? null;

            if (filled($redirectUrl)) {
                return [
                    'gateway_session_id' => $body['sessionkey'] ?? null,
                    'redirect_url' => $redirectUrl,
                    'payload' => $body,
                    'error_message' => null,
                ];
            }

            $errorMessage = (string) ($body['failedreason'] ?? $body['status'] ?? 'Gateway checkout URL missing from SSLCommerz response.');

            if (config('services.sslcommerz.fallback_to_mock_on_init_failure', false)) {
                return [
                    'gateway_session_id' => $body['sessionkey'] ?? ('mock_'.strtolower(str()->random(18))),
                    'redirect_url' => $mockRedirect,
                    'payload' => array_merge($body, [
                        'mode' => 'fallback_mock',
                        'init_error' => $errorMessage,
                    ]),
                    'error_message' => $errorMessage,
                ];
            }

            return [
                'gateway_session_id' => $body['sessionkey'] ?? null,
                'redirect_url' => null,
                'payload' => $body,
                'error_message' => $errorMessage,
            ];
        } catch (ConnectionException|RequestException|Throwable $exception) {
            $errorMessage = $exception->getMessage();

            if (config('services.sslcommerz.fallback_to_mock_on_init_failure', false)) {
                return [
                    'gateway_session_id' => 'mock_'.strtolower(str()->random(18)),
                    'redirect_url' => $mockRedirect,
                    'payload' => [
                        'mode' => 'fallback_mock',
                        'exception' => $errorMessage,
                    ],
                    'error_message' => $errorMessage,
                ];
            }

            return [
                'gateway_session_id' => null,
                'redirect_url' => null,
                'payload' => [
                    'exception' => $errorMessage,
                ],
                'error_message' => $errorMessage,
            ];
        }
    }

    public function createPaymentLink(array $payload): array
    {
        return [
            'gateway_payment_link' => null,
            'payload' => $payload,
        ];
    }

    public function verifyPayment(array $payload): array
    {
        if ($this->useMockMode()) {
            $isValid = ($payload['mock_status'] ?? $payload['status'] ?? '') === 'VALID';

            return [
                'verified' => $isValid,
                'status' => $isValid ? 'VALID' : 'FAILED',
                'gateway_reference' => $payload['val_id'] ?? $payload['tran_id'] ?? null,
                'raw' => $payload,
            ];
        }

        try {
            // TODO: Use SSLCommerz validation endpoint with signed hash/val_id according to live docs.
            $response = Http::get(config('services.sslcommerz.validation_url'), [
                'store_id' => config('services.sslcommerz.store_id'),
                'store_passwd' => config('services.sslcommerz.store_password'),
                'val_id' => $payload['val_id'] ?? null,
                'format' => 'json',
            ]);

            $body = $response->json() ?? [];
            $status = strtoupper((string) ($body['status'] ?? 'FAILED'));

            return [
                'verified' => $status === 'VALID',
                'status' => $status,
                'gateway_reference' => $body['bank_tran_id'] ?? $payload['val_id'] ?? null,
                'raw' => $body,
            ];
        } catch (Throwable $exception) {
            return [
                'verified' => false,
                'status' => 'FAILED',
                'gateway_reference' => $payload['val_id'] ?? null,
                'raw' => [
                    'error' => $exception->getMessage(),
                    'source' => 'validation_exception',
                ],
            ];
        }
    }

    public function handleSuccessCallback(array $payload): array
    {
        return ['type' => 'success', 'payload' => $payload];
    }

    public function handleFailCallback(array $payload): array
    {
        return ['type' => 'fail', 'payload' => $payload];
    }

    public function handleCancelCallback(array $payload): array
    {
        return ['type' => 'cancel', 'payload' => $payload];
    }

    public function handleIpn(array $payload): array
    {
        return ['type' => 'ipn', 'payload' => $payload];
    }

    public function refundPayment(Transaction $transaction, array $payload = []): array
    {
        // TODO: Implement SSLCommerz refund endpoint.
        return [
            'status' => 'not_implemented',
            'transaction_reference' => $transaction->transaction_reference,
            'payload' => $payload,
        ];
    }

    public function getSupportedMethods(): array
    {
        return ['BKASH', 'NAGAD', 'VISA', 'MASTERCARD'];
    }

    private function useMockMode(): bool
    {
        return config('services.sslcommerz.mock_mode', true)
            || blank(config('services.sslcommerz.store_id'))
            || blank(config('services.sslcommerz.store_password'));
    }
}
