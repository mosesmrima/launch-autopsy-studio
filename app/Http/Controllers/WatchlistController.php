<?php

namespace App\Http\Controllers;

use App\Models\Token;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class WatchlistController extends Controller
{
    public function update(Request $request, Token $token): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', 'in:watching,investigating,rejected,archived'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'liquidity_drop' => ['nullable', 'numeric', 'min:1', 'max:95'],
            'volume_spike' => ['nullable', 'numeric', 'min:1', 'max:50'],
        ]);

        $token->watchlistItem()->updateOrCreate([], [
            'status' => $validated['status'],
            'notes' => $validated['notes'] ?? null,
            'alert_config' => [
                'liquidity_drop_percent' => (float) ($validated['liquidity_drop'] ?? 30),
                'volume_spike_multiple' => (float) ($validated['volume_spike'] ?? 3),
            ],
        ]);

        return back()->with('status', "{$token->symbol} watchlist state saved.");
    }
}
