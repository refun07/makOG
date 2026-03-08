<?php

namespace App\Http\Controllers\Api\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Subscription;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function invoices(Request $request): StreamedResponse
    {
        $records = Invoice::query()->forOrganization($this->organizationId($request))->get();

        return $this->streamCsv('invoices.csv', ['id', 'invoice_number', 'status', 'total', 'amount_due', 'due_at'], $records->map(fn ($row) => [
            $row->id,
            $row->invoice_number,
            $row->status,
            $row->total,
            $row->amount_due,
            optional($row->due_at)->toDateTimeString(),
        ])->all());
    }

    public function subscriptions(Request $request): StreamedResponse
    {
        $records = Subscription::query()->forOrganization($this->organizationId($request))->with('customer')->get();

        return $this->streamCsv('subscriptions.csv', ['id', 'customer', 'status', 'plan_id', 'current_period_end'], $records->map(fn ($row) => [
            $row->id,
            $row->customer?->name,
            $row->status,
            $row->plan_id,
            optional($row->current_period_end)->toDateTimeString(),
        ])->all());
    }

    public function transactions(Request $request): StreamedResponse
    {
        $records = Transaction::query()->forOrganization($this->organizationId($request))->get();

        return $this->streamCsv('transactions.csv', ['id', 'transaction_reference', 'status', 'amount', 'platform_fee', 'gateway_fee', 'net_amount'], $records->map(fn ($row) => [
            $row->id,
            $row->transaction_reference,
            $row->status,
            $row->amount,
            $row->platform_fee,
            $row->gateway_fee,
            $row->net_amount,
        ])->all());
    }

    private function streamCsv(string $filename, array $headers, array $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows): void {
            $stream = fopen('php://output', 'w');
            fputcsv($stream, $headers);

            foreach ($rows as $row) {
                fputcsv($stream, $row);
            }

            fclose($stream);
        }, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    }
}
