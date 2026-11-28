<?php

namespace Tests\Unit;

use App\Enums\Role;
use App\Models\User;
use App\Models\WorkingHour;
use App\Services\SlotGenerator;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SlotGeneratorTest extends TestCase
{
    use RefreshDatabase

    ;
    public function test_it_generates_thirty_minute_slots_inside_working_hours_only(): void
    {
        $staff = User::factory()->create(['role' => Role::Staff]);
        $day = CarbonImmutable::now()->addDay();
        WorkingHour::create([
            'staff_id' => $staff->id, 'weekday' => $day->dayOfWeek,
            'start_time' => '10:00', 'end_time' => '12:00',
        ]);

        $created = app(SlotGenerator::class)->generate($staff, daysAhead: 3);

        $this->assertSame(4, $created); // 10:00, 10:30, 11:00, 11:30
        $this->assertDatabaseHas('slots', ['staff_id' => $staff->id, 'starts_at' => $day->setTime(10, 0)->toDateTimeString()]);
        $this->assertDatabaseMissing('slots', ['staff_id' => $staff->id, 'starts_at' => $day->setTime(12, 0)->toDateTimeString()]);
    }

    public function test_rerunning_never_duplicates_slots(): void
    {
        $staff = User::factory()->create(['role' => Role::Staff]);
        $day = CarbonImmutable::now()->addDay();
        WorkingHour::create([
            'staff_id' => $staff->id, 'weekday' => $day->dayOfWeek,
            'start_time' => '10:00', 'end_time' => '11:00',
        ]);

        $generator = app(SlotGenerator::class);
        $first = $generator->generate($staff, daysAhead: 3);
        $second = $generator->generate($staff, daysAhead: 3);

        $this->assertSame(2, $first);
        $this->assertSame(0, $second);
    }
}
