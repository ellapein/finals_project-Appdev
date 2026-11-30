<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'PeerApirEval') – PeerApirEval</title>
    <link rel="stylesheet" href="{{ asset('css/styles.css') }}">
    <script src="{{ asset('js/app.js') }}" defer></script>
</head>
<body class="has-sidebar">
@php($me = auth()->user())
<a class="skip-link" href="#main">Skip to main content</a>

@if($me)
<div class="shell" id="shell">
    <aside class="sidebar" id="sidebar" aria-label="Main navigation">
        <a class="side-brand" href="{{ url('/') }}">
            <img src="{{ asset('img/sorsu-logo.png') }}" alt="" onerror="this.style.display='none'">
            <span>PEERAPIREVAL PORTAL</span>
        </a>
        <nav class="side-nav">
            @if($me->isAdviser())
                <ul>
                    <li><a href="{{ route('adviser.results') }}" @if(request()->routeIs('adviser.results*')) aria-current="page" @endif><span class="ico"><x-icon name="chart" /></span>Results</a></li>
                </ul>
                <p class="side-label">Manage</p>
                <ul>
                    <li><a href="{{ route('adviser.teams.index') }}" @if(request()->routeIs('adviser.teams.*')) aria-current="page" @endif><span class="ico"><x-icon name="team" /></span>Manage Teams</a></li>
                </ul>
                <p class="side-label">Reports</p>
                <ul>
                    <li><a href="{{ route('adviser.grades') }}" @if(request()->routeIs('adviser.grades*')) aria-current="page" @endif><span class="ico"><x-icon name="grade" /></span>Grades</a></li>
                </ul>
            @else
                <ul>
                    <li><a href="{{ route('dashboard') }}" @if(request()->routeIs('dashboard', 'evaluate.*')) aria-current="page" @endif><span class="ico"><x-icon name="home" /></span>Home</a></li>
                </ul>
                <p class="side-label">Peer evaluation</p>
                <ul>
                    <li><a href="{{ route('evaluations.index') }}" @if(request()->routeIs('evaluations.*')) aria-current="page" @endif><span class="ico"><x-icon name="evaluate" /></span>My Evaluations</a></li>
                </ul>
                <p class="side-label">Profile</p>
                <ul>
                    <li><a href="{{ route('team.show') }}" @if(request()->routeIs('team.*')) aria-current="page" @endif><span class="ico"><x-icon name="team" /></span>My Team</a></li>
                </ul>
                <p class="side-label">Reports</p>
                <ul>
                    <li><a href="{{ route('grade.show') }}" @if(request()->routeIs('grade.*')) aria-current="page" @endif><span class="ico"><x-icon name="grade" /></span>My Grade</a></li>
                </ul>
            @endif
            <p class="side-label">Help</p>
            <ul>
                <li><a href="{{ route('guide') }}" @if(request()->routeIs('guide')) aria-current="page" @endif><span class="ico"><x-icon name="guide" /></span>Guide</a></li>
            </ul>
        </nav>
        <form method="POST" action="{{ route('logout') }}" class="side-foot">@csrf<button type="submit">Sign out</button></form>
    </aside>
    <div class="side-backdrop" id="side-backdrop"></div>

    <div class="shell-main">
        <header class="topbar">
            <button class="side-toggle" type="button" id="side-toggle" aria-controls="sidebar" aria-expanded="true" aria-label="Show or hide the menu">☰</button>
            <span class="topbar-title">System</span>
            <div class="user-chip">
                <x-avatar :name="$me->name" size="sm" />
                <div class="who"><strong>{{ explode(' ', $me->name)[0] }}</strong><small>{{ $me->isAdviser() ? 'Adviser' : 'Student' }}</small></div>
            </div>
        </header>

        <main id="main">
            <div class="container" @hasSection('narrow') style="max-width: @yield('narrow')" @endif>
                @if(session('status'))
                    <div class="notice" role="status" style="margin-bottom:1.25rem"><span class="ico" aria-hidden="true">✅</span><p>{{ session('status') }}</p></div>
                @endif
                @yield('content')
            </div>
        </main>

        <footer class="site-footer">
            <div class="container row between">
                <span>PeerApirEval · Peer Evaluation for IT Capstone Teams</span>
                <span>Sorsogon State University – CICT, Bulan Campus</span>
            </div>
        </footer>
    </div>
</div>
@endif
</body>
</html>