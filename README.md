# Launch Sentinel

Launch Sentinel is a Laravel full-stack due-diligence desk for new token launches. It uses Birdeye's public API to discover fresh/trending tokens, pull market, holder, trade, and OHLCV evidence, persist every scan, and generate an explainable launch-quality score.

The goal is not to show a few API calls. The app behaves like a small analyst workstation: run scans, compare a launch cohort, inspect token dossiers, tune scoring weights, review the API ledger, keep a watchlist, and publish an evidence pack for the bounty judges.

## What It Builds

- Radar dashboard with cohort-level scan metrics, market map, verdict bands, and latest Birdeye call health.
- Stored scan runs so every API response is accountable and reviewable after the fact.
- Token evidence dossiers with snapshots, risk flags, holders, trades, OHLCV candles, and watchlist notes.
- Signal Lab for adjusting score weights without changing code.
- API Ledger showing endpoint, status code, latency, retry count, and compute-unit cost.
- Report pages that summarize the scan into a shareable evidence pack.
- Console scanner for repeatable CLI runs and scheduled scans.
- Local-operator write protection and throttled write routes so public visitors cannot drain API credits.

## Birdeye Endpoint Strategy

The app is designed around endpoints available to Standard/free-access users and keeps a conservative local rate limit. The current scanner uses:

- `/utils/v1/credits`
- `/defi/networks`
- `/defi/v2/tokens/new_listing`
- `/defi/v3/token/meme/list`
- `/defi/token_trending`
- `/defi/token_overview`
- `/defi/v3/token/market-data`
- `/defi/v3/token/trade-data/single`
- `/defi/v3/token/holder`
- `/defi/v3/token/txs`
- `/defi/v3/ohlcv`

Notes and sources are tracked in [docs/BIRDEYE_BOUNTY_STRATEGY.md](docs/BIRDEYE_BOUNTY_STRATEGY.md).

## Local Setup

Requirements:

- PHP 8.3+
- Composer
- Node.js 22+
- SQLite
- A Birdeye API key

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
npm run build
```

Set your local Birdeye key in `.env`:

```dotenv
BIRDEYE_API_KEY=your_key_here
BIRDEYE_CHAIN=solana
BIRDEYE_RATE_LIMIT_MS=1500
```

Run the app:

```bash
php -S 127.0.0.1:8000 -t public
```

Open `http://127.0.0.1:8000`.

Process scans submitted from the web UI:

```bash
php artisan queue:work
```

## Scanner Commands

Run a real evidence scan:

```bash
php artisan birdeye:scan --limit=10 --chain=solana
```

Run a fast qualifier over the latest stored evidence:

```bash
php artisan birdeye:qualify --limit=10
```

The scheduler is configured to run a small scan every 15 minutes:

```bash
php artisan schedule:work
```

For 50-call evidence packs, the scanner treats `--limit` as a minimum. It will automatically scan enough tokens to target 50 Birdeye calls, capped at 12 tokens to protect free-plan usage.

## Verification

```bash
php artisan test
npm run build
php artisan route:list --except-vendor
```

Real API smoke test used during development:

```bash
php artisan birdeye:scan --limit=3 --chain=solana
```

That smoke test completed with 25 attempted API calls, 23 successful calls, and 3 persisted real-token dossiers.

## Data Handling

- API keys belong only in `.env` or `.env.local`; both are ignored by git.
- API request logs store endpoint, params, status, latency, retry count, and credit metadata, not the API key.
- The seeded demo data is synthetic and lets reviewers open every screen without spending API credits.
- Mutating routes are restricted to the local operator by default. Set `LAUNCH_SENTINEL_ALLOW_PUBLIC_WRITES=true` only for a controlled demo environment.
- Reports render from their stored payload so later scans cannot silently rewrite older evidence packs.

## Bounty Positioning

Launch Sentinel is meant to be submitted as a full product, not a thin wrapper. The app demonstrates practical use of Birdeye data for memecoin/new-launch triage: endpoint discovery, rate-limited ingestion, repeatable scans, durable evidence storage, explainable scoring, analyst controls, and shareable reports.
