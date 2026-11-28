<?php

namespace Database\Seeders;

use App\Enums\AppointmentStatus;
use App\Enums\Role;
use App\Models\Appointment;
use App\Models\Service;
use App\Models\User;
use App\Models\WorkingHour;
use App\Services\SlotGenerator;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('password');

        // --- People -------------------------------------------------------
        $admin = User::create([
            'name' => 'Dr. Sara Adel', 'email' => 'admin@mawaed.test',
            'password' => $password, 'role' => Role::Admin, 'phone' => '01000000001',
        ]);

        $mona = User::create([
            'name' => 'Dr. Mona Hany', 'email' => 'mona@mawaed.test',
            'password' => $password, 'role' => Role::Staff, 'phone' => '01000000002',
        ]);
        $karim = User::create([
            'name' => 'Dr. Karim Samy', 'email' => 'karim@mawaed.test',
            'password' => $password, 'role' => Role::Staff, 'phone' => '01000000003',
        ]);

        $clients = collect([
            ['Ahmed Mostafa', 'ahmed@example.com'],
            ['Layla Ibrahim', 'layla@example.com'],
            ['Omar Farouk', 'omar@example.com'],
            ['Nour El-Din', 'nour@example.com'],
            ['Hana Salah', 'hana@example.com'],
        ])->map(fn ($c) => User::create([
            'name' => $c[0], 'email' => $c[1], 'password' => $password, 'role' => Role::Client,
        ]));

        // --- Services ------------------------------------------------------
        $checkup = Service::create(['name' => 'General Checkup', 'slug' => 'general-checkup', 'description' => 'A full examination with a treatment plan and cost estimate.', 'duration_minutes' => 30, 'price_egp' => 300]);
        $cleaning = Service::create(['name' => 'Teeth Cleaning', 'slug' => 'teeth-cleaning', 'description' => 'Scaling and polishing to remove plaque and stains.', 'duration_minutes' => 60, 'price_egp' => 500]);
        $filling = Service::create(['name' => 'Filling', 'slug' => 'filling', 'description' => 'Composite filling for cavities, one tooth per session.', 'duration_minutes' => 60, 'price_egp' => 700]);
        $whitening = Service::create(['name' => 'Whitening Session', 'slug' => 'whitening', 'description' => 'In-clinic whitening, one session.', 'duration_minutes' => 90, 'price_egp' => 1500]);
        $braces = Service::create(['name' => 'Braces Consultation', 'slug' => 'braces-consultation', 'description' => 'Orthodontic assessment and a staged treatment plan.', 'duration_minutes' => 30, 'price_egp' => 400]);

        $checkup->staff()->sync([$mona->id, $karim->id]);
        $cleaning->staff()->sync([$mona->id]);
        $filling->staff()->sync([$mona->id, $karim->id]);
        $whitening->staff()->sync([$karim->id]);
        $braces->staff()->sync([$karim->id]);

        // --- Working hours (weekday 0 = Sunday) -----------------------------
        foreach ([0, 1, 2, 3, 4] as $day) { // Sun-Thu
            WorkingHour::create(['staff_id' => $mona->id, 'weekday' => $day, 'start_time' => '10:00', 'end_time' => '18:00']);
        }
        foreach ([0, 2, 4, 6] as $day) { // Sun, Tue, Thu, Sat
            WorkingHour::create(['staff_id' => $karim->id, 'weekday' => $day, 'start_time' => '12:00', 'end_time' => '20:00']);
        }

        // --- Slots -----------------------------------------------------------
        app(SlotGenerator::class)->generate(daysAhead: 21);

        // --- Appointments: some past (completed), some upcoming --------------
        $faker = fake();
        $services = collect([$checkup, $cleaning, $filling, $whitening, $braces]);
        $staffMembers = collect([$mona, $karim]);

        // Past appointments (no slots involved, written directly)
        foreach (range(1, 25) as $i) {
            $staff = $staffMembers->random();
            $service = $services->random();
            $start = CarbonImmutable::now()->subDays(rand(1, 20))->setTime(rand(10, 17), [0, 30][rand(0, 1)]);
            $status = $faker->randomElement([
                AppointmentStatus::Completed, AppointmentStatus::Completed, AppointmentStatus::Completed,
                AppointmentStatus::Cancelled, AppointmentStatus::NoShow,
            ]);

            $appointment = Appointment::create([
                'client_id' => $clients->random()->id,
                'staff_id' => $staff->id,
                'service_id' => $service->id,
                'starts_at' => $start,
                'ends_at' => $start->addMinutes($service->duration_minutes),
                'status' => $status,
                'cancelled_at' => $status === AppointmentStatus::Cancelled ? $start->subDay() : null,
            ]);

            if ($status === AppointmentStatus::Completed && rand(0, 1)) {
                $appointment->review()->create([
                    'client_id' => $appointment->client_id,
                    'rating' => rand(3, 5),
                    'comment' => $faker->randomElement([
                        'Very professional and on time.',
                        'Explained everything before starting.',
                        'Clean clinic, no waiting.',
                        'Good work, a bit pricey.',
                        null,
                    ]),
                ]);
            }
        }

        // Upcoming appointments: claim real open slots through the same
        // update the booking engine uses, so the demo data stays consistent.
        foreach (range(1, 15) as $i) {
            $slot = DB::table('slots')
                ->where('status', 'open')
                ->where('starts_at', '>', now()->addHours(3))
                ->inRandomOrder()
                ->first();

            if (! $slot) {
                break;
            }

            $staff = $staffMembers->firstWhere('id', $slot->staff_id);
            $service = $staff->services()->inRandomOrder()->first();
            $start = CarbonImmutable::parse($slot->starts_at);

            $appointment = Appointment::create([
                'client_id' => $clients->random()->id,
                'staff_id' => $staff->id,
                'service_id' => $service->id,
                'starts_at' => $start,
                'ends_at' => $start->addMinutes($service->duration_minutes),
                'status' => AppointmentStatus::Confirmed,
            ]);

            $needed = $service->slotsNeeded();
            $starts = collect(range(0, $needed - 1))
                ->map(fn ($j) => $start->addMinutes($j * Service::SLOT_MINUTES)->toDateTimeString());

            DB::table('slots')
                ->where('staff_id', $staff->id)
                ->whereIn('starts_at', $starts)
                ->where('status', 'open')
                ->update(['status' => 'booked', 'appointment_id' => $appointment->id]);
        }
    }
}
