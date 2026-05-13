@php
    $bandClass = fn ($band) => str_replace(' ', '_', $band ?: 'watch');
@endphp

<x-layouts.app title="Signal Lab">
    <section class="toolbar">
        <div>
            <h2>Signal Lab</h2>
            <p class="muted">Tune the Launch Sentinel scoring weights and see how the cohort changes without hiding the evidence.</p>
        </div>
        <a class="button-secondary" href="{{ route('dashboard') }}">Back to radar</a>
    </section>

    <section class="split" data-signal-lab>
        <aside class="panel">
            <h2>Weights</h2>
            <p class="muted">The live backend score is stored. These controls demonstrate transparent analyst tuning for the same components.</p>
            <div style="display:grid; gap:14px; margin-top:16px">
                <label>Momentum <input name="momentum" type="range" min="0" max="100" value="34"></label>
                <label>Liquidity <input name="liquidity" type="range" min="0" max="100" value="26"></label>
                <label>Participation <input name="participation" type="range" min="0" max="100" value="28"></label>
                <label>Risk penalty <input name="risk" type="range" min="0" max="100" value="12"></label>
            </div>
            <div class="component" style="margin-top:16px">
                <small>Method</small>
                <p>Momentum uses price change, volume velocity, and candle continuity. Liquidity scores visible depth and volume/liquidity sanity. Participation uses holder sample, buy/sell balance, and trade tape. Risk penalty lowers rankings for concentration, thin liquidity, churn, and sell pressure.</p>
            </div>
        </aside>

        <div class="table-wrap">
            <div class="panel-head" style="padding:16px 16px 0">
                <div>
                    <h2>Re-ranked Cohort</h2>
                    <p class="muted">Client-side recalculation from stored score components.</p>
                </div>
            </div>
            <table class="table">
                <thead>
                    <tr>
                        <th>Token</th>
                        <th>Stored</th>
                        <th>Lab</th>
                        <th>Momentum</th>
                        <th>Liquidity</th>
                        <th>Participation</th>
                        <th>Risk</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($tokens as $token)
                        @php($components = $token->latestScore?->components ?? [])
                        <tr data-components='@json($components)'>
                            <td><a class="token-cell" href="{{ route('tokens.show', $token) }}"><span class="avatar">{{ substr($token->symbol, 0, 1) }}</span><strong>{{ $token->symbol }}</strong></a></td>
                            <td><span class="score {{ $bandClass($token->latestScore?->band) }}">{{ $token->latestScore?->score }}</span></td>
                            <td><span class="score info" data-score>0</span></td>
                            <td>{{ number_format($components['momentum'] ?? 0) }}</td>
                            <td>{{ number_format($components['liquidity'] ?? 0) }}</td>
                            <td>{{ number_format($components['participation'] ?? 0) }}</td>
                            <td>{{ number_format($components['risk_penalty'] ?? 0) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
</x-layouts.app>
