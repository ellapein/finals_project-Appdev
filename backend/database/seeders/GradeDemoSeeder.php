<?php

namespace Database\Seeders;

use App\Models\GradeEntry;
use App\Models\GradeSetting;
use App\Models\Team;
use Illuminate\Database\Seeder;

/** Optional demo grades:  php artisan db:seed --class=GradeDemoSeeder  (run after the normal seeder) */
class GradeDemoSeeder extends Seeder
{
    public function run(): void
    {
        $team = Team::where('code', 'CAP-ALPHA')->first();
        if (! $team) {
            return;
        }
        GradeSetting::updateOrCreate(['team_id' => $team->id, 'term' => 'Midterm'], ['peer_weight' => 20, 'released' => true]);
        foreach ($team->members()->get() as $i => $m) {
            GradeEntry::updateOrCreate(
                ['team_id' => $team->id, 'term' => 'Midterm', 'user_id' => $m->id],
                ['group_grade' => 88 + $i, 'adjustment' => 0]
            );
        }
    }
}
