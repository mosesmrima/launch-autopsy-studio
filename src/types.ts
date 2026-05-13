export type DataMode = 'live' | 'demo';
export type ChainId = 'solana' | 'bsc' | 'monad';
export type LaunchStatus = 'new' | 'watch' | 'reviewed' | 'rejected';
export type TokenSource = 'new_listing' | 'meme' | 'blended';
export type Tone = 'good' | 'watch' | 'risk' | 'neutral';

export type Badge = {
  label: string;
  tone: Tone;
};

export type SparkPoint = {
  t: number;
  price: number;
  volume?: number;
};

export type HolderProfile = {
  holderCount?: number;
  top10Percent?: number;
  concentration: 'broad' | 'balanced' | 'concentrated' | 'unknown';
};

export type TraderFingerprint = {
  wallet: string;
  label: string;
  volumeUsd?: number;
  totalPnl?: number;
  realizedPnl?: number;
  trades?: number;
};

export type TradePrint = {
  wallet: string;
  side: 'buy' | 'sell' | 'unknown';
  usd?: number;
  tokenAmount?: number;
  age: string;
  txHash?: string;
};

export type LaunchToken = {
  address: string;
  chain: ChainId;
  symbol: string;
  name: string;
  logoURI?: string;
  source: TokenSource;
  firstSeenAt: string;
  ageMinutes: number;
  price?: number;
  liquidity?: number;
  volume24h?: number;
  marketCap?: number;
  fdv?: number;
  priceChange1h?: number;
  priceChange24h?: number;
  trades24h?: number;
  buyers24h?: number;
  sellers24h?: number;
  progressPercent?: number;
  launchScore: number;
  momentumScore: number;
  liquidityScore: number;
  holderScore: number;
  traderScore: number;
  archetype: string;
  badges: Badge[];
  holderProfile: HolderProfile;
  topTraders: TraderFingerprint[];
  tradeTape: TradePrint[];
  sparkline: SparkPoint[];
};

export type AutopsyResponse = {
  mode: DataMode;
  generatedAt: string;
  chain: ChainId;
  apiCalls: number;
  callsNeededForBounty: number;
  creditsRemaining?: number;
  endpoints: string[];
  issues: string[];
  launches: LaunchToken[];
};

export type SortKey = 'launchScore' | 'momentumScore' | 'liquidityScore' | 'holderScore' | 'ageMinutes';
