<?php

namespace App\Services\Analytics;

use App\Models\Invoice;
use App\Models\Subscription;
use App\Models\Transaction;

class AnalyticsService
{
    public function overview(int $organizationId): array
    {
        $activeSubscriptions = Subscription::query()
            ->where('organization_id', $organizationId)
            ->whereIn('status', ['active', 'trialing'])
            ->count();

        $failedPayments = Transaction::query()
            ->where('organization_id', $organizationId)
            ->where('status', 'failed')
            ->where('created_at', '>=', now()->startOfMonth())
            ->count();

        $collectedRevenue = Transaction::query()
            ->where('organization_id', $organizationId)
            ->where('status', 'succeeded')
            ->sum('amount');

        $dueInvoices = Invoice::query()
            ->where('organization_id', $organizationId)
            ->whereIn('status', ['open', 'past_due'])
            ->count();

        $mrr = Invoice::query()
            ->where('organization_id', $organizationId)
            ->where('status', 'paid')
            ->where('paid_at', '>=', now()->subDays(30))
            ->sum('total');

        $churn = Subscription::query()
            ->where('organization_id', $organizationId)
            ->whereIn('status', ['canceled', 'expired'])
            ->where('updated_at', '>=', now()->startOfMonth())
            ->count();

        return [
            'mrr' => (float) $mrr,
            'active_subscriptions' => $activeSubscriptions,
            'failed_payments' => $failedPayments,
            'due_invoices' => $dueInvoices,
            'collected_revenue' => (float) $collectedRevenue,
            'churned_subscriptions' => $churn,
        ];
    }
}
