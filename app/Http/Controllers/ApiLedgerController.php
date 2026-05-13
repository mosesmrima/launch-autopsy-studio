<?php

namespace App\Http\Controllers;

use App\Models\ApiCall;
use Illuminate\View\View;

class ApiLedgerController extends Controller
{
    public function __invoke(): View
    {
        $calls = ApiCall::latest('called_at')->paginate(50);
        $endpointMix = ApiCall::query()
            ->selectRaw('endpoint, count(*) as attempts, sum(case when status_code between 200 and 299 then 1 else 0 end) as successes')
            ->groupBy('endpoint')
            ->orderBy('endpoint')
            ->get();

        return view('ledger', compact('calls', 'endpointMix'));
    }
}
