@extends('layouts.app')
@section('title', 'Manage Teams')

@section('content')
<div class="page-head row between">
    <div>
        <h1>Manage Teams 👥</h1>
        <p>Create capstone teams and share each team’s code with its students.</p>
    </div>
    <a class="btn" href="{{ route('adviser.teams.create') }}">＋ New team</a>
</div>

<div class="grid cols-2">
    @forelse($teams as $t)
        <article class="card stack">
            <div class="row between"><h2 style="margin:0">{{ $t->name }}</h2><span class="badge info">{{ $t->members->count() }} member{{ $t->members->count() === 1 ? '' : 's' }}</span></div>
            <p class="muted" style="margin:0">📌 {{ $t->project }}</p>
            <p style="margin:0">Team code: <code style="font-size:1.05rem;font-weight:800">{{ $t->code }}</code></p>
            <ul style="list-style:none;padding:0;margin:0;display:grid;gap:.5rem">
                @forelse($t->members as $m)
                    <li class="row between" style="flex-wrap:nowrap">
                        <span class="row" style="flex-wrap:nowrap"><x-avatar :name="$m->name" size="sm" /><span>{{ $m->name }}<br><span class="muted small">{{ $m->project_role }}</span></span></span>
                        <form method="POST" action="{{ route('adviser.teams.members.destroy', [$t, $m]) }}" data-confirm="Remove {{ $m->name }}? All evaluations they gave or received will be deleted.">
                            @csrf @method('DELETE')
                            <button class="btn danger secondary sm" type="submit" aria-label="Remove {{ $m->name }} from team">Remove</button>
                        </form>
                    </li>
                @empty
                    <li class="muted small">No students have joined yet.</li>
                @endforelse
            </ul>
            <div class="row">
                <a class="btn secondary sm" href="{{ route('adviser.teams.edit', $t) }}">✏️ Edit</a>
                <form method="POST" action="{{ route('adviser.teams.destroy', $t) }}" data-confirm="Delete {{ $t->name }}? This removes the team and ALL its evaluations. This cannot be undone.">
                    @csrf @method('DELETE')
                    <button class="btn danger secondary sm" type="submit">🗑 Delete</button>
                </form>
            </div>
        </article>
    @empty
        <div class="card empty" style="grid-column:1/-1"><span class="big">🗂️</span>No teams yet. Click “New team” to add one.</div>
    @endforelse
</div>
@endsection
