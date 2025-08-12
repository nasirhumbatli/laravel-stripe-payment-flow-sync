<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\StripePaymentService;
use Illuminate\Http\Request;

class StripeCheckoutController extends Controller
{
    public function checkout(Request $request, StripePaymentService $service)
    {
        $data = $request->validate([
            'amount' => 'required|numeric|min:0.50',
            'currency' => 'required|string|size:3',
            'payment_method' => 'required|string',
        ]);

        $payment = Payment::create([
            'user_id' => $request->user()->id,
            'amount' => $data['amount'],
            'currency' => strtoupper($data['currency']),
            'status' => 'pending',
        ]);

        try {
            $transaction_id = $service->charge($payment->amount, $payment->currency, $data['payment_method'], [
                'user_id' => $request->user()->id,
                'payment_id' => $payment->id,
            ]);

            $payment->update([
                'status' => 'succeeded',
                'provider_txn_id' => $transaction_id,
            ]);

            return response()->json([
                'status' => 'success',
                'transaction_id' => $transaction_id,
                'payment_id' => $payment->id,
            ]);
        } catch (\Throwable $exception) {
            $payment->update([
                'status' => 'failed',
                'failure_message' => $exception->getMessage(),
            ]);

            return response()->json([
                'status' => 'failed',
                'payment_id' => $payment->id,
                'message' => 'Payment could not be completed.',
            ], 422);
        }
    }
}
