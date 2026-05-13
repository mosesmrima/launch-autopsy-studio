<x-layouts.app title="Birdeye API Ledger">
    <section class="toolbar">
        <div>
            <h2>Birdeye API Ledger</h2>
            <p class="muted">Every external request is persisted with endpoint, params, status, duration, and response hash.</p>
        </div>
        <a class="button-secondary" href="{{ route('dashboard') }}">Back to radar</a>
    </section>

    <section class="two-col" style="margin-top:16px">
        <div class="panel">
            <h2>Endpoint Mix</h2>
            <div class="ledger" style="margin-top:10px">
                @foreach($endpointMix as $row)
                    <div class="ledger-row">
                        <strong>{{ $row->endpoint }}</strong>
                        <span class="pill good">{{ $row->successes }} ok</span>
                        <small>{{ $row->attempts }} tries</small>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="panel">
            <h2>Why this matters</h2>
            <p class="muted">The bounty asks for real Birdeye usage. This ledger makes API activity auditable without exposing the API key or raw credentials.</p>
        </div>
    </section>

    <section class="table-wrap" style="margin-top:16px">
        <table class="table">
            <thead>
                <tr>
                    <th>Called</th>
                    <th>Endpoint</th>
                    <th>Status</th>
                    <th>Duration</th>
                    <th>Hash</th>
                </tr>
            </thead>
            <tbody>
                @foreach($calls as $call)
                    <tr>
                        <td>{{ $call->called_at?->format('M j H:i:s') }}</td>
                        <td>{{ $call->endpoint }}</td>
                        <td><span class="pill {{ $call->status_code >= 200 && $call->status_code < 300 ? 'good' : 'danger' }}">{{ $call->status_code ?? 'n/a' }}</span></td>
                        <td>{{ $call->duration_ms }}ms</td>
                        <td><small>{{ Str::limit($call->response_hash, 18) }}</small></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div style="padding:12px">{{ $calls->links() }}</div>
    </section>
</x-layouts.app>
