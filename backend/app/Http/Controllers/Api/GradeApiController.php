<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Team;
use App\Services\GradeCalculator;
use App\Support\Peer;
use Illuminate\Http\Request;

/**
 * Read-only endpoint so the school's grading/registrar system can pull RELEASED grades.
 *   GET /api/v1/grades?team=CAP-ALPHA&term=Final      Authorization: Bearer <GRADES_API_TOKEN>
 * Only final results are returned: no individual ratings, no comments.
 */
class GradeApiController extends Controller
{
    public function index(Request $request, GradeCalculator $calc)
    {
        $request->validate(['team' => 'required|string', 'term' => 'required|in:'.implode(',', Peer::TERMS)]);
        $team = Team::where('code', $request->query('team'))->first();
        if (! $team) {
            return response()->json(['error' => 'Team not found.'], 404);
        }
        $term = $request->query('term');
        if (! $calc->setting($team, $term)->released) {
            return response()->json(['error' => 'Grades for this team and period are not released yet.'], 409);
        }

        return response()->json([
            'team' => $team->code,
            'project' => $team->project,
            'term' => $term,
            'grades' => $calc->forTeam($team, $term)->map(fn ($r) => [
                'student_id' => $r['student']->student_id,
                'name' => $r['student']->name,
                'final_percent' => $r['final_percent'],
                'grade' => $r['grade'],
                'result' => $r['result'],
            ])->values(),
        ]);
    }
}
