@extends('layouts.app')
@section('title', 'My Grade')
@section('narrow', '760px')

@section('content')
<div class="page-head">
    <h1>My Grade 🎓</h1>
    <p>Your adviser releases grades here. Your teammates’ individual ratings are never shown — only your final result.</p>
</div>

@if(! $team)
    <div class="card empty"><span class="big">👥</span>You are not in a team yet. Join one from <a href="{{ route('team.show') }}">My Team</a>.</div>
@else
    <div class="stack">
    @foreach($items as $i)
        <section class="card" aria-label="{{ $i['term'] }} grade">
            <div class="row between"><h2 style="margin:0">{{ $i['term'] }}</h2>
                <span class="badge {{ $i['released'] ? 'done' : 'todo' }}">{{ $i['released'] ? 'Released' : 'Not released yet' }}</span></div>
            @if($i['released'] && $i['final'] !== null)
                <p style="font-size:2rem;margin:.5rem 0 0"><strong>{{ $i['grade'] }}</strong> <span class="muted" style="font-size:1rem">({{ number_format($i['final'], 2) }}% · {{ $i['result'] }})</span></p>
                <p class="muted small">Peer evaluation counts for {{ $i['weight'] }}% of this grade; the rest comes from your group’s project grade.</p>
            @elseif($i['released'])
                <p class="muted">Your grade is still being completed (waiting for enough peer ratings or the group grade).</p>
            @else
                <p class="muted">Your adviser has not released the {{ strtolower($i['term']) }} grades yet.</p>
            @endif
        </section>
    @endforeach
    </div>
@endif
@endsection
