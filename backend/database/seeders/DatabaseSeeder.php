<?php

namespace Database\Seeders;

use App\Models\Evaluation;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (User::exists()) {
            return; // never overwrite real data
        }

        $adviser = User::create([
            'name' => 'Prof. Maria Santos', 'email' => 'adviser@sorsu.edu.ph', 'password' => 'adviser123',
            'role' => 'adviser', 'project_role' => 'Capstone Adviser',
        ]);

        $alpha = Team::create(['name' => 'Team Alpha', 'project' => 'Barangay Health Records Portal', 'code' => 'CAP-ALPHA', 'adviser_id' => $adviser->id]);
        Team::create(['name' => 'Team Bravo', 'project' => 'Campus Equipment Borrowing System', 'code' => 'CAP-BRAVO', 'adviser_id' => $adviser->id]);

        $students = [];
        foreach ([
            ['Juan Dela Cruz', '2023-0101', 'juan', 'Project Leader / System Analyst'],
            ['Ana Reyes', '2023-0102', 'ana', 'Technical Writer'],
            ['Mark Villanueva', '2023-0103', 'mark', 'Frontend Developer'],
            ['Liza Garcia', '2023-0104', 'liza', 'Frontend Developer'],
        ] as [$name, $sid, $handle, $role]) {
            $students[$handle] = User::create([
                'name' => $name, 'email' => "{$handle}@student.sorsu.edu.ph", 'password' => 'student123',
                'role' => 'student', 'student_id' => $sid, 'team_id' => $alpha->id, 'project_role' => $role,
            ]);
        }

        $make = fn (User $from, User $to, array $r, string $good, string $improve) => Evaluation::create([
            'team_id' => $alpha->id, 'term' => 'Midterm', 'evaluator_id' => $from->id, 'evaluatee_id' => $to->id,
            'contribution' => $r[0], 'quality' => $r[1], 'communication' => $r[2],
            'teamwork' => $r[3], 'reliability' => $r[4], 'initiative' => $r[5],
            'strengths' => $good, 'improvements' => $improve,
        ]);

        $make($students['ana'], $students['juan'], [5, 4, 5, 5, 4, 5], 'Keeps the team organized and always shares clear task lists.', 'Could delegate a bit more instead of doing many tasks alone.');
        $make($students['mark'], $students['juan'], [4, 4, 4, 5, 4, 4], 'Very supportive leader who explains requirements well.', 'Please post meeting notes sooner after each meeting.');
        $make($students['juan'], $students['ana'], [4, 5, 4, 4, 5, 4], 'Documentation is neat, complete and always on time.', 'Ask for our inputs earlier so we can review the paper together.');
    }
}
