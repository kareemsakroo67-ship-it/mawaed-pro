<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateWorkingHoursRequest;
use App\Models\User;
use App\Models\WorkingHour;
use App\Services\SlotGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class StaffManagementController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Staff/Index', [
            'staff' => User::staff()
                ->with(['workingHours', 'services:id,name'])
                ->withCount(['staffAppointments' => fn ($q) => $q->where('starts_at', '>=', now()->startOfDay())])
                ->get(),
        ]);
    }

    public function updateHours(UpdateWorkingHoursRequest $request, User $staff, SlotGenerator $generator): RedirectResponse
    {
        abort_unless($staff->isStaff(), 404);

        DB::transaction(function () use ($request, $staff) {
            $staff->workingHours()->delete();

            foreach ($request->input('days', []) as $day) {
                WorkingHour::create([
                    'staff_id' => $staff->id,
                    'weekday' => $day['weekday'],
                    'start_time' => $day['start_time'],
                    'end_time' => $day['end_time'],
                ]);
            }
        });

        // Regenerate future open slots to match the new hours.
        $staff->slots()->open()->where('starts_at', '>', now())->delete();
        $generator->generate($staff);

        return back()->with('success', 'Working hours updated and future slots regenerated.');
    }
}
