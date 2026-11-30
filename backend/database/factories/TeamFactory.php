<?php

namespace Database\Factories;

use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Team>
 */
class TeamFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Team ' . fake()->unique()->lastName(),
            'project' => fake()->sentence(3),
            'code' => strtoupper('CAP-' . fake()->unique()->bothify('????##')),
            'adviser_id' => User::factory()->adviser(),
        ];
    }
}
