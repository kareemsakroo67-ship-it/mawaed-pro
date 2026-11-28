<?php

namespace App\Http\Controllers\Booking;

use App\Exceptions\SlotUnavailableException;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAppointmentRequest;
use App\Models\Service;
use App\Models\User;
use App\Services\BookingService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BookingController extends Controller
{
    public function __construct(private BookingService $booking) {}

    public function create(Service $service): Response
    {
        abort_unless($service->active, 404);

        return Inertia::render('Booking/Create', [
            'service' => $service,
            'staff' => $service->staff()->staff()->get(['users.id', 'users.name']),
        ]);
    }

    /** JSON feed of open times for the booking calendar. */
    public function availability(Request $request, Service $service): JsonResponse
    {
        $data = $request->validate([
            'staff_id' => ['required', 'integer', 'exists:users,id'],
            'date' => ['required', 'date_format:Y-m-d'],
        ]);

        $staff = User::staff()->findOrFail($data['staff_id']);

        return response()->json([
            'times' => $this->booking->availabilityFor($staff, $service, $data['date']),
        ]);
    }

    public function store(StoreAppointmentRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $service = Service::where('active', true)->findOrFail($data['service_id']);
        $staff = User::staff()->findOrFail($data['staff_id']);
        $startsAt = Carbon::parse($data['date'].' '.$data['time']);

        $guest = $request->user() ? [] : [
            'guest_name' => $data['guest_name'] ?? null,
            'guest_phone' => $data['guest_phone'] ?? null,
        ];

        try {
            $appointment = $this->booking->book($request->user(), $staff, $service, $startsAt, $guest);
        } catch (SlotUnavailableException) {
            return back()->withErrors(['time' => 'This time was just taken. Please pick another.']);
        }

        if (! empty($data['notes'])) {
            $appointment->update(['notes' => $data['notes']]);
        }

        if (! $request->user()) {
            return redirect()->route('booking.manage')
                ->with('success', 'Booked. Your reference is '.$appointment->reference.' - keep it with your phone number to manage the booking.');
        }

        return redirect()->route('appointments.index')
            ->with('success', 'Booked. Your reference is '.$appointment->reference);
    }
}
