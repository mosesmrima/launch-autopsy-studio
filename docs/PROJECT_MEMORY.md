# Project Memory

Use this file as the durable handoff note for future Codex sessions.

## Current Direction

We pivoted from a lightweight React prototype to a Laravel full-stack app because the bounty needs to look like a real product. The current project is Launch Sentinel: a Birdeye-powered launch due-diligence desk with persisted scans, API-call ledger, token dossiers, Signal Lab, watchlist notes, and shareable reports.

## Bounty Context

- Target: Birdeye/Superteam developer challenge.
- Preferred approach: build a feature-complete app that demonstrates creative use of free/Standard Birdeye API endpoints.
- Avoid: thin API wrappers, static demos, paid dependencies, or anything requiring the user to spend cash.

## Rustchain Context

- Rustchain bounty account/payment setup was tracked through GitHub issue `Scottcjn/rustchain-bounties#9269`.
- Do not invent or store wallet private keys.
- The user controls any wallet/account IDs and should provide them when needed.

## Local Environment

- App path: `/home/mrima/Documents/New project/birdeye-meme-radar`
- Branch: `codex/launchdesk-laravel`
- Runtime: Laravel 13, SQLite, Vite/Tailwind.
- Local API keys are in ignored `.env` files only.
- Web scans are queued; run `php artisan queue:work` while using the scan button.
- Public write actions are blocked by default unless `LAUNCH_SENTINEL_ALLOW_PUBLIC_WRITES=true`.
- Recommended local server command in this environment:

```bash
php -S 127.0.0.1:8000 -t public
```

## Verification Baseline

These commands passed during the Laravel pivot:

```bash
php artisan migrate:fresh --seed
npm run build
php artisan route:list --except-vendor
php artisan test
php artisan birdeye:scan --limit=3 --chain=solana
```

Chrome verification loaded:

- `/`
- `/signal-lab`
- `/api-ledger`
- `/tokens/1`
- `/reports/scan-2-h6ysu4`

## Before Submission

- Re-run `php artisan test` and `npm run build`.
- Confirm no secrets are tracked.
- Push `codex/launchdesk-laravel`.
- Open the local app and capture screenshots if the submission form needs them.
- Consider adding holder distribution/security endpoints if API credits allow.
