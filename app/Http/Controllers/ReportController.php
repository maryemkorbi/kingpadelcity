<?php

namespace App\Http\Controllers;

use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * Use case "Consult the reports" — manager only. The figures come from
 * ReportService; this controller only chooses the period and the format.
 */
class ReportController extends Controller
{
    public function __construct(private readonly ReportService $reports)
    {
    }

    public function index(Request $request): View
    {
        [$from, $to] = $this->period($request);

        return view('reports.index', [
            'from' => $from,
            'to'   => $to,
            ...$this->reports->figures($from, $to),
        ]);
    }

    /** The same figures as the page, as a PDF carrying its period and generation date. */
    public function pdf(Request $request): Response
    {
        [$from, $to] = $this->period($request);

        $pdf = Pdf::loadView('reports.pdf', [
            'from'        => $from,
            'to'          => $to,
            'generatedAt' => now(),
            'generatedBy' => $request->user()->name,
            ...$this->reports->figures($from, $to),
        ])->setPaper('a4');

        $file = 'rapport-gestion-'.$from->format('Y-m-d').'-au-'.$to->format('Y-m-d').'.pdf';

        // ?inline=1 opens the report in the browser instead of downloading it.
        return $request->boolean('inline') ? $pdf->stream($file) : $pdf->download($file);
    }

    /** @return array{0: \Illuminate\Support\Carbon, 1: \Illuminate\Support\Carbon} */
    private function period(Request $request): array
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to'   => ['nullable', 'date'],
        ]);

        return $this->reports->period($request->input('from'), $request->input('to'));
    }
}
