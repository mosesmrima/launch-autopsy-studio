@php
    $usd = fn ($value) => $value === null ? 'n/a' : '$'.number_format((float) $value, (float) $value >= 1000 ? 0 : 4);
    $pct = fn ($value) => $value === null ? 'n/a' : (($value > 0 ? '+' : '').number_format((float) $value, 1).'%');
    $band = str_replace(' ', '_', $token->latestScore?->band ?? 'watch');
    $candles = $token->candles->values();
    $prices = $candles->map(fn ($c) => (float) $c->close)->filter();
    $min = $prices->min() ?: 0;
    $max = $prices->max() ?: 1;
    $span = max(.00000001, $max - $min);
    $points = $candles->map(function ($c, $i) use ($candles, $min, $span) {
        $x = $candles->count() <= 1 ? 0 : ($i / ($candles->count() - 1)) * 700;
        $y = 150 - (((float) $c->close - $min) / $span) * 130 - 10;
        return ($i === 0 ? 'M' : 'L').' '.round($x, 1).' '.round($y, 1);
    })->implode(' ');
@endphp

<x-layouts.app title="{{ $token->symbol }} Evidence Dossier">
    <section class="toolbar">
        <div>
            <p class="muted">Evidence Dossier</p>
            <h2>{{ $token->symbol }} · {{ $token->name }}</h2>
        </div>
        <a class="button-secondary" href="https://birdeye.so/token/{{ $token->address }}?chain={{ $token->chain }}" target="_blank" rel="noreferrer">Open Birdeye</a>
    </section>

    <section class="metrics">
        <div class="metric"><small>Triage score</small><strong><span class="score {{ $band }}">{{ $token->latestScore?->score ?? 0 }}</span></strong></div>
        <div class="metric"><small>Verdict</small><strong>{{ str_replace('_', ' ', $token->latestScore?->band ?? 'needs data') }}</strong></div>
        <div class="metric"><small>Liquidity</small><strong>{{ $usd($token->latestSnapshot?->liquidity) }}</strong></div>
        <div class="metric"><small>24h volume</small><strong>{{ $usd($token->latestSnapshot?->volume_24h) }}</strong></div>
    </section>

    <section class="detail-grid">
        <aside class="panel">
            <div class="panel-head">
                <div>
                    <h2>Watchlist</h2>
                    <p class="muted">Analyst state and alert thresholds.</p>
                </div>
            </div>
            <form action="{{ route('watchlist.update', $token) }}" method="post">
                @csrf
                @method('put')
                <div class="two-col">
                    <label>Status
                        <select name="status">
                            @foreach(['watching', 'investigating', 'rejected', 'archived'] as $status)
                                <option value="{{ $status }}" @selected($token->watchlistItem?->status === $status)>{{ ucfirst($status) }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>Liquidity drop %
                        <input name="liquidity_drop" value="{{ $token->watchlistItem?->alert_config['liquidity_drop_percent'] ?? 30 }}">
                    </label>
                    <label>Volume spike x
                        <input name="volume_spike" value="{{ $token->watchlistItem?->alert_config['volume_spike_multiple'] ?? 3 }}">
                    </label>
                </div>
                <label style="margin-top:10px">Notes
                    <textarea name="notes">{{ $token->watchlistItem?->notes }}</textarea>
                </label>
                <button class="button" type="submit" style="margin-top:10px">Save watchlist state</button>
            </form>

            <div style="margin-top:18px">
                <h3>Score Components</h3>
                <div class="component-grid" style="grid-template-columns:1fr">
                    @foreach(($token->latestScore?->components ?? []) as $key => $value)
                        <div class="component">
                            <small>{{ str_replace('_', ' ', $key) }}</small>
                            <strong>{{ is_numeric($value) ? number_format((float) $value, 1) : $value }}</strong>
                        </div>
                    @endforeach
                </div>
            </div>
        </aside>

        <main class="panel">
            <div class="panel-head">
                <div>
                    <h2>Launch Timeline</h2>
                    <p class="muted">Stored OHLCV candles from the evidence pack.</p>
                </div>
                <span class="band {{ $band }}">{{ str_replace('_', ' ', $token->latestScore?->band ?? 'watch') }}</span>
            </div>
            <svg class="chart" viewBox="0 0 700 160" role="img" aria-label="OHLCV close price chart">
                <path d="{{ $points }}"></path>
            </svg>
            <p class="muted">{{ $token->latestScore?->explanation }}</p>

            <section class="two-col" style="margin-top:16px">
                <div class="panel" style="padding:12px">
                    <h3>Liquidity / Volume Quality</h3>
                    <table class="table">
                        <tr><td>Price</td><td>{{ $usd($token->latestSnapshot?->price) }}</td></tr>
                        <tr><td>Market cap</td><td>{{ $usd($token->latestSnapshot?->market_cap) }}</td></tr>
                        <tr><td>Volume / Liquidity</td><td>{{ $token->latestSnapshot?->liquidity ? number_format((float) $token->latestSnapshot->volume_24h / max((float) $token->latestSnapshot->liquidity, 1), 1).'x' : 'n/a' }}</td></tr>
                        <tr><td>1h change</td><td>{{ $pct($token->latestSnapshot?->price_change_1h) }}</td></tr>
                    </table>
                </div>
                <div class="panel" style="padding:12px">
                    <h3>Participation</h3>
                    <table class="table">
                        <tr><td>Holders sampled</td><td>{{ number_format((int) $token->holders->count()) }}</td></tr>
                        <tr><td>Trade prints</td><td>{{ number_format((int) $token->trades->count()) }}</td></tr>
                        <tr><td>Buy USD</td><td>{{ $usd($token->trades->where('side', 'buy')->sum('value_usd')) }}</td></tr>
                        <tr><td>Sell USD</td><td>{{ $usd($token->trades->where('side', 'sell')->sum('value_usd')) }}</td></tr>
                    </table>
                </div>
            </section>
        </main>

        <aside class="panel">
            <div class="panel-head">
                <div>
                    <h2>Evidence Flags</h2>
                    <p class="muted">Explainable reasons behind the verdict.</p>
                </div>
            </div>
            <div class="ledger">
                @foreach($token->riskFlags as $flag)
                    <div class="ledger-row" style="grid-template-columns:1fr auto">
                        <span><strong>{{ $flag->title }}</strong><br><small>{{ $flag->explanation }}</small></span>
                        <span class="flag {{ $flag->severity }}">{{ $flag->severity }}</span>
                    </div>
                @endforeach
            </div>

            <div style="margin-top:16px">
                <h3>Top Holders</h3>
                <table class="table">
                    @foreach($token->holders->take(8) as $holder)
                        <tr>
                            <td>#{{ $holder->rank }}</td>
                            <td>{{ Str::limit($holder->holder_address, 12) }}</td>
                            <td>{{ number_format((float) $holder->percentage, 2) }}%</td>
                        </tr>
                    @endforeach
                </table>
            </div>
        </aside>
    </section>

    <section class="two-col" style="margin-top:16px">
        <div class="table-wrap">
            <div class="panel-head" style="padding:16px 16px 0"><h2>Recent Trade Tape</h2></div>
            <table class="table">
                <thead><tr><th>Side</th><th>Wallet</th><th>USD</th><th>Age</th></tr></thead>
                <tbody>
                    @foreach($token->trades as $trade)
                        <tr>
                            <td><span class="pill {{ $trade->side === 'buy' ? 'good' : ($trade->side === 'sell' ? 'danger' : 'info') }}">{{ $trade->side }}</span></td>
                            <td>{{ Str::limit($trade->owner, 18) }}</td>
                            <td>{{ $usd($trade->value_usd) }}</td>
                            <td>{{ $trade->block_time ? \Carbon\Carbon::createFromTimestamp($trade->block_time)->diffForHumans() : 'n/a' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="table-wrap">
            <div class="panel-head" style="padding:16px 16px 0"><h2>Snapshot History</h2></div>
            <table class="table">
                <thead><tr><th>Captured</th><th>Liquidity</th><th>Volume</th><th>Score</th></tr></thead>
                <tbody>
                    @foreach($token->snapshots as $snapshot)
                        <tr>
                            <td>{{ $snapshot->captured_at?->diffForHumans() }}</td>
                            <td>{{ $usd($snapshot->liquidity) }}</td>
                            <td>{{ $usd($snapshot->volume_24h) }}</td>
                            <td>{{ $snapshotScores->get($snapshot->scan_run_id)?->score ?? 'n/a' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
</x-layouts.app>
