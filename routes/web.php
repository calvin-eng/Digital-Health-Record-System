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
use App\Http\Controllers\Secretary\AppointmentRequestController;
use App\Http\Controllers\Rch\AppointmentController as RchAppointmentController;
use App\Http\Controllers\Rch\GrowthRecordController;
use App\Http\Controllers\Rch\VitaminRecordController;
use App\Http\Controllers\Rch\DewormingRecordController;
use App\Http\Controllers\Parent\PortalController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ActivityLogController;

Route::get('/', fn() => redirect()->route('login'));

require __DIR__ . '/auth.php';

Route::middleware(['auth', 'verified'])->group(function () {

    Route::post('language/{locale}', function(string $locale) {
        if (in_array($locale, ['en', 'sw'])) {
            session(['locale' => $locale]);
        }
        return back();
    })->name('language.switch')->middleware('auth');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::get('/profile/show', [ProfileController::class, 'show'])->name('profile.show');
    Route::post('/profile/update-info', [ProfileController::class, 'updateInfo'])->name('profile.update-info');
    Route::post('/profile/avatar', [ProfileController::class, 'avatar'])->name('profile.avatar');

    Route::post('/impersonate/leave', [UserController::class, 'impersonateLeave'])
        ->name('admin.impersonate.leave');

    Route::post('/notifications/read', function () {
        auth()->user()->unreadNotifications->markAsRead();
        return back();
    })->name('notifications.read');

    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'admin'])->name('dashboard');
        Route::resource('users', UserController::class)->except(['show']);
        Route::patch('/users/{user}/toggle-active', [UserController::class, 'toggleActive'])->name('users.toggle');
        Route::post('/users/{user}/impersonate', [UserController::class, 'impersonate'])->name('users.impersonate');
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/patients/pdf', [ReportController::class, 'exportPatientsPdf'])->name('reports.patients.pdf');
        Route::get('/reports/vaccinations/pdf', [ReportController::class, 'exportVaccinationsPdf'])->name('reports.vaccinations.pdf');
        Route::get('/reports/appointments/pdf', [ReportController::class, 'exportAppointmentsPdf'])->name('reports.appointments.pdf');
        Route::get('/reports/patients/xlsx', [ReportController::class, 'exportPatients'])->name('reports.patients.export');
        Route::get('/reports/vaccinations/xlsx', [ReportController::class, 'exportVaccinations'])->name('reports.vaccinations.export');
        Route::get('/reports/appointments/xlsx', [ReportController::class, 'exportAppointments'])->name('reports.appointments.export');
        Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');
    });

    Route::middleware('role:rch')->prefix('rch')->name('rch.')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'rch'])->name('dashboard');
        Route::resource('patients', RchPatientController::class)->only(['index', 'show']);
        Route::resource('patients.records', MaternalRecordController::class)->except(['index']);
        Route::resource('patients.children', ChildController::class)->except(['index']);
        Route::get('children/{child}', [ChildController::class, 'show'])->name('children.show');
        Route::resource('children.vaccinations', VaccinationController::class)->except(['index']);
        Route::resource('children.growth-records', GrowthRecordController::class)->only(['store', 'destroy']);
        Route::resource('children.vitamin-records', VitaminRecordController::class)->only(['store', 'destroy']);
        Route::resource('children.deworming-records', DewormingRecordController::class)->only(['store', 'destroy']);
        Route::resource('appointments', RchAppointmentController::class)->only(['index', 'update']);
    });

    Route::middleware('role:secretary')->prefix('secretary')->name('secretary.')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'secretary'])->name('dashboard');
        Route::resource('patients', PatientController::class);
        Route::resource('appointments', SecAppointmentController::class);
        Route::get('/appointment-requests', [AppointmentRequestController::class, 'index'])->name('appointment-requests.index');
        Route::post('/appointment-requests/{changeRequest}/approve', [AppointmentRequestController::class, 'approve'])->name('appointment-requests.approve');
        Route::post('/appointment-requests/{changeRequest}/reject', [AppointmentRequestController::class, 'reject'])->name('appointment-requests.reject');
    });

    Route::middleware('role:parent')->prefix('parent')->name('parent.')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'parent'])->name('dashboard');
        Route::get('/records', [PortalController::class, 'records'])->name('records');
        Route::get('/appointments', [PortalController::class, 'appointments'])->name('appointments');
        Route::get('/children/{child}/card', [PortalController::class, 'childCard'])->name('child.card');
    });
});
