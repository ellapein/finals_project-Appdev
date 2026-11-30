<?php

namespace App\Http\Controllers\Adviser;

use App\Http\Controllers\Controller;
use App\Models\GradeEntry;
use App\Models\GradeSetting;
use App\Models\Team;
use App\Services\GradeCalculator;
use App\Support\Peer;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GradeController extends Controller
{
    public function __construct(private GradeCalculator $calc) {}

    public function index(Request $request)
    {
        $teams = Team::where('adviser_id', $request->user()->id)->orderBy('name')->get();
        $team = $teams->firstWhere('id', (int) $request->query('team')) ?? $teams->first();
        $term = Peer::term($request->query('term'));

        return view('adviser.grades', [
            'teams' => $teams,
            'team' => $team,
            'term' => $term,
            'setting' => $team ? $this->calc->setting($team, $term) : null,
            'rows' => $team ? $this->calc->forTeam($team, $term) : collect(),
            'scale' => config('grading.scale'),
            'minEvaluators' => config('grading.min_evaluators'),
        ]);
    }

    public function update(Request $request, Team $team)
    {
        abort_unless($team->adviser_id === $request->user()->id, 403);
        $data = $request->validate([
            'term' => ['required', Rule::in(Peer::TERMS)],
            'peer_weight' => ['required', 'integer', 'between:0,100'],
            'released' => ['nullable', 'boolean'],
            'rows' => ['array'],
            'rows.*.group_grade' => ['nullable', 'numeric', 'between:0,100'],
            'rows.*.adjustment' => ['nullable', 'numeric', 'between:-10,10'],
            'rows.*.remarks' => ['nullable', 'string', 'max:200'],
        ], [
            'peer_weight.between' => 'Peer weight must be between 0 and 100.',
            'rows.*.group_grade.between' => 'Group grades must be between 0 and 100.',
            'rows.*.adjustment.between' => 'Adjustments must be between -10 and +10 points.',
        ]);

        GradeSetting::updateOrCreate(
            ['team_id' => $team->id, 'term' => $data['term']],
            ['peer_weight' => $data['peer_weight'], 'released' => (bool) ($data['released'] ?? false)]
        );

        $memberIds = $team->members()->pluck('id')->all();
        foreach ($data['rows'] ?? [] as $userId => $row) {
            if (! in_array((int) $userId, $memberIds, true)) {
                continue; // ignore ids that are not in this team
            }
            GradeEntry::updateOrCreate(
                ['team_id' => $team->id, 'term' => $data['term'], 'user_id' => $userId],
                [
                    'group_grade' => ($row['group_grade'] ?? '') === '' ? null : $row['group_grade'],
                    'adjustment' => ($row['adjustment'] ?? '') === '' ? 0 : $row['adjustment'],
                    'remarks' => $row['remarks'] ?? null,
                ]
            );
        }

        return redirect()->route('adviser.grades', ['team' => $team->id, 'term' => $data['term']])
            ->with('status', 'Grades saved.');
    }

    public function export(Request $request, Team $team)
    {
        abort_unless($team->adviser_id === $request->user()->id, 403);
        $term = Peer::term($request->query('term'));
        $rows = $this->calc->forTeam($team, $term);
        $setting = $this->calc->setting($team, $term);

        return response()->streamDownload(function () use ($rows, $team, $term, $setting) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Team', 'Period', 'Student ID', 'Student', 'Group grade %', 'Peer %', 'Peer weight %', 'Adjustment', 'Final %', 'Grade', 'Result', 'Remarks']);
            foreach ($rows as $r) {
                fputcsv($out, [
                    $team->name, $term, $r['student']->student_id, $r['student']->name,
                    $r['group_grade'], $r['peer_percent'], $setting->peer_weight, $r['adjustment'],
                    $r['final_percent'], $r['grade'], $r['result'], $r['remarks'] ?: $r['note'],
                ]);
            }
            fclose($out);
        }, 'grades-'.str($team->code)->lower().'-'.str($term)->lower().'.csv', ['Content-Type' => 'text/csv']);
    }
}
