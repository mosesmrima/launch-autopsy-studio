import React from 'react';
import ReactDOM from 'react-dom/client';
import {
  Activity,
  AlertTriangle,
  Archive,
  BarChart3,
  CircleDollarSign,
  Download,
  ExternalLink,
  Eye,
  Gauge,
  Layers,
  ListFilter,
  RefreshCw,
  Search,
  Shield,
  Target,
  TrendingUp,
  WalletCards,
  X
} from 'lucide-react';
import { mockAutopsy } from './mockData';
import type { AutopsyResponse, ChainId, LaunchStatus, LaunchToken, SortKey, SparkPoint, Tone } from './types';
import './styles.css';

const sortOptions: { key: SortKey; label: string }[] = [
  { key: 'launchScore', label: 'Priority' },
  { key: 'momentumScore', label: 'Momentum' },
  { key: 'liquidityScore', label: 'Liquidity' },
  { key: 'holderScore', label: 'Holders' },
  { key: 'ageMinutes', label: 'Fresh' }
];

const chains: ChainId[] = ['solana', 'bsc', 'monad'];

function formatUsd(value?: number) {
  if (value === undefined || Number.isNaN(value)) return 'n/a';
  if (value >= 1_000_000_000) return `$${(value / 1_000_000_000).toFixed(2)}B`;
  if (value >= 1_000_000) return `$${(value / 1_000_000).toFixed(1)}M`;
  if (value >= 1_000) return `$${(value / 1_000).toFixed(1)}K`;
  if (value >= 1) return `$${value.toFixed(2)}`;
  return `$${value.toPrecision(3)}`;
}

function formatNumber(value?: number) {
  if (value === undefined || Number.isNaN(value)) return 'n/a';
  return new Intl.NumberFormat('en-US', { maximumFractionDigits: 0 }).format(value);
}

function formatPercent(value?: number) {
  if (value === undefined || Number.isNaN(value)) return 'n/a';
  const sign = value > 0 ? '+' : '';
  return `${sign}${value.toFixed(1)}%`;
}

function tokenUrl(token: LaunchToken) {
  return token.address.includes('demo') ? 'https://birdeye.so' : `https://birdeye.so/token/${token.address}?chain=${token.chain}`;
}

function scoreTone(score: number): Tone {
  if (score >= 78) return 'good';
  if (score >= 58) return 'watch';
  return 'risk';
}

function statusLabel(status?: LaunchStatus) {
  return status ?? 'new';
}

function useLocalMap<T extends Record<string, unknown>>(key: string, fallback: T) {
  void key;
  const [state, setState] = React.useState<T>(fallback);
  return [state, setState] as const;
}

function App() {
  const [data, setData] = React.useState<AutopsyResponse>(mockAutopsy);
  const [chain, setChain] = React.useState<ChainId>('solana');
  const [loading, setLoading] = React.useState(false);
  const [query, setQuery] = React.useState('');
  const [sortKey, setSortKey] = React.useState<SortKey>('launchScore');
  const [selected, setSelected] = React.useState<LaunchToken | null>(mockAutopsy.launches[0] ?? null);
  const [statuses, setStatuses] = useLocalMap<Record<string, LaunchStatus>>('launch-autopsy-statuses', {});
  const [notes, setNotes] = useLocalMap<Record<string, string>>('launch-autopsy-notes', {});

  const loadAutopsy = React.useCallback(async (nextChain = chain) => {
    setLoading(true);
    try {
      const response = await fetch(`/api/autopsy?chain=${nextChain}&limit=6`);
      if (!response.ok) throw new Error(`Autopsy API returned ${response.status}`);
      const next = (await response.json()) as AutopsyResponse;
      setData(next);
      setSelected((current) => {
        if (current) {
          const retained = next.launches.find((token) => token.address === current.address);
          if (retained) return retained;
        }
        return next.launches[0] ?? null;
      });
    } catch (error) {
      setData({
        ...mockAutopsy,
        generatedAt: new Date().toISOString(),
        chain: nextChain,
        issues: [`${error instanceof Error ? error.message : 'Autopsy API failed'}; showing demo dossier.`]
      });
      setSelected(mockAutopsy.launches[0] ?? null);
    } finally {
      setLoading(false);
    }
  }, [chain]);

  React.useEffect(() => {
    void loadAutopsy(chain);
  }, [chain, loadAutopsy]);

  const filtered = React.useMemo(() => {
    const normalized = query.trim().toLowerCase();
    return [...data.launches]
      .filter((token) => {
        if (!normalized) return true;
        return [token.symbol, token.name, token.address, token.archetype].some((field) => field.toLowerCase().includes(normalized));
      })
      .sort((a, b) => {
        if (sortKey === 'ageMinutes') return a.ageMinutes - b.ageMinutes;
        return (b[sortKey] ?? 0) - (a[sortKey] ?? 0);
      });
  }, [data.launches, query, sortKey]);

  const metrics = React.useMemo(() => {
    const count = data.launches.length || 1;
    const avgPriority = data.launches.reduce((sum, token) => sum + token.launchScore, 0) / count;
    const totalVolume = data.launches.reduce((sum, token) => sum + (token.volume24h ?? 0), 0);
    const watched = data.launches.filter((token) => statuses[token.address] === 'watch').length;
    return { avgPriority, totalVolume, watched };
  }, [data.launches, statuses]);

  function setStatus(token: LaunchToken, status: LaunchStatus) {
    setStatuses((current) => ({ ...current, [token.address]: status }));
  }

  function exportSelected() {
    if (!selected) return;
    const blob = new Blob([JSON.stringify({ token: selected, status: statuses[selected.address] ?? 'new', note: notes[selected.address] ?? '' }, null, 2)], {
      type: 'application/json'
    });
    const url = URL.createObjectURL(blob);
    const anchor = document.createElement('a');
    anchor.href = url;
    anchor.download = `${selected.symbol.toLowerCase()}-launch-autopsy.json`;
    anchor.click();
    URL.revokeObjectURL(url);
  }

  return (
    <main className="app-shell">
      <header className="topbar">
        <div className="brand-lockup">
          <div className="brand-mark">
            <Target size={20} aria-hidden="true" />
          </div>
          <div>
            <h1>Launch Autopsy Studio</h1>
            <p>Birdeye-powered token launch triage</p>
          </div>
        </div>
        <div className="topbar-actions">
          <span className={`mode-pill ${data.mode}`}>{data.mode === 'live' ? 'Live Birdeye' : 'Demo dossier'}</span>
          <button className="icon-button" type="button" aria-label="Refresh autopsies" title="Refresh autopsies" onClick={() => void loadAutopsy(chain)} disabled={loading}>
            <RefreshCw size={18} className={loading ? 'spin' : ''} aria-hidden="true" />
          </button>
        </div>
      </header>

      <section className="command-strip" aria-label="Autopsy controls">
        <label className="search-box">
          <Search size={18} aria-hidden="true" />
          <input value={query} onChange={(event) => setQuery(event.target.value)} placeholder="Search launch, archetype, address" />
        </label>
        <div className="segmented-control chain-control" aria-label="Select chain">
          {chains.map((item) => (
            <button key={item} type="button" className={chain === item ? 'active' : ''} onClick={() => setChain(item)}>
              {item}
            </button>
          ))}
        </div>
        <div className="segmented-control" aria-label="Sort launches">
          {sortOptions.map((option) => (
            <button key={option.key} type="button" className={sortKey === option.key ? 'active' : ''} onClick={() => setSortKey(option.key)}>
              {option.label}
            </button>
          ))}
        </div>
      </section>

      <section className="metrics-grid" aria-label="Launch metrics">
        <Metric icon={<Gauge size={19} />} label="Avg Priority" value={metrics.avgPriority.toFixed(0)} />
        <Metric icon={<CircleDollarSign size={19} />} label="24h Volume" value={formatUsd(metrics.totalVolume)} />
        <Metric icon={<Eye size={19} />} label="Watched" value={`${metrics.watched}`} />
        <Metric icon={<Activity size={19} />} label="API Calls" value={`${data.apiCalls}/${data.callsNeededForBounty}`} />
      </section>

      {data.issues.length > 0 && (
        <section className="notice-row" aria-label="Autopsy notices">
          <AlertTriangle size={17} aria-hidden="true" />
          <span>{data.issues[0]}</span>
        </section>
      )}

      <section className="workspace-grid">
        <div className="launch-inbox">
          <div className="section-heading">
            <div>
              <h2>Launch Inbox</h2>
              <p>{data.chain.toUpperCase()} · {new Date(data.generatedAt).toLocaleTimeString()}</p>
            </div>
            <ListFilter size={20} aria-hidden="true" />
          </div>
          <div className="launch-list">
            {filtered.map((token) => (
              <button
                className={`launch-row ${selected?.address === token.address ? 'selected' : ''}`}
                type="button"
                key={token.address}
                onClick={() => setSelected(token)}
              >
                <span className="launch-main">
                  <TokenAvatar token={token} />
                  <span className="launch-copy">
                    <strong>{token.symbol}</strong>
                    <small>{token.name}</small>
                  </span>
                </span>
                <span className="launch-score">
                  <ScoreBadge score={token.launchScore} />
                  <small>{token.archetype}</small>
                </span>
                <span className="launch-stats">
                  <strong>{formatUsd(token.liquidity)}</strong>
                  <small>{formatPercent(token.priceChange1h)} 1h</small>
                </span>
                <span className={`status-pill ${statusLabel(statuses[token.address])}`}>{statusLabel(statuses[token.address])}</span>
              </button>
            ))}
          </div>
        </div>

        <aside className="detail-panel" aria-label="Selected launch report">
          {selected ? (
            <>
              <div className="detail-title">
                <TokenAvatar token={selected} large />
                <div>
                  <h2>{selected.symbol}</h2>
                  <p>{selected.archetype}</p>
                </div>
                <a className="icon-link" href={tokenUrl(selected)} target="_blank" rel="noreferrer" aria-label={`Open ${selected.symbol} on Birdeye`} title="Open on Birdeye">
                  <ExternalLink size={18} aria-hidden="true" />
                </a>
                <button className="icon-button" type="button" aria-label="Export launch autopsy" title="Export launch autopsy" onClick={exportSelected}>
                  <Download size={18} aria-hidden="true" />
                </button>
              </div>

              <div className="status-actions" aria-label="Review status">
                <button type="button" className={statuses[selected.address] === 'watch' ? 'active' : ''} onClick={() => setStatus(selected, 'watch')}>
                  <Eye size={15} /> Watch
                </button>
                <button type="button" className={statuses[selected.address] === 'reviewed' ? 'active' : ''} onClick={() => setStatus(selected, 'reviewed')}>
                  <Archive size={15} /> Reviewed
                </button>
                <button type="button" className={statuses[selected.address] === 'rejected' ? 'active danger' : ''} onClick={() => setStatus(selected, 'rejected')}>
                  <X size={15} /> Reject
                </button>
              </div>

              <Sparkline points={selected.sparkline} />

              <div className="score-stack">
                <ScoreBar label="Momentum" value={selected.momentumScore} />
                <ScoreBar label="Liquidity" value={selected.liquidityScore} />
                <ScoreBar label="Holders" value={selected.holderScore} />
                <ScoreBar label="Traders" value={selected.traderScore} />
              </div>

              <section className="report-section">
                <h3><BarChart3 size={16} /> Launch Tape</h3>
                <div className="detail-stats">
                  <DetailStat label="Age" value={`${selected.ageMinutes}m`} />
                  <DetailStat label="Price" value={formatUsd(selected.price)} />
                  <DetailStat label="24h Volume" value={formatUsd(selected.volume24h)} />
                  <DetailStat label="Trades" value={formatNumber(selected.trades24h)} />
                </div>
              </section>

              <section className="report-section">
                <h3><Layers size={16} /> Liquidity Reality</h3>
                <div className="detail-stats">
                  <DetailStat label="Liquidity" value={formatUsd(selected.liquidity)} />
                  <DetailStat label="MCap" value={formatUsd(selected.marketCap)} />
                  <DetailStat label="FDV" value={formatUsd(selected.fdv)} />
                  <DetailStat label="Volume/Liq" value={selected.volume24h && selected.liquidity ? `${(selected.volume24h / selected.liquidity).toFixed(1)}x` : 'n/a'} />
                </div>
              </section>

              <section className="report-section">
                <h3><Shield size={16} /> Holder Shape</h3>
                <div className="detail-stats">
                  <DetailStat label="Holders" value={formatNumber(selected.holderProfile.holderCount)} />
                  <DetailStat label="Top 10" value={selected.holderProfile.top10Percent ? `${selected.holderProfile.top10Percent.toFixed(1)}%` : 'n/a'} />
                </div>
              </section>

              <div className="badge-list">
                {selected.badges.map((badge) => (
                  <span className={badge.tone} key={badge.label}>{badge.label}</span>
                ))}
              </div>

              <section className="report-section">
                <h3><WalletCards size={16} /> Trader Fingerprints</h3>
                <div className="trader-list">
                  {selected.topTraders.length ? selected.topTraders.map((trader) => (
                    <div className="trader-row" key={`${trader.wallet}-${trader.label}`}>
                      <strong>{trader.wallet}</strong>
                      <span>{trader.label}</span>
                      <small>{formatUsd(trader.volumeUsd)} · PnL {formatUsd(trader.totalPnl)}</small>
                    </div>
                  )) : <p className="empty-copy">No trader sample returned.</p>}
                </div>
              </section>

              <section className="report-section">
                <h3><TrendingUp size={16} /> Trade Prints</h3>
                <div className="tape-list">
                  {selected.tradeTape.length ? selected.tradeTape.map((trade, index) => (
                    <div className="tape-row" key={`${trade.wallet}-${trade.age}-${index}`}>
                      <span className={trade.side}>{trade.side}</span>
                      <strong>{formatUsd(trade.usd)}</strong>
                      <small>{trade.wallet} · {trade.age}</small>
                    </div>
                  )) : <p className="empty-copy">No recent trades returned.</p>}
                </div>
              </section>

              <label className="notes-box">
                <span>Review note</span>
                <textarea
                  value={notes[selected.address] ?? ''}
                  onChange={(event) => setNotes((current) => ({ ...current, [selected.address]: event.target.value }))}
                  placeholder="Add local review notes"
                />
              </label>
            </>
          ) : (
            <p>No launch selected.</p>
          )}
        </aside>
      </section>

      <section className="endpoint-band" aria-label="Birdeye endpoints">
        <Activity size={18} aria-hidden="true" />
        {data.endpoints.map((endpoint) => (
          <code key={endpoint}>{endpoint}</code>
        ))}
      </section>
    </main>
  );
}

function Metric({ icon, label, value }: { icon: React.ReactNode; label: string; value: string }) {
  return (
    <div className="metric-tile">
      <span className="metric-icon">{icon}</span>
      <span>
        <small>{label}</small>
        <strong>{value}</strong>
      </span>
    </div>
  );
}

function TokenAvatar({ token, large = false }: { token: LaunchToken; large?: boolean }) {
  const initial = token.symbol.slice(0, 1).toUpperCase();
  return (
    <span className={`token-avatar ${large ? 'large' : ''}`}>
      {token.logoURI ? <img src={token.logoURI} alt="" /> : <span>{initial}</span>}
    </span>
  );
}

function ScoreBadge({ score }: { score: number }) {
  return <span className={`score-badge ${scoreTone(score)}`}>{score}</span>;
}

function ScoreBar({ label, value }: { label: string; value: number }) {
  return (
    <div className="score-bar">
      <div>
        <span>{label}</span>
        <strong>{value}</strong>
      </div>
      <progress max="100" value={value} className={scoreTone(value)} />
    </div>
  );
}

function DetailStat({ label, value }: { label: string; value: string }) {
  return (
    <div className="detail-stat">
      <small>{label}</small>
      <strong>{value}</strong>
    </div>
  );
}

function Sparkline({ points }: { points: SparkPoint[] }) {
  const width = 520;
  const height = 150;
  const prices = points.map((point) => point.price);
  const min = Math.min(...prices);
  const max = Math.max(...prices);
  const span = max - min || 1;
  const d = points.map((point, index) => {
    const x = (index / Math.max(points.length - 1, 1)) * width;
    const y = height - ((point.price - min) / span) * (height - 20) - 10;
    return `${index === 0 ? 'M' : 'L'} ${x.toFixed(1)} ${y.toFixed(1)}`;
  }).join(' ');

  return (
    <div className="sparkline-wrap" aria-label="Launch price sparkline">
      <svg viewBox={`0 0 ${width} ${height}`} role="img">
        <path d={d} />
      </svg>
    </div>
  );
}

ReactDOM.createRoot(document.getElementById('root')!).render(
  <React.StrictMode>
    <App />
  </React.StrictMode>
);
