# Birdeye Bounty Strategy

This note captures the product direction and API research for the Birdeye challenge so we can keep iterating without losing context.

## Product Thesis

Most launch tools only show raw price action. Launch Sentinel turns Birdeye data into an evidence workflow:

- Find new and meme-token candidates.
- Pull market, trade, holder, and OHLCV data for each candidate.
- Store every scan and API call.
- Score tokens with transparent component weights.
- Let an analyst tune the weights in Signal Lab.
- Produce a report that explains which launches deserve attention and why.

That is stronger for the bounty than a simple dashboard because it shows data ingestion, persistence, analysis, UX, and repeatable operations.

## Standard/Free-Accessible Endpoint Pool

Official Birdeye package docs list these as accessible on Standard/free-adjacent plans and suitable for this app:

- Discovery: `/defi/v2/tokens/new_listing`, `/defi/token_trending`, `/defi/v3/token/meme/list`, `/defi/networks`
- Market stats: `/defi/token_overview`, `/defi/v3/token/market-data`, `/defi/v3/token/trade-data/single`
- Transactions: `/defi/v3/token/txs`
- Candles: `/defi/v3/ohlcv`
- Holders: `/defi/v3/token/holder`
- Utility: `/utils/v1/credits`

Useful official docs:

- Data accessibility by package: https://docs.birdeye.so/docs/data-accessibility-by-packages
- Rate limits: https://docs.birdeye.so/docs/per-api-rate-limit
- Compute unit costs: https://docs.birdeye.so/docs/compute-unit-cost
- OHLCV V3 reference: https://docs.birdeye.so/reference/get-defi-v3-ohlcv
- Enhanced free access changelog: https://docs.birdeye.so/changelog/20250717-enhanced-free-access-performance-improvements-and-evm-data-accuracy

## Current App Implementation

The scanner creates a `scan_runs` record, logs every API call to `api_calls`, upserts tokens, writes scan-scoped snapshots/holders/trades, imports OHLCV candles, scores each token, and generates a report.

The scoring model is intentionally explainable:

- Momentum: short-window price movement and volume.
- Liquidity: liquidity depth relative to volume and market cap.
- Participation: holder count, trade count, and buyer/seller balance.
- Risk penalty: thin liquidity, high churn, low holders, or volume/liquidity mismatch.

Web-triggered scans are queued so the browser request does not sit through 50+ external API calls. CLI scans still run synchronously for reproducible qualification receipts. The Birdeye client uses a shared cache lock for the 1-RPS throttle so multiple workers do not accidentally burst the free/Standard plan.

Reports render from their stored payload rather than `latestSnapshot` / `latestScore`, which keeps old evidence packs immutable after later scans.

## Next High-Value Iterations

- Add pair-level evidence with `/defi/v3/pair/overview/single` and pair OHLCV when the token response exposes a reliable pair address.
- Add holder concentration from `/holder/v1/distribution` for Solana tokens.
- Add token security signals from `/defi/token_security` where available.
- Add "why this scored high" cards that map each score component to concrete evidence rows.
- Add CSV export for the API ledger and selected token cohort.
- Add a report export route that renders a static HTML/PDF evidence packet.

## Local Secrets Rule

Never commit API keys, wallet private keys, seed phrases, or paid service credentials. Birdeye keys stay in `.env` or `.env.local`, both ignored by git.
