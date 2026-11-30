<?php

namespace Database\Factories;

use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => 'password',
            'role' => 'student',
            'student_id' => fake()->unique()->numerify('2023-####'),
            'team_id' => null,
            'project_role' => 'Member',
        ];
    }

    public function adviser(): static
    {
        return $this->state(fn () => ['role' => 'adviser', 'student_id' => null, 'project_role' => 'Capstone Adviser']);
    }

    public function inTeam(Team $team): static
    {
        return $this->state(fn () => ['team_id' => $team->id]);
    }
}
