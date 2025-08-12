<?php

namespace App\Services;

use Stripe\StripeClient;

class StripePaymentService
{
    /**
     * Create a new class instance.
     */
    public function __construct(private StripeClient $stripeClient)
    {
    }

    public function charge(float $amount, string $currency, string $paymentMethod, $meta = []): string
    {
        $amountInCents = (int) round($amount * 100);

        $intent = $this->stripeClient->paymentIntents->create([
            'amount' => $amountInCents,
            'currency' => strtolower($currency),
            'payment_method' => $paymentMethod,
            'metadata' => $meta,
            'confirm' => true,
            'confirmation_method' => 'automatic',
        ]);

        if($intent->status !== 'succeeded') {
            throw new \RuntimeException('Stripe payment failed. Stripe status: ' . $intent->status);
        }

        return $intent->id;
    }
}
