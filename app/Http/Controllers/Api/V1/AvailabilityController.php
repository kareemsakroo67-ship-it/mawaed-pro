<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AvailabilityController extends Controller
{
    public function __construct(private BookingService $booking) {}

    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate([
            'service_id' => ['required', 'integer', 'exists:services,id'],
            'staff_id' => ['required', 'integer', 'exists:users,id'],
            'date' => ['required', 'date_format:Y-m-d'],
        ]);

        $service = Service::where('active', true)->findOrFail($data['service_id']);
        $staff = User::staff()->findOrFail($data['staff_id']);

        return response()->json(['data' => $this->booking->availabilityFor($staff, $service, $data['date'])]);
    }
}
