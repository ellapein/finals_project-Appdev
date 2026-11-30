@extends('layouts.app')
@section('title', ($existing ? 'Edit' : 'Evaluate') . ' ' . $mate->name)
@section('narrow', '760px')

@section('content')
<p><a href="{{ route('dashboard', ['term' => $term]) }}">← Back to dashboard</a></p>

<div class="page-head row">
    <x-avatar :name="$mate->name" size="lg" />
    <div>
        <h1 style="margin:0">{{ $existing ? 'Edit' : 'Evaluate' }} {{ $mate->name }}</h1>
        <p style="margin:0"><span class="badge info">{{ $term }} period</span> <span class="muted">{{ $mate->project_role }}</span></p>
    </div>
</div>

<div class="notice" style="margin-bottom:1.25rem">
    <span class="ico" aria-hidden="true">🤝</span>
    <p><strong>Be honest, specific and kind.</strong> Talk about the work and actions, not the person. Your teammate will <em>not</em> see this — only your adviser will.</p>
</div>

<form id="eval-form" class="card" method="POST" action="{{ route('evaluate.store', $mate) }}" novalidate>
    @csrf
    <input type="hidden" name="term" value="{{ $term }}">

    <h2>1. Rate your teammate</h2>
    <p class="muted small">@foreach(\App\Support\Peer::SCALE as $v => $label){{ $v }} = {{ $label }}@if(! $loop->last)  ·  @endif @endforeach</p>

    @foreach(\App\Support\Peer::CRITERIA as $key => $c)
        @php($selected = (int) old("ratings.$key", $existing?->{$key} ?? 0))
        <div class="criterion @error("ratings.$key") invalid @enderror">
            <fieldset>
                <legend>{{ $c['label'] }}</legend>
                <span class="hint muted small">{{ $c['hint'] }}</span>
                <div class="rating">
                    @foreach(\App\Support\Peer::SCALE as $v => $label)
                        <input type="radio" name="ratings[{{ $key }}]" id="r-{{ $key }}-{{ $v }}" value="{{ $v }}" @checked($selected === $v)>
                        <label for="r-{{ $key }}-{{ $v }}" title="{{ $label }}"><span class="sr-only">{{ $label }} – </span>{{ $v }}</label>
                    @endforeach
                </div>
                <div class="scale-legend" aria-hidden="true"><span>Needs improvement</span><span>Outstanding</span></div>
                @error("ratings.$key")<div class="error-msg">{{ $message }}</div>@enderror
            </fieldset>
        </div>
    @endforeach

    <div class="score-box" aria-live="polite">
        <div class="num" id="overall">–</div>
        <div><strong>Overall average</strong><br><span class="muted small">Updates as you rate</span></div>
    </div>

    <h2 style="margin-top:1.5rem">2. Add your comments</h2>
    <p class="muted small">✨ Not sure how to phrase it? Use <strong>Check my comment</strong> — the AI assistant gives quick tips. Nothing is saved until you submit.</p>
    <div class="field @error('strengths') invalid @enderror">
        <label for="strengths">What did they do well? <span class="hint">Give an example if you can.</span></label>
        <textarea id="strengths" name="strengths" maxlength="{{ \App\Support\Peer::MAX_COMMENT }}" data-counter="count-strengths" data-min="{{ \App\Support\Peer::MIN_COMMENT }}" placeholder="e.g. She finished the login page early and helped me fix my layout bugs.">{{ old('strengths', $existing?->strengths) }}</textarea>
        <div class="counter" id="count-strengths"></div>
        @error('strengths')<div class="error-msg">{{ $message }}</div>@enderror
        <button type="button" class="btn secondary sm" data-coach="strengths" data-kind="strengths" data-target="coach-strengths" data-url="{{ route('assistant.coach') }}">✨ Check my comment</button>
        <div id="coach-strengths" class="ai-result" aria-live="polite"></div>
    </div>
    <div class="field @error('improvements') invalid @enderror">
        <label for="improvements">What could they improve? <span class="hint">Suggest something they can act on.</span></label>
        <textarea id="improvements" name="improvements" maxlength="{{ \App\Support\Peer::MAX_COMMENT }}" data-counter="count-improvements" data-min="{{ \App\Support\Peer::MIN_COMMENT }}" placeholder="e.g. Please share progress updates in the group chat before our meetings.">{{ old('improvements', $existing?->improvements) }}</textarea>
        <div class="counter" id="count-improvements"></div>
        @error('improvements')<div class="error-msg">{{ $message }}</div>@enderror
        <button type="button" class="btn secondary sm" data-coach="improvements" data-kind="improvements" data-target="coach-improvements" data-url="{{ route('assistant.coach') }}">✨ Check my comment</button>
        <div id="coach-improvements" class="ai-result" aria-live="polite"></div>
    </div>

    @if($errors->any())<div class="error-msg" role="alert">Please complete the highlighted items before submitting.</div>@endif
    <div class="sticky-actions">
        <button class="btn" type="submit">{{ $existing ? 'Save changes' : 'Submit evaluation' }}</button>
        <a class="btn ghost" href="{{ route('dashboard', ['term' => $term]) }}">Cancel</a>
    </div>
</form>
@endsection
