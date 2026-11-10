<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Struk {{ $order->code }}</title>
    <style>
        @page { margin: 4mm; }
        body { font-family: 'Courier New', monospace; font-size: {{ $width === '80' ? '10px' : '9px' }}; color: #000; margin: 0; line-height: 1.35; }
        .center { text-align: center; }
        .bold { font-weight: bold; }
        .store { font-size: 13px; font-weight: bold; }
        .queue { font-size: 13px; font-weight: bold; margin: 4px 0; }
        .hr { border-top: 1px dashed #000; margin: 5px 0; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 1px 0; vertical-align: top; }
        .right { text-align: right; }
        .total td { font-weight: bold; font-size: 11px; padding-top: 3px; }
    </style>
</head>
<body>
    <div class="center">
        <div class="store">{{ $settings->get('store_name', 'Cemil.Land') }}</div>
        <div>{{ $settings->get('store_address') }}</div>
        <div>{{ $settings->get('store_phone') }} {{ $settings->get('store_instagram') }}</div>
    </div>

    @if ($order->formattedQueue())
        <div class="hr"></div>
        <div class="center queue">ANTREAN {{ $order->formattedQueue() }}</div>
    @endif

    <div class="hr"></div>
    <table>
        <tr><td>No</td><td class="right">{{ $order->code }}</td></tr>
        <tr><td>Waktu</td><td class="right">{{ $order->created_at->format('d/m/Y H:i') }}</td></tr>
        <tr><td>Kasir</td><td class="right">{{ $order->cashier?->name ?? '-' }}</td></tr>
        <tr><td>Tipe</td><td class="right bold">{{ strtoupper($order->typeLabel()) }}</td></tr>
        @if ($order->customer_name)
            <tr><td>Nama</td><td class="right">{{ $order->customer_name }}</td></tr>
        @endif
        @if ($order->customer_phone)
            <tr><td>HP</td><td class="right">{{ $order->customer_phone }}</td></tr>
        @endif
        @if ($order->pickup_time)
            <tr><td>Ambil</td><td class="right">{{ $order->pickup_time->format('d/m H:i') }}</td></tr>
        @endif
    </table>
    @if (! empty($order->address))
        <div style="margin-top:3px">Kirim ke: {{ $order->address }} ({{ rtrim(rtrim(number_format((float) ($order->distance_km ?? 0), 2, ',', ''), '0'), ',') }} km)</div>
    @endif

    <div class="hr"></div>
    @foreach ($order->items as $item)
        <div class="bold">{{ $item->menu_name }}</div>
        <table>
            <tr>
                <td>{{ $item->qty }} x {{ number_format($item->price, 0, ',', '.') }}</td>
                <td class="right">{{ number_format($item->subtotal, 0, ',', '.') }}</td>
            </tr>
        </table>
    @endforeach

    <div class="hr"></div>
    <table>
        <tr><td>Subtotal</td><td class="right">{{ number_format($order->subtotal, 0, ',', '.') }}</td></tr>
        @if ($order->order_type === 'delivery')
            <tr><td>Ongkir</td><td class="right">{{ ($order->shipping_fee ?? 0) > 0 ? number_format($order->shipping_fee, 0, ',', '.') : 'GRATIS' }}</td></tr>
        @endif
        <tr class="total"><td>TOTAL</td><td class="right">{{ \App\Support\Format::rupiah($order->total) }}</td></tr>
        <tr><td>{{ $order->paymentLabel() }}</td><td class="right">{{ number_format($order->paid_amount, 0, ',', '.') }}</td></tr>
        @if ($order->payment_method === 'cash')
            <tr><td>Kembali</td><td class="right">{{ number_format($order->change_amount, 0, ',', '.') }}</td></tr>
        @endif
    </table>

    @if ($order->note)
        <div class="hr"></div>
        <div>Catatan: {{ $order->note }}</div>
    @endif

    <div class="hr"></div>
    <div class="center">
        <div>{{ $settings->get('receipt_footer') }}</div>
        <div><i>{{ $settings->get('store_tagline') }}</i></div>
        <div style="margin-top:4px;font-size:8px">DimPOS · Order Fast, Close Smart</div>
    </div>
</body>
</html>
