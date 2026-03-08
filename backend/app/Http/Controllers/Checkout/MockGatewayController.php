<?php

namespace App\Http\Controllers\Checkout;

use App\Http\Controllers\Controller;
use App\Models\CheckoutSession;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MockGatewayController extends Controller
{
    public function show(Request $request, string $token): View
    {
        $session = CheckoutSession::query()->where('session_token', $token)->with('transaction')->firstOrFail();

        return view('checkout.mock-gateway', [
            'session' => $session,
            'successUrl' => route('payments.ssl.success', [
                'tran_id' => $session->transaction->transaction_reference,
                'val_id' => 'MOCKVAL'.strtoupper(str()->random(6)),
                'status' => 'VALID',
                'mock_status' => 'VALID',
            ]),
            'failUrl' => route('payments.ssl.fail', [
                'tran_id' => $session->transaction->transaction_reference,
                'status' => 'FAILED',
                'mock_status' => 'FAILED',
            ]),
            'cancelUrl' => route('payments.ssl.cancel', [
                'tran_id' => $session->transaction->transaction_reference,
                'status' => 'CANCELLED',
                'mock_status' => 'FAILED',
            ]),
        ]);
    }
}
