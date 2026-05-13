<?php

namespace App\Jobs;

use App\Models\ScanRun;
use App\Services\LaunchScanner;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class RunLaunchScan implements ShouldQueue
{
    use Queueable;

    public int $timeout = 180;

    public function __construct(
        public readonly int $scanRunId,
        public readonly int $limit,
        public readonly string $chain,
        public readonly string $sourcePreset,
        public readonly int $targetCalls,
    ) {}

    public function handle(LaunchScanner $scanner): void
    {
        $scanRun = ScanRun::findOrFail($this->scanRunId);

        $scanner->run(
            scanRun: $scanRun,
            limit: $this->limit,
            chain: $this->chain,
            sourcePreset: $this->sourcePreset,
            targetCalls: $this->targetCalls,
        );
    }
}
