<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\SlotUnavailableException;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Service;
use App\Models\User;
use App\Models\BusinessSetting;
use App\Services\BookingService;
use App\Support\NoShowMemory;
use App\Support\WhatsApp;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Inertia\Response;

class AppointmentManagementController extends Controller
{
    public function __construct(private BookingService $booking) {}

    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'status' => ['nullable', 'in:confirmed,cancelled,completed,no_show'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'q' => ['nullable', 'string', 'max:60'],
        ]);

        $appointments = Appointment::with(['client:id,name,phone', 'staff:id,name', 'service:id,name'])
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($filters['date'] ?? null, fn ($q, $d) => $q->whereDate('starts_at', $d))
            ->when($filters['q'] ?? null, function ($q, $term) {
                $q->where('reference', 'like', "%{$term}%")
                    ->orWhere('guest_name', 'like', "%{$term}%")
                    ->orWhere('guest_phone', 'like', "%{$term}%")
                    ->orWhereHas('client', fn ($c) => $c->where('name', 'like', "%{$term}%"));
            })
            ->latest('starts_at')
            ->paginate(15)
            ->withQueryString();

        $business = BusinessSetting::current();
        $appointments->getCollection()->transform(function ($a) use ($business) {
            $phone = $a->clientPhone();
            $a->remind_url = ($a->status->value === 'confirmed' && $phone)
                ? WhatsApp::link($phone,
                    'أهلاً '.$a->clientName().'، فكرّنا بموعدك في '.$business->name.': '
                    .$a->service->name.' يوم '.$a->starts_at->format('Y-m-d')
                    .' الساعة '.$a->starts_at->format('H:i')
                    .'. لو محتاج تلغي أو تعدل رد علينا. كود الحجز: '.$a->reference)
                : null;

            return $a;
        });

        return Inertia::render('Admin/Appointments/Index', [
            'appointments' => $appointments,
            'filters' => $filters,
            'no_show_counts' => NoShowMemory::counts(),
        ]);
    }

    /** CSV export of the appointments list, honoring the same filters. Opens in Excel (UTF-8 BOM for Arabic). */
    public function export(Request $request): StreamedResponse
    {
        $filters = $request->validate([
            'status' => ['nullable', 'in:confirmed,cancelled,completed,no_show'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'q' => ['nullable', 'string', 'max:60'],
        ]);

        $rows = Appointment::with(['client:id,name,phone', 'staff:id,name', 'service:id,name,price_egp'])
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($filters['date'] ?? null, fn ($q, $d) => $q->whereDate('starts_at', $d))
            ->when($filters['q'] ?? null, function ($q, $term) {
                $q->where('reference', 'like', "%{$term}%")
                    ->orWhere('guest_name', 'like', "%{$term}%")
                    ->orWhere('guest_phone', 'like', "%{$term}%")
                    ->orWhereHas('client', fn ($c) => $c->where('name', 'like', "%{$term}%"));
            })
            ->latest('starts_at')
            ->limit(5000)
            ->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows Arabic correctly
            fputcsv($out, ['reference', 'date', 'time', 'client', 'phone', 'staff', 'service', 'price_egp', 'status']);
            foreach ($rows as $a) {
                fputcsv($out, [
                    $a->reference,
                    $a->starts_at->toDateString(),
                    $a->starts_at->format('H:i'),
                    $a->clientName(),
                    $a->clientPhone(),
                    $a->staff->name,
                    $a->service->name,
                    $a->service->price_egp,
                    $a->status->value,
                ]);
            }
            fclose($out);
        }, 'mawaed-appointments-'.now()->toDateString().'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Form data for the admin "add a booking" page (phone and walk-in bookings). */
    public function create(): Response
    {
        return Inertia::render('Admin/Appointments/Create', [
            'services' => Service::where('active', true)->orderBy('name')->get(['id', 'name', 'slug', 'duration_minutes', 'price_egp']),
            'staff' => User::staff()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'service_id' => ['required', 'integer', 'exists:services,id'],
            'staff_id' => ['required', 'integer', 'exists:users,id'],
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'time' => ['required', 'date_format:H:i'],
            'guest_name' => ['required', 'string', 'max:100'],
            'guest_phone' => ['required', 'string', 'max:30'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $service = Service::where('active', true)->findOrFail($data['service_id']);
        $staff = User::staff()->findOrFail($data['staff_id']);
        $startsAt = Carbon::parse($data['date'].' '.$data['time']);

        try {
            $appointment = $this->booking->book(null, $staff, $service, $startsAt, [
                'guest_name' => $data['guest_name'],
                'guest_phone' => $data['guest_phone'],
            ]);
        } catch (SlotUnavailableException) {
            return back()->withErrors(['time' => 'This time is not open. Pick another.'])->withInput();
        }

        if (! empty($data['notes'])) {
            $appointment->update(['notes' => $data['notes']]);
        }

        return redirect()->route('admin.appointments.index')
            ->with('success', 'Booking added. Reference '.$appointment->reference);
    }

    public function reschedule(Request $request, Appointment $appointment): RedirectResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'time' => ['required', 'date_format:H:i'],
        ]);

        try {
            $this->booking->reschedule($appointment, Carbon::parse($data['date'].' '.$data['time']));
        } catch (SlotUnavailableException) {
            return back()->withErrors(['time' => 'The new time is not open.']);
        }

        return back()->with('success', 'Appointment moved.');
    }

    public function cancel(Appointment $appointment): RedirectResponse
    {
        $this->booking->cancel($appointment, 'Cancelled by admin', force: true);

        return back()->with('success', 'Appointment cancelled and the time freed.');
    }

    /** Block-time page: close a range or a whole day for a staff member. */
    public function blocks(): Response
    {
        return Inertia::render('Admin/Blocks', [
            'staff' => User::staff()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    /** Block a range of open slots for a staff member. */
    public function block(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'staff_id' => ['required', 'integer', 'exists:users,id'],
            'date' => ['required', 'date_format:Y-m-d'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
        ]);

        $staff = User::staff()->findOrFail($data['staff_id']);
        $from = Carbon::parse($data['date'].' '.$data['start_time']);
        $to = Carbon::parse($data['date'].' '.$data['end_time']);

        $count = $this->booking->blockSlots($staff, $from, $to);

        return back()->with('success', "Blocked {$count} slot(s). Booked times were left untouched.");
    }

    public function unblock(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'staff_id' => ['required', 'integer', 'exists:users,id'],
            'date' => ['required', 'date_format:Y-m-d'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
        ]);

        $staff = User::staff()->findOrFail($data['staff_id']);
        $count = $this->booking->unblockSlots($staff, Carbon::parse($data['date'].' '.$data['start_time']), Carbon::parse($data['date'].' '.$data['end_time']));

        return back()->with('success', "Unblocked {$count} slot(s).");
    }
}
