<?php

use App\Http\Controllers\Admin\AppointmentManagementController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ServiceManagementController;
use App\Http\Controllers\Admin\StaffManagementController;
use App\Http\Controllers\Booking\AppointmentController;
use App\Http\Controllers\Booking\BookingController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ServiceCatalogController;
use App\Http\Controllers\Staff\ScheduleController;
use App\Models\Service;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'services' => Service::where('active', true)->orderBy('price_egp')->limit(6)->get(),
    ]);
})->name('home');

Route::get('/services', [ServiceCatalogController::class, 'index'])->name('services.index');
Route::get('/services/{service:slug}', [ServiceCatalogController::class, 'show'])->name('services.show');

Route::middleware('auth')->group(function () {
    // Client booking
    Route::get('/book/{service:slug}', [BookingController::class, 'create'])->name('booking.create');
    Route::get('/book/{service:slug}/availability', [BookingController::class, 'availability'])->name('booking.availability');
    Route::post('/appointments', [BookingController::class, 'store'])->name('appointments.store');
    Route::get('/my-appointments', [AppointmentController::class, 'index'])->name('appointments.index');
    Route::post('/appointments/{appointment}/cancel', [AppointmentController::class, 'cancel'])->name('appointments.cancel');
    Route::post('/appointments/{appointment}/review', [AppointmentController::class, 'review'])->name('appointments.review');

    // Staff
    Route::middleware('role:staff,admin')->prefix('staff')->name('staff.')->group(function () {
        Route::get('/schedule', [ScheduleController::class, 'index'])->name('schedule');
        Route::post('/appointments/{appointment}/complete', [ScheduleController::class, 'complete'])->name('appointments.complete');
        Route::post('/appointments/{appointment}/no-show', [ScheduleController::class, 'noShow'])->name('appointments.no-show');
    });

    // Admin
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::resource('services', ServiceManagementController::class)->except(['show', 'destroy']);
        Route::get('/staff', [StaffManagementController::class, 'index'])->name('staff.index');
        Route::put('/staff/{staff}/hours', [StaffManagementController::class, 'updateHours'])->name('staff.hours');
        Route::get('/appointments', [AppointmentManagementController::class, 'index'])->name('appointments.index');
    });

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::get('/dashboard', function () {
    $user = auth()->user();

    return redirect()->route(match (true) {
        $user->isAdmin() => 'admin.dashboard',
        $user->isStaff() => 'staff.schedule',
        default => 'appointments.index',
    });
})->middleware('auth')->name('dashboard');

require __DIR__.'/auth.php';
