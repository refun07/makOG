<?php

namespace App\Services\Auth;

use App\Models\MerchantApiKey;
use Illuminate\Support\Str;

class MerchantApiKeyService
{
    public function create(int $organizationId, string $name, ?int $createdBy = null): array
    {
        $prefix = 'mkey_'.Str::lower(Str::random(8));
        $secretPart = Str::random(40);
        $plainText = $prefix.'_'.$secretPart;

        $apiKey = MerchantApiKey::create([
            'organization_id' => $organizationId,
            'created_by' => $createdBy,
            'name' => $name,
            'key_prefix' => $prefix,
            'key_hash' => hash('sha256', $plainText),
        ]);

        return [$apiKey, $plainText];
    }

    public function rotate(MerchantApiKey $key, ?int $createdBy = null): array
    {
        $key->update(['revoked_at' => now()]);

        return $this->create($key->organization_id, $key->name.' (rotated)', $createdBy);
    }

    public function revoke(MerchantApiKey $key): MerchantApiKey
    {
        $key->update(['revoked_at' => now()]);

        return $key->refresh();
    }

    public function findActiveBySecret(string $plainTextSecret): ?MerchantApiKey
    {
        if (! preg_match('/^(mkey_[a-zA-Z0-9]{8})_[a-zA-Z0-9]{40}$/', $plainTextSecret, $matches)) {
            return null;
        }

        $prefix = $matches[1];

        $apiKey = MerchantApiKey::query()
            ->where('key_prefix', $prefix)
            ->whereNull('revoked_at')
            ->where(function ($query): void {
                $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->first();

        if (! $apiKey) {
            return null;
        }

        return hash_equals($apiKey->key_hash, hash('sha256', $plainTextSecret)) ? $apiKey : null;
    }
}
