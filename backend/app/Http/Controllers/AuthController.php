<?php

namespace App\Http\Controllers;

use App\Models\Team;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route(Auth::user()->homeRoute());
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ], [
            'email.required' => 'Please enter your email address.',
            'email.email' => 'Please enter a valid email address.',
            'password.required' => 'Please enter your password.',
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Email or password is incorrect. Please try again.'])->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->route(Auth::user()->homeRoute());
    }

    public function showRegister()
    {
        if (Auth::check()) {
            return redirect()->route(Auth::user()->homeRoute());
        }

        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $role = $request->input('role') === 'adviser' ? 'adviser' : 'student';
        $request->merge(['role' => $role, 'team_code' => strtoupper(trim((string) $request->input('team_code')))]);

        $rules = [
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'confirmed', 'min:8'],
        ];

        if ($role === 'student') {
            $rules['student_id'] = ['required', 'regex:/^\d{4}-\d{3,5}$/', 'unique:users,student_id'];
            $rules['team_code'] = ['required', 'exists:teams,code'];
        } else {
            $rules['access_code'] = ['required', Rule::in([config('peerapirEval.adviser_code')])];
        }

        $data = $request->validate($rules, [
            'name.required' => 'Please enter your full name.',
            'name.min' => 'Please enter your full name.',
            'email.unique' => 'That email is already registered. Try signing in instead.',
            'password.min' => 'Password must be at least 8 characters.',
            'password.confirmed' => 'Passwords do not match.',
            'student_id.required' => 'Please enter your student ID.',
            'student_id.regex' => 'Use the format 2023-0105.',
            'student_id.unique' => 'That student ID is already registered.',
            'team_code.required' => 'Enter the team code from your adviser or leader.',
            'team_code.exists' => 'We could not find a team with that code. Ask your adviser or team leader for the correct code.',
            'access_code.required' => 'Enter the adviser access code.',
            'access_code.in' => 'Invalid adviser access code.',
        ]);

        $teamId = null;
        if ($role === 'student') {
            $team = Team::where('code', $data['team_code'])->firstOrFail();
            if ($team->members()->count() >= config('peerapirEval.max_team_size')) {
                return back()->withErrors(['team_code' => 'That team is already full.'])->withInput();
            }
            $teamId = $team->id;
        }

        $user = User::create([
            'name' => trim($data['name']),
            'email' => strtolower($data['email']),
            'password' => $data['password'],
            'role' => $role,
            'student_id' => $role === 'student' ? $data['student_id'] : null,
            'team_id' => $teamId,
            'project_role' => $role === 'adviser' ? 'Capstone Adviser' : 'Member',
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route($user->homeRoute())->with('status', 'Welcome to PeerApirEval, ' . explode(' ', $user->name)[0] . '! 🎉');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
