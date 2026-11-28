<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Exceptions\SlotUnavailableException;
use App\Models\Appointment;
use App\Models\Service;
use App\Models\Slot;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The booking engine.
 *
 * Why slots instead of "check then save": checking for overlapping
 * appointments and then inserting is a race condition. Two requests can both
 * pass the check and both save. Here, booking CLAIMS concrete slot rows inside
 * one transaction; the claim only succeeds while the rows are still open, and
 * the UNIQUE(staff_id, starts_at) index is the final guard. Two simultaneous
 * requests can never both win.
 */
class BookingService
{
    public const CANCEL_NOTICE_MINUTES = 60;

    /**
     * @param  array{guest_name?: string, guest_phone?: string}  $guest
     *        Walk-in/phone booking details when there is no client account.
     */
    public function book(?User $client, User $staff, Service $service, CarbonInterface $startsAt, array $guest = []): Appointment
    {
        if (! $service->active) {
            throw ValidationException::withMessages(['service' => 'This service is not available.']);
        }

        if (! $staff->isStaff() || ! $staff->services()->where('services.id', $service->id)->exists()) {
            throw ValidationException::withMessages(['staff' => 'This provider does not offer this service.']);
        }

        if ($startsAt->isPast()) {
            throw ValidationException::withMessages(['starts_at' => 'You cannot book a time in the past.']);
        }

        $needed = $service->slotsNeeded();

        return DB::transaction(function () use ($client, $staff, $service, $startsAt, $needed, $guest) {
            $slotStarts = collect(range(0, $needed - 1))
                ->map(fn ($i) => $startsAt->copy()->addMinutes($i * Service::SLOT_MINUTES)->toDateTimeString());

            // lockForUpdate: concurrent requests queue here instead of racing.
            $slots = Slot::where('staff_id', $staff->id)
                ->whereIn('starts_at', $slotStarts)
                ->lockForUpdate()
                ->get();

            if ($slots->count() < $needed || $slots->contains(fn ($slot) => $slot->status !== 'open')) {
                throw new SlotUnavailableException;
            }

            $appointment = Appointment::create([
                'client_id' => $client?->id,
                'guest_name' => $client ? null : ($guest['guest_name'] ?? null),
                'guest_phone' => $client ? null : ($guest['guest_phone'] ?? null),
                'staff_id' => $staff->id,
                'service_id' => $service->id,
                'starts_at' => $startsAt,
                'ends_at' => $startsAt->copy()->addMinutes($service->duration_minutes),
                'status' => AppointmentStatus::Confirmed,
            ]);

            // The claim. If any row changed under us, updated < needed and we roll back.
            $claimed = Slot::whereIn('id', $slots->pluck('id'))
                ->where('status', 'open')
                ->update([
                    'status' => 'booked',
                    'appointment_id' => $appointment->id,
                    'updated_at' => now(),
                ]);

            if ($claimed < $needed) {
                throw new SlotUnavailableException;
            }

            return $appointment;
        });
    }

    public function cancel(Appointment $appointment, ?string $reason = null, bool $force = false): Appointment
    {
        abort_unless($force || $appointment->isCancellable(), 422, 'This appointment can no longer be cancelled (less than 60 minutes before it starts).');

        DB::transaction(function () use ($appointment, $reason) {
            $appointment->update([
                'status' => AppointmentStatus::Cancelled,
                'cancelled_at' => now(),
                'cancel_reason' => $reason,
            ]);

            // Free the slots so someone else can book the time.
            $appointment->slots()->update([
                'status' => 'open',
                'appointment_id' => null,
            ]);
        });

        return $appointment->refresh();
    }

    public function markCompleted(Appointment $appointment): Appointment
    {
        $appointment->update(['status' => AppointmentStatus::Completed]);

        return $appointment;
    }

    public function markNoShow(Appointment $appointment): Appointment
    {
        $appointment->update(['status' => AppointmentStatus::NoShow]);

        return $appointment;
    }

    /** Move a booking to a new start time: free its slots, claim the new ones atomically. */
    public function reschedule(Appointment $appointment, CarbonInterface $newStart): Appointment
    {
        if ($newStart->isPast()) {
            throw ValidationException::withMessages(['starts_at' => 'You cannot book a time in the past.']);
        }

        $service = $appointment->service;
        $staff = $appointment->staff;
        $needed = $service->slotsNeeded();

        return DB::transaction(function () use ($appointment, $service, $staff, $newStart, $needed) {
            $slotStarts = collect(range(0, $needed - 1))
                ->map(fn ($i) => $newStart->copy()->addMinutes($i * Service::SLOT_MINUTES)->toDateTimeString());

            $slots = Slot::where('staff_id', $staff->id)
                ->whereIn('starts_at', $slotStarts)
                ->lockForUpdate()
                ->get();

            if ($slots->count() < $needed || $slots->contains(fn ($slot) => $slot->status !== 'open')) {
                throw new SlotUnavailableException;
            }

            // Free the old slots, then claim the new ones.
            $appointment->slots()->update(['status' => 'open', 'appointment_id' => null]);

            $appointment->update([
                'starts_at' => $newStart,
                'ends_at' => $newStart->copy()->addMinutes($service->duration_minutes),
            ]);

            $claimed = Slot::whereIn('id', $slots->pluck('id'))
                ->where('status', 'open')
                ->update(['status' => 'booked', 'appointment_id' => $appointment->id, 'updated_at' => now()]);

            if ($claimed < $needed) {
                throw new SlotUnavailableException;
            }

            return $appointment->refresh();
        });
    }

    /** Admin blocks a range of open slots for a staff member (lunch, errand, holiday). */
    public function blockSlots(User $staff, CarbonInterface $from, CarbonInterface $to): int
    {
        return Slot::where('staff_id', $staff->id)
            ->where('status', 'open')
            ->where('starts_at', '>=', $from->toDateTimeString())
            ->where('starts_at', '<', $to->toDateTimeString())
            ->update(['status' => 'blocked', 'updated_at' => now()]);
    }

    public function unblockSlots(User $staff, CarbonInterface $from, CarbonInterface $to): int
    {
        return Slot::where('staff_id', $staff->id)
            ->where('status', 'blocked')
            ->where('starts_at', '>=', $from->toDateTimeString())
            ->where('starts_at', '<', $to->toDateTimeString())
            ->update(['status' => 'open', 'updated_at' => now()]);
    }

    /** Open slots for a staff member on a date, grouped for the booking UI. */
    public function availabilityFor(User $staff, Service $service, string $date): array
    {
        $needed = $service->slotsNeeded();

        $slots = Slot::where('staff_id', $staff->id)
            ->open()
            ->whereDate('starts_at', $date)
            ->where('starts_at', '>', now())
            ->orderBy('starts_at')
            ->pluck('starts_at')
            ->map(fn ($s) => $s->toDateTimeString())
            ->all();

        $slotSet = array_flip($slots);
        $available = [];

        foreach ($slots as $start) {
            $ok = true;
            for ($i = 0; $i < $needed; $i++) {
                $t = \Carbon\Carbon::parse($start)->addMinutes($i * Service::SLOT_MINUTES)->toDateTimeString();
                if (! isset($slotSet[$t])) {
                    $ok = false;
                    break;
                }
            }
            if ($ok) {
                $available[] = $start;
            }
        }

        return $available;
    }
}
