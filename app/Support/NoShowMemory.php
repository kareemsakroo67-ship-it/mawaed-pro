<?php

namespace App\Support;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\QueueTicket;
use Illuminate\Support\Collection;

/**
 * No-show memory: remembers clients who missed past bookings or queue
 * numbers, keyed by normalized phone, so the admin sees repeat offenders
 * before confirming or calling anyone. Pure reads, no extra tables.
 */
class NoShowMemory
{
    /** Normalize any Egyptian phone spelling to a stable key: last 10 digits (01XXXXXXXXX). */
    public static function key(?string $phone): ?string
    {
        if (! $phone) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $phone);

        if (strlen($digits) >= 10) {
            return substr($digits, -10);
        }

        return $digits ?: null;
    }

    /** Past no-show count (appointments + queue tickets) for one phone. */
    public static function countForPhone(?string $phone): int
    {
        $key = static::key($phone);

        return $key ? static::counts()->get($key, 0) : 0;
    }

    /**
     * Map of normalized phone => total no-show count, across guest and
     * account bookings plus walk-in queue tickets.
     *
     * @return Collection<string, int>
     */
    public static function counts(): Collection
    {
        $appointmentPhones = Appointment::where('status', AppointmentStatus::NoShow)
            ->with('client:id,phone')
            ->get(['guest_phone', 'client_id'])
            ->map(fn (Appointment $a) => static::key($a->client?->phone ?? $a->guest_phone));

        $queuePhones = QueueTicket::where('status', 'no_show')
            ->pluck('guest_phone')
            ->map(fn ($p) => static::key($p));

        return $appointmentPhones->concat($queuePhones)->filter()->countBy();
    }

    /** Repeat no-showers (2+ misses), newest phones first by count desc. */
    public static function repeatOffenders(int $min = 2, int $limit = 5): Collection
    {
        return static::counts()
            ->filter(fn ($c) => $c >= $min)
            ->sortDesc()
            ->take($limit)
            ->map(fn ($count, $phone) => ['phone' => '0'.$phone, 'count' => $count])
            ->values();
    }
}
