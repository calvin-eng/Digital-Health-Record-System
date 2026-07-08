<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ParentPortalController;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    Route::middleware('role:parent')->group(function () {
        Route::get('/patient', [ParentPortalController::class, 'patient']);
        Route::get('/maternal-records', [ParentPortalController::class, 'maternalRecords']);
        Route::get('/children', [ParentPortalController::class, 'children']);
        Route::get('/children/{child}/vaccinations', [ParentPortalController::class, 'vaccinations']);
        Route::get('/appointments', [ParentPortalController::class, 'appointments']);
        Route::get('/notifications', [ParentPortalController::class, 'notifications']);
        Route::post('/notifications/read', [ParentPortalController::class, 'markNotificationsRead']);
    });
});