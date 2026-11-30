@extends('layouts.auth')
@section('title', 'Create account')

@section('content')
<div style="width:100%;max-width:500px;align-self:center;margin:auto 0">
    <h2>Create your account</h2>
    <form method="POST" action="{{ url('/register') }}" novalidate>
        @csrf
        <div class="field">
            <span class="label">I am a…</span>
            <div class="row">
                <label style="font-weight:600"><input type="radio" name="role" value="student" @checked(old('role', 'student') === 'student')> 🎓 Student</label>
                <label style="font-weight:600"><input type="radio" name="role" value="adviser" @checked(old('role') === 'adviser')> 🧑‍🏫 Adviser</label>
            </div>
        </div>

        <div class="field @error('name') invalid @enderror">
            <label for="name">Full name</label>
            <input type="text" id="name" name="name" value="{{ old('name') }}" autocomplete="name" placeholder="e.g. Juan Dela Cruz">
            @error('name')<div class="error-msg">{{ $message }}</div>@enderror
        </div>

        <div data-for-role="student">
            <div class="field @error('student_id') invalid @enderror">
                <label for="student_id">Student ID</label>
                <input type="text" id="student_id" name="student_id" value="{{ old('student_id') }}" placeholder="e.g. 2023-0105">
                @error('student_id')<div class="error-msg">{{ $message }}</div>@enderror
            </div>
            <div class="field @error('team_code') invalid @enderror">
                <label for="team_code">Team code <span class="hint">Ask your adviser or team leader. Demo: CAP-ALPHA or CAP-BRAVO</span></label>
                <input type="text" id="team_code" name="team_code" value="{{ old('team_code') }}" autocapitalize="characters" placeholder="e.g. CAP-ALPHA">
                @error('team_code')<div class="error-msg">{{ $message }}</div>@enderror
            </div>
        </div>

        <div data-for-role="adviser" class="hidden">
            <div class="field @error('access_code') invalid @enderror">
                <label for="access_code">Adviser access code <span class="hint">Demo code: SORSU-ADVISER</span></label>
                <input type="text" id="access_code" name="access_code" value="{{ old('access_code') }}">
                @error('access_code')<div class="error-msg">{{ $message }}</div>@enderror
            </div>
        </div>

        <div class="field @error('email') invalid @enderror">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="email">
            @error('email')<div class="error-msg">{{ $message }}</div>@enderror
        </div>
        <div class="field @error('password') invalid @enderror">
            <label for="password">Password <span class="hint">At least 8 characters</span></label>
            <input type="password" id="password" name="password" autocomplete="new-password">
            @error('password')<div class="error-msg">{{ $message }}</div>@enderror
        </div>
        <div class="field">
            <label for="password_confirmation">Confirm password</label>
            <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password">
        </div>
        <button class="btn block" type="submit">Create my account</button>
    </form>
    <p class="center small" style="margin-top:1rem">Already have an account? <a href="{{ route('login') }}">Sign in</a></p>
</div>
@endsection
