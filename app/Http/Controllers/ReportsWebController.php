<?php

namespace App\Http\Controllers;

use App\Services\ReportsService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ReportsWebController extends Controller
{
    public function __construct(private readonly ReportsService $reports) {}

    private function validatedFilters(Request $request): array
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);

        $filters['from'] ??= now()->toDateString();
        $filters['to'] ??= now()->toDateString();

        return $filters;
    }

    public function index(Request $request)
    {
        $filters = $this->validatedFilters($request);

        return view('reports.index', [
            'report' => $this->reports->dashboard($filters),
            'filters' => $filters,
        ]);
    }

    public function exportExcel(Request $request): Response
    {
        abort_unless($request->user()->can('reports.view'), 403);
        $filters = $this->validatedFilters($request);
        $report = $this->reports->dashboard($filters);
        $filename = 'medidesk-report-'.$filters['from'].'-'.$filters['to'].'.xls';
        $html = view('reports.export', [
            'report' => $report,
            'filters' => $filters,
            'printMode' => false,
        ])->render();

        return response($html, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    public function exportPdf(Request $request)
    {
        abort_unless($request->user()->can('reports.view'), 403);
        $filters = $this->validatedFilters($request);

        return response()->view('reports.export', [
            'report' => $this->reports->dashboard($filters),
            'filters' => $filters,
            'printMode' => true,
        ]);
    }
}
