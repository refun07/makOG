<?php

namespace Tests\Feature\Billing;

use App\Models\Organization;
use App\Services\Auth\MerchantApiKeyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MerchantApiKeyAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_merchant_api_requires_valid_secret_key(): void
    {
        $organization = Organization::factory()->create();
        [, $secret] = app(MerchantApiKeyService::class)->create($organization->id, 'Integration Key');

        $this->getJson('/api/v1/merchant/customers')->assertUnauthorized();

        $this->withHeader('Authorization', 'Bearer '.$secret)
            ->getJson('/api/v1/merchant/customers')
            ->assertOk();

        $this->withHeader('X-API-Key', $secret)
            ->getJson('/api/v1/merchant/plans')
            ->assertOk();
    }
}
