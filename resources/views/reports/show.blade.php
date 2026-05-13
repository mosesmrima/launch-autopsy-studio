@php
    $usd = fn ($value) => $value === null ? 'n/a' : '$'.number_format((float) $value, (float) $value >= 1000 ? 0 : 4);
    $bandClass = fn ($band) => str_replace(' ', '_', $band ?: 'watch');
    $metrics = $report->payload['metrics'] ?? [];
    $tokens = collect($report->payload['tokens'] ?? [])->sortByDesc(fn ($token) => $token['score'] ?? 0)->values();
    $endpointMix = $report->payload['endpoint_mix'] ?? $report->scanRun->endpoint_mix ?? [];
@endphp

<x-layouts.app title="{{ $report->title }}">
    <section class="toolbar">
        <div>
            <p class="muted">Shareable Evidence Pack</p>
            <h2>{{ $report->title }}</h2>
            <p class="muted">{{ $report->summary }}</p>
        </div>
        <a class="button-secondary" href="{{ route('dashboard') }}">Back to radar</a>
    </section>

    <section class="metrics">
        <div class="metric"><small>Successful calls</small><strong>{{ $metrics['successful_calls'] ?? 'n/a' }}</strong></div>
        <div class="metric"><small>Attempted calls</small><strong>{{ $metrics['attempted_calls'] ?? 'n/a' }}</strong></div>
        <div class="metric"><small>Tokens analyzed</small><strong>{{ $metrics['token_count'] ?? $tokens->count() }}</strong></div>
        <div class="metric"><small>Published</small><strong>{{ $report->published_at?->format('M j H:i') }}</strong></div>
    </section>

    <section class="report-grid">
        <div class="table-wrap">
            <div class="panel-head" style="padding:16px 16px 0">
                <div>
                    <h2>Ranked Launches</h2>
                    <p class="muted">Report generated from stored snapshots and scores.</p>
                </div>
            </div>
            <table class="table">
                <thead><tr><th>Token</th><th>Score</th><th>Verdict</th><th>Liquidity</th><th>Volume</th></tr></thead>
                <tbody>
                    @foreach($tokens as $token)
                        <tr>
                            <td>
                                @if(isset($token['id']))
                                    <a href="{{ route('tokens.show', $token['id']) }}">{{ $token['symbol'] ?? 'n/a' }} · {{ $token['name'] ?? 'Unknown launch' }}</a>
                                @else
                                    {{ $token['symbol'] ?? 'n/a' }} · {{ $token['name'] ?? 'Unknown launch' }}
                                @endif
                            </td>
                            <td><span class="score {{ $bandClass($token['band'] ?? null) }}">{{ $token['score'] ?? 'n/a' }}</span></td>
                            <td>{{ str_replace('_', ' ', $token['band'] ?? 'needs data') }}</td>
                            <td>{{ $usd($token['liquidity'] ?? null) }}</td>
                            <td>{{ $usd($token['volume_24h'] ?? null) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <aside class="panel">
            <h2>Endpoint Ledger</h2>
            <div class="ledger" style="margin-top:10px">
                @foreach($endpointMix as $endpoint => $count)
                    <div class="ledger-row">
                        <strong>{{ $endpoint }}</strong>
                        <span class="pill good">{{ $count }}</span>
                        <small>ok</small>
                    </div>
                @endforeach
            </div>
        </aside>
    </section>
</x-layouts.app>
