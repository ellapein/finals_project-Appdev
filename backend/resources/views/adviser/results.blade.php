@extends('layouts.app')
@section('title', 'Results')

@section('content')
<div class="page-head">
    <h1>Evaluation Results 📊</h1>
    <p>Review peer evaluations per team and period. Only advisers can see these results.</p>
</div>

@if(! $team)
    <div class="card empty"><span class="big">🗂️</span>You have no teams yet. <a href="{{ route('adviser.teams.create') }}">Create your first team</a>.</div>
@else
    <form method="GET" action="{{ route('adviser.results') }}" class="card flat row" style="margin-bottom:1.25rem">
        <div class="field" style="margin:0;flex:1;min-width:220px">
            <label for="team">Team</label>
            <select id="team" name="team" onchange="this.form.submit()">
                @foreach($teams as $t)<option value="{{ $t->id }}" @selected($t->id === $team->id)>{{ $t->name }} — {{ $t->project }}</option>@endforeach
            </select>
        </div>
        <div class="field" style="margin:0">
            <label for="term">Period</label>
            <select id="term" name="term" onchange="this.form.submit()">
                @foreach(\App\Support\Peer::TERMS as $t)<option @selected($t === $term)>{{ $t }}</option>@endforeach
            </select>
        </div>
        <noscript><button class="btn sm" type="submit">Apply</button></noscript>
        <a class="btn secondary" style="align-self:flex-end" href="{{ route('adviser.results.export', ['team' => $team, 'term' => $term]) }}">⬇ Export CSV</a>
    </form>

    @if($results['rows']->isEmpty())
        <div class="card empty"><span class="big">👥</span>This team has no student members yet. Share its team code <strong>{{ $team->code }}</strong> so students can join.</div>
    @else
        <section class="card" style="margin-bottom:1.25rem" aria-labelledby="comp-title">
            <div class="row between">
                <h2 id="comp-title" style="margin:0">Completion</h2>
                <span class="badge {{ $results['percent'] === 100 ? 'done' : 'todo' }}">{{ $results['given'] }} of {{ $results['expected'] }} evaluations submitted</span>
            </div>
            <div class="progress" style="margin:.75rem 0" role="progressbar" aria-labelledby="comp-title" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $results['percent'] }}"><span style="width: {{ $results['percent'] }}%"></span></div>
            <div class="chips">
                @foreach($results['rows'] as $r)
                    <span class="chip">{{ explode(' ', $r['member']->name)[0] }}: <b>{{ $r['given'] }}/{{ $r['expected'] }}</b> {{ $r['given'] >= $r['expected'] ? '✅' : '⏳' }}</span>
                @endforeach
            </div>
        </section>

        <section aria-labelledby="res-title">
            <h2 id="res-title">Average ratings received (1–5)</h2>
            <div class="table-wrap">
                <table>
                    <thead><tr>
                        <th>Student</th>
                        @foreach(\App\Support\Peer::CRITERIA as $c)<th class="num">{{ $c['label'] }}</th>@endforeach
                        <th class="num">Overall</th><th class="num">Received</th>
                    </tr></thead>
                    <tbody>
                    @foreach($results['rows'] as $r)
                        <tr>
                            <td><div class="row" style="flex-wrap:nowrap"><x-avatar :name="$r['member']->name" size="sm" /><div><strong>{{ $r['member']->name }}</strong><br><span class="muted small">{{ $r['member']->project_role }}</span></div></div></td>
                            @foreach(\App\Support\Peer::criteriaKeys() as $key)
                                <td class="num">@if($r['averages'][$key] === null)<span class="muted">—</span>@else<span class="badge {{ \App\Support\Peer::badge($r['averages'][$key]) }}">{{ number_format($r['averages'][$key], 1) }}</span>@endif</td>
                            @endforeach
                            <td class="num">@if($r['overall'] === null)<span class="muted">—</span>@else<span class="badge {{ \App\Support\Peer::badge($r['overall']) }}">{{ number_format($r['overall'], 1) }}</span>@endif</td>
                            <td class="num">{{ $r['received']->count() }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <section style="margin-top:1.5rem" aria-labelledby="det-title">
            <h2 id="det-title">Details per student</h2>
            @foreach($results['rows'] as $r)
                <details>
                    <summary>{{ $r['member']->name }} — {{ $r['received']->count() }} evaluation(s) received @if($r['overall'] !== null)· ⭐ {{ number_format($r['overall'], 1) }}@endif</summary>
                    @if($r['received']->count())
                        <button type="button" class="btn secondary sm" style="margin-top:.5rem" data-insight data-target="insight-{{ $r['member']->id }}" data-url="{{ route('adviser.teams.students.insights', ['team' => $team, 'student' => $r['member'], 'term' => $term]) }}">✨ AI summary</button>
                        <div id="insight-{{ $r['member']->id }}" class="ai-result" aria-live="polite"></div>
                    @endif
                    @forelse($r['received'] as $e)
                        <article class="card flat eval-card" style="margin-top:.75rem">
                            <div class="row between"><strong>From {{ $e->evaluator->name }}</strong><span class="badge info">⭐ {{ number_format($e->overall, 1) }}</span></div>
                            <div class="chips">@foreach(\App\Support\Peer::CRITERIA as $key => $c)<span class="chip">{{ $c['label'] }} <b>{{ $e->{$key} }}</b></span>@endforeach</div>
                            <blockquote><strong>Did well</strong>{{ $e->strengths }}</blockquote>
                            <blockquote><strong>Could improve</strong>{{ $e->improvements }}</blockquote>
                        </article>
                    @empty
                        <p class="muted">No evaluations received yet.</p>
                    @endforelse
                </details>
            @endforeach
        </section>
    @endif
@endif
@endsection
