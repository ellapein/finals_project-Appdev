<?php

namespace App\Services;

use App\Models\Evaluation;
use App\Models\GradeEntry;
use App\Models\GradeSetting;
use App\Models\Team;
use App\Support\Grading;
use Illuminate\Support\Collection;

/**
 * Turns peer evaluations + the adviser's group grades into school grades.
 * Used by the adviser page, the CSV export, the student "My Grade" page and the API.
 */
class GradeCalculator
{
    public function setting(Team $team, string $term): GradeSetting
    {
        return GradeSetting::firstOrNew(
            ['team_id' => $team->id, 'term' => $term],
            ['peer_weight' => (int) config('grading.default_weight'), 'released' => false]
        );
    }

    /** @return Collection<int, array<string, mixed>> one row per student */
    public function forTeam(Team $team, string $term): Collection
    {
        $setting = $this->setting($team, $term);
        $weight = $setting->peer_weight ?? (int) config('grading.default_weight');
        $min = (int) config('grading.min_evaluators');
        $evals = Evaluation::where('team_id', $team->id)->where('term', $term)->get()->groupBy('evaluatee_id');
        $entries = GradeEntry::where('team_id', $team->id)->where('term', $term)->get()->keyBy('user_id');

        return $team->members()->get()->map(function ($student) use ($evals, $entries, $weight, $min) {
            $received = $evals->get($student->id, collect());
            $count = $received->count();
            $avg = $count >= $min ? $received->avg(fn ($e) => $e->mean) : null;   // too few raters → not enough to grade fairly
            $peer = $avg === null ? null : Grading::peerPercent((float) $avg);
            $entry = $entries->get($student->id);
            $group = $entry?->group_grade;
            $adjust = (float) ($entry?->adjustment ?? 0);
            $final = Grading::finalPercent($group, $peer, $weight, $adjust);
            $eq = Grading::equivalent($final, config('grading.scale'), config('grading.failing_grade'));

            return [
                'student' => $student,
                'evaluators' => $count,
                'peer_average' => $avg === null ? null : round($avg, 2),
                'peer_percent' => $peer,
                'group_grade' => $group,
                'adjustment' => $adjust,
                'remarks' => $entry?->remarks,
                'final_percent' => $final,
                'grade' => $eq['grade'] ?? null,
                'result' => $eq['result'] ?? null,
                'note' => $this->note($group, $count, $min),
            ];
        });
    }

    /** Grade for a single student (used on the student page). */
    public function forStudent(Team $team, string $term, int $userId): ?array
    {
        return $this->forTeam($team, $term)->first(fn ($r) => $r['student']->id === $userId);
    }

    private function note(?float $group, int $count, int $min): ?string
    {
        if ($count < $min) {
            return "Waiting for peer ratings ({$count}/{$min} needed)";
        }

        return $group === null ? 'Group grade not entered yet' : null;
    }
}
