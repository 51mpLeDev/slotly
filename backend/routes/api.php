<?php

use App\Http\Controllers\Api\AdminBookingController;
use App\Http\Controllers\Api\AdminDashboardController;
use App\Http\Controllers\Api\AdminScheduleController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ClientBookingController;
use App\Http\Controllers\Api\PublicBookingController;
use App\Http\Controllers\Api\WebhookSinkController;
use Illuminate\Support\Facades\Route;

Route::post('/auth/send-code', [AuthController::class, 'sendCode']);
Route::post('/auth/verify-code', [AuthController::class, 'verifyCode']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);
});

Route::middleware(['auth:sanctum', 'role:admin'])->prefix('admin')->group(function () {
    Route::get('/schedule', [AdminScheduleController::class, 'show']);
    Route::post('/schedule', [AdminScheduleController::class, 'store']);
    Route::put('/schedule', [AdminScheduleController::class, 'update']);
    Route::get('/bookings', [AdminBookingController::class, 'index']);
    Route::get('/dashboard', [AdminDashboardController::class, 'show']);
});

Route::get('/public/{slug}', [PublicBookingController::class, 'show']);
Route::get('/public/{slug}/availability', [PublicBookingController::class, 'availability']);
Route::post('/public/{slug}/book', [PublicBookingController::class, 'book'])
    ->middleware(['auth:sanctum', 'role:client']);

Route::middleware(['auth:sanctum', 'role:client'])->prefix('client')->group(function () {
    Route::get('/bookings', [ClientBookingController::class, 'index']);
    Route::post('/bookings/{id}/cancel', [ClientBookingController::class, 'cancel']);
});

Route::post('/dev/webhook-sink', [WebhookSinkController::class, 'store']);
