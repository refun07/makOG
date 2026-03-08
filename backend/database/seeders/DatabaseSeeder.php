<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\DunningRule;
use App\Models\GatewayAccount;
use App\Models\MerchantKycProfile;
use App\Models\Organization;
use App\Models\Plan;
use App\Models\User;
use App\Services\Auth\MerchantApiKeyService;
use App\Services\Billing\InvoiceService;
use App\Services\Billing\PaymentLinkService;
use App\Services\Billing\SubscriptionService;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function __construct(
        private readonly MerchantApiKeyService $apiKeyService,
        private readonly SubscriptionService $subscriptionService,
        private readonly InvoiceService $invoiceService,
        private readonly PaymentLinkService $paymentLinkService,
    ) {
    }

    public function run(): void
    {
        $admin = User::factory()->create([
            'name' => 'Platform Admin',
            'email' => 'admin@platform.test',
            'is_platform_admin' => true,
        ]);

        $merchantUser = User::factory()->create([
            'name' => 'Merchant Owner',
            'email' => 'merchant@platform.test',
        ]);

        $organization = Organization::factory()->create([
            'name' => 'Demo Merchant BD',
            'business_name' => 'Demo Merchant BD Ltd.',
            'slug' => 'demo-merchant-bd',
            'contact_name' => 'Merchant Owner',
            'contact_email' => 'merchant@platform.test',
            'contact_phone' => '01700000000',
            'business_address' => 'Dhaka, Bangladesh',
            'platform_fee_percent' => 2.50,
            'gateway_fee_percent' => 1.50,
            'use_provider_gateway_fee' => true,
            'onboarding_status' => 'completed',
            'onboarding_completed_at' => now(),
            'success_return_url' => null,
            'fail_return_url' => null,
            'cancel_return_url' => null,
        ]);

        $organization->users()->attach($merchantUser->id, ['role' => 'owner']);
        $organization->users()->attach($admin->id, ['role' => 'admin']);

        MerchantKycProfile::query()->updateOrCreate(
            ['organization_id' => $organization->id],
            [
                'business_type' => 'private_limited',
                'business_category' => 'saas',
                'trade_license_number' => 'TL-DEMO-001',
                'tin_number' => 'TIN-DEMO-001',
                'national_id_number' => 'NID-DEMO-001',
                'authorized_signatory_name' => 'Merchant Owner',
                'authorized_signatory_designation' => 'Owner',
                'authorized_signatory_nid' => 'NID-SIGN-001',
                'bank_account_name' => 'Demo Merchant BD Ltd',
                'bank_account_number' => '1234567890',
                'bank_name' => 'Demo Bank',
                'bank_branch' => 'Dhaka',
                'settlement_mobile' => '01700000000',
                'estimated_monthly_volume' => 100000,
                'expected_avg_ticket_size' => 499,
                'website_or_social_url' => 'https://merchant.example.com',
                'documents' => [
                    'trade_license_url' => 'https://example.com/docs/trade-license.pdf',
                    'signatory_nid_front_url' => 'https://example.com/docs/nid-front.jpg',
                    'signatory_nid_back_url' => 'https://example.com/docs/nid-back.jpg',
                    'bank_statement_url' => 'https://example.com/docs/bank-statement.pdf',
                ],
                'verification_status' => 'approved',
                'submitted_at' => now(),
                'reviewed_at' => now(),
                'reviewed_by' => $admin->id,
            ]
        );

        DunningRule::query()->create([
            'organization_id' => $organization->id,
            'pre_due_days' => [3, 1],
            'failed_retry_intervals' => [1, 3, 5],
            'max_retry_attempts' => 3,
            'grace_period_days' => 3,
            'cancel_after_grace' => true,
        ]);

        $customer = Customer::factory()->create([
            'organization_id' => $organization->id,
            'name' => 'Demo Customer',
            'email' => 'customer@example.com',
            'phone' => '01700000000',
        ]);

        $plan = Plan::factory()->create([
            'organization_id' => $organization->id,
            'name' => 'Starter Monthly',
            'code' => 'STARTER_MONTHLY',
            'trial_days' => 7,
            'grace_period_days' => 3,
        ]);

        $price = $plan->prices()->create([
            'currency' => 'BDT',
            'amount' => 499,
            'interval_unit' => 'month',
            'interval_count' => 1,
            'is_default' => true,
        ]);

        $subscription = $this->subscriptionService->create(
            organizationId: $organization->id,
            customer: $customer,
            plan: $plan,
            price: $price,
            externalId: 'sub_demo_001',
        );

        $invoice = $this->invoiceService->createForSubscription($subscription, now()->addDays(2));
        $this->paymentLinkService->createForInvoice($invoice);
        $this->apiKeyService->create($organization->id, 'Default Merchant Key', $merchantUser->id);

        GatewayAccount::query()->updateOrCreate(
            ['gateway_name' => 'sslcommerz'],
            [
                'account_label' => 'Platform Master SSLCommerz',
                'mode' => config('services.sslcommerz.mode', 'sandbox'),
                'is_active' => true,
                'config' => [
                    'supported_methods' => ['BKASH', 'NAGAD', 'VISA', 'MASTERCARD'],
                    'fees' => [
                        'gateway_fee_percent' => 1.50,
                        'settlement_delay_days' => 2,
                    ],
                ],
            ]
        );
    }
}
