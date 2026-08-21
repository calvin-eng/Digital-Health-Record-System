<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ChildController;
use App\Http\Controllers\Api\ParentPortalController;
use App\Http\Controllers\Api\ProfileController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/profile/picture', [ProfileController::class, 'uploadProfilePicture']);
    Route::delete('/profile/picture', [ProfileController::class, 'deleteProfilePicture']);
    Route::put('/profile', [ProfileController::class, 'updateProfile']);
    Route::post('/profile/change-password', [ProfileController::class, 'changePassword']);

    Route::middleware('role:rch')->prefix('children/{child}')->group(function () {
        Route::post('/vaccinations', [ChildController::class, 'storeVaccination']);
        Route::post('/growth-records', [ChildController::class, 'storeGrowthRecord']);
        Route::post('/vitamin-records', [ChildController::class, 'storeVitaminRecord']);
        Route::post('/deworming-records', [ChildController::class, 'storeDewormingRecord']);
    });

    Route::middleware('role:parent')->group(function () {
        Route::get('/patient', [ParentPortalController::class, 'patient']);
        Route::get('/maternal-records', [ParentPortalController::class, 'maternalRecords']);
        Route::get('/patient/maternal-progress', [ParentPortalController::class, 'maternalProgress']);
        Route::get('/children', [ParentPortalController::class, 'children']);
        Route::get('/children/{child}/vaccinations', [ParentPortalController::class, 'vaccinations']);
        Route::get('/children/{child}/health-summary', [ChildController::class, 'healthSummary']);
        Route::get('/appointments', [ParentPortalController::class, 'appointments']);
        Route::post('/appointments/{appointment}/arrive', [ParentPortalController::class, 'markArrived']);
        Route::post('/appointments/{appointment}/request-change', [ParentPortalController::class, 'requestChange']);
        Route::post('/appointment-requests', [ParentPortalController::class, 'storeAppointmentRequest']);
        Route::get('/badge', [ParentPortalController::class, 'badge']);
        Route::get('/notifications', [ParentPortalController::class, 'notifications']);
        Route::post('/notifications/read', [ParentPortalController::class, 'markNotificationsRead']);
    });
});
