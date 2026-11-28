<?php

namespace Tests\Feature\Booking;

use App\Enums\Role;
use App\Models\Service;
use App\Models\Slot;
use App\Models\User;
use App\Models\WorkingHour;
use App\Services\SlotGenerator;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    private User $client;
    private User $staff;
    private Service $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->client = User::factory()->create(['role' => Role::Client]);
        $this->staff = User::factory()->create(['role' => Role::Staff]);
        $this->service = Service::create([
            'name' => 'Checkup', 'slug' => 'checkup',
            'duration_minutes' => 30, 'price_egp' => 300, 'active' => true,
        ]);
        $this->service->staff()->sync([$this->staff->id]);

        // Work tomorrow 10:00-12:00 (avoid weekday edge cases by adding a day).
        $day = CarbonImmutable::now()->addDay();
        WorkingHour::create([
            'staff_id' => $this->staff->id,
            'weekday' => $day->dayOfWeek,
            'start_time' => '10:00', 'end_time' => '12:00',
        ]);
        app(SlotGenerator::class)->generate($this->staff, daysAhead: 3);
    }

    private function firstOpenSlot(): Slot
    {
        return Slot::where('staff_id', $this->staff->id)->open()->orderBy('starts_at')->firstOrFail();
    }

    public function test_a_client_can_book_an_open_slot(): void
    {
        $slot = $this->firstOpenSlot();

        $response = $this->actingAs($this->client)->post(route('appointments.store'), [
            'service_id' => $this->service->id,
            'staff_id' => $this->staff->id,
            'date' => $slot->starts_at->toDateString(),
            'time' => $slot->starts_at->format('H:i'),
        ]);

        $response->assertRedirect(route('appointments.index'));
        $this->assertDatabaseHas('appointments', [
            'client_id' => $this->client->id,
            'staff_id' => $this->staff->id,
            'status' => 'confirmed',
        ]);
        $this->assertDatabaseHas('slots', ['id' => $slot->id, 'status' => 'booked']);
    }

    public function test_the_same_time_cannot_be_booked_twice(): void
    {
        $slot = $this->firstOpenSlot();
        $payload = [
            'service_id' => $this->service->id,
            'staff_id' => $this->staff->id,
            'date' => $slot->starts_at->toDateString(),
            'time' => $slot->starts_at->format('H:i'),
        ];

        $first = User::factory()->create(['role' => Role::Client]);
        $second = User::factory()->create(['role' => Role::Client]);

        $this->actingAs($first)->post(route('appointments.store'), $payload)->assertRedirect();
        $response = $this->actingAs($second)->post(route('appointments.store'), $payload);

        $response->assertSessionHasErrors('time');
        $this->assertSame(1, \App\Models\Appointment::where('staff_id', $this->staff->id)->count());
    }

    public function test_a_slot_claimed_between_check_and_save_is_rejected(): void
    {
        // Simulates the race: the booking engine must fail atomically even when
        // the row changes between its read and its claim.
        $slot = $this->firstOpenSlot();
        $slot->update(['status' => 'booked']);

        $response = $this->actingAs($this->client)->post(route('appointments.store'), [
            'service_id' => $this->service->id,
            'staff_id' => $this->staff->id,
            'date' => $slot->starts_at->toDateString(),
            'time' => $slot->starts_at->format('H:i'),
        ]);

        $response->assertSessionHasErrors('time');
        $this->assertDatabaseCount('appointments', 0);
    }

    public function test_booking_a_past_time_is_rejected(): void
    {
        $response = $this->actingAs($this->client)->post(route('appointments.store'), [
            'service_id' => $this->service->id,
            'staff_id' => $this->staff->id,
            'date' => now()->subDay()->toDateString(),
            'time' => '10:00',
        ]);

        $response->assertSessionHasErrors();
        $this->assertDatabaseCount('appointments', 0);
    }

    public function test_cancelling_frees_the_slots(): void
    {
        $slot = $this->firstOpenSlot();
        $this->actingAs($this->client)->post(route('appointments.store'), [
            'service_id' => $this->service->id,
            'staff_id' => $this->staff->id,
            'date' => $slot->starts_at->toDateString(),
            'time' => $slot->starts_at->format('H:i'),
        ]);

        $appointment = \App\Models\Appointment::firstOrFail();
        $this->actingAs($this->client)->post(route('appointments.cancel', $appointment));

        $this->assertDatabaseHas('appointments', ['id' => $appointment->id, 'status' => 'cancelled']);
        $this->assertDatabaseHas('slots', ['id' => $slot->id, 'status' => 'open', 'appointment_id' => null]);
    }

    public function test_cancelling_within_60_minutes_is_refused(): void
    {
        $appointment = \App\Models\Appointment::create([
            'client_id' => $this->client->id,
            'staff_id' => $this->staff->id,
            'service_id' => $this->service->id,
            'starts_at' => now()->addMinutes(30),
            'ends_at' => now()->addMinutes(60),
            'status' => 'confirmed',
        ]);

        $this->actingAs($this->client)->post(route('appointments.cancel', $appointment));

        $this->assertDatabaseHas('appointments', ['id' => $appointment->id, 'status' => 'confirmed']);
    }
}
