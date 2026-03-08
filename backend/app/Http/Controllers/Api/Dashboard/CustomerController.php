<?php

namespace App\Http\Controllers\Api\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\StoreCustomerRequest;
use App\Http\Resources\CustomerResource;
use App\Models\Customer;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $query = Customer::query()->forOrganization($this->organizationId($request));

        if ($search = $request->string('search')->toString()) {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        return CustomerResource::collection($query->latest()->paginate(20));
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
        $this->authorize('view', $customer);

        return new CustomerResource($customer);
    }
}
