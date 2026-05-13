<?php

use App\Services\LaunchScanner;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('birdeye:scan {--limit=10} {--chain=solana}', function (LaunchScanner $scanner) {
    $scanRun = $scanner->scan(
        limit: (int) $this->option('limit'),
        chain: (string) $this->option('chain'),
        sourcePreset: 'artisan-evidence-pack',
        targetCalls: 50,
    );

    $this->info("Scan #{$scanRun->id} completed.");
    $this->line("Successful calls: {$scanRun->successful_calls}");
    $this->line("Attempted calls: {$scanRun->attempted_calls}");
    $this->line("Tokens: {$scanRun->token_count}");
    $this->line('Report: '.($scanRun->report ? route('reports.show', $scanRun->report) : 'not generated'));
})->purpose('Run a Birdeye Launch Sentinel evidence scan');

Artisan::command('birdeye:qualify {--limit=10}', function (LaunchScanner $scanner) {
    $scanRun = $scanner->scan(
        limit: (int) $this->option('limit'),
        chain: 'solana',
        sourcePreset: 'qualification',
        targetCalls: 50,
    );

    $receipt = [
        'completedAt' => $scanRun->finished_at?->toIso8601String(),
        'chain' => $scanRun->chain,
        'attemptedCalls' => $scanRun->attempted_calls,
        'successfulCalls' => $scanRun->successful_calls,
        'tokenCount' => $scanRun->token_count,
        'endpointMix' => $scanRun->endpoint_mix,
        'report' => $scanRun->report ? route('reports.show', $scanRun->report) : null,
    ];

    $this->line(json_encode($receipt, JSON_PRETTY_PRINT));

    return $scanRun->successful_calls >= 50 ? Command::SUCCESS : Command::FAILURE;
})->purpose('Run and print a 50+ successful call Birdeye receipt');

Schedule::command('birdeye:scan --limit=8')->everyFifteenMinutes()->withoutOverlapping();
