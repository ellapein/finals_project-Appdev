<?php

namespace App\Http\Controllers\Adviser;

use App\Http\Controllers\Controller;
use App\Models\Evaluation;
use App\Models\Team;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TeamController extends Controller
{
    public function index(Request $request)
    {
        $teams = Team::where('adviser_id', $request->user()->id)->with('members')->orderBy('name')->get();

        return view('adviser.teams', ['teams' => $teams]);
    }

    public function create()
    {
        return view('adviser.team-form', ['team' => new Team()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        Team::create($data + ['adviser_id' => $request->user()->id]);

        return redirect()->route('adviser.teams.index')->with('status', 'Team created.');
    }

    public function edit(Request $request, Team $team)
    {
        $this->authorizeTeam($request, $team);

        return view('adviser.team-form', ['team' => $team]);
    }

    public function update(Request $request, Team $team): RedirectResponse
    {
        $this->authorizeTeam($request, $team);
        $team->update($this->validated($request, $team));

        return redirect()->route('adviser.teams.index')->with('status', 'Team updated.');
    }

    public function destroy(Request $request, Team $team): RedirectResponse
    {
        $this->authorizeTeam($request, $team);

        Evaluation::where('team_id', $team->id)->delete();
        User::where('team_id', $team->id)->update(['team_id' => null]);
        $team->delete();

        return redirect()->route('adviser.teams.index')->with('status', 'Team deleted.');
    }

    public function removeMember(Request $request, Team $team, User $user): RedirectResponse
    {
        $this->authorizeTeam($request, $team);
        abort_unless($user->team_id === $team->id && $user->role === 'student', 404);

        Evaluation::where('team_id', $team->id)
            ->where(fn ($q) => $q->where('evaluator_id', $user->id)->orWhere('evaluatee_id', $user->id))
            ->delete();
        $user->update(['team_id' => null]);

        return back()->with('status', 'Member removed.');
    }

    private function authorizeTeam(Request $request, Team $team): void
    {
        abort_unless($team->adviser_id === $request->user()->id, 403);
    }

    private function validated(Request $request, ?Team $team = null): array
    {
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);

        return $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'project' => ['required', 'string', 'min:5', 'max:150'],
            'code' => ['required', 'regex:/^[A-Za-z0-9-]{4,20}$/', Rule::unique('teams', 'code')->ignore($team?->id)],
        ], [
            'name.required' => 'Team name must be at least 3 characters.',
            'name.min' => 'Team name must be at least 3 characters.',
            'project.required' => 'Please enter the capstone project title.',
            'project.min' => 'Please enter the capstone project title.',
            'code.required' => 'Please enter a team code.',
            'code.regex' => 'Use 4–20 letters, numbers or dashes (no spaces).',
            'code.unique' => 'That team code is already used.',
        ]);
    }
}
