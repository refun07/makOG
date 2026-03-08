<?php

namespace Tests\Feature\Billing;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Billing\Concerns\CreatesBillingFixtures;
use Tests\TestCase;

class AdminTransactionVisibilityTest extends TestCase
{
    use CreatesBillingFixtures;
    use RefreshDatabase;

    public function test_platform_admin_can_see_cross_merchant_transaction_feed(): void
    {
        $this->createBillingContext();
        $this->createBillingContext();

        $admin = User::factory()->create([
            'is_platform_admin' => true,
        ]);

        $this->actingAs($admin)->getJson('/api/dashboard/admin/transactions')
            ->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'transaction_reference',
                        'status',
                        'organization',
                        'customer',
                        'invoice',
                        'ledger_entry',
                        'callbacks_count',
                    ],
                ],
            ]);
    }
}

