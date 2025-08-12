<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\StripeCheckoutController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');


Route::post('/checkout/stripe', [StripeCheckoutController::class, 'checkout'])->name('checkout.stripe')->middleware('auth:sanctum');
