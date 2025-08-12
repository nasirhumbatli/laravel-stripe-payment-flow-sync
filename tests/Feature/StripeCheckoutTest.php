<?php

use App\Models\User;
use App\Services\StripePaymentService;

it('charges with stripe successfully', function () {
    $user = User::factory()->create();

    $fakePaymentService = new class extends StripePaymentService {
        public function __construct() {}
        public function charge(float $amount, string $currency, string $paymentMethod, $meta = []): string
        {
            return "txn_id_aa3lksdfj754";
        }
    };

    $this->app->instance(StripePaymentService::class, $fakePaymentService);

    $response = $this->actingAs($user, 'sanctum')->postJson('/api/checkout/stripe', [
        'amount' => 14.44,
        'currency' => 'USD',
        'payment_method' => 'pm_fake',
    ]);

    $response->assertOk()->assertJson([
        'status' => 'success',
        'transaction_id' => 'txn_id_aa3lksdfj754',
    ]);

    $this->assertDatabaseHas('payments', [
        'user_id' => $user->id,
        'status' => 'succeeded',
        'provider_txn_id' => 'txn_id_aa3lksdfj754',
        'amount' => 14.44,
        'currency' => 'USD',
    ]);
});

it('stores failure on stripe errors', function () {
    $user = User::factory()->create();

    $fakePaymentService = new class extends StripePaymentService {
        public function __construct() {}
        public function charge(float $amount, string $currency, string $paymentMethod, $meta = []): string
        {
            throw new RuntimeException('Card declined');
        }
    };

    $this->app->instance(StripePaymentService::class, $fakePaymentService);

    $response = $this->actingAs($user, 'sanctum')->postJson('/api/checkout/stripe', [
        'amount' => 50,
        'currency' => 'EUR',
        'payment_method' => 'pm_fake',
    ]);

    $response->assertStatus(422)->assertJson([
        'status' => 'failed',
        'message' => 'Payment could not be completed.',
    ]);

    $this->assertDatabaseHas('payments', [
        'user_id' => $user->id,
        'status' => 'failed',
        'failure_message' => 'Card declined',
    ]);
});
