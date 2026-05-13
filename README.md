# Launch Autopsy Studio

Birdeye Data Sprint 4 project: a launch triage workspace for new and meme tokens. Instead of another generic trending table, the app turns Birdeye data into reviewable launch dossiers: liquidity reality, holder shape, trader fingerprints, trade tape, local notes, status, and exportable reports.

## Why this project

New-token discovery is noisy. Launch Autopsy Studio gives scouts and builders an inbox workflow: review fresh launches, mark watch/rejected/reviewed, and open an autopsy report that explains whether a launch looks organic, whale-concentrated, sniper-heavy, or exit-risky.

## Standard/free Birdeye endpoints used

The app avoids paid-only endpoints such as `/defi/token_security`. It uses Standard-accessible endpoints documented in Birdeye's package table:

- `GET /utils/v1/credits`
- `GET /defi/v2/tokens/new_listing`
- `GET /defi/v3/token/meme/list`
- `GET /defi/token_overview`
- `GET /defi/v3/token/market-data`
- `GET /defi/v3/token/trade-data/single`
- `GET /defi/v3/token/holder`
- `GET /defi/v2/tokens/top_traders`
- `GET /defi/v3/token/txs`

The backend keeps requests at roughly 1 request per second to respect Birdeye Standard plan limits.

## Run locally

```bash
npm install
cp .env.example .env.local
```

Add your Birdeye key to `.env.local`:

```bash
BIRDEYE_API_KEY=your_key_here
```

Then run:

```bash
set -a && source .env.local && set +a
npm run dev
```

Open `http://localhost:5173`.

Without `BIRDEYE_API_KEY`, the app runs with demo dossiers so reviewers can inspect the product without credentials.

## Bounty qualification

The Sprint 4 listing requires at least 50 Birdeye API calls. After setting `BIRDEYE_API_KEY`, run:

```bash
set -a && source .env.local && set +a
npm run qualify
```

The script makes useful, rate-limited calls across the same Standard/free endpoint set and prints a JSON receipt with call count, chain, timestamp, and endpoint issues.

Latest local qualification receipt: [`docs/qualification-receipt.json`](docs/qualification-receipt.json)

## Submission notes

- Project name: Launch Autopsy Studio
- Demo URL: https://mosesmrima.github.io/launch-autopsy-studio/
- Short description: A Birdeye-powered launch triage app that turns new and meme-token API data into actionable autopsy dossiers.
- GitHub link: https://github.com/mosesmrima/launch-autopsy-studio
- X post: tag `@birdeye_data` and include `#BirdeyeAPI`.
