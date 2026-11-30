@extends('layouts.app')
@section('title', $team->exists ? 'Edit team' : 'New team')
@section('narrow', '560px')

@section('content')
<p><a href="{{ route('adviser.teams.index') }}">← Back to teams</a></p>
<section class="card">
    <h1>{{ $team->exists ? 'Edit team' : 'New team' }}</h1>
    <form method="POST" action="{{ $team->exists ? route('adviser.teams.update', $team) : route('adviser.teams.store') }}" novalidate>
        @csrf
        @if($team->exists) @method('PUT') @endif

        <div class="field @error('name') invalid @enderror">
            <label for="name">Team name</label>
            <input type="text" id="name" name="name" value="{{ old('name', $team->name) }}" placeholder="e.g. Team Charlie">
            @error('name')<div class="error-msg">{{ $message }}</div>@enderror
        </div>
        <div class="field @error('project') invalid @enderror">
            <label for="project">Capstone project title</label>
            <input type="text" id="project" name="project" value="{{ old('project', $team->project) }}" placeholder="e.g. Student Clearance System">
            @error('project')<div class="error-msg">{{ $message }}</div>@enderror
        </div>
        <div class="field @error('code') invalid @enderror">
            <label for="code">Team code <span class="hint">Students use this to join. Letters, numbers and dashes only.</span></label>
            <input type="text" id="code" name="code" value="{{ old('code', $team->code) }}" placeholder="e.g. CAP-CHARLIE">
            @error('code')<div class="error-msg">{{ $message }}</div>@enderror
        </div>
        <div class="row">
            <button class="btn" type="submit">{{ $team->exists ? 'Save changes' : 'Create team' }}</button>
            <a class="btn ghost" href="{{ route('adviser.teams.index') }}">Cancel</a>
        </div>
    </form>
</section>
@endsection
