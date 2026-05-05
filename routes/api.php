<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\PropertyController;
use App\Http\Controllers\Api\RepairMasterController;
use App\Http\Controllers\Api\RepairRequestController;
use App\Http\Controllers\Api\RoomController;
use App\Http\Controllers\Api\TenantController;

Route::get('/login', function () {
    return response()->json([
        'message' => 'Unauthenticated',
    ], 401);
})->name('login');

// Public routes (mobile app)
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Protected routes (require API token)
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);
    Route::apiResource('properties', controller: PropertyController::class);
    Route::apiResource('rooms', RoomController::class);
    Route::apiResource('payments', PaymentController::class);
    Route::post('/payments/repair', [PaymentController::class, 'repair']);
    Route::post('/payments/penalty', [PaymentController::class, 'payPenalty']);
    Route::apiResource('tenants', TenantController::class);
    Route::apiResource('repairs', RepairMasterController::class);
    Route::post('/tenants/penalty', [TenantController::class, 'penalty']);
    Route::apiResource('repair_request', RepairRequestController::class);
    Route::post('/repair_request/payment', [RepairRequestController::class, 'processPayment']);
    Route::post('/repair_request/additional', [RepairRequestController::class, 'additional']);
});
