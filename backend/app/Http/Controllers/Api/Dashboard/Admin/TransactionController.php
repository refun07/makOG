<?php

namespace App\Http\Controllers\Api\Dashboard\Admin;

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
                'latestCallback',
                'latestIpnLog',
            ])
            ->withCount(['callbacks', 'ipnLogs']);

        if ($organizationId = $request->integer('organization_id')) {
            $query->where('organization_id', $organizationId);
        }

        if ($status = $request->string('status')->toString()) {
            $query->where('status', $status);
        }

        if ($from = $request->date('from')) {
            $query->whereDate('created_at', '>=', $from);
        }

        if ($to = $request->date('to')) {
            $query->whereDate('created_at', '<=', $to);
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($builder) use ($search): void {
                $builder
                    ->where('transaction_reference', 'like', "%{$search}%")
                    ->orWhere('gateway_reference', 'like', "%{$search}%");
            });
        }

        return TransactionResource::collection($query->latest()->paginate(30));
    }
}
