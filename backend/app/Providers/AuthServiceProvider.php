<?php

namespace App\Providers;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\MerchantApiKey;
use App\Models\MerchantWebhookEndpoint;
use App\Models\PaymentLink;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Transaction;
use App\Policies\OrganizationScopedPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    protected $policies = [
        Customer::class => OrganizationScopedPolicy::class,
        Plan::class => OrganizationScopedPolicy::class,
        Subscription::class => OrganizationScopedPolicy::class,
        Invoice::class => OrganizationScopedPolicy::class,
        PaymentLink::class => OrganizationScopedPolicy::class,
        Transaction::class => OrganizationScopedPolicy::class,
        MerchantApiKey::class => OrganizationScopedPolicy::class,
        MerchantWebhookEndpoint::class => OrganizationScopedPolicy::class,
    ];

    public function boot(): void
    {
        $this->registerPolicies();
    }
}
