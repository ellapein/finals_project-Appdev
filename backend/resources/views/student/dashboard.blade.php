@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
<div class="page-head row between">
    <div>
        <h1>Home</h1>
        <p>{{ $team ? $team->name . ' · ' . $team->project : 'You are not on a team yet.' }}</p>
    </div>
    <div class="segmented" role="group" aria-label="Evaluation period">
        @foreach(\App\Support\Peer::TERMS as $t)
            <a href="{{ route('dashboard', ['term' => $t]) }}" @if($t === $term) aria-current="true" @endif>{{ $t }}</a>
        @endforeach
    </div>
</div>

@php($next = $mates->first(fn ($m) => ! $mine->get($m->id)))

<div class="dash-grid">
    <div class="stack">
        <section class="promo soft">
            <span class="art" aria-hidden="true">🔒</span>
            <h2>Your evaluations are private.</h2>
            <p>You can’t see what your teammates wrote about you, and they can’t see what you wrote about them. Only your adviser sees the results.</p>
            <a class="btn" href="{{ route('guide') }}">Read the guide</a>
        </section>

        <section class="promo hero">
            <span class="art" aria-hidden="true">📝</span>
            <h2>Hello {{ explode(' ', auth()->user()->name)[0] }}.</h2>
            @if(! $total)
                <p>You have no teammates to evaluate yet. Share your team code{{ $team ? ' ('.$team->code.')' : '' }} so they can join.</p>
                <a class="btn" href="{{ route('team.show') }}">Go to My Team</a>
            @elseif($next)
                <p>Your {{ $term }} peer evaluation is open. Rate each teammate honestly — {{ $total - $done }} more to go. It takes about 3 minutes each.</p>
                <a class="btn" href="{{ route('evaluate.create', ['mate' => $next->id, 'term' => $term]) }}">Evaluate {{ explode(' ', $next->name)[0] }}</a>
            @else
                <p>🎉 You have evaluated everyone for the {{ $term }} period. You can still edit any evaluation.</p>
                <a class="btn" href="{{ route('evaluations.index') }}">Go to My Evaluations</a>
            @endif
        </section>
    </div>

    <section class="card side-card" aria-labelledby="progress-title">
        <span class="tag">Progress</span>
        <div class="row between" style="margin-top:.4rem">
            <h2 id="progress-title" style="margin:0">Your teammates</h2>
            <span class="badge {{ $total && $done === $total ? 'done' : 'todo' }}">{{ $total && $done === $total ? '🎉 All done' : "$done of $total done" }}</span>
        </div>
        <div class="progress" style="margin:.8rem 0" role="progressbar" aria-labelledby="progress-title" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $percent }}"><span style="width: {{ $percent }}%"></span></div>
        @forelse($mates as $m)
            @php($ev = $mine->get($m->id))
            <div class="mate-row">
                <x-avatar :name="$m->name" />
                <div class="info"><strong>{{ $m->name }}</strong><br><span class="muted small">{{ $m->project_role }}</span></div>
                @if($ev)<span class="badge done">✓ Submitted {{ $ev->updated_at->format('M j') }}</span>
                @else<span class="badge todo">⏳ Not yet</span>@endif
                <a class="btn {{ $ev ? 'secondary' : '' }} sm" href="{{ route('evaluate.create', ['mate' => $m->id, 'term' => $term]) }}">{{ $ev ? '✏️ Edit' : '📝 Evaluate' }}</a>
            </div>
        @empty
            <p class="muted">@if($team) You are the only member so far. Share the team code <strong>{{ $team->code }}</strong> with your teammates.@else You are not assigned to a team. Ask your adviser to check your team code.@endif</p>
        @endforelse
    </section>
</div>
@endsection
