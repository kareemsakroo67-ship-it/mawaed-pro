<?php

use App\Http\Controllers\Admin\AppointmentManagementController;
use App\Http\Controllers\Admin\BusinessSettingController;
use App\Http\Controllers\Admin\CalendarController;
use App\Http\Controllers\Admin\ClientController;
use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\Admin\ReportsController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\QueueController as AdminQueueController;
use App\Http\Controllers\Admin\ServiceManagementController;
use App\Http\Controllers\Admin\StaffManagementController;
use App\Http\Controllers\Booking\AppointmentController;
use App\Http\Controllers\Booking\BookingController;
use App\Http\Controllers\Booking\ManageBookingController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Queue\QueueController;
use App\Http\Controllers\ServiceCatalogController;
use App\Http\Controllers\Staff\ScheduleController;
use App\Models\Service;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'services' => Service::where('active', true)->orderBy('price_egp')->limit(6)->get(),
        'reviews' => \App\Models\Review::with(['client:id,name', 'appointment.service:id,name'])
            ->where('rating', '>=', 4)->whereNotNull('comment')
            ->latest()->limit(6)->get()
            ->map(fn ($r) => [
                'name' => \Illuminate\Support\Str::before($r->client->name, ' '),
                'service' => $r->appointment->service->name,
                'rating' => $r->rating,
                'comment' => $r->comment,
            ]),
    ]);
})->name('home');

Route::get('/services', [ServiceCatalogController::class, 'index'])->name('services.index');
Route::get('/services/{service:slug}', [ServiceCatalogController::class, 'show'])->name('services.show');

// Public booking (guest booking by name + phone, no account needed)
Route::get('/book/{service:slug}', [BookingController::class, 'create'])->name('booking.create');
Route::get('/book/{service:slug}/availability', [BookingController::class, 'availability'])->name('booking.availability');
Route::post('/appointments', [BookingController::class, 'store'])->name('appointments.store');
Route::get('/check-code', [BookingController::class, 'checkCode'])->name('booking.check-code');
Route::get('/manage-booking', [ManageBookingController::class, 'create'])->name('booking.manage');
Route::post('/manage-booking', [ManageBookingController::class, 'find'])->name('booking.manage.find');
Route::post('/manage-booking/cancel', [ManageBookingController::class, 'cancel'])->name('booking.manage.cancel');

Route::get('/queue', [QueueController::class, 'index'])->name('queue.index');
Route::post('/queue', [QueueController::class, 'store'])->name('queue.store');
Route::get('/queue/{reference}', [QueueController::class, 'show'])->name('queue.ticket');
Route::post('/queue/{reference}/cancel', [QueueController::class, 'cancel'])->name('queue.cancel');

Route::middleware('auth')->group(function () {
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
        Route::get('/appointments/create', [AppointmentManagementController::class, 'create'])->name('appointments.create');
        Route::post('/appointments', [AppointmentManagementController::class, 'store'])->name('appointments.store');
        Route::post('/appointments/{appointment}/reschedule', [AppointmentManagementController::class, 'reschedule'])->name('appointments.reschedule');
        Route::post('/appointments/{appointment}/cancel', [AppointmentManagementController::class, 'cancel'])->name('appointments.cancel');
        Route::get('/blocks', [AppointmentManagementController::class, 'blocks'])->name('blocks');
        Route::post('/slots/block', [AppointmentManagementController::class, 'block'])->name('slots.block');
        Route::post('/slots/unblock', [AppointmentManagementController::class, 'unblock'])->name('slots.unblock');
        Route::get('/queue', [AdminQueueController::class, 'index'])->name('queue.index');
        Route::post('/queue/call-next', [AdminQueueController::class, 'callNext'])->name('queue.call-next');
        Route::post('/queue/{ticket}/done', [AdminQueueController::class, 'done'])->name('queue.done');
        Route::post('/queue/{ticket}/no-show', [AdminQueueController::class, 'noShow'])->name('queue.no-show');
        Route::post('/queue/{ticket}/remove', [AdminQueueController::class, 'remove'])->name('queue.remove');
        Route::get('/calendar', [CalendarController::class, 'index'])->name('calendar.index');
        Route::get('/reports', [ReportsController::class, 'index'])->name('reports.index');
        Route::get('/coupons', [CouponController::class, 'index'])->name('coupons.index');
        Route::post('/coupons', [CouponController::class, 'store'])->name('coupons.store');
        Route::post('/coupons/{id}/toggle', [CouponController::class, 'toggle'])->name('coupons.toggle');
        Route::post('/reports/commission/{id}', [ReportsController::class, 'updateCommission'])->name('reports.commission');
        Route::get('/appointments/export', [AppointmentManagementController::class, 'export'])->name('appointments.export');
        Route::get('/clients', [ClientController::class, 'index'])->name('clients.index');
        Route::get('/clients/{id}', [ClientController::class, 'show'])->name('clients.show');
        Route::post('/clients/{id}/notes', [ClientController::class, 'storeNote'])->name('clients.notes.store');
        Route::get('/settings', [BusinessSettingController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [BusinessSettingController::class, 'update'])->name('settings.update');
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
