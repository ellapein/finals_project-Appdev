<?php

namespace App\Http\Controllers\Adviser;

use App\Http\Controllers\Controller;
use App\Models\Evaluation;
use App\Models\Team;
use App\Models\User;
use App\Services\FeedbackAssistant;
use App\Support\Peer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InsightController extends Controller
{
    /** Adviser: AI summary of the evaluations one student received in a term. */
    public function show(Request $request, Team $team, User $student, FeedbackAssistant $assistant): JsonResponse
    {
        abort_unless($team->adviser_id === $request->user()->id, 403);
        abort_unless($student->team_id === $team->id && $student->role === 'student', 404);

        $evaluations = Evaluation::where('team_id', $team->id)
            ->where('evaluatee_id', $student->id)
            ->where('term', Peer::term($request->query('term')))
            ->get();

        return response()->json($assistant->summarize($evaluations));
    }
}
