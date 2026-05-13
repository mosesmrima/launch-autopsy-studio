<?php

namespace App\Services;

use App\Models\RiskFlag;
use App\Models\ScanRun;
use App\Models\Token;
use App\Models\TokenScore;

class LaunchScorer
{
    public function score(Token $token, ScanRun $scanRun): TokenScore
    {
        $snapshot = $token->snapshots()
            ->where('scan_run_id', $scanRun->id)
            ->latest('captured_at')
            ->first() ?? $token->latestSnapshot;
        $latestHolderCapture = $token->holders()
            ->where('scan_run_id', $scanRun->id)
            ->max('captured_at');
        $holders = $token->holders()
            ->where('scan_run_id', $scanRun->id)
            ->when($latestHolderCapture, fn ($query) => $query->where('captured_at', $latestHolderCapture))
            ->orderBy('rank')
            ->limit(10)
            ->get();
        $trades = $token->trades()
            ->where('scan_run_id', $scanRun->id)
            ->orderByDesc('block_time')
            ->limit(25)
            ->get();
        $candles = $token->candles()->orderByDesc('unix_time')->limit(30)->get();

        $liquidity = (float) ($snapshot?->liquidity ?? 0);
        $volume24h = (float) ($snapshot?->volume_24h ?? 0);
        $priceChange1h = (float) ($snapshot?->price_change_1h ?? 0);
        $tradeCount1h = (int) ($snapshot?->trade_count_1h ?? 0);
        $holderCount = (int) ($snapshot?->holder_count ?: $holders->count());
        $buyUsd = $trades->where('side', 'buy')->sum('value_usd');
        $sellUsd = $trades->where('side', 'sell')->sum('value_usd');
        $topHolderPercent = (float) $holders->sum('percentage');

        $momentum = $this->clamp($this->percentScore($priceChange1h, 0, 80) * 0.45 + $this->logScore($volume24h, 7.5) * 0.35 + $this->logScore($tradeCount1h, 17) * 0.2);
        $liquidityScore = $this->clamp($this->logScore($liquidity, 12.5) * 0.72 + $this->sanityScore($volume24h, $liquidity) * 0.28);
        $participation = $this->clamp($this->logScore($holderCount, 11) * 0.44 + $this->buySellScore($buyUsd, $sellUsd) * 0.26 + $this->candleScore($candles) * 0.3);
        $riskPenalty = $this->riskPenalty($liquidity, $volume24h, $topHolderPercent, $sellUsd, $buyUsd);
        $score = (int) round($this->clamp($momentum * 0.34 + $liquidityScore * 0.26 + $participation * 0.28 - $riskPenalty * 0.12));
        $band = $this->band($score, $riskPenalty);

        RiskFlag::where('token_id', $token->id)->where('scan_run_id', $scanRun->id)->delete();
        TokenScore::where('token_id', $token->id)->where('scan_run_id', $scanRun->id)->delete();
        $flags = $this->flags($token, $scanRun, $liquidity, $volume24h, $topHolderPercent, $buyUsd, $sellUsd, $priceChange1h);
        foreach ($flags as $flag) {
            RiskFlag::create($flag);
        }

        return TokenScore::create([
            'token_id' => $token->id,
            'scan_run_id' => $scanRun->id,
            'score' => $score,
            'band' => $band,
            'components' => [
                'momentum' => round($momentum),
                'liquidity' => round($liquidityScore),
                'participation' => round($participation),
                'risk_penalty' => round($riskPenalty),
                'buy_usd' => round($buyUsd, 2),
                'sell_usd' => round($sellUsd, 2),
                'top_holder_percent' => round($topHolderPercent, 2),
            ],
            'explanation' => $this->explanation($band, $momentum, $liquidityScore, $participation, $riskPenalty),
            'calculated_at' => now(),
        ]);
    }

    private function flags(Token $token, ScanRun $scanRun, float $liquidity, float $volume24h, float $topHolderPercent, float $buyUsd, float $sellUsd, float $priceChange1h): array
    {
        $flags = [];

        if ($liquidity > 0 && $volume24h / max($liquidity, 1) > 8) {
            $flags[] = $this->flag($token, $scanRun, 'liquidity_mismatch', 'warning', 'Volume/liquidity mismatch', '24h volume is very high relative to visible liquidity, which can indicate churn or fragile exit depth.', compact('liquidity', 'volume24h'));
        }

        if ($liquidity > 0 && $liquidity < 75_000) {
            $flags[] = $this->flag($token, $scanRun, 'thin_liquidity', 'danger', 'Thin liquidity', 'Liquidity is below the threshold for clean exits on a fresh launch.', compact('liquidity'));
        }

        if ($topHolderPercent > 55) {
            $flags[] = $this->flag($token, $scanRun, 'holder_concentration', 'danger', 'Top-holder concentration', 'The top holder sample controls a large share of supply.', compact('topHolderPercent'));
        }

        if ($sellUsd > $buyUsd * 1.6 && $sellUsd > 10_000) {
            $flags[] = $this->flag($token, $scanRun, 'sell_pressure', 'warning', 'Sell pressure detected', 'Recent trade tape shows materially more sell value than buy value.', compact('buyUsd', 'sellUsd'));
        }

        if ($priceChange1h > 35 && $liquidity < 150_000) {
            $flags[] = $this->flag($token, $scanRun, 'volatile_spike', 'warning', 'Volatile spike', 'Strong one-hour move with limited liquidity deserves follow-up before escalation.', compact('priceChange1h', 'liquidity'));
        }

        if ($flags === []) {
            $flags[] = $this->flag($token, $scanRun, 'no_major_flags', 'info', 'No major mechanical flags', 'The current evidence pack did not detect a severe liquidity, holder, or sell-pressure issue.', []);
        }

        return $flags;
    }

    private function flag(Token $token, ScanRun $scanRun, string $type, string $severity, string $title, string $explanation, array $evidence): array
    {
        return [
            'token_id' => $token->id,
            'scan_run_id' => $scanRun->id,
            'flag_type' => $type,
            'severity' => $severity,
            'title' => $title,
            'explanation' => $explanation,
            'evidence' => $evidence,
        ];
    }

    private function explanation(string $band, float $momentum, float $liquidity, float $participation, float $risk): string
    {
        return sprintf(
            'Classified as %s: momentum %.0f, liquidity %.0f, participation %.0f, risk penalty %.0f. The verdict is explainable from stored Birdeye snapshots, holder samples, trade tape, and OHLCV candles.',
            str_replace('_', ' ', $band),
            $momentum,
            $liquidity,
            $participation,
            $risk
        );
    }

    private function band(int $score, float $riskPenalty): string
    {
        if ($riskPenalty >= 70) {
            return 'manipulated_looking';
        }

        return match (true) {
            $score >= 75 => 'hot',
            $score >= 55 => 'investigate',
            $score >= 30 => 'watch',
            default => 'ignore',
        };
    }

    private function clamp(float $value, float $min = 0, float $max = 100): float
    {
        return max($min, min($max, $value));
    }

    private function logScore(float|int|null $value, float $scale): float
    {
        return $value && $value > 0 ? $this->clamp(log10((float) $value + 1) * $scale) : 0;
    }

    private function percentScore(float $value, float $center, float $span): float
    {
        return $this->clamp((($value - $center) / $span) * 50 + 50);
    }

    private function sanityScore(float $volume, float $liquidity): float
    {
        if ($liquidity <= 0) {
            return 10;
        }

        $ratio = $volume / $liquidity;

        return match (true) {
            $ratio < 0.2 => 35,
            $ratio <= 4 => 88,
            $ratio <= 8 => 62,
            default => 34,
        };
    }

    private function buySellScore(float $buyUsd, float $sellUsd): float
    {
        if ($buyUsd + $sellUsd <= 0) {
            return 45;
        }

        return $this->clamp(($buyUsd / ($buyUsd + $sellUsd)) * 100);
    }

    private function candleScore($candles): float
    {
        if ($candles->count() < 2) {
            return 45;
        }

        $green = $candles->filter(fn ($candle) => (float) $candle->close >= (float) $candle->open)->count();

        return $this->clamp(($green / $candles->count()) * 100);
    }

    private function riskPenalty(float $liquidity, float $volume, float $topHolderPercent, float $sellUsd, float $buyUsd): float
    {
        $penalty = 0;
        if ($liquidity > 0 && $liquidity < 75_000) {
            $penalty += 28;
        }
        if ($liquidity > 0 && $volume / max($liquidity, 1) > 8) {
            $penalty += 24;
        }
        if ($topHolderPercent > 55) {
            $penalty += 32;
        }
        if ($sellUsd > $buyUsd * 1.6 && $sellUsd > 10_000) {
            $penalty += 20;
        }

        return $this->clamp($penalty);
    }
}
