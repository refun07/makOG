<?php

namespace App\Http\Controllers\Api\V1\Merchant;

use App\Http\Controllers\Controller;
use App\Http\Resources\InvoiceResource;
use App\Models\Invoice;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        $invoices = Invoice::query()
            ->forOrganization($this->organizationId($request))
            ->with(['customer'])
            ->latest()
            ->paginate(50);

        return InvoiceResource::collection($invoices);
    }

    public function show(Request $request, Invoice $invoice)
    {
        abort_if($invoice->organization_id !== $this->organizationId($request), 404);

        return new InvoiceResource($invoice->load(['customer', 'lineItems']));
    }
}
