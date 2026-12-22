<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReportRequest;
use App\Services\AdminReports;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __invoke(ReportRequest $request, AdminReports $reports): View
    {
        $filters = $request->validated();

        return view('reports.index', [
            'filters' => $filters,
            'metrics' => AdminReports::METRICS,
            ...$reports->summary($filters['from'], $filters['to'], $filters['mode'], $filters['metric']),
        ]);
    }
}
