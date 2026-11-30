@extends('layouts.app')
@section('title', 'My Evaluations')

@section('content')
<div class="page-head row between">
    <div>
        <h1>My Evaluations</h1>
        <p>These are the evaluations <strong>you</strong> wrote. Evaluations written about you are never shown here.</p>
    </div>
    <div class="segmented" role="group" aria-label="Filter by period">
        @foreach(array_merge(['All'], \App\Support\Peer::TERMS) as $t)
            <a href="{{ route('evaluations.index', $t === 'All' ? [] : ['term' => $t]) }}" @if($t === $filter) aria-current="true" @endif>{{ $t }}</a>
        @endforeach
    </div>
</div>

<div class="grid cols-2">
    @forelse($evaluations as $e)
        <article class="card eval-card">
            <div class="row between">
                <div class="row">
                    <x-avatar :name="$e->evaluatee->name" size="sm" />
                    <div><h3 style="margin:0">{{ $e->evaluatee->name }}</h3><span class="muted small">{{ $e->term }} · {{ $e->updated_at->format('M j, Y') }}</span></div>
                </div>
                <span class="badge info" title="Overall average">⭐ {{ number_format($e->overall, 1) }}</span>
            </div>
            <div class="chips">
                @foreach(\App\Support\Peer::CRITERIA as $key => $c)<span class="chip">{{ $c['label'] }} <b>{{ $e->{$key} }}</b></span>@endforeach
            </div>
            <blockquote><strong>Did well</strong>{{ $e->strengths }}</blockquote>
            <blockquote><strong>Could improve</strong>{{ $e->improvements }}</blockquote>
            <div class="row">
                <a class="btn secondary sm" href="{{ route('evaluate.create', ['mate' => $e->evaluatee_id, 'term' => $e->term]) }}">✏️ Edit</a>
                <form method="POST" action="{{ route('evaluations.destroy', $e) }}" data-confirm="Delete your evaluation of {{ $e->evaluatee->name }}? This cannot be undone.">
                    @csrf @method('DELETE')
                    <button class="btn danger secondary sm" type="submit">🗑 Delete</button>
                </form>
            </div>
        </article>
    @empty
        <div class="card empty" style="grid-column:1/-1"><span class="big">📭</span>No evaluations here yet.<br><a class="btn sm" style="margin-top:1rem" href="{{ route('dashboard') }}">Evaluate a teammate</a></div>
    @endforelse
</div>
@endsection
