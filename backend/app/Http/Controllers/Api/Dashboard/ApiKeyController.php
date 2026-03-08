<?php

namespace App\Http\Controllers\Api\Dashboard;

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
        $keys = MerchantApiKey::query()->forOrganization($this->organizationId($request))->latest()->paginate(20);

        return MerchantApiKeyResource::collection($keys);
    }

    public function store(StoreApiKeyRequest $request): JsonResponse
    {
        [$apiKey, $plainTextKey] = $this->apiKeyService->create(
            organizationId: $this->organizationId($request),
            name: $request->validated('name'),
            createdBy: $request->user()?->id,
        );

        return response()->json([
            'data' => new MerchantApiKeyResource($apiKey),
            'secret_key' => $plainTextKey,
            'message' => 'Save this key now. It will not be shown again.',
        ], 201);
    }

    public function rotate(Request $request, MerchantApiKey $merchantApiKey): JsonResponse
    {
        $this->authorize('update', $merchantApiKey);

        [$newKey, $plainTextKey] = $this->apiKeyService->rotate($merchantApiKey, $request->user()?->id);

        return response()->json([
            'data' => new MerchantApiKeyResource($newKey),
            'secret_key' => $plainTextKey,
        ]);
    }

    public function revoke(Request $request, MerchantApiKey $merchantApiKey): JsonResponse
    {
        $this->authorize('update', $merchantApiKey);

        $this->apiKeyService->revoke($merchantApiKey);

        return response()->json(['message' => 'API key revoked.']);
    }
}
