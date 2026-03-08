<?php

namespace App\Http\Controllers\Api\V1\Merchant;

use App\Http\Controllers\Controller;
use App\Http\Resources\TransactionResource;
use App\Models\Transaction;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    public function index(Request $request)
    {
        $transactions = Transaction::query()
            ->forOrganization($this->organizationId($request))
            ->with([
                'organization',
                'customer',
                'invoice',
                'subscription',
                'paymentLink',
                'checkoutSession',
                'ledgerEntry',
            ])
            ->withCount('callbacks')
            ->latest()
            ->paginate(50);

        return TransactionResource::collection($transactions);
    }

    public function show(Request $request, Transaction $transaction)
    {
        abort_if($transaction->organization_id !== $this->organizationId($request), 404);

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
