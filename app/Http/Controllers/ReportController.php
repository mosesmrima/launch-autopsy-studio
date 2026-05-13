<?php

namespace App\Http\Controllers;

use App\Models\Report;
use App\Models\ScanRun;
use App\Services\LaunchScanner;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function store(ScanRun $scanRun, LaunchScanner $scanner): RedirectResponse
    {
        $report = $scanner->createReport($scanRun);

        return redirect()->route('reports.show', $report)->with('status', 'Shareable evidence report generated.');
    }

    public function show(Report $report): View
    {
        $report->load('scanRun');

        return view('reports.show', compact('report'));
    }
}
