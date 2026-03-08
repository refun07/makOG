<?php

namespace Database\Factories;

use App\Models\MerchantApiKey;
use App\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<MerchantApiKey> */
class MerchantApiKeyFactory extends Factory
{
    protected $model = MerchantApiKey::class;

    public function definition(): array
    {
        $prefix = 'mkey_'.Str::lower(Str::random(8));
        $secret = $prefix.'_'.Str::random(40);

        return [
            'organization_id' => Organization::factory(),
            'name' => 'Default Key',
            'key_prefix' => $prefix,
            'key_hash' => hash('sha256', $secret),
            'last_used_at' => null,
            'revoked_at' => null,
        ];
    }
}
