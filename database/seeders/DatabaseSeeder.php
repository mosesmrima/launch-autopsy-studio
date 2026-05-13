<?php

namespace Database\Seeders;

use App\Models\HolderSnapshot;
use App\Models\OhlcvCandle;
use App\Models\RiskFlag;
use App\Models\ScanRun;
use App\Models\Token;
use App\Models\TokenScore;
use App\Models\TokenSnapshot;
use App\Models\TokenTrade;
use App\Models\WatchlistItem;
use App\Services\LaunchScanner;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $scan = ScanRun::updateOrCreate(
            ['id' => 1],
            [
                'status' => 'completed',
                'chain' => 'solana',
                'source_preset' => 'demo-replay',
                'target_calls' => 50,
                'attempted_calls' => 57,
                'successful_calls' => 54,
                'token_count' => 6,
                'endpoint_mix' => [
                    '/defi/v2/tokens/new_listing' => 1,
                    '/defi/token_trending' => 1,
                    '/defi/token_overview' => 6,
                    '/defi/v3/token/market-data' => 6,
                    '/defi/v3/token/trade-data/single' => 6,
                    '/defi/v3/token/holder' => 6,
                    '/defi/v3/token/txs' => 6,
                    '/defi/v3/ohlcv' => 6,
                ],
                'started_at' => now()->subMinutes(18),
                'finished_at' => now()->subMinutes(10),
            ]
        );

        $samples = [
            ['PULSE', 'Pulse Launch Sample', 86, 'hot', 284000, 1420000, 38.4, 2870, 'Healthy momentum with broadening holder sample.'],
            ['EXIT', 'Exit Risk Sample', 48, 'manipulated_looking', 47000, 983000, 59.2, 730, 'Volume is racing far ahead of visible liquidity.'],
            ['BONK', 'Bonk', 82, 'hot', 68400000, 197000000, 1.8, 864000, 'Deep liquidity meme benchmark.'],
            ['QUIET', 'Quiet Launch Sample', 68, 'investigate', 176000, 212000, 4.1, 1540, 'Organic watch with steady tape.'],
            ['CHURN', 'Churn Sample', 41, 'watch', 92000, 1100000, 12.4, 420, 'Trade activity looks concentrated.'],
            ['SPARK', 'Spark Sample', 76, 'hot', 510000, 2210000, 27.9, 6200, 'Strong participation and acceptable liquidity.'],
        ];

        foreach ($samples as $index => [$symbol, $name, $score, $band, $liquidity, $volume, $change, $holders, $summary]) {
            $token = Token::updateOrCreate(
                ['chain' => 'solana', 'address' => 'demo-'.Str::lower($symbol).'-'.$index],
                [
                    'symbol' => $symbol,
                    'name' => $name,
                    'first_seen_at' => now()->subMinutes(25 + $index * 17),
                    'latest_listing_time' => now()->subMinutes(25 + $index * 17),
                    'metadata' => ['demo' => true],
                ]
            );

            TokenSnapshot::create([
                'token_id' => $token->id,
                'scan_run_id' => $scan->id,
                'price' => 0.0002 + ($index * 0.00018),
                'liquidity' => $liquidity,
                'market_cap' => $liquidity * 32,
                'fdv' => $liquidity * 38,
                'volume_5m' => $volume * 0.04,
                'volume_1h' => $volume * 0.28,
                'volume_24h' => $volume,
                'trade_count_1h' => 180 + $index * 77,
                'trade_count_24h' => 1600 + $index * 900,
                'buyer_count_1h' => 80 + $index * 22,
                'seller_count_1h' => 55 + $index * 17,
                'holder_count' => $holders,
                'price_change_1h' => $change,
                'price_change_24h' => $change * 1.8,
                'raw_json' => ['demo' => true],
                'captured_at' => now()->subMinutes(10),
            ]);

            $components = [
                'momentum' => min(100, 55 + $change),
                'liquidity' => $liquidity > 250000 ? 84 : 45,
                'participation' => $holders > 1500 ? 78 : 42,
                'risk_penalty' => $band === 'manipulated_looking' ? 76 : 18,
            ];

            TokenScore::create([
                'token_id' => $token->id,
                'scan_run_id' => $scan->id,
                'score' => $score,
                'band' => $band,
                'components' => $components,
                'explanation' => $summary,
                'calculated_at' => now()->subMinutes(10),
            ]);

            $scan->tokens()->syncWithoutDetaching([
                $token->id => [
                    'rank' => $index + 1,
                    'score' => $score,
                    'classification' => $band,
                    'components' => json_encode($components),
                ],
            ]);

            foreach (range(1, 10) as $rank) {
                HolderSnapshot::create([
                    'token_id' => $token->id,
                    'scan_run_id' => $scan->id,
                    'holder_address' => 'demo-holder-'.$symbol.'-'.$rank,
                    'amount' => 1000000 / $rank,
                    'ui_amount' => 1000000 / $rank,
                    'percentage' => max(0.8, 18 / $rank),
                    'rank' => $rank,
                    'captured_at' => now()->subMinutes(10),
                ]);
            }

            foreach (range(1, 14) as $trade) {
                TokenTrade::create([
                    'token_id' => $token->id,
                    'scan_run_id' => $scan->id,
                    'tx_hash' => 'demo-'.$symbol.'-'.$trade,
                    'owner' => 'wallet-'.$trade,
                    'side' => $trade % 3 === 0 ? 'sell' : 'buy',
                    'amount' => 1200 * $trade,
                    'value_usd' => 850 * $trade,
                    'price' => 0.0002 + ($index * 0.00018),
                    'block_time' => now()->subMinutes($trade * 2)->timestamp,
                    'raw_json' => ['demo' => true],
                ]);
            }

            foreach (range(0, 39) as $candle) {
                $base = 0.0002 + ($index * 0.00018);
                OhlcvCandle::updateOrCreate(
                    ['token_id' => $token->id, 'interval' => '1m', 'unix_time' => now()->subMinutes(40 - $candle)->timestamp],
                    [
                        'open' => $base * (1 + $candle * 0.006),
                        'high' => $base * (1 + $candle * 0.0075),
                        'low' => $base * (1 + $candle * 0.004),
                        'close' => $base * (1 + $candle * 0.0068),
                        'volume' => 1200 + $candle * 210,
                    ]
                );
            }

            RiskFlag::create([
                'token_id' => $token->id,
                'scan_run_id' => $scan->id,
                'flag_type' => $band === 'manipulated_looking' ? 'liquidity_mismatch' : 'evidence_summary',
                'severity' => $band === 'manipulated_looking' ? 'danger' : 'info',
                'title' => $band === 'manipulated_looking' ? 'Volume/liquidity mismatch' : 'Evidence summary',
                'explanation' => $summary,
                'evidence' => $components,
            ]);
        }

        WatchlistItem::updateOrCreate(
            ['token_id' => Token::where('symbol', 'PULSE')->first()->id],
            ['status' => 'investigating', 'notes' => 'Demo replay candidate: strong momentum and clean holder sample.', 'alert_config' => ['volume_spike_multiple' => 3, 'liquidity_drop_percent' => 30]]
        );

        app(LaunchScanner::class)
            ->createReport($scan->fresh(['tokens.snapshots', 'tokens.scores', 'tokens.riskFlags']))
            ->update([
                'slug' => 'demo-evidence-pack',
                'title' => 'Launch Sentinel Demo Evidence Pack',
                'summary' => 'Demo scan replay showing endpoint ledger, token scoring, holder samples, trade tape, OHLCV candles, and triage verdicts.',
                'published_at' => now()->subMinutes(8),
            ]);
    }
}
