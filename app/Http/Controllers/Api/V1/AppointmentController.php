<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\SlotUnavailableException;
use App\Http\Controllers\Controller;
use App\Http\Resources\AppointmentResource;
use App\Models\Appointment;
use App\Models\Service;
use App\Models\User;
use App\Services\BookingService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AppointmentController extends Controller
{
    public function __construct(private BookingService $booking) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();

        $query = Appointment::with(['service', 'staff', 'client'])->latest('starts_at');

        if (! $user->isAdmin()) {
            $query->where(fn ($q) => $q->where('client_id', $user->id)->orWhere('staff_id', $user->id));
        }

        return AppointmentResource::collection($query->paginate(15));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'service_id' => ['required', 'integer', 'exists:services,id'],
            'staff_id' => ['required', 'integer', 'exists:users,id'],
            'starts_at' => ['required', 'date', 'after:now'],
        ]);

        $service = Service::where('active', true)->findOrFail($data['service_id']);
        $staff = User::staff()->findOrFail($data['staff_id']);

        try {
            $appointment = $this->booking->book($request->user(), $staff, $service, Carbon::parse($data['starts_at']));
        } catch (SlotUnavailableException) {
            return response()->json(['message' => 'The requested time is no longer available.'], 409);
        }

        return (new AppointmentResource($appointment->load(['service', 'staff', 'client'])))
            ->response()
            ->setStatusCode(201);
    }

    public function cancel(Request $request, Appointment $appointment): AppointmentResource
    {
        $this->authorize('cancel', $appointment);

        $this->booking->cancel($appointment, $request->input('reason'));

        return new AppointmentResource($appointment->load(['service', 'staff', 'client']));
    }
}
