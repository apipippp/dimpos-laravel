<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\SettingService;
use App\Services\ThermalPrinterService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use RuntimeException;

class ReceiptController extends Controller
{
    public function show(Request $request, Order $order, SettingService $settings): View
    {
        $order->load(['items', 'cashier']);

        $width = in_array($request->query('w'), ['58', '80'], true)
            ? (string) $request->query('w')
            : $settings->get('receipt_width', '58');

        return view('receipt.show', [
            'order' => $order,
            'width' => $width,
            'fromPos' => $request->query('from') === 'pos',
            'autoPrint' => (bool) $request->query('print'),
        ]);
    }

    public function printEscPos(Request $request, Order $order, ThermalPrinterService $printer): RedirectResponse
    {
        $width = in_array($request->input('w'), ['58', '80'], true) ? (string) $request->input('w') : null;

        try {
            $printer->printDirect($order, $width);

            return back()->with('success', "Struk {$order->code} berhasil dikirim ke printer thermal ESC/POS.");
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function pdf(Request $request, Order $order, SettingService $settings): Response
    {
        $order->load(['items', 'cashier']);

        $width = in_array($request->query('w'), ['58', '80'], true)
            ? (string) $request->query('w')
            : $settings->get('receipt_width', '58');

        // Thermal paper points (1 mm = 2.83465 pt)
        $paperWidthPt = $width === '80' ? 226.77 : 164.41;

        $pdf = Pdf::loadView('receipt.pdf', [
            'order' => $order,
            'width' => $width,
            'settings' => $settings,
        ])->setPaper([0, 0, $paperWidthPt, 620], 'portrait');

        return $pdf->download("Struk_{$order->code}.pdf");
    }
}
