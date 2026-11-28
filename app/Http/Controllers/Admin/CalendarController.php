<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CalendarController extends Controller
{
    /** Week grid: Saturday-first, appointment chips per day with staff and service. */
    public function index(Request $request): Response
    {
        $weekStart = $request->validate(['week' => ['nullable', 'date_format:Y-m-d']])['week'] ?? null;
        $start = $weekStart
            ? Carbon::parse($weekStart)->startOfWeek(Carbon::SATURDAY)
            : now()->startOfWeek(Carbon::SATURDAY);
        $end = $start->copy()->addDays(7);

        $days = Appointment::with(['client:id,name', 'staff:id,name', 'service:id,name'])
            ->where('starts_at', '>=', $start)->where('starts_at', '<', $end)
            ->where('status', '!=', AppointmentStatus::Cancelled)
            ->orderBy('starts_at')
            ->get()
            ->groupBy(fn (Appointment $a) => $a->starts_at->toDateString())
            ->map(fn ($list) => $list->map(fn ($a) => [
                'id' => $a->id,
                'time' => $a->starts_at->format('H:i'),
                'client' => $a->clientName(),
                'staff' => $a->staff->name,
                'service' => $a->service->name,
                'status' => $a->status->value,
            ])->values());

        return Inertia::render('Admin/Calendar', [
            'week_start' => $start->toDateString(),
            'days' => collect(range(0, 6))->map(fn ($i) => [
                'date' => $start->copy()->addDays($i)->toDateString(),
                'label' => $start->copy()->addDays($i)->translatedFormat('l j/n'),
                'is_today' => $start->copy()->addDays($i)->isToday(),
                'appointments' => $days->get($start->copy()->addDays($i)->toDateString(), []),
            ]),
            'prev_week' => $start->copy()->subWeek()->toDateString(),
            'next_week' => $start->copy()->addWeek()->toDateString(),
        ]);
    }
}
