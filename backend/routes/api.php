<?php

/**
 * API Routes
 *
 * All routes are prefixed with /api. Sanctum auth middleware applied in bootstrap.
 * CORS is configured in config/cors.php for React frontend (credentials supported).
 */

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\RestaurantController;
use Illuminate\Support\Facades\Route;

// Public
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::get('/restaurants', [RestaurantController::class, 'index']);
Route::get('/restaurants/{restaurant}', [RestaurantController::class, 'show']);

// Protected
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);

    Route::post('/restaurants', [RestaurantController::class, 'store']);
    Route::put('/restaurants/{restaurant}', [RestaurantController::class, 'update']);
    Route::delete('/restaurants/{restaurant}', [RestaurantController::class, 'destroy']); // DELETE method

    Route::apiResource('bookings', BookingController::class);
    Route::get('/orders', [OrderController::class, 'index']);
    Route::post('/orders', [OrderController::class, 'store']);
    Route::get('/orders/{order}', [OrderController::class, 'show']);
    Route::put('/orders/{order}', [OrderController::class, 'update']);

    Route::get('/payments', [PaymentController::class, 'index']);
    Route::get('/payments/{payment}', [PaymentController::class, 'show']);
    Route::post('/payments/initiate', [PaymentController::class, 'initiate']);
    Route::get('/payments/stripe-success', [PaymentController::class, 'stripeSuccess']);
});

// Paytm callback (GET from Paytm redirect; no auth - do not place inside auth:sanctum)
Route::get('/payments/paytm-callback', [PaymentController::class, 'paytmCallback'])->name('payments.paytm-callback');
