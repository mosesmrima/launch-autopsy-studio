<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Launch Sentinel' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <div class="shell">
        <header class="topbar">
            <a class="brand" href="{{ route('dashboard') }}">
                <span class="brand-mark">LS</span>
                <span>
                    <h1>Launch Sentinel</h1>
                    <p class="subtitle">Birdeye-powered launch due-diligence desk</p>
                </span>
            </a>
            <nav class="nav" aria-label="Primary">
                <a class="{{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">Radar</a>
                <a class="{{ request()->routeIs('signal-lab') ? 'active' : '' }}" href="{{ route('signal-lab') }}">Signal Lab</a>
                <a class="{{ request()->routeIs('ledger') ? 'active' : '' }}" href="{{ route('ledger') }}">API Ledger</a>
                @if(($latestScan ?? null)?->report)
                    <a href="{{ route('reports.show', $latestScan->report) }}">Latest Report</a>
                @endif
                <a href="https://github.com/mosesmrima/launch-autopsy-studio" target="_blank" rel="noreferrer">GitHub</a>
            </nav>
        </header>

        @if (session('status'))
            <div class="status">{{ session('status') }}</div>
        @endif

        {{ $slot }}

        <footer class="footer">
            Built for Birdeye Data Sprint 4. Standard-plan aware: 1 RPS queueing, stored snapshots, endpoint ledger, explainable scores.
        </footer>
    </div>
</body>
</html>
