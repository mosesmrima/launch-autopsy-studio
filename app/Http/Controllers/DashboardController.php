<?php

namespace App\Http\Controllers;

use App\Models\ApiCall;
use App\Models\ScanRun;
use App\Models\Token;
use App\Models\WatchlistItem;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $latestScan = ScanRun::with('report')->latest()->first();
        $tokens = Token::query()
            ->with(['latestSnapshot', 'latestScore', 'watchlistItem', 'riskFlags' => fn ($query) => $query->latest()->limit(3)])
            ->whereHas('latestScore')
            ->get()
            ->sortByDesc(fn (Token $token) => $token->latestScore?->score ?? 0)
            ->values();

        $metrics = [
            'tokens' => Token::count(),
            'scan_runs' => ScanRun::count(),
            'successful_calls' => ApiCall::whereBetween('status_code', [200, 299])->count(),
            'watching' => WatchlistItem::whereIn('status', ['watching', 'investigating'])->count(),
        ];

        $apiCalls = ApiCall::latest('called_at')->limit(12)->get();

        return view('dashboard', compact('latestScan', 'tokens', 'metrics', 'apiCalls'));
    }
}
