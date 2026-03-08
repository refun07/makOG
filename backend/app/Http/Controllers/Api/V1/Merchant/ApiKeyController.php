<?php

namespace App\Http\Controllers\Api\V1\Merchant;

use App\Http\Controllers\Controller;
use App\Http\Requests\ApiKey\StoreApiKeyRequest;
use App\Http\Resources\MerchantApiKeyResource;
use App\Models\MerchantApiKey;
use App\Services\Auth\MerchantApiKeyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ApiKeyController extends Controller
{
    public function __construct(private readonly MerchantApiKeyService $apiKeyService)
    {
    }

    public function index(Request $request)
    {
        $keys = MerchantApiKey::query()
            ->forOrganization($this->organizationId($request))
            ->latest()
            ->paginate(20);

        return MerchantApiKeyResource::collection($keys);
    }

    public function store(StoreApiKeyRequest $request): JsonResponse
    {
        [$apiKey, $plainText] = $this->apiKeyService->create(
            organizationId: $this->organizationId($request),
            name: $request->validated('name')
        );

        return response()->json([
            'data' => new MerchantApiKeyResource($apiKey),
            'secret_key' => $plainText,
        ], 201);
    }

    public function rotate(Request $request, MerchantApiKey $apiKey): JsonResponse
    {
        abort_if($apiKey->organization_id !== $this->organizationId($request), 404);

        [$newKey, $plainText] = $this->apiKeyService->rotate($apiKey);

        return response()->json([
            'data' => new MerchantApiKeyResource($newKey),
            'secret_key' => $plainText,
        ]);
    }

    public function revoke(Request $request, MerchantApiKey $apiKey): JsonResponse
    {
        abort_if($apiKey->organization_id !== $this->organizationId($request), 404);

        $this->apiKeyService->revoke($apiKey);

        return response()->json(['message' => 'API key revoked.']);
    }
}
