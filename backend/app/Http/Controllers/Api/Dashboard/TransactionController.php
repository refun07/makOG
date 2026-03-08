<?php

namespace App\Http\Controllers\Api\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Resources\TransactionResource;
use App\Models\Transaction;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    public function index(Request $request)
    {
        $query = Transaction::query()
            ->with([
                'organization',
                'customer',
                'invoice',
                'subscription',
                'paymentLink',
                'checkoutSession',
                'ledgerEntry',
            ])
            ->withCount('callbacks');

        if ($request->user()?->is_platform_admin) {
            $organizationId = $request->integer('organization_id');

            if ($organizationId > 0) {
                $query->where('organization_id', $organizationId);
            }
        } else {
            $query->forOrganization($this->organizationId($request));
        }

        if ($status = $request->string('status')->toString()) {
            $query->where('status', $status);
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($builder) use ($search): void {
                $builder
                    ->where('transaction_reference', 'like', "%{$search}%")
                    ->orWhere('gateway_reference', 'like', "%{$search}%");
            });
        }

        return TransactionResource::collection($query->latest()->paginate(20));
    }

    public function show(Request $request, Transaction $transaction)
    {
        $this->authorize('view', $transaction);

        return new TransactionResource(
            $transaction->load([
                'organization',
                'customer',
                'invoice',
                'subscription',
                'paymentLink',
                'checkoutSession',
                'ledgerEntry',
            ])->loadCount('callbacks')
        );
    }
}
