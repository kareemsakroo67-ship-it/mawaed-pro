<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Slot;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ReportsController extends Controller
{
    public function index(): Response
    {
        $from = now()->subDays(13)->startOfDay();

        $daily = Appointment::where('status', AppointmentStatus::Completed)
            ->where('starts_at', '>=', $from)
            ->join('services', 'appointments.service_id', '=', 'services.id')
            ->selectRaw('date(appointments.starts_at) as day, sum(services.price_egp) as total')
            ->groupBy('day')->orderBy('day')->get()
            ->keyBy('day');

        $revenue14 = collect(range(0, 13))->map(function ($i) use ($from, $daily) {
            $day = $from->copy()->addDays($i)->toDateString();

            return ['day' => $day, 'total' => (int) ($daily[$day]->total ?? 0)];
        });

        $byService = Appointment::where('status', AppointmentStatus::Completed)
            ->join('services', 'appointments.service_id', '=', 'services.id')
            ->selectRaw('services.name, count(*) as visits, sum(services.price_egp) as total')
            ->groupBy('services.name')->orderByDesc('total')->limit(6)->get();

        $staff = User::staff()->orderBy('name')->get(['id', 'name', 'commission_percent']);

        // Occupancy: booked vs open+booked slots per staff for the next 7 days.
        $weekEnd = now()->addDays(7)->endOfDay();
        $slotCounts = Slot::whereBetween('starts_at', [now(), $weekEnd])
            ->selectRaw('staff_id, status, count(*) as n')
            ->groupBy('staff_id', 'status')->get()
            ->groupBy('staff_id');

        // This-month completed revenue per staff for commissions.
        $monthStart = now()->startOfMonth();
        $monthRevenue = Appointment::where('status', AppointmentStatus::Completed)
            ->where('starts_at', '>=', $monthStart)
            ->join('services', 'appointments.service_id', '=', 'services.id')
            ->selectRaw('appointments.staff_id, sum(services.price_egp) as total, count(*) as visits')
            ->groupBy('appointments.staff_id')->get()->keyBy('staff_id');

        $staffRows = $staff->map(function (User $s) use ($slotCounts, $monthRevenue) {
            $slots = $slotCounts->get($s->id, collect());
            $booked = (int) $slots->where('status', 'booked')->sum('n');
            $open = (int) $slots->where('status', 'open')->sum('n');
            $rev = $monthRevenue->get($s->id);

            return [
                'id' => $s->id,
                'name' => $s->name,
                'commission_percent' => $s->commission_percent,
                'occupancy' => ($booked + $open) > 0 ? round($booked / ($booked + $open) * 100) : 0,
                'booked_slots' => $booked,
                'open_slots' => $open,
                'month_revenue' => (int) ($rev->total ?? 0),
                'month_visits' => (int) ($rev->visits ?? 0),
                'commission_amount' => (int) round(($rev->total ?? 0) * $s->commission_percent / 100),
            ];
        });

        return Inertia::render('Admin/Reports', [
            'revenue14' => $revenue14,
            'revenue14_total' => $revenue14->sum('total'),
            'by_service' => $byService,
            'staff' => $staffRows,
        ]);
    }

    public function updateCommission(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate(['commission_percent' => ['required', 'integer', 'min:0', 'max:100']]);
        User::staff()->findOrFail($id)->update(['commission_percent' => $data['commission_percent']]);

        return back();
    }
}
