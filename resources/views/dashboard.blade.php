@php
    $usd = fn ($value) => $value === null ? 'n/a' : '$'.number_format((float) $value, (float) $value >= 1000 ? 0 : 4);
    $pct = fn ($value) => $value === null ? 'n/a' : (($value > 0 ? '+' : '').number_format((float) $value, 1).'%');
    $bandClass = fn ($band) => str_replace(' ', '_', $band ?: 'watch');
@endphp

<x-layouts.app :latest-scan="$latestScan" title="Launch Sentinel">
    <section class="toolbar">
        <div>
            <h2>Launch Radar</h2>
            <p class="muted">Run a Standard-plan evidence scan, persist every response, and rank launches by explainable token-quality signals.</p>
        </div>
        <form class="scan-form" action="{{ route('scans.store') }}" method="post">
            @csrf
            <label>
                Chain
                <select name="chain">
                    <option value="solana">Solana</option>
                    <option value="bsc">BSC</option>
                    <option value="monad">Monad</option>
                </select>
            </label>
            <label>
                Token limit
                <input type="number" name="limit" min="3" max="12" value="8">
            </label>
            <button class="button" type="submit">Run evidence scan</button>
        </form>
    </section>

    <section class="metrics">
        <div class="metric"><small>Tracked tokens</small><strong>{{ number_format($metrics['tokens']) }}</strong></div>
        <div class="metric"><small>Scan runs</small><strong>{{ number_format($metrics['scan_runs']) }}</strong></div>
        <div class="metric"><small>Successful API calls</small><strong>{{ number_format($metrics['successful_calls']) }}</strong></div>
        <div class="metric"><small>Watchlist</small><strong>{{ number_format($metrics['watching']) }}</strong></div>
    </section>

    <section class="split">
        <div class="table-wrap">
            <div class="panel-head" style="padding:16px 16px 0">
                <div>
                    <h2>Cohort Compare</h2>
                    <p class="muted">Latest score, liquidity, participation, and verdict for each launch.</p>
                </div>
                @if($latestScan)
                    <form action="{{ route('reports.store', $latestScan) }}" method="post">
                        @csrf
                        <button class="button-secondary" type="submit">Generate report</button>
                    </form>
                @endif
            </div>
            <table class="table">
                <thead>
                    <tr>
                        <th>Token</th>
                        <th>Score</th>
                        <th>Verdict</th>
                        <th>Liquidity</th>
                        <th>24h Volume</th>
                        <th>1h</th>
                        <th>Holders</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($tokens as $token)
                        <tr>
                            <td>
                                <a class="token-cell" href="{{ route('tokens.show', $token) }}">
                                    <span class="avatar">{{ substr($token->symbol ?? '?', 0, 1) }}</span>
                                    <span><strong>{{ $token->symbol }}</strong><br><small>{{ $token->name }}</small></span>
                                </a>
                            </td>
                            <td><span class="score {{ $bandClass($token->latestScore?->band) }}">{{ $token->latestScore?->score ?? 0 }}</span></td>
                            <td><span class="band {{ $bandClass($token->latestScore?->band) }}">{{ str_replace('_', ' ', $token->latestScore?->band ?? 'needs data') }}</span></td>
                            <td>{{ $usd($token->latestSnapshot?->liquidity) }}</td>
                            <td>{{ $usd($token->latestSnapshot?->volume_24h) }}</td>
                            <td>{{ $pct($token->latestSnapshot?->price_change_1h) }}</td>
                            <td>{{ number_format((int) ($token->latestSnapshot?->holder_count ?? 0)) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7">No scan data yet. Run a scan or seed the demo replay.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <aside class="panel">
            <div class="panel-head">
                <div>
                    <h2>Market Map</h2>
                    <p class="muted">X: liquidity, Y: volume velocity, color: verdict.</p>
                </div>
            </div>
            <div class="market-map">
                @foreach($tokens->take(14) as $token)
                    @php
                        $liq = max(1, (float) ($token->latestSnapshot?->liquidity ?? 1));
                        $vol = max(1, (float) ($token->latestSnapshot?->volume_24h ?? 1));
                        $x = min(92, max(8, log10($liq + 1) * 13));
                        $y = min(88, max(12, log10($vol / max($liq, 1) + 1) * 32));
                        $size = min(72, max(32, ($token->latestScore?->score ?? 50) * .72));
                    @endphp
                    <a class="bubble {{ $bandClass($token->latestScore?->band) }}" href="{{ route('tokens.show', $token) }}" style="left:{{ $x }}%; bottom:{{ $y }}%; width:{{ $size }}px; height:{{ $size }}px">{{ $token->symbol }}</a>
                @endforeach
            </div>

            <div style="margin-top:16px">
                <h3>Latest API Ledger</h3>
                <div class="ledger">
                    @foreach($apiCalls as $call)
                        <div class="ledger-row">
                            <span><strong>{{ $call->endpoint }}</strong><br><small>{{ $call->called_at?->diffForHumans() }}</small></span>
                            <span class="pill {{ $call->status_code >= 200 && $call->status_code < 300 ? 'good' : 'danger' }}">{{ $call->status_code ?? 'n/a' }}</span>
                            <small>{{ $call->duration_ms }}ms</small>
                        </div>
                    @endforeach
                </div>
            </div>
        </aside>
    </section>
</x-layouts.app>
