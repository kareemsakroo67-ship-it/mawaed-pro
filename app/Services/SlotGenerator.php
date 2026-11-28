<?php

namespace App\Services;

use App\Models\Service;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Turns staff working hours into bookable 30-minute slots.
 *
 * Slots are real rows with a UNIQUE(staff_id, starts_at) index, so the
 * database itself guarantees a time can never be booked twice.
 */
class SlotGenerator
{
    public function generate(?User $staff = null, int $daysAhead = 14): int
    {
        $staffMembers = $staff ? collect([$staff]) : User::staff()->with('workingHours')->get();

        $created = 0;
        $today = CarbonImmutable::today();

        foreach ($staffMembers as $member) {
            $hoursByDay = $member->workingHours->keyBy('weekday');

            for ($i = 0; $i < $daysAhead; $i++) {
                $day = $today->addDays($i);
                $hours = $hoursByDay->get((int) $day->dayOfWeek);

                if (! $hours) {
                    continue;
                }

                $start = $day->setTimeFromTimeString($hours->start_time);
                $end = $day->setTimeFromTimeString($hours->end_time);

                for ($t = $start; $t->lt($end); $t = $t->addMinutes(Service::SLOT_MINUTES)) {
                    if ($t->isPast()) {
                        continue;
                    }

                    // insertOrIgnore: never overwrite a slot that is already booked.
                    $created += DB::table('slots')->insertOrIgnore([
                        'staff_id' => $member->id,
                        'starts_at' => $t->toDateTimeString(),
                        'status' => 'open',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }

        return $created;
    }
}
