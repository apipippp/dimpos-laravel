<?php

namespace App\Http\Controllers;

use App\Services\ReportService;
use App\Services\SettingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request, ReportService $reports): View
    {
        $date = $this->resolveDate($request->query('date'));

        return view('reports.index', [
            'report' => $reports->dailyReport($date),
        ]);
    }

    public function exportPdf(Request $request, ReportService $reports, SettingService $settings): Response
    {
        $date = $this->resolveDate($request->query('date'));
        $data = $reports->dailyReport($date);

        $pdf = Pdf::loadView('reports.pdf', [
            'report' => $data,
            'settings' => $settings,
            'printedBy' => $request->user()?->name ?? 'Kasir',
            'printedAt' => now()->format('d/m/Y H:i'),
        ])->setPaper('a4', 'portrait');

        return $pdf->download("Laporan_DimPOS_{$data['date']}.pdf");
    }

    private function resolveDate(mixed $value): Carbon
    {
        if (! is_string($value) || trim($value) === '') {
            return today();
        }

        try {
            return Carbon::parse($value);
        } catch (\Throwable) {
            return today();
        }
    }
}
