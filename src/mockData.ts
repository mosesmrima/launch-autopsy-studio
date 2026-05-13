import type { AutopsyResponse, LaunchToken } from './types';

const now = Date.now();

function iso(minutesAgo: number) {
  return new Date(now - minutesAgo * 60_000).toISOString();
}

function spark(base: number, drift: number): LaunchToken['sparkline'] {
  return Array.from({ length: 14 }, (_, index) => ({
    t: now - (13 - index) * 5 * 60_000,
    price: Number((base * (1 + drift * index + Math.sin(index * 1.4) * 0.035)).toFixed(8)),
    volume: 1200 + index * 380
  }));
}

export const mockAutopsy: AutopsyResponse = {
  mode: 'demo',
  generatedAt: new Date(now).toISOString(),
  chain: 'solana',
  apiCalls: 0,
  callsNeededForBounty: 50,
  creditsRemaining: undefined,
  endpoints: [
    '/utils/v1/credits',
    '/defi/v2/tokens/new_listing',
    '/defi/v3/token/meme/list',
    '/defi/token_overview',
    '/defi/v3/token/market-data',
    '/defi/v3/token/trade-data/single',
    '/holder/v1/distribution',
    '/defi/v2/tokens/top_traders',
    '/defi/v3/token/txs'
  ],
  issues: ['Demo dossier is active until BIRDEYE_API_KEY is set on the server.'],
  launches: [
    {
      address: 'HHuLN58RAJoyNxwYte8NdEyV7dhQzDCLXDmTraHspump',
      chain: 'solana',
      symbol: 'PULSE',
      name: 'Pulse Launch Sample',
      source: 'blended',
      firstSeenAt: iso(42),
      ageMinutes: 42,
      price: 0.00082,
      liquidity: 284000,
      volume24h: 1420000,
      marketCap: 8200000,
      fdv: 8200000,
      priceChange1h: 38.4,
      priceChange24h: 112.6,
      trades24h: 11843,
      buyers24h: 4210,
      sellers24h: 3024,
      progressPercent: 91,
      launchScore: 86,
      momentumScore: 94,
      liquidityScore: 78,
      holderScore: 79,
      traderScore: 88,
      archetype: 'Graduation watch',
      badges: [
        { label: 'Meme launch', tone: 'neutral' },
        { label: 'High 1h velocity', tone: 'good' },
        { label: 'Broadening holders', tone: 'good' }
      ],
      holderProfile: {
        holderCount: 2870,
        top10Percent: 28.4,
        concentration: 'balanced'
      },
      topTraders: [
        { wallet: '7pMX...pR4A', label: 'Repeat winner', volumeUsd: 118000, totalPnl: 42100, trades: 18 },
        { wallet: 'Cb2k...1zFs', label: 'Early scaler', volumeUsd: 72000, totalPnl: 18120, trades: 11 },
        { wallet: '9HkQ...D2mP', label: 'Fast exit', volumeUsd: 44000, realizedPnl: 6800, trades: 6 }
      ],
      tradeTape: [
        { wallet: '7pMX...pR4A', side: 'buy', usd: 8200, age: '2m ago' },
        { wallet: 'Cb2k...1zFs', side: 'buy', usd: 4100, age: '4m ago' },
        { wallet: '9HkQ...D2mP', side: 'sell', usd: 9300, age: '7m ago' }
      ],
      sparkline: spark(0.00048, 0.055)
    },
    {
      address: '4zMMC9srt5Ri5X14GAgXhaHii3GnPAEERYPJgZJDncDU',
      chain: 'solana',
      symbol: 'EXIT',
      name: 'Exit Risk Sample',
      source: 'new_listing',
      firstSeenAt: iso(19),
      ageMinutes: 19,
      price: 0.0021,
      liquidity: 47000,
      volume24h: 983000,
      marketCap: 2100000,
      fdv: 2100000,
      priceChange1h: 59.2,
      priceChange24h: 59.2,
      trades24h: 4320,
      buyers24h: 1470,
      sellers24h: 1250,
      launchScore: 58,
      momentumScore: 91,
      liquidityScore: 38,
      holderScore: 42,
      traderScore: 62,
      archetype: 'Exit-risk spike',
      badges: [
        { label: 'Thin liquidity', tone: 'risk' },
        { label: 'Volume/liquidity mismatch', tone: 'risk' },
        { label: 'Fast tape', tone: 'watch' }
      ],
      holderProfile: {
        holderCount: 730,
        top10Percent: 62.7,
        concentration: 'concentrated'
      },
      topTraders: [
        { wallet: 'H4qZ...9ckQ', label: 'Sniper-heavy', volumeUsd: 64000, totalPnl: 22000, trades: 8 },
        { wallet: '4s1L...M7nA', label: 'Round trip', volumeUsd: 38000, totalPnl: 1100, trades: 14 }
      ],
      tradeTape: [
        { wallet: 'H4qZ...9ckQ', side: 'buy', usd: 12200, age: '1m ago' },
        { wallet: 'A82c...P7vV', side: 'sell', usd: 11100, age: '3m ago' },
        { wallet: '4s1L...M7nA', side: 'buy', usd: 3400, age: '5m ago' }
      ],
      sparkline: spark(0.0012, 0.06)
    },
    {
      address: 'DezXAZ8z7PnrnRJjz3TMAj4f4dV7eWvBnn1zmKF6gNQ',
      chain: 'solana',
      symbol: 'BONK',
      name: 'Bonk',
      source: 'meme',
      firstSeenAt: iso(250),
      ageMinutes: 250,
      price: 0.000022,
      liquidity: 68400000,
      volume24h: 197000000,
      marketCap: 1700000000,
      fdv: 2100000000,
      priceChange1h: 1.8,
      priceChange24h: 12.1,
      trades24h: 170002,
      buyers24h: 42200,
      sellers24h: 39800,
      launchScore: 82,
      momentumScore: 72,
      liquidityScore: 98,
      holderScore: 82,
      traderScore: 74,
      archetype: 'Liquid meme leader',
      badges: [
        { label: 'Deep liquidity', tone: 'good' },
        { label: 'Mature launch', tone: 'neutral' },
        { label: 'High activity', tone: 'good' }
      ],
      holderProfile: {
        holderCount: 864000,
        top10Percent: 31.6,
        concentration: 'balanced'
      },
      topTraders: [
        { wallet: 'Gx8a...31Kn', label: 'High-volume desk', volumeUsd: 740000, totalPnl: 92000, trades: 44 },
        { wallet: 'J2pb...8Lwr', label: 'Repeat winner', volumeUsd: 420000, totalPnl: 41000, trades: 28 }
      ],
      tradeTape: [
        { wallet: 'Gx8a...31Kn', side: 'buy', usd: 52000, age: '6m ago' },
        { wallet: 'J2pb...8Lwr', side: 'sell', usd: 47000, age: '9m ago' }
      ],
      sparkline: spark(0.000019, 0.012)
    },
    {
      address: 'meme-demo-token-4',
      chain: 'solana',
      symbol: 'QUIET',
      name: 'Quiet Launch Sample',
      source: 'meme',
      firstSeenAt: iso(74),
      ageMinutes: 74,
      price: 0.00031,
      liquidity: 176000,
      volume24h: 212000,
      marketCap: 3100000,
      fdv: 3100000,
      priceChange1h: 4.1,
      priceChange24h: 9.5,
      trades24h: 1103,
      buyers24h: 481,
      sellers24h: 392,
      progressPercent: 54,
      launchScore: 71,
      momentumScore: 57,
      liquidityScore: 70,
      holderScore: 76,
      traderScore: 73,
      archetype: 'Organic watch',
      badges: [
        { label: 'Steady tape', tone: 'good' },
        { label: 'Moderate liquidity', tone: 'watch' },
        { label: 'No obvious spike', tone: 'neutral' }
      ],
      holderProfile: {
        holderCount: 1540,
        top10Percent: 34.9,
        concentration: 'balanced'
      },
      topTraders: [
        { wallet: '2Faa...V16x', label: 'Slow accumulator', volumeUsd: 18000, totalPnl: 3200, trades: 21 }
      ],
      tradeTape: [
        { wallet: '2Faa...V16x', side: 'buy', usd: 1800, age: '4m ago' },
        { wallet: '8sPd...mP01', side: 'buy', usd: 950, age: '10m ago' }
      ],
      sparkline: spark(0.00027, 0.009)
    }
  ]
};
