import type { AutopsyResponse, Badge, ChainId, HolderProfile, LaunchToken, SparkPoint, TradePrint, TraderFingerprint } from '../src/types';
import { mockAutopsy } from '../src/mockData';

const BASE_URL = 'https://public-api.birdeye.so';
const ENDPOINTS = [
  '/utils/v1/credits',
  '/defi/v2/tokens/new_listing',
  '/defi/v3/token/meme/list',
  '/defi/token_overview',
  '/defi/v3/token/market-data',
  '/defi/v3/token/trade-data/single',
  '/holder/v1/distribution',
  '/defi/v2/tokens/top_traders',
  '/defi/v3/token/txs'
];

type BirdeyeClient = {
  calls: number;
  issues: string[];
  get: <T>(path: string, params?: Record<string, string | number | boolean | undefined>) => Promise<T | null>;
};

type SourceToken = {
  address: string;
  chain: ChainId;
  symbol?: string;
  name?: string;
  logoURI?: string;
  source: LaunchToken['source'];
  firstSeenAt?: string;
  progressPercent?: number;
};

function requireApiKey() {
  return process.env.BIRDEYE_API_KEY?.trim() || '';
}

function sleep(ms: number) {
  return new Promise((resolve) => setTimeout(resolve, ms));
}

function makeClient(apiKey: string, chain: ChainId): BirdeyeClient {
  let previousCall = Promise.resolve();
  const client: BirdeyeClient = {
    calls: 0,
    issues: [],
    async get<T>(path: string, params: Record<string, string | number | boolean | undefined> = {}) {
      const run = previousCall.then(async () => {
        const url = new URL(path, BASE_URL);
        for (const [key, value] of Object.entries(params)) {
          if (value !== undefined) url.searchParams.set(key, String(value));
        }

        client.calls += 1;
        try {
          const response = await fetch(url, {
            headers: {
              accept: 'application/json',
              'X-API-KEY': apiKey,
              'x-chain': chain
            }
          });

          await sleep(1050);

          if (!response.ok) {
            client.issues.push(`${path} returned ${response.status}`);
            return null;
          }

          const payload = (await response.json()) as T;
          const maybeSuccess = payload as { success?: boolean; message?: string };
          if (maybeSuccess.success === false) {
            client.issues.push(`${path}: ${maybeSuccess.message ?? 'request failed'}`);
            return null;
          }
          return payload;
        } catch (error) {
          await sleep(1050);
          client.issues.push(`${path}: ${error instanceof Error ? error.message : 'network error'}`);
          return null;
        }
      });

      previousCall = run.then(() => undefined, () => undefined);
      return run;
    }
  };

  return client;
}

function nested(payload: unknown, keys: string[]) {
  let cursor = payload as Record<string, unknown> | undefined;
  for (const key of keys) {
    const value = cursor?.[key];
    if (value === undefined || value === null) return undefined;
    cursor = value as Record<string, unknown>;
  }
  return cursor;
}

function asArray(payload: unknown, paths: string[][]): Record<string, unknown>[] {
  for (const path of paths) {
    const value = nested(payload, path);
    if (Array.isArray(value)) return value as Record<string, unknown>[];
  }
  if (Array.isArray(payload)) return payload as Record<string, unknown>[];
  return [];
}

function asRecord(payload: unknown): Record<string, unknown> {
  if (!payload || typeof payload !== 'object') return {};
  const data = (payload as Record<string, unknown>).data;
  if (data && typeof data === 'object' && !Array.isArray(data)) return data as Record<string, unknown>;
  return payload as Record<string, unknown>;
}

function pickString(record: Record<string, unknown>, keys: string[], fallback = '') {
  for (const key of keys) {
    const value = record[key];
    if (typeof value === 'string' && value.trim()) return value.trim();
  }
  return fallback;
}

function pickNumber(record: Record<string, unknown>, keys: string[]) {
  for (const key of keys) {
    const value = record[key];
    if (typeof value === 'number' && Number.isFinite(value)) return value;
    if (typeof value === 'string' && value.trim() && Number.isFinite(Number(value))) return Number(value);
  }
  return undefined;
}

function clamp(value: number, min = 0, max = 100) {
  return Math.max(min, Math.min(max, value));
}

function truncateWallet(value: string) {
  if (!value || value.length <= 12) return value || 'unknown';
  return `${value.slice(0, 4)}...${value.slice(-4)}`;
}

function parseTimestamp(value: unknown) {
  if (typeof value === 'number' && Number.isFinite(value)) {
    const ms = value < 10_000_000_000 ? value * 1000 : value;
    return new Date(ms).toISOString();
  }
  if (typeof value === 'string' && value.trim()) {
    if (Number.isFinite(Number(value))) return parseTimestamp(Number(value));
    const parsed = Date.parse(value);
    if (Number.isFinite(parsed)) return new Date(parsed).toISOString();
  }
  return undefined;
}

function ageMinutes(firstSeenAt: string) {
  const age = Math.round((Date.now() - Date.parse(firstSeenAt)) / 60_000);
  return Number.isFinite(age) ? Math.max(age, 0) : 0;
}

function scorePercent(value?: number, center = 0, span = 40) {
  if (value === undefined) return 45;
  return clamp(((value - center) / span) * 50 + 50);
}

function scoreLog(value?: number, scale = 12) {
  if (!value || value <= 0) return 0;
  return clamp(Math.log10(value + 1) * scale);
}

function sourceFromList(payload: unknown, source: LaunchToken['source'], chain: ChainId): SourceToken[] {
  return asArray(payload, [
    ['data', 'items'],
    ['data', 'tokens'],
    ['data', 'list'],
    ['data']
  ]).map((record) => {
    const address = pickString(record, ['address', 'tokenAddress', 'token_address', 'mint']);
    const firstSeenAt =
      parseTimestamp(record.createdAt) ??
      parseTimestamp(record.created_at) ??
      parseTimestamp(record.launchTime) ??
      parseTimestamp(record.recentListingTime) ??
      parseTimestamp(record.recent_listing_time) ??
      parseTimestamp(record.listingTime) ??
      parseTimestamp(record.listedAt);

    return {
      address,
      chain,
      symbol: pickString(record, ['symbol']),
      name: pickString(record, ['name']),
      logoURI: pickString(record, ['logoURI', 'logo_uri', 'logo']),
      source,
      firstSeenAt,
      progressPercent: pickNumber(record, ['progress_percent', 'progressPercent'])
    };
  }).filter((token) => token.address);
}

function mergeSources(...groups: SourceToken[][]) {
  const byAddress = new Map<string, SourceToken>();
  for (const token of groups.flat()) {
    const existing = byAddress.get(token.address);
    if (!existing) {
      byAddress.set(token.address, token);
      continue;
    }
    byAddress.set(token.address, {
      ...existing,
      ...token,
      source: existing.source === token.source ? existing.source : 'blended',
      firstSeenAt: existing.firstSeenAt ?? token.firstSeenAt,
      progressPercent: existing.progressPercent ?? token.progressPercent
    });
  }
  return [...byAddress.values()];
}

function holderProfile(payload: unknown): HolderProfile {
  const record = asRecord(payload);
  const list = asArray(payload, [
    ['data', 'items'],
    ['data', 'holders'],
    ['data', 'list'],
    ['holders'],
    ['items']
  ]);
  const holderCount = pickNumber(record, ['holder', 'holders', 'holderCount', 'holder_count', 'total', 'totalHolders']);
  const holderListPercent = list.slice(0, 10).reduce((sum, holder) => sum + (pickNumber(holder, ['percent', 'percentage', 'uiAmountPercent', 'amount_percent']) ?? 0), 0);
  const top10Percent = pickNumber(record, ['top10HolderPercent', 'top10_holder_percent', 'top_10_holder_rate']) ?? (holderListPercent || undefined);

  let concentration: HolderProfile['concentration'] = 'unknown';
  if (top10Percent !== undefined) {
    if (top10Percent >= 55) concentration = 'concentrated';
    else if (top10Percent >= 25) concentration = 'balanced';
    else concentration = 'broad';
  }

  return { holderCount, top10Percent, concentration };
}

function topTraders(payload: unknown): TraderFingerprint[] {
  return asArray(payload, [
    ['data', 'items'],
    ['data', 'traders'],
    ['data', 'tokens'],
    ['data']
  ]).slice(0, 5).map((record) => {
    const wallet = pickString(record, ['owner', 'wallet', 'address', 'trader']);
    const totalPnl = pickNumber(record, ['totalPnl', 'total_pnl', 'pnl']);
    const realizedPnl = pickNumber(record, ['realizedPnl', 'realized_pnl']);
    const volumeUsd = pickNumber(record, ['volumeUsd', 'volume_usd', 'volumeUSD', 'volume']);
    const trades = pickNumber(record, ['trade', 'trades', 'tradeCount', 'trade_count']);
    let label = 'Active trader';
    if ((totalPnl ?? 0) > 25_000) label = 'Repeat winner';
    else if ((realizedPnl ?? 0) > 5_000) label = 'Fast exit';
    else if ((trades ?? 0) >= 12) label = 'Round trip';
    return { wallet: truncateWallet(wallet), label, totalPnl, realizedPnl, volumeUsd, trades };
  });
}

function tradeTape(payload: unknown): TradePrint[] {
  return asArray(payload, [
    ['data', 'items'],
    ['data', 'txs'],
    ['data', 'trades'],
    ['data']
  ]).slice(0, 7).map((record) => {
    const rawSide = pickString(record, ['side', 'type', 'txType']).toLowerCase();
    const side: TradePrint['side'] = rawSide.includes('buy') ? 'buy' : rawSide.includes('sell') ? 'sell' : 'unknown';
    const unix = pickNumber(record, ['blockUnixTime', 'block_unix_time', 'blockTime', 'block_time', 'timestamp']);
    const age = unix ? `${Math.max(0, Math.round((Date.now() / 1000 - unix) / 60))}m ago` : 'recent';
    return {
      wallet: truncateWallet(pickString(record, ['owner', 'wallet', 'sourceOwner', 'source_owner', 'txFrom', 'trader'])),
      side,
      usd: pickNumber(record, ['volumeUSD', 'volume_usd', 'amountUsd', 'amount_usd', 'value']),
      tokenAmount: pickNumber(record, ['amount', 'tokenAmount', 'token_amount']),
      age,
      txHash: pickString(record, ['txHash', 'tx_hash', 'signature'])
    };
  });
}

function sparkline(price?: number, change1h?: number): SparkPoint[] {
  const base = price && price > 0 ? price : 0.001;
  const hourlyMove = (change1h ?? 0) / 100;
  return Array.from({ length: 14 }, (_, index) => {
    const position = index / 13;
    const wave = Math.sin(index * 1.3) * 0.018;
    return {
      t: Date.now() - (13 - index) * 5 * 60_000,
      price: base * (1 - hourlyMove + hourlyMove * position + wave),
      volume: 1000 + index * 250
    };
  });
}

function badges(fields: {
  source: LaunchToken['source'];
  ageMinutes: number;
  liquidity?: number;
  volume24h?: number;
  priceChange1h?: number;
  holderProfile: HolderProfile;
  progressPercent?: number;
}): Badge[] {
  const output: Badge[] = [];
  output.push({ label: fields.source === 'meme' ? 'Meme launch' : fields.source === 'blended' ? 'New + meme' : 'New listing', tone: 'neutral' });
  if (fields.ageMinutes <= 90) output.push({ label: 'Fresh launch', tone: 'watch' });
  if ((fields.priceChange1h ?? 0) >= 25) output.push({ label: 'High 1h velocity', tone: 'good' });
  if ((fields.liquidity ?? 0) < 75_000) output.push({ label: 'Thin liquidity', tone: 'risk' });
  if ((fields.volume24h ?? 0) > 0 && (fields.liquidity ?? 0) > 0 && (fields.volume24h ?? 0) / (fields.liquidity ?? 1) >= 8) {
    output.push({ label: 'Volume/liquidity mismatch', tone: 'risk' });
  }
  if (fields.holderProfile.concentration === 'concentrated') output.push({ label: 'Concentrated holders', tone: 'risk' });
  if ((fields.progressPercent ?? 0) >= 85) output.push({ label: 'Graduation watch', tone: 'good' });
  return output.slice(0, 5);
}

function archetype(fields: {
  liquidity?: number;
  volume24h?: number;
  priceChange1h?: number;
  progressPercent?: number;
  holderProfile: HolderProfile;
  trades24h?: number;
  buyers24h?: number;
}) {
  if ((fields.liquidity ?? 0) < 75_000 && (fields.volume24h ?? 0) > 300_000) return 'Exit-risk spike';
  if (fields.holderProfile.concentration === 'concentrated') return 'Whale-concentrated';
  if ((fields.progressPercent ?? 0) >= 85) return 'Graduation watch';
  if ((fields.trades24h ?? 0) > 5000 && (fields.buyers24h ?? 0) < 1000) return 'Sniper-heavy';
  if ((fields.priceChange1h ?? 0) > 20 && (fields.liquidity ?? 0) > 150_000) return 'Momentum launch';
  return 'Organic watch';
}

function buildLaunch(source: SourceToken, overviewPayload: unknown, marketPayload: unknown, tradePayload: unknown, holderPayload: unknown, topTraderPayload: unknown, txPayload: unknown): LaunchToken {
  const overview = asRecord(overviewPayload);
  const market = asRecord(marketPayload);
  const trade = asRecord(tradePayload);
  const holder = holderProfile(holderPayload);
  const firstSeenAt = source.firstSeenAt ?? parseTimestamp(overview.recentListingTime) ?? parseTimestamp(overview.createdAt) ?? new Date().toISOString();
  const age = ageMinutes(firstSeenAt);

  const price = pickNumber(overview, ['price', 'priceUsd', 'price_usd']) ?? pickNumber(market, ['price', 'priceUsd', 'price_usd']);
  const liquidity = pickNumber(overview, ['liquidity', 'liquidityUsd', 'liquidity_usd']) ?? pickNumber(market, ['liquidity', 'liquidityUsd', 'liquidity_usd']);
  const volume24h = pickNumber(overview, ['v24hUSD', 'volume24hUSD', 'volume_24h_usd', 'volume24h']) ?? pickNumber(market, ['volume24hUSD', 'v24hUSD', 'volume24h']);
  const priceChange1h =
    pickNumber(overview, ['priceChange1hPercent', 'price_change_1h_percent', 'priceChange1h']) ??
    pickNumber(trade, ['priceChange1hPercent', 'price_change_1h_percent']);
  const priceChange24h =
    pickNumber(overview, ['priceChange24hPercent', 'price_change_24h_percent', 'priceChange24h']) ??
    pickNumber(trade, ['priceChange24hPercent', 'price_change_24h_percent']);
  const trades24h =
    pickNumber(overview, ['trade24h', 'trade_24h', 'txns24h']) ??
    pickNumber(trade, ['trade24h', 'trade_24h', 'tradeCount24h', 'trade_count_24h']);
  const buyers24h = pickNumber(trade, ['buyer24h', 'buyer_24h', 'buyers24h', 'buy24h']);
  const sellers24h = pickNumber(trade, ['seller24h', 'seller_24h', 'sellers24h', 'sell24h']);

  const momentumScore = clamp(scorePercent(priceChange1h, 0, 60) * 0.42 + scorePercent(priceChange24h, 0, 120) * 0.28 + scoreLog(trades24h, 9) * 0.3);
  const liquidityScore = clamp(scoreLog(liquidity, 12) * 0.72 + scoreLog(volume24h, 7) * 0.28);
  const holderScore = clamp(
    (holder.concentration === 'broad' ? 92 : holder.concentration === 'balanced' ? 76 : holder.concentration === 'concentrated' ? 38 : 56) *
      0.75 +
      scoreLog(holder.holderCount, 11) * 0.25
  );
  const traders = topTraders(topTraderPayload);
  const traderScore = traders.length
    ? clamp(58 + traders.filter((trader) => (trader.totalPnl ?? 0) > 0).length * 8 + scoreLog(traders[0]?.volumeUsd, 5))
    : 48;
  const launchScore = clamp(momentumScore * 0.34 + liquidityScore * 0.25 + holderScore * 0.23 + traderScore * 0.18);

  return {
    address: source.address,
    chain: source.chain,
    symbol: pickString(overview, ['symbol'], source.symbol || source.address.slice(0, 4).toUpperCase()),
    name: pickString(overview, ['name'], source.name || 'Unknown launch'),
    logoURI: pickString(overview, ['logoURI', 'logo_uri', 'logo'], source.logoURI),
    source: source.source,
    firstSeenAt,
    ageMinutes: age,
    price,
    liquidity,
    volume24h,
    marketCap: pickNumber(overview, ['mc', 'marketCap', 'market_cap']),
    fdv: pickNumber(overview, ['fdv', 'fullyDilutedValue']),
    priceChange1h,
    priceChange24h,
    trades24h,
    buyers24h,
    sellers24h,
    progressPercent: source.progressPercent,
    launchScore: Math.round(launchScore),
    momentumScore: Math.round(momentumScore),
    liquidityScore: Math.round(liquidityScore),
    holderScore: Math.round(holderScore),
    traderScore: Math.round(traderScore),
    archetype: archetype({ liquidity, volume24h, priceChange1h, progressPercent: source.progressPercent, holderProfile: holder, trades24h, buyers24h }),
    badges: badges({ source: source.source, ageMinutes: age, liquidity, volume24h, priceChange1h, holderProfile: holder, progressPercent: source.progressPercent }),
    holderProfile: holder,
    topTraders: traders,
    tradeTape: tradeTape(txPayload),
    sparkline: sparkline(price, priceChange1h)
  };
}

function creditCount(payload: unknown) {
  const record = asRecord(payload);
  return pickNumber(record, ['remaining', 'credits', 'creditsRemaining', 'credit_remaining', 'available']);
}

export async function buildAutopsy(chain: ChainId = 'solana', limit = 6): Promise<AutopsyResponse> {
  const apiKey = requireApiKey();
  if (!apiKey) {
    return {
      ...mockAutopsy,
      generatedAt: new Date().toISOString(),
      chain,
      issues: ['Set BIRDEYE_API_KEY to switch this dashboard to live Birdeye data.']
    };
  }

  const client = makeClient(apiKey, chain);
  const credits = await client.get('/utils/v1/credits');
  const newListings = await client.get('/defi/v2/tokens/new_listing', { limit, meme_platform_enabled: true });
  const memes = await client.get('/defi/v3/token/meme/list', { sort_by: 'progress_percent', sort_type: 'desc', source: 'all', offset: 0, limit });
  const sources = mergeSources(sourceFromList(newListings, 'new_listing', chain), sourceFromList(memes, 'meme', chain)).slice(0, limit);

  const launches: LaunchToken[] = [];
  for (const source of sources) {
    const overview = await client.get('/defi/token_overview', { address: source.address, frames: '1h,4h,24h' });
    const market = await client.get('/defi/v3/token/market-data', { address: source.address });
    const trade = await client.get('/defi/v3/token/trade-data/single', { address: source.address, frames: '1m,5m,30m,1h,4h,24h' });
    const holder = chain === 'solana'
      ? await client.get('/holder/v1/distribution', { token_address: source.address, address_type: 'wallet', mode: 'top', top_n: 10, include_list: false })
      : null;
    const traders = await client.get('/defi/v2/tokens/top_traders', {
      address: source.address,
      time_frame: chain === 'solana' ? '24h' : '24h',
      sort_by: chain === 'solana' ? 'total_pnl' : 'volume',
      sort_type: 'desc',
      offset: 0,
      limit: 5
    });
    const txs = await client.get('/defi/v3/token/txs', { address: source.address, offset: 0, limit: 8, tx_type: 'swap' });
    launches.push(buildLaunch(source, overview, market, trade, holder, traders, txs));
  }

  return {
    mode: 'live',
    generatedAt: new Date().toISOString(),
    chain,
    apiCalls: client.calls,
    callsNeededForBounty: 50,
    creditsRemaining: creditCount(credits),
    endpoints: ENDPOINTS,
    issues: client.issues.slice(0, 8),
    launches: launches.sort((a, b) => b.launchScore - a.launchScore)
  };
}
