# Backend (Laravel 11)

API-first backend for the BD subscription billing platform.

## Modules
- Auth (Sanctum)
- Organizations / memberships
- Merchant KYC profiles and admin review
- Merchant API keys (hashed, rotate/revoke)
- Customers / plans / subscriptions
- Invoices / line items
- Payment links / hosted checkout
- SSLCommerz gateway abstraction (platform-owned)
- Callback/IPN processing (idempotent)
- Merchant webhooks + retry
- Dunning/reminders
- Ledger / settlements
- Analytics / audit logs / CSV export

## Commands
- `billing:generate-renewal-invoices`
- `billing:create-renewal-payment-links`
- `billing:send-pre-due-reminders`
- `billing:send-failed-payment-reminders`
- `billing:retry-merchant-webhooks`
- `billing:expire-subscriptions`
- `billing:reconcile-pending-transactions`
- `billing:update-ledgers`
- `billing:refresh-dashboard-metrics`

## Tests
```bash
php artisan test
```

## Core Flow
1. Merchant creates resource via `/api/v1/merchant/*` with API key.
2. Platform creates invoice/payment link.
3. Customer opens `/checkout/{token}`.
4. Platform starts SSLCommerz session using platform credentials.
5. Callback/IPN returns to platform backend.
6. Platform verifies + finalizes transaction internally.
7. Platform updates invoice/subscription/ledger and sends signed merchant webhook.

## Merchant API Payment Activation Guard
- Payment-creation endpoints now enforce merchant readiness server-side.
- If org onboarding is not `completed`, API returns:
  - `403`
  - `error_code=merchant_payments_not_enabled`
- Use `GET /api/v1/merchant/account/status` to check activation + auth context before attempting payment operations.

## Multi-Aggregator Gateway Config
- Admin can now configure multiple gateway aggregators (not only SSLCommerz) from gateway account APIs/UI.
- Merchant integrations UI reads all configured gateway accounts and shows per-aggregator mode, methods, and provider fee.

## KYC Lifecycle
- Merchant onboarding submission creates/updates a KYC profile and sets org to `kyc_pending`.
- Platform admin approves/rejects KYC through merchant admin update API:
  - approve -> organization `onboarding_status=completed`
  - reject -> organization `onboarding_status=rejected` with rejection reason
- Merchant can resubmit onboarding/KYC after rejection.

## SSLCommerz Mode Configuration
- Set `SSLCOMMERZ_MODE=sandbox` for sandbox/test account usage.
- Set `SSLCOMMERZ_MODE=live` for production.
- `SSLCOMMERZ_MOCK_MODE` is only for local mock checkout behavior and should not be used to represent real provider mode.
- Use admin endpoint `PATCH /api/dashboard/admin/gateway-accounts/{gatewayAccount}` to update provider fee + mode shown in dashboard.

## Onboarding & Admin
- Merchant onboarding status and completion:
  - `GET /api/dashboard/onboarding/status`
  - `POST /api/dashboard/onboarding/complete`
- Platform admin onboarding and control:
  - `GET /api/dashboard/admin/merchants`
  - `POST /api/dashboard/admin/merchants`
  - `PATCH /api/dashboard/admin/merchants/{organization}`
  - `GET /api/dashboard/admin/transactions`
  - `GET /api/dashboard/admin/gateway-accounts`
  - `PATCH /api/dashboard/admin/gateway-accounts/{gatewayAccount}`

## Commission Model
- Each organization stores `platform_fee_percent` and `gateway_fee_percent`.
- Each organization also stores `use_provider_gateway_fee`:
  - `true`: gateway fee comes from provider (gateway account) config.
  - `false`: gateway fee comes from merchant override (`gateway_fee_percent`).
- Gateway-provider fee config is stored on `gateway_accounts.config.fees`.
- Payment finalization resolves rates using provider + merchant config and snapshots fee source in transaction meta.
