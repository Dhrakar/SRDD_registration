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
            'year'        => fake()->numberBetween(2024, 2026),
            'user_id'     => function () {
                return \App\Models\User::factory()->create()->id;
            },
            'session_id'  => function () {
                return \App\Models\Session::factory()->create()->id;
            },
        ];
    }
}
