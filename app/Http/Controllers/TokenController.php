<?php

namespace App\Http\Controllers;

use App\Models\Token;
use Illuminate\View\View;

class TokenController extends Controller
{
    public function show(Token $token): View
    {
        $token->load(['latestSnapshot', 'latestScore', 'watchlistItem']);

        $scanRunId = $token->latestScore?->scan_run_id;
        $latestHolderCapture = $token->holders()
            ->when($scanRunId, fn ($query) => $query->where('scan_run_id', $scanRunId))
            ->max('captured_at');

        $token->setRelation('riskFlags', $token->riskFlags()
            ->when($scanRunId, fn ($query) => $query->where('scan_run_id', $scanRunId))
            ->latest()
            ->limit(8)
            ->get());

        $token->setRelation('holders', $token->holders()
            ->when($scanRunId, fn ($query) => $query->where('scan_run_id', $scanRunId))
            ->when($latestHolderCapture, fn ($query) => $query->where('captured_at', $latestHolderCapture))
            ->orderBy('rank')
            ->limit(20)
            ->get());

        $token->setRelation('trades', $token->trades()
            ->when($scanRunId, fn ($query) => $query->where('scan_run_id', $scanRunId))
            ->orderByDesc('block_time')
            ->limit(30)
            ->get());

        $token->setRelation('candles', $token->candles()->orderBy('unix_time')->limit(80)->get());
        $token->setRelation('snapshots', $token->snapshots()->orderByDesc('captured_at')->limit(10)->get());
        $snapshotScores = $token->scores()
            ->whereIn('scan_run_id', $token->snapshots->pluck('scan_run_id')->filter()->unique())
            ->get()
            ->keyBy('scan_run_id');

        return view('tokens.show', compact('snapshotScores', 'token'));
    }
}
