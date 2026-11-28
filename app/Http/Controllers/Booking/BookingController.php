<?php

namespace App\Http\Controllers\Booking;

use App\Exceptions\SlotUnavailableException;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAppointmentRequest;
use App\Models\Service;
use App\Models\Coupon;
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

    public function checkCode(Request $request): JsonResponse
    {
        $code = strtoupper(trim((string) $request->query('code')));

        if ($code === '') {
            return response()->json(['valid' => false]);
        }

        if ($coupon = Coupon::findUsable($code)) {
            return response()->json(['valid' => true, 'type' => 'coupon', 'percent' => $coupon->percent]);
        }

        if (User::where('role', 'client')->where('referral_code', $code)->exists()) {
            return response()->json(['valid' => true, 'type' => 'referral']);
        }

        return response()->json(['valid' => false]);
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
            return back()->withErrors(['time' => 'المعاد ده اتحجز للتو. اختار معاد تاني.']);
        }

        $extra = [];
        if (! empty($data['notes'])) {
            $extra['notes'] = $data['notes'];
        }

        if (! empty($data['promo_code'])) {
            $code = strtoupper(trim($data['promo_code']));
            if ($coupon = Coupon::findUsable($code)) {
                $coupon->increment('used_count');
                $extra['coupon_code'] = $coupon->code;
                $extra['discount_egp'] = (int) round($service->price_egp * $coupon->percent / 100);
            } elseif (User::where('role', 'client')->where('referral_code', $code)->exists()) {
                $extra['referral_code'] = $code;
            }
        }

        if ($extra) {
            $appointment->update($extra);
        }

        if (! $request->user()) {
            return redirect()->route('booking.manage')
                ->with('success', 'تم الحجز. كود الحجز: '.$appointment->reference.' - احتفظ بيه مع رقم موبايلك عشان تقدر تعدل أو تلغي.');
        }

        return redirect()->route('appointments.index')
            ->with('success', 'تم الحجز. كود الحجز: '.$appointment->reference);
    }
}
