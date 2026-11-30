<?php

namespace App\Http\Controllers;

use App\Support\Peer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TeamController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();
        $team = $user->team;

        return view('student.team', [
            'team' => $team,
            'adviser' => $team?->adviser,
            'members' => $team ? $team->members()->get() : collect(),
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'project_role' => ['required', Rule::in(Peer::PROJECT_ROLES)],
        ], [
            'name.required' => 'Please enter your full name.',
            'name.min' => 'Please enter your full name.',
        ]);

        $request->user()->update(['name' => trim($data['name']), 'project_role' => $data['project_role']]);

        return back()->with('status', 'Profile updated.');
    }
}
