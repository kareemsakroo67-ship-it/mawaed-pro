<?php

namespace App\Http\Controllers\Staff;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ScheduleController extends Controller
{
    public function __construct(private BookingService $booking) {}

    public function index(Request $request): Response
    {
        $staff = $request->user();

        $appointments = $staff->staffAppointments()
            ->with(['client:id,name,phone', 'service:id,name,duration_minutes'])
            ->where('starts_at', '>=', now()->startOfDay())
            ->orderBy('starts_at')
            ->limit(50)
            ->get()
            ->groupBy(fn ($a) => $a->starts_at->toDateString());

        return Inertia::render('Staff/Schedule', [
            'days' => $appointments,
            'statuses' => AppointmentStatus::cases(),
        ]);
    }

    public function complete(Appointment $appointment): RedirectResponse
    {
        $this->authorize('complete', $appointment);
        $this->booking->markCompleted($appointment);

        return back()->with('success', 'Marked as completed.');
    }

    public function noShow(Appointment $appointment): RedirectResponse
    {
        $this->authorize('complete', $appointment);
        $this->booking->markNoShow($appointment);

        return back()->with('success', 'Marked as no-show.');
    }
}
