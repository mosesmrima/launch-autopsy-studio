const BASE_URL = 'https://public-api.birdeye.so';
const apiKey = process.env.BIRDEYE_API_KEY?.trim();
const chain = process.env.BIRDEYE_CHAIN?.trim() || 'solana';
const targetCalls = Number(process.env.BIRDEYE_TARGET_CALLS ?? 50);

if (!apiKey) {
  console.error('Missing BIRDEYE_API_KEY. Put it in .env.local or export it before running npm run qualify.');
  process.exit(1);
}

const birdeyeApiKey = apiKey;
let calls = 0;
let successfulCalls = 0;
const seenAddresses = new Set<string>();
const issues: string[] = [];
let lastCallAt = 0;

function wait(ms: number) {
  return new Promise((resolve) => setTimeout(resolve, ms));
}

async function throttle() {
  const elapsed = Date.now() - lastCallAt;
  if (elapsed < 1500) await wait(1500 - elapsed);
  lastCallAt = Date.now();
}

async function get(path: string, params: Record<string, string | number | boolean | undefined> = {}) {
  for (let attempt = 1; attempt <= 3; attempt += 1) {
    await throttle();
    const url = new URL(path, BASE_URL);
    for (const [key, value] of Object.entries(params)) {
      if (value !== undefined) url.searchParams.set(key, String(value));
    }
    calls += 1;
    const response = await fetch(url, {
      headers: {
        accept: 'application/json',
        'X-API-KEY': birdeyeApiKey,
        'x-chain': chain
      }
    });
    if (response.status === 429 && attempt < 3) {
      issues.push(`${path} returned 429; retrying`);
      await wait(4000);
      continue;
    }
    if (!response.ok) {
      issues.push(`${path} returned ${response.status}`);
      return null;
    }
    successfulCalls += 1;
    return response.json();
  }
  return null;
}

function candidates(payload: unknown): Record<string, unknown>[] {
  const data = (payload as { data?: unknown })?.data;
  const lists = [
    (data as { items?: unknown[] })?.items,
    (data as { tokens?: unknown[] })?.tokens,
    (data as { list?: unknown[] })?.list,
    Array.isArray(data) ? data : undefined
  ].filter(Array.isArray) as Record<string, unknown>[][];
  return lists.flat();
}

function collectAddresses(payload: unknown) {
  for (const item of candidates(payload)) {
    const address = item.address ?? item.tokenAddress ?? item.token_address ?? item.mint;
    if (typeof address === 'string' && address.length > 20) seenAddresses.add(address);
  }
}

console.log(`Starting Launch Autopsy qualification run for ${chain}; target ${targetCalls} calls.`);

await get('/utils/v1/credits');
collectAddresses(await get('/defi/v2/tokens/new_listing', { limit: 10, meme_platform_enabled: true }));
collectAddresses(await get('/defi/v3/token/meme/list', { sort_by: 'progress_percent', sort_type: 'desc', source: 'all', offset: 0, limit: 10 }));

for (const address of [...seenAddresses]) {
  if (successfulCalls >= targetCalls) break;
  await get('/defi/token_overview', { address, frames: '1h,4h,24h' });
  if (successfulCalls >= targetCalls) break;
  await get('/defi/v3/token/market-data', { address });
  if (successfulCalls >= targetCalls) break;
  await get('/defi/v3/token/trade-data/single', { address, frames: '1m,5m,30m,1h,4h,24h' });
  if (successfulCalls >= targetCalls) break;
  if (chain === 'solana') {
    await get('/defi/v3/token/holder', { address, offset: 0, limit: 10 });
  }
  if (successfulCalls >= targetCalls) break;
  await get('/defi/v2/tokens/top_traders', {
    address,
    time_frame: '24h',
    sort_by: chain === 'solana' ? 'total_pnl' : 'volume',
    sort_type: 'desc',
    offset: 0,
    limit: 5
  });
  if (successfulCalls >= targetCalls) break;
  await get('/defi/v3/token/txs', { address, offset: 0, limit: 8, tx_type: 'swap' });
}

console.log(JSON.stringify({
  completedAt: new Date().toISOString(),
  chain,
  attemptedCalls: calls,
  successfulCalls,
  uniqueAddresses: seenAddresses.size,
  endpointSet: [
    '/utils/v1/credits',
    '/defi/v2/tokens/new_listing',
    '/defi/v3/token/meme/list',
    '/defi/token_overview',
    '/defi/v3/token/market-data',
    '/defi/v3/token/trade-data/single',
    '/defi/v3/token/holder',
    '/defi/v2/tokens/top_traders',
    '/defi/v3/token/txs'
  ],
  issues
}, null, 2));

if (successfulCalls < targetCalls) {
  console.error(`Only completed ${successfulCalls} successful calls; target was ${targetCalls}.`);
  process.exit(1);
}

export {};
