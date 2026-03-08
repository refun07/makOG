<?php

namespace Tests\Feature\Billing;

use App\Models\GatewayAccount;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminGatewayFeeConfigTest extends TestCase
{
    use RefreshDatabase;

    public function test_platform_admin_can_manage_gateway_fee_configuration(): void
    {
        $admin = User::factory()->create([
            'is_platform_admin' => true,
        ]);

        $this->actingAs($admin)->getJson('/api/dashboard/admin/gateway-accounts')
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'gateway_name',
                        'account_label',
                        'fees' => [
                            'gateway_fee_percent',
                            'settlement_delay_days',
                        ],
                    ],
                ],
            ]);

        $gateway = GatewayAccount::query()->where('gateway_name', 'sslcommerz')->firstOrFail();

        $this->actingAs($admin)->patchJson("/api/dashboard/admin/gateway-accounts/{$gateway->id}", [
            'config' => [
                'fees' => [
                    'gateway_fee_percent' => 2.95,
                    'settlement_delay_days' => 3,
                ],
            ],
        ])->assertOk();

        $gateway->refresh();

        $this->assertSame(2.95, (float) data_get($gateway->config, 'fees.gateway_fee_percent'));
        $this->assertSame(3, (int) data_get($gateway->config, 'fees.settlement_delay_days'));
    }

    public function test_platform_admin_can_add_additional_gateway_account(): void
    {
        $admin = User::factory()->create([
            'is_platform_admin' => true,
        ]);

        $this->actingAs($admin)->postJson('/api/dashboard/admin/gateway-accounts', [
            'gateway_name' => 'paystation',
            'account_label' => 'PayStation Aggregator',
            'mode' => 'sandbox',
            'is_active' => true,
            'config' => [
                'supported_methods' => ['CARD', 'MFS'],
                'fees' => [
                    'gateway_fee_percent' => 2.25,
                    'settlement_delay_days' => 4,
                ],
            ],
        ])->assertCreated()
            ->assertJsonPath('data.gateway_name', 'paystation')
            ->assertJsonPath('data.fees.gateway_fee_percent', 2.25);

        $this->assertDatabaseHas('gateway_accounts', [
            'gateway_name' => 'paystation',
            'account_label' => 'PayStation Aggregator',
        ]);
    }

    public function test_platform_admin_gateway_name_with_spaces_is_normalized(): void
    {
        $admin = User::factory()->create([
            'is_platform_admin' => true,
        ]);

        $this->actingAs($admin)->postJson('/api/dashboard/admin/gateway-accounts', [
            'gateway_name' => 'Surjo Pay',
            'account_label' => 'Surjo Pay',
            'mode' => 'sandbox',
            'is_active' => true,
            'config' => [
                'supported_methods' => ['bkash', 'nagad'],
                'fees' => [
                    'gateway_fee_percent' => 1.50,
                    'settlement_delay_days' => 5,
                ],
            ],
        ])->assertCreated()
            ->assertJsonPath('data.gateway_name', 'surjo_pay')
            ->assertJsonPath('data.config.supported_methods.0', 'BKASH')
            ->assertJsonPath('data.config.supported_methods.1', 'NAGAD');

        $this->assertDatabaseHas('gateway_accounts', [
            'gateway_name' => 'surjo_pay',
            'account_label' => 'Surjo Pay',
        ]);
    }

    public function test_non_admin_cannot_access_gateway_fee_configuration(): void
    {
        $merchant = User::factory()->create([
            'is_platform_admin' => false,
        ]);
        $organization = Organization::factory()->create();
        $organization->users()->attach($merchant->id, ['role' => 'owner']);

        $this->actingAs($merchant)->withHeader('X-Organization-ID', (string) $organization->id)
            ->getJson('/api/dashboard/admin/gateway-accounts')
            ->assertForbidden();
    }
}
