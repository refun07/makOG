<?php

namespace App\Http\Controllers\Api\V1\Merchant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\StoreCustomerRequest;
use App\Http\Resources\CustomerResource;
use App\Models\Customer;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $customers = Customer::query()
            ->forOrganization($this->organizationId($request))
            ->latest()
            ->paginate(50);

        return CustomerResource::collection($customers);
    }

    public function store(StoreCustomerRequest $request)
    {
        $customer = Customer::query()->create([
            ...$request->validated(),
            'organization_id' => $this->organizationId($request),
        ]);

        return (new CustomerResource($customer))->response()->setStatusCode(201);
    }

    public function show(Request $request, Customer $customer)
    {
        abort_if($customer->organization_id !== $this->organizationId($request), 404);

        return new CustomerResource($customer);
    }
}
