<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\VehicleController;
use App\Http\Controllers\Api\TariffController;
use App\Http\Controllers\Api\ParkingAreaController;
use App\Http\Controllers\Api\ParkingController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\OcrController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// Public routes
Route::post('/login', [AuthController::class, 'login']);

// Protected routes
Route::middleware('auth:sanctum')->group(function () {
    // Auth
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/profile', [AuthController::class, 'profile']);
    Route::post('/register', [AuthController::class, 'register']); // Admin only
    
    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index']);
    
    // Vehicles
    Route::apiResource('vehicles', VehicleController::class);
    
    // Tariffs
    Route::apiResource('tariffs', TariffController::class);
    
    // Parking Areas
    Route::apiResource('parking-areas', ParkingAreaController::class);
    
    // Parking Operations
    Route::prefix('parking')->group(function () {
        Route::post('/check-in', [ParkingController::class, 'checkIn']);
        Route::post('/check-out', [ParkingController::class, 'checkOut']);
        Route::get('/active', [ParkingController::class, 'active']);
        Route::get('/history', [ParkingController::class, 'history']);
        Route::get('/{id}', [ParkingController::class, 'show']);
    });
    
    // Payments
    Route::post('/payments', [PaymentController::class, 'store']);
    Route::get('/payments', [PaymentController::class, 'index']);
    Route::get('/payments/{id}', [PaymentController::class, 'show']);
    
    // Reports
    Route::prefix('reports')->group(function () {
        Route::get('/daily', [ReportController::class, 'daily']);
        Route::get('/monthly', [ReportController::class, 'monthly']);
        Route::get('/occupancy', [ReportController::class, 'occupancy']);
    });
    
    // OCR
    Route::prefix('ocr')->group(function () {
        Route::post('/scan', [OcrController::class, 'scan']);
        Route::get('/logs', [OcrController::class, 'logs']);
    });
});
