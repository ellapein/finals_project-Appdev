<?php

namespace App\Http\Controllers;

use App\Services\GradeCalculator;
use App\Support\Peer;
use Illuminate\Http\Request;

/** Student "My Grade": shows only MY released grade. Never shows peer scores or who rated me. */
class GradeController extends Controller
{
    public function show(Request $request, GradeCalculator $calc)
    {
        $me = $request->user();
        $team = $me->team;
        $items = [];
        if ($team) {
            foreach (Peer::TERMS as $term) {
                $setting = $calc->setting($team, $term);
                $row = $setting->released ? $calc->forStudent($team, $term, $me->id) : null;
                $items[] = [
                    'term' => $term,
                    'released' => (bool) $setting->released,
                    'weight' => $setting->peer_weight,
                    'final' => $row['final_percent'] ?? null,
                    'grade' => $row['grade'] ?? null,
                    'result' => $row['result'] ?? null,
                ];
            }
        }

        return view('student.grade', ['team' => $team, 'items' => $items]);
    }
}
