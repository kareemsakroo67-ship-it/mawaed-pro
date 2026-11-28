<?php

namespace App\Http\Controllers\Booking;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Guest (no account) booking management: find and cancel by phone + reference. */
class ManageBookingController extends Controller
{
    public function __construct(private BookingService $booking) {}

    public function create(): Response
    {
        return Inertia::render('Booking/Manage', ['appointment' => null]);
    }

    public function find(Request $request): Response|RedirectResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:30'],
            'reference' => ['required', 'string', 'max:12'],
        ]);

        $appointment = $this->lookup($data['phone'], $data['reference']);

        if (! $appointment) {
            return back()->withErrors(['reference' => 'No booking found with this phone number and reference.']);
        }

        return Inertia::render('Booking/Manage', [
            'appointment' => $appointment->load('staff:id,name', 'service:id,name,price_egp,duration_minutes'),
        ]);
    }

    public function cancel(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:30'],
            'reference' => ['required', 'string', 'max:12'],
        ]);

        $appointment = $this->lookup($data['phone'], $data['reference']);
        abort_unless($appointment, 404);

        $this->booking->cancel($appointment, 'Cancelled by guest');

        return redirect()->route('booking.manage')->with('success', 'Your booking was cancelled.');
    }

    private function lookup(string $phone, string $reference): ?Appointment
    {
        return Appointment::query()
            ->where('reference', strtoupper(trim($reference)))
            ->where(function ($q) use ($phone) {
                $q->where('guest_phone', $phone)
                    ->orWhereHas('client', fn ($c) => $c->where('phone', $phone));
            })
            ->first();
    }
}
