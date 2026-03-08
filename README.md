# BD Subscription Billing Platform MVP

Production-minded MVP for a Bangladesh-focused, platform-owned subscription billing system.

## Stack
- Backend: Laravel 11 API (`backend`)
- Frontend: React + Vite + Tailwind (`frontend`)
- Database: MySQL (production target), SQLite (local/testing convenience)
- Queue / Cache: Redis
- Dashboard auth: Laravel Sanctum
- Merchant integration auth: platform-issued hashed API keys

## Platform-Owned Payment Model
- Merchants **do not** connect their own SSLCommerz credentials.
- Platform can manage multiple aggregator accounts (e.g. SSLCommerz + future providers) under one orchestration layer.
- All payment callbacks (`success`, `fail`, `cancel`, `ipn`) hit **our backend**.
- Our backend verifies and finalizes payment status first, then:
  - redirects customer (optional merchant return URL)
  - sends normalized signed merchant webhooks asynchronously

## Merchant Onboarding & KYC Flow
- Merchant onboarding now follows a compliance-first lifecycle:
  - `pending` -> `kyc_pending` -> `completed` (or `rejected`)
- Merchant submits:
  - business profile
  - KYC/compliance details
  - payout/bank settlement details
  - document URLs for verification
- Platform admin reviews merchant KYC from admin merchant panel and sets:
  - `approved` (moves onboarding to `completed`)
  - `rejected` (merchant sees reason and can resubmit)

## Monorepo Layout
- `backend/` Laravel API, billing domain, checkout pages, callbacks, scheduler/jobs, tests
- `frontend/` Merchant dashboard (all requested pages), API integrations, basic charting

## Quick Start
### 1) Backend
```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

### 2) Frontend
```bash
cd frontend
npm install
npm run dev
```

### 3) Workers / Scheduler
In separate terminals:
```bash
cd backend
php artisan queue:work --queue=default,webhooks
php artisan schedule:work
```

## Default URLs
- API: `http://127.0.0.1:8000/api`
- Dashboard frontend: `http://127.0.0.1:5173`
- Hosted checkout: `http://127.0.0.1:8000/checkout/{token}`

## After KYC: Enable Merchant Payments
1. Platform admin approves merchant KYC from `/admin/merchants`.
2. Merchant generates a secret key from Dashboard `API Keys`.
3. Merchant backend calls platform merchant API using one of:
   - `Authorization: Bearer <MERCHANT_SECRET_KEY>`
   - `X-API-Key: <MERCHANT_SECRET_KEY>`
4. Merchant sets webhook endpoint from Dashboard `Webhooks`.
5. Merchant starts creating payment links/subscriptions via `/api/v1/merchant/*`.
6. If onboarding is not completed, payment-creation APIs now return `403 merchant_payments_not_enabled`.

Example:
```bash
curl -X POST http://127.0.0.1:8000/api/v1/merchant/payment-links \
  -H "Authorization: Bearer <MERCHANT_SECRET_KEY>" \
  -H "Content-Type: application/json" \
  -d '{"title":"Monthly Invoice","amount":1000,"currency":"BDT"}'
```

Webhook signatures:
- Header: `X-Webhook-Signature`
- Signature: `hex(hmac_sha256(X-Webhook-Timestamp + "." + raw_json_body, merchant_webhook.signing_secret))`

## Seeded Dashboard User
- `merchant@platform.test`
- Password: `password`

## Key Routes
- Dashboard API: `/api/dashboard/*`
- Onboarding API:
  - `/api/dashboard/onboarding/status`
  - `/api/dashboard/onboarding/complete`
- Platform Admin API:
  - `/api/dashboard/admin/merchants`
  - `/api/dashboard/admin/transactions`
  - `/api/dashboard/admin/gateway-accounts`
- Merchant Public API: `/api/v1/merchant/*`
  - Account status: `/api/v1/merchant/account/status`
- Checkout: `/checkout/{token}`
- SSLCommerz callbacks:
  - `/payments/sslcommerz/success`
  - `/payments/sslcommerz/fail`
  - `/payments/sslcommerz/cancel`
  - `/payments/sslcommerz/ipn`

## Verification
### Backend tests
```bash
cd backend
php artisan test
```

### Frontend tests/build
```bash
cd frontend
npm run test
npm run build
```

## Postman
- Collection: `/Users/refun/Desktop/saas/postman/BD-Billing-Merchant-API.postman_collection.json`
- Environment: `/Users/refun/Desktop/saas/postman/BD-Billing-Local.postman_environment.json`
- Set `merchant_secret_key` in Postman environment before running requests.

## Notes
- Live SSLCommerz payload fields are modularized in `SslCommerzGateway` with explicit TODO notes for production contract finalization.
- Local development supports end-to-end checkout via mock/sandbox mode when needed.
- `SSLCOMMERZ_MODE` controls provider mode shown in integrations/admin (`sandbox` or `live`).
- Merchant-specific commission is now stored per organization (`platform_fee_percent`, `gateway_fee_percent`) and used during payment finalization.
- Provider fee configuration (e.g., SSLCommerz gateway fee %) is configurable via admin gateway account API/UI.
- Merchant config supports `use_provider_gateway_fee` to choose provider fee or merchant-specific override.
- Merchant onboarding is built into dashboard auth flow (merchant users without a completed organization are redirected to onboarding).
- KYC profile data is stored in `merchant_kyc_profiles` and linked one-to-one with organization.
