<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'PeerApirEval') – Peer Evaluation</title>
    <link rel="stylesheet" href="{{ asset('css/styles.css') }}">
    <script src="{{ asset('js/app.js') }}" defer></script>
</head>
<body>
<div class="auth-shell">
    <a class="skip-link" href="#main">Skip to main content</a>
    <section class="auth-brand" aria-label="About PeerApirEval">
        <img class="auth-logo" src="{{ asset('img/sorsu-logo.png') }}" alt="Sorsogon State University seal" onerror="this.style.display='none'">
        <h1>Welcome to PeerApirEval</h1>
        <p class="auth-sub">Capstone Peer Evaluation · SorSU Bulan Campus</p>
        <p class="auth-note">Rate your teammates honestly. Your answers stay private — teammates can never read what you wrote about them.</p>
    </section>
    <main id="main" class="auth-panel">
        <div class="auth-card">
            @yield('content')
            <footer class="auth-foot"><span>© 2026 PeerApirEval</span><span>SorSU Bulan Campus</span></footer>
        </div>
    </main>
</div>
</body>
</html>
