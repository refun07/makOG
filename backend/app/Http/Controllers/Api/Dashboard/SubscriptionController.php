<?php

namespace App\Http\Controllers\Api\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Requests\Subscription\StoreSubscriptionRequest;
use App\Http\Resources\SubscriptionResource;
use App\Models\Customer;
use App\Models\Plan;
use App\Models\PlanPrice;
use App\Models\Subscription;
use App\Services\Billing\InvoiceService;
use App\Services\Billing\PaymentLinkService;
use App\Services\Billing\SubscriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SubscriptionController extends Controller
{
    public function __construct(
        private readonly SubscriptionService $subscriptionService,
        private readonly InvoiceService $invoiceService,
        private readonly PaymentLinkService $paymentLinkService,
    ) {
    }

    public function index(Request $request)
    {
        $subscriptions = Subscription::query()
            ->forOrganization($this->organizationId($request))
            ->with(['customer', 'plan'])
            ->latest()
            ->paginate(20);

        return SubscriptionResource::collection($subscriptions);
    }

    public function store(StoreSubscriptionRequest $request): JsonResponse
    {
        $orgId = $this->organizationId($request);
        $validated = $request->validated();

        $customer = Customer::query()->forOrganization($orgId)->findOrFail($validated['customer_id']);
        $plan = Plan::query()->forOrganization($orgId)->findOrFail($validated['plan_id']);
        $price = isset($validated['plan_price_id'])
            ? PlanPrice::query()->where('plan_id', $plan->id)->findOrFail($validated['plan_price_id'])
            : $plan->prices()->where('is_default', true)->firstOrFail();

        $subscription = $this->subscriptionService->create(
            organizationId: $orgId,
            customer: $customer,
            plan: $plan,
            price: $price,
            externalId: $validated['external_id'] ?? null,
            billingMode: $validated['billing_mode'] ?? 'invoice_based',
        );

        $payload = [
            'subscription' => new SubscriptionResource($subscription->load(['customer', 'plan'])),
        ];

        if (($validated['create_invoice_now'] ?? false) === true) {
            $invoice = $this->invoiceService->createForSubscription($subscription, now()->addDays((int) ($validated['due_in_days'] ?? 0)));
            $paymentLink = $this->paymentLinkService->createForInvoice($invoice, $this->organization($request)?->success_return_url);
            $payload['invoice_id'] = $invoice->id;
            $payload['payment_link_url'] = route('checkout.show', ['token' => $paymentLink->token]);
        }

        return response()->json($payload, 201);
    }

    public function show(Request $request, Subscription $subscription)
    {
        $this->authorize('view', $subscription);

        return new SubscriptionResource($subscription->load(['customer', 'plan', 'items']));
    }
}
