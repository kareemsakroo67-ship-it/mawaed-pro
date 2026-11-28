<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Service;
use App\Models\User;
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
        ]);
    }
}
