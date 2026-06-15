<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\RentalListingController;
use App\Http\Controllers\Api\ReservationController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);
});

Route::get('rental-listings', [RentalListingController::class, 'index']);
Route::get('rental-listings/{id}', [RentalListingController::class, 'show']);
Route::get('rental-listings/{id}/availability', [RentalListingController::class, 'availability']);

Route::middleware('auth:sanctum')->group(function () {

    Route::post('auth/logout', [AuthController::class, 'logout']);

    Route::get('user/profile', [UserController::class, 'profile']);

    // Rental Listings (write — owner only, enforced via Gate inside controller)
    Route::post('rental-listings', [RentalListingController::class, 'store']);
    Route::put('rental-listings/{id}', [RentalListingController::class, 'update']);
    Route::delete('rental-listings/{id}', [RentalListingController::class, 'destroy']);

    // Reservations
    Route::get('reservations', [ReservationController::class, 'index']);
    Route::post('reservations', [ReservationController::class, 'store']);
    Route::get('reservations/{id}', [ReservationController::class, 'show']);
    Route::patch('reservations/{id}/cancel', [ReservationController::class, 'cancel']);
});
