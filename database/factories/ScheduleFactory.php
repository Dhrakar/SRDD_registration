<?php

namespace Database\Factories;

use App\Models\Schedule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Schedule>
 */
class ScheduleFactory extends Factory
{
    
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
{
    return [
        'user_id' => fn () => \App\Models\User::factory()->create()->id,
        'session_id' => fn () => \App\Models\Session::factory()->create()->id,
        'year' => function (array $attributes) {
            $session = \App\Models\Session::find($attributes['session_id']);
            return $session?->date_held
                ? \Illuminate\Support\Carbon::parse($session->date_held)->year
                : fake()->numberBetween(2024, 2026);
        },
    ];
}
}
