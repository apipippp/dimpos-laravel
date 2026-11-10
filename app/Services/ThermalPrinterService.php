<?php

namespace App\Services;

use App\Models\Order;
use App\Support\Format;
use Mike42\Escpos\PrintConnectors\DummyPrintConnector;
use Mike42\Escpos\PrintConnectors\NetworkPrintConnector;
use Mike42\Escpos\PrintConnectors\PrintConnector;
use Mike42\Escpos\PrintConnectors\WindowsPrintConnector;
use Mike42\Escpos\Printer;
use RuntimeException;
use Throwable;

class ThermalPrinterService
{
    public function __construct(private readonly SettingService $settings) {}

    /**
     * Build raw ESC/POS command payload for 58mm (32 cols) or 80mm (42 cols).
     */
    public function buildEscPosBytes(Order $order, ?string $width = null): string
    {
        $connector = new DummyPrintConnector();
        try {
            $this->writeReceiptToConnector($connector, $order, $width);

            return $connector->getData();
        } finally {
            $connector->finalize();
        }
    }

    /**
     * Send receipt directly to configured physical ESC/POS thermal printer.
     */
    public function printDirect(Order $order, ?string $width = null): void
    {
        $driver = $this->settings->get('printer_driver', 'browser');
        $target = trim($this->settings->get('printer_target', ''));

        if ($driver === 'browser') {
            throw new RuntimeException(
                'Mode printer saat ini diset ke "Browser Print". Untuk cetak langsung ESC/POS, ubah driver printer ke Windows/Network di Pengaturan.'
            );
        }

        if ($target === '') {
            throw new RuntimeException('Nama/alamat printer ESC/POS belum diisi di Pengaturan.');
        }

        $connector = $this->createConnector($driver, $target);
        try {
            $this->writeReceiptToConnector($connector, $order, $width);
        } catch (Throwable $e) {
            throw new RuntimeException('Gagal mengirim perintah cetak ESC/POS: ' . $e->getMessage(), 0, $e);
        } finally {
            $connector->finalize();
        }
    }

    private function createConnector(string $driver, string $target): PrintConnector
    {
        if ($driver === 'windows') {
            return new WindowsPrintConnector($target);
        }

        if ($driver === 'network') {
            [$host, $port] = array_pad(explode(':', $target, 2), 2, '9100');

            return new NetworkPrintConnector($host, (int) $port, 5);
        }

        throw new RuntimeException("Driver printer '{$driver}' tidak didukung.");
    }

    private function writeReceiptToConnector(PrintConnector $connector, Order $order, ?string $width): void
    {
        $order->loadMissing(['items', 'cashier']);
        $paperWidth = in_array($width, ['58', '80'], true)
            ? $width
            : $this->settings->get('receipt_width', '58');
        $cols = $paperWidth === '80' ? 42 : 32;
        $hr = str_repeat('-', $cols) . "\n";

        $printer = new Printer($connector);
        try {
            $printer->initialize();
            $printer->setJustification(Printer::JUSTIFY_CENTER);
            $printer->setEmphasis(true);
            $printer->text($this->settings->get('store_name', 'Cemil.Land') . "\n");
            $printer->setEmphasis(false);

            $address = trim($this->settings->get('store_address'));
            if ($address !== '') {
                $printer->text($address . "\n");
            }

            $contact = trim(implode(' · ', array_filter([
                $this->settings->get('store_phone'),
                $this->settings->get('store_instagram'),
            ])));
            if ($contact !== '') {
                $printer->text($contact . "\n");
            }

            if ($order->formattedQueue()) {
                $printer->text($hr);
                $printer->setEmphasis(true);
                $printer->setTextSize(2, 1);
                $printer->text('ANTREAN ' . $order->formattedQueue() . "\n");
                $printer->setTextSize(1, 1);
                $printer->setEmphasis(false);
            }

            $printer->setJustification(Printer::JUSTIFY_LEFT);
            $printer->text($hr);
            $printer->text($this->lr('No', $order->code, $cols));
            $printer->text($this->lr('Waktu', $order->created_at?->format('d/m/Y H:i') ?? now()->format('d/m/Y H:i'), $cols));
            $printer->text($this->lr('Kasir', $order->cashier?->name ?? '-', $cols));
            $printer->text($this->lr('Tipe', strtoupper($order->typeLabel()), $cols));

            if ($order->customer_name) {
                $printer->text($this->lr('Nama', $order->customer_name, $cols));
            }
            if ($order->customer_phone) {
                $printer->text($this->lr('HP', $order->customer_phone, $cols));
            }
            if ($order->pickup_time) {
                $printer->text($this->lr('Ambil', $order->pickup_time->format('d/m H:i'), $cols));
            }
            if (! empty($order->address)) {
                $km = rtrim(rtrim(number_format((float) ($order->distance_km ?? 0), 2, ',', ''), '0'), ',');
                $printer->text("Kirim ke: {$order->address} ({$km} km)\n");
            }

            $printer->text($hr);
            foreach ($order->items as $item) {
                $printer->setEmphasis(true);
                $printer->text($item->menu_name . "\n");
                $printer->setEmphasis(false);
                $left = $item->qty . ' x ' . number_format($item->price, 0, ',', '.');
                $right = number_format($item->subtotal, 0, ',', '.');
                $printer->text($this->lr($left, $right, $cols));
            }

            $printer->text($hr);
            $printer->text($this->lr('Subtotal', number_format($order->subtotal, 0, ',', '.'), $cols));
            if ($order->order_type === 'delivery') {
                $fee = (int) ($order->shipping_fee ?? 0);
                $printer->text($this->lr('Ongkir', $fee > 0 ? number_format($fee, 0, ',', '.') : 'GRATIS', $cols));
            }

            $printer->setEmphasis(true);
            $printer->text($this->lr('TOTAL', Format::rupiah($order->total), $cols));
            $printer->setEmphasis(false);
            $printer->text($this->lr($order->paymentLabel(), number_format($order->paid_amount, 0, ',', '.'), $cols));

            if ($order->payment_method === 'cash') {
                $printer->text($this->lr('Kembali', number_format($order->change_amount, 0, ',', '.'), $cols));
            }

            if ($order->note) {
                $printer->text($hr);
                $printer->text('Catatan: ' . $order->note . "\n");
            }

            if ($order->status === Order::STATUS_BATAL) {
                $printer->setJustification(Printer::JUSTIFY_CENTER);
                $printer->setEmphasis(true);
                $printer->text("*** DIBATALKAN ***\n");
                $printer->setEmphasis(false);
            }

            $printer->setJustification(Printer::JUSTIFY_CENTER);
            $printer->text($hr);
            $footer = trim($this->settings->get('receipt_footer'));
            if ($footer !== '') {
                $printer->text($footer . "\n");
            }
            $printer->text("DimPOS · Order Fast, Close Smart\n");
            $printer->feed(3);
            $printer->cut();
        } finally {
            $printer->close();
        }
    }

    private function lr(string $left, string $right, int $cols): string
    {
        $space = max(1, $cols - mb_strlen($left) - mb_strlen($right));

        return $left . str_repeat(' ', $space) . $right . "\n";
    }
}
