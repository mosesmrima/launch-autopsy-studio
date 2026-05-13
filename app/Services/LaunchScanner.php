<?php

namespace App\Services;

use App\Models\ApiCall;
use App\Models\HolderSnapshot;
use App\Models\OhlcvCandle;
use App\Models\Report;
use App\Models\ScanRun;
use App\Models\Token;
use App\Models\TokenSnapshot;
use App\Models\TokenTrade;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class LaunchScanner
{
    public function __construct(
        private readonly BirdeyeClient $client,
        private readonly LaunchScorer $scorer,
    ) {}

    public function createRun(string $chain = 'solana', string $sourcePreset = 'standard', int $targetCalls = 50): ScanRun
    {
        return ScanRun::create([
            'status' => 'queued',
            'chain' => $chain,
            'source_preset' => $sourcePreset,
            'target_calls' => $targetCalls,
        ]);
    }

    public function scan(int $limit = 10, string $chain = 'solana', string $sourcePreset = 'standard', int $targetCalls = 50): ScanRun
    {
        return $this->run($this->createRun($chain, $sourcePreset, $targetCalls), $limit, $chain, $sourcePreset, $targetCalls);
    }

    public function run(ScanRun $scanRun, int $limit = 10, string $chain = 'solana', string $sourcePreset = 'standard', int $targetCalls = 50): ScanRun
    {
        $limit = $this->effectiveTokenLimit($limit, $targetCalls);

        $scanRun->update([
            'status' => 'running',
            'chain' => $chain,
            'source_preset' => $sourcePreset,
            'target_calls' => $targetCalls,
            'started_at' => now(),
            'finished_at' => null,
            'notes' => null,
        ]);

        try {
            $this->client->get('/utils/v1/credits', [], $scanRun, $chain);
            $this->client->get('/defi/networks', [], $scanRun, $chain);

            $newListings = $this->client->get('/defi/v2/tokens/new_listing', [
                'limit' => max($limit, 10),
                'meme_platform_enabled' => 'true',
            ], $scanRun, $chain);

            $memeList = $this->client->get('/defi/v3/token/meme/list', [
                'sort_by' => 'progress_percent',
                'sort_type' => 'desc',
                'source' => 'all',
                'offset' => 0,
                'limit' => max($limit, 10),
            ], $scanRun, $chain);

            $trending = $this->client->get('/defi/token_trending', [
                'sort_by' => 'rank',
                'sort_type' => 'asc',
                'interval' => '24h',
                'offset' => 0,
                'limit' => max($limit, 10),
            ], $scanRun, $chain);

            $tokens = $this->selectUniverse($newListings, $memeList, $trending, $chain, $limit);

            foreach ($tokens as $index => $source) {
                $token = $this->upsertToken($source, $chain);
                $this->enrichToken($token, $scanRun, $chain);
                $score = $this->scorer->score($token->fresh(['latestSnapshot', 'holders', 'trades', 'candles']), $scanRun);

                $scanRun->tokens()->syncWithoutDetaching([
                    $token->id => [
                        'rank' => $index + 1,
                        'score' => $score->score,
                        'classification' => $score->band,
                        'components' => json_encode($score->components),
                    ],
                ]);
            }

            $this->finishRun($scanRun, 'completed');
            $this->createReport($scanRun->fresh(['tokens.latestSnapshot', 'tokens.latestScore']));
        } catch (\Throwable $exception) {
            $scanRun->update([
                'status' => 'failed',
                'notes' => Str::limit($exception->getMessage(), 500),
                'finished_at' => now(),
            ]);

            throw $exception;
        }

        return $scanRun->fresh(['tokens.latestSnapshot', 'tokens.latestScore', 'report']);
    }

    public function createReport(ScanRun $scanRun): Report
    {
        $tokens = $scanRun->tokens()
            ->with([
                'snapshots' => fn ($query) => $query->where('scan_run_id', $scanRun->id)->latest('captured_at'),
                'scores' => fn ($query) => $query->where('scan_run_id', $scanRun->id)->latest('calculated_at'),
                'riskFlags' => fn ($query) => $query->where('scan_run_id', $scanRun->id),
            ])
            ->orderByDesc('scan_run_tokens.score')
            ->get();

        $summary = sprintf(
            'Launch Sentinel scan analyzed %d tokens with %d successful Birdeye calls across %d endpoint families.',
            $tokens->count(),
            $scanRun->successful_calls,
            count($scanRun->endpoint_mix ?? [])
        );

        $report = Report::firstOrNew(['scan_run_id' => $scanRun->id]);
        $report->slug ??= 'scan-'.$scanRun->id.'-'.Str::lower(Str::random(6));
        $report->fill([
            'title' => 'Launch Sentinel Evidence Pack #'.$scanRun->id,
            'summary' => $summary,
            'payload' => [
                'metrics' => [
                    'successful_calls' => $scanRun->successful_calls,
                    'attempted_calls' => $scanRun->attempted_calls,
                    'token_count' => $scanRun->token_count,
                    'published_at' => now()->toIso8601String(),
                ],
                'tokens' => $tokens->map(function (Token $token) {
                    $snapshot = $token->snapshots->first();
                    $score = $token->scores->first();

                    return [
                        'id' => $token->id,
                        'symbol' => $token->symbol,
                        'name' => $token->name,
                        'address' => $token->address,
                        'score' => $score?->score,
                        'band' => $score?->band,
                        'liquidity' => $snapshot?->liquidity,
                        'volume_24h' => $snapshot?->volume_24h,
                        'flags' => $token->riskFlags->pluck('title')->values(),
                    ];
                })->values(),
                'endpoint_mix' => $scanRun->endpoint_mix,
            ],
            'published_at' => now(),
        ]);
        $report->save();

        return $report;
    }

    private function selectUniverse(?array $newListings, ?array $memeList, ?array $trending, string $chain, int $limit): Collection
    {
        return collect()
            ->merge($this->sourceTokens($newListings, 'new_listing', $chain))
            ->merge($this->sourceTokens($memeList, 'meme', $chain))
            ->merge($this->sourceTokens($trending, 'trending', $chain))
            ->filter(fn (array $token) => filled($token['address'] ?? null))
            ->unique('address')
            ->values()
            ->take($limit);
    }

    private function effectiveTokenLimit(int $limit, int $targetCalls): int
    {
        $discoveryCalls = 5;
        $perTokenCalls = 6;
        $tokensForTarget = (int) ceil(max(0, $targetCalls - $discoveryCalls) / $perTokenCalls);

        return min(12, max($limit, $tokensForTarget));
    }

    private function sourceTokens(?array $payload, string $source, string $chain): array
    {
        return array_map(function (array $record) use ($source, $chain) {
            return [
                'chain' => $chain,
                'source' => $source,
                'address' => BirdeyePayload::string($record, ['address', 'tokenAddress', 'token_address', 'mint']),
                'symbol' => BirdeyePayload::string($record, ['symbol']),
                'name' => BirdeyePayload::string($record, ['name']),
                'logo_uri' => BirdeyePayload::string($record, ['logoURI', 'logo_uri', 'logo']),
                'first_seen_at' => BirdeyePayload::timestamp($record, ['createdAt', 'created_at', 'launchTime', 'recentListingTime', 'recent_listing_time', 'listingTime', 'listedAt']),
                'metadata' => $record,
            ];
        }, BirdeyePayload::list($payload));
    }

    private function upsertToken(array $source, string $chain): Token
    {
        return Token::updateOrCreate(
            ['chain' => $chain, 'address' => $source['address']],
            [
                'symbol' => $source['symbol'] ?: Str::upper(substr($source['address'], 0, 4)),
                'name' => $source['name'] ?: 'Unknown launch',
                'logo_uri' => $source['logo_uri'] ?: null,
                'first_seen_at' => $source['first_seen_at'] ? Carbon::parse($source['first_seen_at']) : now(),
                'latest_listing_time' => $source['first_seen_at'] ? Carbon::parse($source['first_seen_at']) : now(),
                'metadata' => $source['metadata'],
            ]
        );
    }

    private function enrichToken(Token $token, ScanRun $scanRun, string $chain): void
    {
        $overview = $this->client->get('/defi/token_overview', [
            'address' => $token->address,
            'frames' => '1h,4h,24h',
        ], $scanRun, $chain);

        $market = $this->client->get('/defi/v3/token/market-data', [
            'address' => $token->address,
        ], $scanRun, $chain);

        $tradeData = $this->client->get('/defi/v3/token/trade-data/single', [
            'address' => $token->address,
            'frames' => '1m,5m,30m,1h,4h,24h',
        ], $scanRun, $chain);

        $holders = $chain === 'solana'
            ? $this->client->get('/defi/v3/token/holder', ['address' => $token->address, 'offset' => 0, 'limit' => 20], $scanRun, $chain)
            : null;

        $trades = $this->client->get('/defi/v3/token/txs', [
            'address' => $token->address,
            'offset' => 0,
            'limit' => 20,
            'tx_type' => 'swap',
        ], $scanRun, $chain);

        $ohlcv = $this->client->get('/defi/v3/ohlcv', [
            'address' => $token->address,
            'type' => '1m',
            'time_from' => now()->subHour()->timestamp,
            'time_to' => now()->timestamp,
        ], $scanRun, $chain);

        $this->storeSnapshot($token, $scanRun, $overview, $market, $tradeData, $holders);
        $this->storeHolders($token, $scanRun, $holders);
        $this->storeTrades($token, $scanRun, $trades);
        $this->storeCandles($token, $ohlcv);
    }

    private function storeSnapshot(Token $token, ScanRun $scanRun, ?array $overviewPayload, ?array $marketPayload, ?array $tradePayload, ?array $holderPayload): void
    {
        $overview = BirdeyePayload::record($overviewPayload);
        $market = BirdeyePayload::record($marketPayload);
        $trade = BirdeyePayload::record($tradePayload);
        $holderRecords = BirdeyePayload::list($holderPayload, [['data', 'items'], ['data', 'holders'], ['data']]);
        $holderSummary = BirdeyePayload::record($holderPayload);
        $holderCount = BirdeyePayload::number($overview, ['holder', 'holders', 'holderCount', 'holder_count'])
            ?? BirdeyePayload::number($holderSummary, ['holder', 'holders', 'holderCount', 'holder_count', 'total', 'totalHolders']);

        $token->update([
            'symbol' => BirdeyePayload::string($overview, ['symbol'], $token->symbol),
            'name' => BirdeyePayload::string($overview, ['name'], $token->name),
            'logo_uri' => BirdeyePayload::string($overview, ['logoURI', 'logo_uri', 'logo'], $token->logo_uri),
        ]);

        TokenSnapshot::where('token_id', $token->id)->where('scan_run_id', $scanRun->id)->delete();

        TokenSnapshot::create([
            'token_id' => $token->id,
            'scan_run_id' => $scanRun->id,
            'price' => BirdeyePayload::number($overview, ['price', 'priceUsd', 'price_usd']) ?? BirdeyePayload::number($market, ['price', 'priceUsd', 'price_usd']),
            'liquidity' => BirdeyePayload::number($overview, ['liquidity', 'liquidityUsd', 'liquidity_usd']) ?? BirdeyePayload::number($market, ['liquidity', 'liquidityUsd', 'liquidity_usd']),
            'market_cap' => BirdeyePayload::number($overview, ['mc', 'marketCap', 'market_cap']),
            'fdv' => BirdeyePayload::number($overview, ['fdv', 'fullyDilutedValue']),
            'volume_5m' => BirdeyePayload::number($trade, ['volume5m', 'v5mUSD', 'volume_5m_usd']),
            'volume_1h' => BirdeyePayload::number($trade, ['volume1h', 'v1hUSD', 'volume_1h_usd']),
            'volume_24h' => BirdeyePayload::number($overview, ['v24hUSD', 'volume24hUSD', 'volume_24h_usd', 'volume24h']) ?? BirdeyePayload::number($market, ['volume24hUSD', 'v24hUSD', 'volume24h']),
            'trade_count_1h' => BirdeyePayload::number($trade, ['trade1h', 'trade_1h', 'tradeCount1h']),
            'trade_count_24h' => BirdeyePayload::number($overview, ['trade24h', 'trade_24h', 'txns24h']) ?? BirdeyePayload::number($trade, ['trade24h', 'trade_24h', 'tradeCount24h']),
            'buyer_count_1h' => BirdeyePayload::number($trade, ['buyer1h', 'buyer_1h', 'buyers1h', 'buy1h']),
            'seller_count_1h' => BirdeyePayload::number($trade, ['seller1h', 'seller_1h', 'sellers1h', 'sell1h']),
            'holder_count' => $holderCount ?? (count($holderRecords) ?: null),
            'price_change_1h' => BirdeyePayload::number($overview, ['priceChange1hPercent', 'price_change_1h_percent', 'priceChange1h']) ?? BirdeyePayload::number($trade, ['priceChange1hPercent']),
            'price_change_24h' => BirdeyePayload::number($overview, ['priceChange24hPercent', 'price_change_24h_percent', 'priceChange24h']),
            'raw_json' => [
                'overview' => $overviewPayload,
                'market' => $marketPayload,
                'trade' => $tradePayload,
            ],
            'captured_at' => now(),
        ]);
    }

    private function storeHolders(Token $token, ScanRun $scanRun, ?array $payload): void
    {
        $records = BirdeyePayload::list($payload, [['data', 'items'], ['data', 'holders'], ['data']]);
        $capturedAt = now();

        HolderSnapshot::where('token_id', $token->id)->where('scan_run_id', $scanRun->id)->delete();

        foreach (array_slice($records, 0, 20) as $index => $record) {
            HolderSnapshot::create([
                'token_id' => $token->id,
                'scan_run_id' => $scanRun->id,
                'holder_address' => BirdeyePayload::string($record, ['owner', 'address', 'holder', 'wallet']),
                'amount' => BirdeyePayload::number($record, ['amount', 'balance']),
                'ui_amount' => BirdeyePayload::number($record, ['uiAmount', 'ui_amount', 'scaledUiAmount']),
                'percentage' => BirdeyePayload::number($record, ['percent', 'percentage', 'uiAmountPercent', 'amount_percent']),
                'rank' => $index + 1,
                'captured_at' => $capturedAt,
            ]);
        }
    }

    private function storeTrades(Token $token, ScanRun $scanRun, ?array $payload): void
    {
        $records = BirdeyePayload::list($payload, [['data', 'items'], ['data', 'txs'], ['data', 'trades'], ['data']]);

        foreach (array_slice($records, 0, 30) as $record) {
            $side = Str::lower(BirdeyePayload::string($record, ['side', 'type', 'txType'], 'unknown'));
            $side = str_contains($side, 'buy') ? 'buy' : (str_contains($side, 'sell') ? 'sell' : 'unknown');
            $txHash = BirdeyePayload::string($record, ['txHash', 'tx_hash', 'signature']);

            $values = [
                'owner' => BirdeyePayload::string($record, ['owner', 'wallet', 'sourceOwner', 'source_owner', 'trader']),
                'side' => $side,
                'amount' => BirdeyePayload::number($record, ['amount', 'tokenAmount', 'token_amount']),
                'value_usd' => BirdeyePayload::number($record, ['volumeUSD', 'volume_usd', 'amountUsd', 'amount_usd', 'value']),
                'price' => BirdeyePayload::number($record, ['price', 'priceUsd', 'price_usd']),
                'block_time' => BirdeyePayload::number($record, ['blockUnixTime', 'block_unix_time', 'blockTime', 'block_time', 'timestamp']),
                'raw_json' => $record,
            ];

            if ($txHash) {
                TokenTrade::updateOrCreate(
                    ['token_id' => $token->id, 'scan_run_id' => $scanRun->id, 'tx_hash' => $txHash],
                    $values
                );

                continue;
            }

            TokenTrade::create([
                'token_id' => $token->id,
                'scan_run_id' => $scanRun->id,
                'tx_hash' => null,
                ...$values,
            ]);
        }
    }

    private function storeCandles(Token $token, ?array $payload): void
    {
        $records = BirdeyePayload::list($payload, [['data', 'items'], ['data', 'candles'], ['data']]);

        foreach ($records as $record) {
            $unix = (int) (BirdeyePayload::number($record, ['unixTime', 'unix_time', 'time', 't']) ?? 0);
            if (! $unix) {
                continue;
            }

            OhlcvCandle::updateOrCreate(
                ['token_id' => $token->id, 'interval' => '1m', 'unix_time' => $unix],
                [
                    'open' => BirdeyePayload::number($record, ['o', 'open']),
                    'high' => BirdeyePayload::number($record, ['h', 'high']),
                    'low' => BirdeyePayload::number($record, ['l', 'low']),
                    'close' => BirdeyePayload::number($record, ['c', 'close']),
                    'volume' => BirdeyePayload::number($record, ['v', 'volume']),
                ]
            );
        }
    }

    private function finishRun(ScanRun $scanRun, string $status): void
    {
        $apiCalls = ApiCall::where('scan_run_id', $scanRun->id)->get();
        $endpointMix = $apiCalls
            ->groupBy('endpoint')
            ->map(fn ($calls) => $calls->whereBetween('status_code', [200, 299])->count())
            ->sortKeys()
            ->toArray();

        $scanRun->update([
            'status' => $status,
            'attempted_calls' => $apiCalls->count(),
            'successful_calls' => $apiCalls->whereBetween('status_code', [200, 299])->count(),
            'token_count' => $scanRun->tokens()->count(),
            'endpoint_mix' => $endpointMix,
            'finished_at' => now(),
        ]);
    }
}
