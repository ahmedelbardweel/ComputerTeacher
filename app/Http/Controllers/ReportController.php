<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReportRequest;
use App\Services\AdminReports;
use App\Services\ReportWorkbook;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    public function __invoke(ReportRequest $request, AdminReports $reports, ReportWorkbook $workbook): View|BinaryFileResponse
    {
        $filters = $request->validated();
        $data = ['filters' => $filters, 'metrics' => AdminReports::METRICS, ...$reports->summary($filters['from'], $filters['to'], $filters['mode'], $filters['metric'])];
        if ($request->routeIs('reports.excel')) {
            $path = $workbook->create($data, $request->user()->can('owner'));

            return response()->download($path, 'report-'.$filters['mode'].'-'.$filters['from'].'-'.$filters['to'].'.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'Cache-Control' => 'no-store, private',
            ])->deleteFileAfterSend(true);
        }

        return view('reports.index', $data);
    }

    public function expense(Request $request): RedirectResponse
    {
        $data = $request->validate(['description' => 'required|string|max:120', 'spent_on' => 'required|date_format:Y-m-d|before_or_equal:today',
            'amount' => ['required', 'numeric', 'min:0.01', 'max:99999999', 'regex:/^\d+(?:\.\d{1,2})?$/D']]);
        DB::table('operating_expenses')->insert(['owner_id' => $request->user()->id, 'description' => $data['description'], 'amount' => (int) round($data['amount'] * 100), 'spent_on' => $data['spent_on'], 'created_at' => now()]);

        return back()->with('success', 'سُجّل المصروف في تاريخ الصرف.');
    }

    public function remove(int $expense): RedirectResponse
    {
        abort_unless(DB::table('operating_expenses')->where('id', $expense)->delete(), 404);

        return back()->with('success','حُذف المصروف.');
    }
}
