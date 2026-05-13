<?php

namespace App\Http\Controllers;

use App\Jobs\RunLaunchScan;
use App\Services\LaunchScanner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ScanController extends Controller
{
    public function store(Request $request, LaunchScanner $scanner): RedirectResponse
    {
        $validated = $request->validate([
            'limit' => ['nullable', 'integer', 'min:3', 'max:12'],
            'chain' => ['nullable', 'string', 'in:solana,bsc,monad'],
        ]);

        $limit = (int) ($validated['limit'] ?? 8);
        $chain = $validated['chain'] ?? config('birdeye.chain');
        $scanRun = $scanner->createRun($chain, 'evidence-pack', 50);

        RunLaunchScan::dispatch(
            scanRunId: $scanRun->id,
            limit: $limit,
            chain: $chain,
            sourcePreset: 'evidence-pack',
            targetCalls: 50,
        );

        return redirect()
            ->route('dashboard')
            ->with('status', "Scan #{$scanRun->id} queued. Run php artisan queue:work locally to process the evidence scan.");
    }
}
