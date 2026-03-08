<?php

namespace App\Http\Controllers\Api\V1\Merchant;

use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentLink\StorePaymentLinkRequest;
use App\Http\Resources\PaymentLinkResource;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\PaymentLink;
use App\Services\Billing\PaymentLinkService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentLinkController extends Controller
{
    public function __construct(private readonly PaymentLinkService $paymentLinkService)
    {
    }

    public function index(Request $request)
    {
        $links = PaymentLink::query()
            ->forOrganization($this->organizationId($request))
            ->latest()
            ->paginate(50);

        return PaymentLinkResource::collection($links);
    }

    public function store(StorePaymentLinkRequest $request): JsonResponse
    {
        $orgId = $this->organizationId($request);
        $validated = $request->validated();

        if (isset($validated['invoice_id'])) {
            $invoice = Invoice::query()->forOrganization($orgId)->findOrFail($validated['invoice_id']);
            $link = $this->paymentLinkService->createForInvoice($invoice, $validated['merchant_return_url'] ?? null);

            return (new PaymentLinkResource($link))->response()->setStatusCode(201);
        }

        $customer = isset($validated['customer_id'])
            ? Customer::query()->forOrganization($orgId)->findOrFail($validated['customer_id'])
            : null;

        $link = $this->paymentLinkService->createOneTime(
            organizationId: $orgId,
            customer: $customer,
            title: $validated['title'],
            amount: (float) $validated['amount'],
            currency: strtoupper($validated['currency'] ?? 'BDT'),
            returnUrl: $validated['merchant_return_url'] ?? null,
        );

        return (new PaymentLinkResource($link))->response()->setStatusCode(201);
    }

    public function createRenewalLink(Request $request, Invoice $invoice)
    {
        abort_if($invoice->organization_id !== $this->organizationId($request), 404);

        $link = $this->paymentLinkService->createForInvoice($invoice);

        return response()->json([
            'data' => new PaymentLinkResource($link),
        ], 201);
    }

    public function show(Request $request, PaymentLink $paymentLink)
    {
        abort_if($paymentLink->organization_id !== $this->organizationId($request), 404);

        return new PaymentLinkResource($paymentLink);
    }
}
