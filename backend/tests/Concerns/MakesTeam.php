<?php

namespace Tests\Concerns;

use App\Models\Evaluation;
use App\Models\Team;
use App\Models\User;

trait MakesTeam
{
    /** One adviser, one team and three students (ana, ben, cy). */
    protected function makeTeam(): array
    {
        $adviser = User::factory()->adviser()->create(['name' => 'Prof. Santos']);
        $team = Team::factory()->create(['adviser_id' => $adviser->id, 'code' => 'CAP-TEST']);

        return [
            'adviser' => $adviser,
            'team' => $team,
            'ana' => User::factory()->inTeam($team)->create(['name' => 'Ana Reyes']),
            'ben' => User::factory()->inTeam($team)->create(['name' => 'Ben Cruz']),
            'cy' => User::factory()->inTeam($team)->create(['name' => 'Cy Lopez']),
        ];
    }

    protected function writeEvaluation(
        Team $team,
        User $from,
        User $to,
        string $strengths = 'Finished the login page early and helped others.',
        string $improvements = 'Please post updates in the group chat sooner.',
        int $rating = 4,
        string $term = 'Midterm',
    ): Evaluation {
        return Evaluation::create([
            'team_id' => $team->id, 'term' => $term, 'evaluator_id' => $from->id, 'evaluatee_id' => $to->id,
            'contribution' => $rating, 'quality' => $rating, 'communication' => $rating,
            'teamwork' => $rating, 'reliability' => $rating, 'initiative' => $rating,
            'strengths' => $strengths, 'improvements' => $improvements,
        ]);
    }

    protected function evaluationPayload(array $override = []): array
    {
        return array_replace_recursive([
            'term' => 'Midterm',
            'ratings' => ['contribution' => 4, 'quality' => 4, 'communication' => 4, 'teamwork' => 4, 'reliability' => 4, 'initiative' => 4],
            'strengths' => 'She finished the login page early and helped me.',
            'improvements' => 'Please share progress updates before meetings.',
        ], $override);
    }
}
