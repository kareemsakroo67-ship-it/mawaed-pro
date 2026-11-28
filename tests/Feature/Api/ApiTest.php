<?php

namespace Tests\Feature\Api;

use App\Enums\Role;
use App\Models\Service;
use App\Models\Slot;
use App\Models\User;
use App\Models\WorkingHour;
use App\Services\SlotGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_anyone_can_get_a_token_with_valid_credentials(): void
    {
        $user = User::factory()->create(['role' => Role::Client, 'password' => bcrypt('secret')]);

        $response = $this->postJson('/api/v1/tokens', [
            'email' => $user->email, 'password' => 'secret', 'device_name' => 'tests',
        ]);

        $response->assertCreated()->assertJsonStructure(['token', 'role']);
    }

    public function test_a_token_is_not_issued_for_wrong_credentials(): void
    {
        $user = User::factory()->create(['password' => bcrypt('secret')]);

        $this->postJson('/api/v1/tokens', [
            'email' => $user->email, 'password' => 'wrong', 'device_name' => 'tests',
        ])->assertUnprocessable();
    }

    public function test_the_api_requires_a_token(): void
    {
        $this->getJson('/api/v1/services')->assertUnauthorized();
        $this->getJson('/api/v1/appointments')->assertUnauthorized();
    }

    public function test_a_client_can_book_through_the_api_and_a_race_gets_a_409(): void
    {
        $staff = User::factory()->create(['role' => Role::Staff]);
        $service = Service::create(['name' => 'API Checkup', 'slug' => 'api-checkup', 'duration_minutes' => 30, 'price_egp' => 200]);
        $service->staff()->sync([$staff->id]);

        $day = now()->addDay();
        WorkingHour::create(['staff_id' => $staff->id, 'weekday' => $day->dayOfWeek, 'start_time' => '10:00', 'end_time' => '12:00']);
        app(SlotGenerator::class)->generate($staff, daysAhead: 3);

        $slot = Slot::where('staff_id', $staff->id)->open()->orderBy('starts_at')->firstOrFail();

        $clientA = User::factory()->create(['role' => Role::Client]);
        $clientB = User::factory()->create(['role' => Role::Client]);
        $tokenA = $clientA->createToken('a', ['appointments:read', 'appointments:write'])->plainTextToken;
        $tokenB = $clientB->createToken('b', ['appointments:read', 'appointments:write'])->plainTextToken;

        $payload = [
            'service_id' => $service->id,
            'staff_id' => $staff->id,
            'starts_at' => $slot->starts_at->toIso8601String(),
        ];

        $this->withToken($tokenA)->postJson('/api/v1/appointments', $payload)->assertCreated();
        $this->withToken($tokenB)->postJson('/api/v1/appointments', $payload)->assertStatus(409);
    }

    public function test_a_client_sees_only_their_own_appointments_via_api(): void
    {
        $service = Service::create(['name' => 'X', 'slug' => 'x2', 'duration_minutes' => 30, 'price_egp' => 100]);
        $staff = User::factory()->create(['role' => Role::Staff]);
        $me = User::factory()->create(['role' => Role::Client]);
        $someone = User::factory()->create(['role' => Role::Client]);

        foreach ([$me, $someone] as $owner) {
            \App\Models\Appointment::create([
                'client_id' => $owner->id, 'staff_id' => $staff->id, 'service_id' => $service->id,
                'starts_at' => now()->addDay(), 'ends_at' => now()->addDay()->addMinutes(30),
                'status' => 'confirmed',
            ]);
        }

        $token = $me->createToken('t', ['appointments:read'])->plainTextToken;
        $response = $this->withToken($token)->getJson('/api/v1/appointments');

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
    }
}
