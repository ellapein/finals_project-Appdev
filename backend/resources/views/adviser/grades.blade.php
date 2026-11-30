@extends('layouts.app')
@section('title', 'Grades')

@section('content')
<div class="page-head">
    <h1>Grades 🎓</h1>
    <p>Combine the peer evaluation with your group grade and turn it into the school grade. Students see only their final grade, and only after you release it.</p>
</div>

@if(! $team)
    <div class="card empty"><span class="big">🗂️</span>You have no teams yet. <a href="{{ route('adviser.teams.create') }}">Create your first team</a>.</div>
@else
    <form method="GET" action="{{ route('adviser.grades') }}" class="card flat row" style="margin-bottom:1.25rem">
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
        <a class="btn secondary" style="align-self:flex-end" href="{{ route('adviser.grades.export', ['team' => $team, 'term' => $term]) }}">⬇ Export CSV for the registrar</a>
    </form>

    @if($errors->any())
        <div class="notice" role="alert" style="margin-bottom:1.25rem"><span class="ico" aria-hidden="true">⚠️</span><div>@foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div></div>
    @endif

    @if($rows->isEmpty())
        <div class="card empty"><span class="big">👥</span>This team has no student members yet. Share its team code <strong>{{ $team->code }}</strong>.</div>
    @else
    <form method="POST" action="{{ route('adviser.grades.update', $team) }}">
        @csrf @method('PUT')
        <input type="hidden" name="term" value="{{ $term }}">

        <section class="card" style="margin-bottom:1.25rem">
            <h2 style="margin-top:0">How the grade is computed</h2>
            <p class="muted">Final % = Group grade × (100 − W)% + Peer % × W% + adjustment. Peer % = average rating received ÷ 5 × 100. A peer score is used only when at least <strong>{{ $minEvaluators }}</strong> teammates rated the student.</p>
            <div class="row">
                <div class="field" style="margin:0">
                    <label for="peer_weight">Peer weight W (%)</label>
                    <input type="number" id="peer_weight" name="peer_weight" min="0" max="100" value="{{ old('peer_weight', $setting->peer_weight) }}" style="max-width:8rem">
                </div>
                <label style="display:flex;gap:.5rem;align-items:center;align-self:flex-end">
                    <input type="checkbox" name="released" value="1" @checked(old('released', $setting->released))>
                    <span><strong>Release grades to students</strong></span>
                </label>
            </div>
        </section>

        <section class="card" style="margin-bottom:1.25rem;overflow-x:auto">
            <table class="table">
                <thead><tr>
                    <th>Student</th><th>Raters</th><th>Peer %</th><th>Group grade %</th><th>Adjust (±10)</th><th>Remarks</th><th>Final %</th><th>Grade</th>
                </tr></thead>
                <tbody>
                @foreach($rows as $r)
                    @php($id = $r['student']->id)
                    <tr>
                        <td><strong>{{ $r['student']->name }}</strong><br><span class="muted small">{{ $r['student']->student_id }}</span></td>
                        <td>{{ $r['evaluators'] }}</td>
                        <td>{{ $r['peer_percent'] !== null ? number_format($r['peer_percent'], 1) : '—' }}</td>
                        <td><input type="number" step="0.01" min="0" max="100" name="rows[{{ $id }}][group_grade]" value="{{ old("rows.$id.group_grade", $r['group_grade']) }}" aria-label="Group grade for {{ $r['student']->name }}" style="width:6.5rem"></td>
                        <td><input type="number" step="0.5" min="-10" max="10" name="rows[{{ $id }}][adjustment]" value="{{ old("rows.$id.adjustment", $r['adjustment']) }}" aria-label="Adjustment for {{ $r['student']->name }}" style="width:5.5rem"></td>
                        <td><input type="text" maxlength="200" name="rows[{{ $id }}][remarks]" value="{{ old("rows.$id.remarks", $r['remarks']) }}" aria-label="Remarks for {{ $r['student']->name }}"></td>
                        <td>@if($r['final_percent'] !== null)<strong>{{ number_format($r['final_percent'], 2) }}</strong>@else<span class="muted small">{{ $r['note'] }}</span>@endif</td>
                        <td>@if($r['grade'])<span class="badge {{ $r['result'] === 'Passed' ? 'done' : 'todo' }}">{{ $r['grade'] }} · {{ $r['result'] }}</span>@else — @endif</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </section>

        <div class="row" style="margin-bottom:1.25rem"><button class="btn" type="submit">💾 Save grades</button><span class="muted small">Save first, then export. Computed columns refresh after saving.</span></div>
    </form>

    <details class="card flat">
        <summary><strong>Grade scale in use</strong> (edit in <code>config/grading.php</code> to match your school)</summary>
        <p class="small">@foreach($scale as $s){{ $s['min'] }}% → <strong>{{ $s['grade'] }}</strong>@if(! $loop->last) · @endif @endforeach · below {{ end($scale)['min'] }}% → <strong>{{ config('grading.failing_grade') }}</strong></p>
    </details>
    @endif
@endif
@endsection
