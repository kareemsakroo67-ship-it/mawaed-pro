<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\BusinessSetting;
use App\Models\Service;
use App\Models\Slot;
use App\Models\User;
use App\Support\NoShowMemory;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(): Response
    {
        $today = now()->toDateString();
        $weekStart = now()->startOfWeek();

        return Inertia::render('Admin/Dashboard', [
            'stats' => [
                'today' => Appointment::whereDate('starts_at', $today)->where('status', AppointmentStatus::Confirmed)->count(),
                'week' => Appointment::where('starts_at', '>=', $weekStart)->where('status', AppointmentStatus::Confirmed)->count(),
                'revenue_week' => Appointment::where('starts_at', '>=', $weekStart)
                    ->where('status', AppointmentStatus::Completed)
                    ->join('services', 'appointments.service_id', '=', 'services.id')
                    ->sum('services.price_egp'),
                'clients' => User::where('role', 'client')->count(),
                'staff' => User::staff()->count(),
                'services' => Service::where('active', true)->count(),
            ],
            'upcoming' => Appointment::with(['client:id,name', 'staff:id,name', 'service:id,name'])
                ->where('starts_at', '>=', now())
                ->where('status', AppointmentStatus::Confirmed)
                ->orderBy('starts_at')
                ->limit(8)
                ->get(),
            'popular' => Service::withCount(['appointments' => fn ($q) => $q->where('status', '!=', AppointmentStatus::Cancelled->value)])
                ->orderByDesc('appointments_count')
                ->limit(5)
                ->get(['id', 'name', 'price_egp']),
            'repeat_no_shows' => NoShowMemory::repeatOffenders(),
            'empty_slots' => $this->emptySlots(),
        ]);
    }

    /**
     * Off-peak filler: open slots today and tomorrow with a ready-made
     * WhatsApp broadcast message so the admin can fill them for free.
     */
    private function emptySlots(): array
    {
        $business = BusinessSetting::current();
        $bookingUrl = rtrim(config('app.url'), '/').'/services';

        return Slot::with(['staff:id,name'])->open()
            ->whereBetween('starts_at', [now(), now()->addDay()->endOfDay()])
            ->orderBy('starts_at')
            ->limit(6)
            ->get()
            ->map(function (Slot $slot) use ($business, $bookingUrl) {
                $day = $slot->starts_at->isToday() ? 'النهاردة' : 'بكرة';
                $when = $day.' الساعة '.$slot->starts_at->format('g:i').($slot->starts_at->format('A') === 'AM' ? ' ص' : ' م');
                $message = 'أهلاً! عندنا مكان فاضي في '.$business->name.' '.$when
                    .' مع '.$slot->staff->name.'. احجز في أقل من دقيقة من هنا: '.$bookingUrl;

                return [
                    'staff' => $slot->staff->name,
                    'when' => $when,
                    'share_url' => 'https://wa.me/?text='.rawurlencode($message),
                ];
            })
            ->all();
    }
}
