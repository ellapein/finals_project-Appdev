<?php

namespace App\Http\Controllers;

use App\Models\Evaluation;
use App\Models\User;
use App\Support\Peer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EvaluationController extends Controller
{
    /** "My Evaluations": only evaluations I wrote. */
    public function index(Request $request)
    {
        $filter = in_array($request->query('term'), Peer::TERMS, true) ? $request->query('term') : 'All';

        $evaluations = Evaluation::writtenBy($request->user())
            ->with('evaluatee')
            ->when($filter !== 'All', fn ($q) => $q->where('term', $filter))
            ->latest('updated_at')
            ->get();

        return view('student.my-evaluations', ['evaluations' => $evaluations, 'filter' => $filter]);
    }

    public function create(Request $request, User $mate)
    {
        $this->assertTeammate($request->user(), $mate);
        $term = Peer::term($request->query('term'));

        $existing = Evaluation::writtenBy($request->user())
            ->where('evaluatee_id', $mate->id)->where('term', $term)->first();

        return view('student.evaluate', ['mate' => $mate, 'term' => $term, 'existing' => $existing]);
    }

    public function store(Request $request, User $mate): RedirectResponse
    {
        $user = $request->user();
        $this->assertTeammate($user, $mate);

        $rules = [
            'term' => ['required', 'in:' . implode(',', Peer::TERMS)],
            'ratings' => ['required', 'array'],
            'strengths' => ['required', 'string', 'min:' . Peer::MIN_COMMENT, 'max:' . Peer::MAX_COMMENT],
            'improvements' => ['required', 'string', 'min:' . Peer::MIN_COMMENT, 'max:' . Peer::MAX_COMMENT],
        ];
        $messages = [
            'strengths.required' => 'Please write at least ' . Peer::MIN_COMMENT . ' characters so your feedback is helpful.',
            'strengths.min' => 'Please write at least ' . Peer::MIN_COMMENT . ' characters so your feedback is helpful.',
            'strengths.max' => 'Please keep this under ' . Peer::MAX_COMMENT . ' characters.',
            'improvements.required' => 'Please write at least ' . Peer::MIN_COMMENT . ' characters so your feedback is helpful.',
            'improvements.min' => 'Please write at least ' . Peer::MIN_COMMENT . ' characters so your feedback is helpful.',
            'improvements.max' => 'Please keep this under ' . Peer::MAX_COMMENT . ' characters.',
        ];
        foreach (Peer::criteriaKeys() as $key) {
            $rules["ratings.$key"] = ['required', 'integer', 'between:1,5'];
            $messages["ratings.$key.required"] = 'Please choose a rating from 1 to 5.';
            $messages["ratings.$key.integer"] = 'Please choose a rating from 1 to 5.';
            $messages["ratings.$key.between"] = 'Please choose a rating from 1 to 5.';
        }

        $data = $request->validate($rules, $messages);

        $values = [];
        foreach (Peer::criteriaKeys() as $key) {
            $values[$key] = (int) $data['ratings'][$key];
        }

        // Create OR update: one evaluation per evaluator + teammate + term
        Evaluation::updateOrCreate(
            ['evaluator_id' => $user->id, 'evaluatee_id' => $mate->id, 'term' => $data['term']],
            $values + [
                'team_id' => $user->team_id,
                'strengths' => trim($data['strengths']),
                'improvements' => trim($data['improvements']),
            ]
        );

        return redirect()->route('dashboard', ['term' => $data['term']])
            ->with('status', 'Saved! Thank you for your feedback 🎉');
    }

    public function destroy(Request $request, Evaluation $evaluation): RedirectResponse
    {
        abort_unless($evaluation->evaluator_id === $request->user()->id, 403);

        $evaluation->delete();

        return back()->with('status', 'Evaluation deleted.');
    }

    private function assertTeammate(User $me, User $mate): void
    {
        abort_unless(
            $me->team_id
            && $mate->role === 'student'
            && $mate->team_id === $me->team_id
            && $mate->id !== $me->id,
            404
        );
    }
}
