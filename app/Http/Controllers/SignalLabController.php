<?php

namespace App\Http\Controllers;

use App\Models\Token;
use Illuminate\View\View;

class SignalLabController extends Controller
{
    public function __invoke(): View
    {
        $tokens = Token::with(['latestSnapshot', 'latestScore'])
            ->whereHas('latestScore')
            ->get()
            ->sortByDesc(fn (Token $token) => $token->latestScore?->score ?? 0)
            ->values();

        return view('signal-lab', compact('tokens'));
    }
}
