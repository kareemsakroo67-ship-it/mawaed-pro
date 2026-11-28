<?php

namespace App\Http\Controllers\Booking;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreReviewRequest;
use App\Models\Appointment;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AppointmentController extends Controller
{
    public function __construct(private BookingService $booking) {}

    public function index(Request $request): Response
    {
        $user = $request->user();

        $appointments = $user->clientAppointments()
            ->with(['staff:id,name', 'service:id,name,price_egp,duration_minutes', 'review'])
            ->latest('starts_at')
            ->paginate(10);

        return Inertia::render('Appointments/Index', [
            'appointments' => $appointments,
            'now' => now()->toDateTimeString(),
        ]);
    }

    public function cancel(Request $request, Appointment $appointment): RedirectResponse
    {
        $this->authorize('cancel', $appointment);

        $this->booking->cancel($appointment, $request->input('reason'));

        return back()->with('success', 'Appointment cancelled.');
    }

    public function review(StoreReviewRequest $request, Appointment $appointment): RedirectResponse
    {
        $this->authorize('review', $appointment);

        $appointment->review()->create([
            'client_id' => $request->user()->id,
            'rating' => $request->integer('rating'),
            'comment' => $request->input('comment'),
        ]);

        return back()->with('success', 'Thanks for your review.');
    }
}
