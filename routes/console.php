<?php

use App\Services\SlotGenerator;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('slots:generate {--days=14}', function (SlotGenerator $generator) {
    $created = $generator->generate(daysAhead: (int) $this->option('days'));
    $this->info("Created {$created} new slots.");
})->purpose('Generate bookable slots from staff working hours');

// Keep the slot pool topped up every night.
Schedule::command('slots:generate')->daily();
