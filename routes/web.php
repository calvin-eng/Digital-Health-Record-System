<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Secretary\PatientController;
use App\Http\Controllers\Rch\PatientController as RchPatientController;
use App\Http\Controllers\Rch\MaternalRecordController;
use App\Http\Controllers\Rch\ChildController;
use App\Http\Controllers\Rch\VaccinationController;
use App\Http\Controllers\Secretary\AppointmentController as SecAppointmentController;
use App\Http\Controllers\Rch\AppointmentController as RchAppointmentController;
use App\Http\Controllers\Parent\PortalController;
use App\Http\Controllers\Admin\UserController;

Route::get('/', fn() => redirect()->route('login'));

require __DIR__ . '/auth.php';

Route::middleware(['auth', 'verified'])->group(function () {

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::post('/notifications/read', function () {
        auth()->user()->unreadNotifications->markAsRead();
        return back();
    })->name('notifications.read');

    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'admin'])->name('dashboard');
        Route::resource('users', UserController::class)->except(['show']);
        Route::patch('/users/{user}/toggle-active', [UserController::class, 'toggleActive'])->name('users.toggle');
    });

    Route::middleware('role:rch')->prefix('rch')->name('rch.')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'rch'])->name('dashboard');
        Route::resource('patients', RchPatientController::class)->only(['index', 'show']);
        Route::resource('patients.records', MaternalRecordController::class)->except(['index']);
        Route::resource('patients.children', ChildController::class)->except(['index']);
        Route::resource('children.vaccinations', VaccinationController::class)->except(['index']);
        Route::resource('appointments', RchAppointmentController::class)->only(['index', 'update']);
    });

    Route::middleware('role:secretary')->prefix('secretary')->name('secretary.')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'secretary'])->name('dashboard');
        Route::resource('patients', PatientController::class);
        Route::resource('appointments', SecAppointmentController::class);
    });

    Route::middleware('role:parent')->prefix('parent')->name('parent.')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'parent'])->name('dashboard');
        Route::get('/records', [PortalController::class, 'records'])->name('records');
        Route::get('/appointments', [PortalController::class, 'appointments'])->name('appointments');
    });
});
