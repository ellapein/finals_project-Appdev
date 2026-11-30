<?php

namespace App\Http\Controllers\Adviser;

use App\Http\Controllers\Controller;
use App\Models\Evaluation;
use App\Models\Team;
use App\Support\Peer;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ResultsController extends Controller
{
    public function index(Request $request)
    {
        $teams = Team::where('adviser_id', $request->user()->id)->orderBy('name')->get();
        $team = $teams->firstWhere('id', (int) $request->query('team')) ?? $teams->first();
        $term = Peer::term($request->query('term'));

        return view('adviser.results', [
            'teams' => $teams,
            'team' => $team,
            'term' => $term,
            'results' => $team ? $this->build($team, $term) : null,
        ]);
    }

    public function export(Request $request, Team $team): StreamedResponse
    {
        abort_unless($team->adviser_id === $request->user()->id, 403);
        $term = Peer::term($request->query('term'));
        $results = $this->build($team, $term);
        $filename = str_replace(' ', '_', $team->name) . "_{$term}_peer_evaluations.csv";

        return response()->streamDownload(function () use ($results, $term) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows accents correctly
            fputcsv($out, array_merge(['Term', 'Evaluatee', 'Evaluator'], array_column(Peer::CRITERIA, 'label'), ['Overall', 'Strengths', 'Areas to improve']));
            foreach ($results['rows'] as $row) {
                foreach ($row['received'] as $e) {
                    $line = [$term, $row['member']->name, $e->evaluator->name];
                    foreach (Peer::criteriaKeys() as $key) {
                        $line[] = $e->{$key};
                    }
                    fputcsv($out, array_merge($line, [$e->overall, $e->strengths, $e->improvements]));
                }
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Adviser-only: full results for one team and term. */
    private function build(Team $team, string $term): array
    {
        $members = $team->members()->get();
        $evals = Evaluation::with('evaluator')->where('team_id', $team->id)->where('term', $term)->get();

        $rows = $members->map(function ($member) use ($evals, $members) {
            $received = $evals->where('evaluatee_id', $member->id)->values();
            $averages = [];
            foreach (Peer::criteriaKeys() as $key) {
                $averages[$key] = $received->count() ? round($received->avg($key), 1) : null;
            }

            return [
                'member' => $member,
                'received' => $received,
                'averages' => $averages,
                'overall' => $received->count() ? round($received->avg(fn ($e) => $e->mean), 1) : null,
                'given' => $evals->where('evaluator_id', $member->id)->count(),
                'expected' => max($members->count() - 1, 0),
            ];
        });

        $expected = $rows->sum('expected');
        $given = $rows->sum('given');

        return [
            'rows' => $rows,
            'given' => $given,
            'expected' => $expected,
            'percent' => $expected ? (int) round($given / $expected * 100) : 0,
        ];
    }
}
