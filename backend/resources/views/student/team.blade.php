@extends('layouts.app')
@section('title', 'My Team')

@section('content')
<div class="page-head">
    <h1>My Team</h1>
    <p>See who’s on your capstone team and keep your own profile up to date.</p>
</div>

<div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(300px,1fr));align-items:start">
    <section class="card" aria-labelledby="team-title">
        <h2 id="team-title">Team details</h2>
        @if($team)
            <p style="margin-bottom:.25rem"><strong>{{ $team->name }}</strong></p>
            <p class="muted" style="margin-bottom:.5rem">📌 {{ $team->project }}</p>
            <p class="small muted" style="margin:0">Adviser: {{ $adviser?->name ?? '—' }}</p>
            <p class="small muted" style="margin:0">Team code: <code>{{ $team->code }}</code></p>
            <h3 style="margin-top:1.25rem">Members</h3>
            <ul style="list-style:none;padding:0;margin:0;display:grid;gap:.75rem">
                @foreach($members as $m)
                    <li class="row"><x-avatar :name="$m->name" />
                        <div><strong>{{ $m->name }}@if($m->id === auth()->id()) <span class="badge info">You</span>@endif</strong><br><span class="muted small">{{ $m->project_role }}</span></div>
                    </li>
                @endforeach
            </ul>
        @else
            <p class="muted">You are not on a team yet.</p>
        @endif
    </section>

    <section class="card" aria-labelledby="profile-title">
        <h2 id="profile-title">My profile</h2>
        <form method="POST" action="{{ route('team.profile') }}" novalidate>
            @csrf @method('PUT')
            <div class="field @error('name') invalid @enderror">
                <label for="name">Full name</label>
                <input type="text" id="name" name="name" value="{{ old('name', auth()->user()->name) }}" autocomplete="name">
                @error('name')<div class="error-msg">{{ $message }}</div>@enderror
            </div>
            <div class="field @error('project_role') invalid @enderror">
                <label for="project_role">My role in the project</label>
                <select id="project_role" name="project_role">
                    @foreach(\App\Support\Peer::PROJECT_ROLES as $r)
                        <option @selected(old('project_role', auth()->user()->project_role) === $r)>{{ $r }}</option>
                    @endforeach
                </select>
                @error('project_role')<div class="error-msg">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label for="sid">Student ID</label>
                <input type="text" id="sid" value="{{ auth()->user()->student_id }}" disabled>
            </div>
            <button class="btn" type="submit">Save profile</button>
        </form>
    </section>
</div>
@endsection
