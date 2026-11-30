@extends('layouts.auth')
@section('title', 'Sign in')

@section('content')
<form class="auth-form" method="POST" action="{{ url('/login') }}" novalidate aria-labelledby="login-title">
    @csrf
    <h2 id="login-title">Sign In</h2>
        <div class="field @error('email') invalid @enderror">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="email" placeholder="you@student.sorsu.edu.ph" @error('email') aria-invalid="true" @enderror>
            @error('email')<div class="error-msg">{{ $message }}</div>@enderror
        </div>
        <div class="field @error('password') invalid @enderror">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" autocomplete="current-password">
            @error('password')<div class="error-msg">{{ $message }}</div>@enderror
        </div>
        <div class="field">
            <label style="font-weight:600"><input type="checkbox" name="remember" value="1"> Keep me signed in on this device</label>
        </div>
    <button class="btn block" type="submit">Continue</button>
    <p class="center small" style="margin-top:1.25rem">New here? <a href="{{ route('register') }}">Create an account</a></p>
</form>
<div style="max-width:500px;width:100%;align-self:center">
    <div class="demo-box">
        <strong>Try the demo</strong><br>
        Student: <code>juan@student.sorsu.edu.ph</code> / <code>student123</code><br>
        Adviser: <code>adviser@sorsu.edu.ph</code> / <code>adviser123</code><br>
        <button type="button" class="btn secondary sm" data-fill="juan@student.sorsu.edu.ph|student123">Fill student</button>
        <button type="button" class="btn secondary sm" data-fill="adviser@sorsu.edu.ph|adviser123">Fill adviser</button>
    </div>
</div>
@endsection
