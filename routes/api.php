<?php

use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\PatientTrackerController;
use App\Http\Controllers\ProductServiceController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\PatientPaymentController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::post('/submit-form', [CustomerController::class, 'store'])->name('submit-form');

Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
Route::post('/customers', [CustomerController::class, 'store']);
Route::put('/customers/{id}', [CustomerController::class, 'update']);
Route::patch('/customers/{id}', [CustomerController::class, 'updateStatus']);

// --- Patient Trackers API Routes ---
Route::apiResource('patient-trackers', PatientTrackerController::class);

// In routes/api.php
Route::get('/payments', [PatientPaymentController::class, 'index']);

Route::get('/product-services', [ProductServiceController::class, 'index']);
Route::post('/product-services', [ProductServiceController::class, 'store']);


Route::post('/customers/{id}/share', [CustomerController::class, 'share']);
Route::post('/customers/{id}/email', [CustomerController::class, 'email']);
Route::patch('/customers/{id}/read-status', [CustomerController::class, 'updateReadStatus']);
Route::delete('/customers/{id}', [CustomerController::class, 'destroy']);


Route::middleware(['throttle:5,1'])->group(function () {
    Route::post('/submit-payment-details', [PatientPaymentController::class, 'processPayment']);
});
