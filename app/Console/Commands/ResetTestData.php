<?php

namespace App\Console\Commands;

use App\Models\Event;
use App\Models\Schedule;
use App\Models\Session;
use App\Models\User;
use Illuminate\Console\Command;

class ResetTestData extends Command
{
    protected $signature = 'srdd:reset-test {year=2027} {date=2027-04-01}';
    protected $description = 'Fresh migrate, seed core data, and generate fake events/sessions/schedules for local testing';

    public function handle(): int
    {
        if (app()->isProduction()) {
            $this->error('Refusing to run in production.');
            return self::FAILURE;
        }

        $year = (int) $this->argument('year');
        $date = $this->argument('date');

        $this->call('migrate:fresh', ['--seed' => true]);

        $users = User::factory(20)->create();
        $events = Event::factory(10)->create(['year' => $year]);
        $sessions = Session::factory(15)->recycle($events)->create(['date_held' => $date]);
        Schedule::factory(45)->recycle($users)->recycle($sessions)->create(['year' => $year]);

        $this->info("Done! Seeded {$events->count()} events, {$sessions->count()} sessions, and 45 schedules for {$year} ({$date}).");

        return self::SUCCESS;
    }
}