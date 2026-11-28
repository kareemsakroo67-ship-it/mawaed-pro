<?php

namespace Tests\Feature\Booking;

use App\Enums\Role;
use App\Models\Appointment;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_client_cannot_open_the_admin_area(): void
    {
        $client = User::factory()->create(['role' => Role::Client]);

        $this->actingAs($client)->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_staff_cannot_manage_services(): void
    {
        $staff = User::factory()->create(['role' => Role::Staff]);

        $this->actingAs($staff)->get(route('admin.services.index'))->assertForbidden();
    }

    public function test_admin_can_open_the_dashboard(): void
    {
        $admin = User::factory()->create(['role' => Role::Admin]);

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
    }

    public function test_a_client_cannot_cancel_someone_elses_appointment(): void
    {
        $service = Service::create(['name' => 'X', 'slug' => 'x', 'duration_minutes' => 30, 'price_egp' => 100]);
        $owner = User::factory()->create(['role' => Role::Client]);
        $other = User::factory()->create(['role' => Role::Client]);
        $staff = User::factory()->create(['role' => Role::Staff]);

        $appointment = Appointment::create([
            'client_id' => $owner->id, 'staff_id' => $staff->id, 'service_id' => $service->id,
            'starts_at' => now()->addDay(), 'ends_at' => now()->addDay()->addMinutes(30),
            'status' => 'confirmed',
        ]);

        $this->actingAs($other)->post(route('appointments.cancel', $appointment))->assertForbidden();
        $this->assertDatabaseHas('appointments', ['id' => $appointment->id, 'status' => 'confirmed']);
    }

    public function test_guests_are_redirected_from_booking_pages(): void
    {
        $this->get(route('appointments.index'))->assertRedirect(route('login'));
    }
}
