<?php

namespace App\Http\Controllers\Api\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Resources\InvoiceResource;
use App\Models\Invoice;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        $query = Invoice::query()->forOrganization($this->organizationId($request))->with(['customer']);

        if ($status = $request->string('status')->toString()) {
            $query->where('status', $status);
        }

        return InvoiceResource::collection($query->latest()->paginate(20));
    }

    public function show(Request $request, Invoice $invoice)
    {
        $this->authorize('view', $invoice);

        return new InvoiceResource($invoice->load(['customer', 'lineItems']));
    }
}
