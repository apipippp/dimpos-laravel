<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Struk {{ $order->code }} · DimPOS</title>
    <link rel="icon" href="{{ asset('img/favicon.png') }}">
    <link rel="stylesheet" href="{{ asset('css/dimpos.css') }}?v={{ filemtime(public_path('css/dimpos.css')) }}">
    <style>
        @page { size: {{ $width }}mm auto; margin: 0; }
        .receipt { width: {{ $width === '80' ? '72mm' : '48mm' }}; font-size: {{ $width === '80' ? '12px' : '10.5px' }}; }
    </style>
</head>
<body class="receipt-page">
<div class="receipt-tools no-print">
    @if ($fromPos)
        <a class="btn btn-accent" href="{{ route('pos.index') }}">+ Transaksi baru</a>
    @elseif (\Illuminate\Support\Facades\Route::has('orders.index'))
        <a class="btn btn-ghost" href="{{ route('orders.index') }}">← Kembali ke Log</a>
    @else
        <a class="btn btn-ghost" href="{{ route('pos.index') }}">← Kembali ke Kasir</a>
    @endif

    <button class="btn btn-primary" type="button" onclick="window.print()">Cetak via Browser</button>

    <form method="post" action="{{ route('receipt.escpos', $order) }}" class="inline">
        @csrf
        <input type="hidden" name="w" value="{{ $width }}">
        <button class="btn btn-ghost" type="submit" title="Kirim langsung via ESC/POS">Cetak ESC/POS</button>
    </form>

    <a class="btn btn-ghost" href="{{ route('receipt.pdf', ['order' => $order->id, 'w' => $width]) }}">Unduh PDF</a>

    <span class="seg seg-sm" role="group" aria-label="Lebar kertas">
        <a href="{{ route('receipt.show', ['order' => $order->id, 'w' => '58', 'from' => $fromPos ? 'pos' : null]) }}" class="{{ $width === '58' ? 'active' : '' }}">58 mm</a>
        <a href="{{ route('receipt.show', ['order' => $order->id, 'w' => '80', 'from' => $fromPos ? 'pos' : null]) }}" class="{{ $width === '80' ? 'active' : '' }}">80 mm</a>
    </span>

    @if (session('success'))
        <div class="alert ok" role="status">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert err" role="alert">{{ session('error') }}</div>
    @endif

    <p class="muted small">Pilih printer thermal 58/80 mm di dialog print, atau atur driver ESC/POS di Pengaturan untuk cetak langsung.</p>
</div>

<div class="receipt">
    <div class="r-center">
        <img src="{{ asset('img/logo.png') }}" class="r-logo" alt="Logo">
        <div class="r-store">{{ $settings->get('store_name', 'Cemil.Land') }}</div>
        <div>{!! nl2br(e($settings->get('store_address'))) !!}</div>
        <div>
            {{ $settings->get('store_phone') }}
            @if ($settings->get('store_instagram'))
                · {{ $settings->get('store_instagram') }}
            @endif
        </div>
    </div>

    @if ($order->formattedQueue())
        <div class="r-hr"></div>
        <div class="r-center r-queue">ANTREAN {{ $order->formattedQueue() }}</div>
    @endif

    <div class="r-hr"></div>
    <div class="r-row"><span>No</span><span>{{ $order->code }}</span></div>
    <div class="r-row"><span>Waktu</span><span>{{ $order->created_at->format('d/m/Y H:i') }}</span></div>
    <div class="r-row"><span>Kasir</span><span>{{ $order->cashier?->name ?? '-' }}</span></div>
    <div class="r-row"><span>Tipe</span><span><b>{{ strtoupper($order->typeLabel()) }}</b></span></div>
    @if ($order->customer_name)
        <div class="r-row"><span>Nama</span><span>{{ $order->customer_name }}</span></div>
    @endif
    @if ($order->customer_phone)
        <div class="r-row"><span>HP</span><span>{{ $order->customer_phone }}</span></div>
    @endif
    @if ($order->pickup_time)
        <div class="r-row"><span>Ambil</span><span>{{ $order->pickup_time->format('d/m H:i') }}</span></div>
    @endif
    @if (! empty($order->address))
        <div class="r-addr">
            Kirim ke: {{ $order->address }}
            ({{ rtrim(rtrim(number_format((float) ($order->distance_km ?? 0), 2, ',', ''), '0'), ',') }} km)
        </div>
    @endif

    <div class="r-hr"></div>
    @foreach ($order->items as $item)
        <div class="r-item">{{ $item->menu_name }}</div>
        <div class="r-row">
            <span>{{ $item->qty }} x {{ number_format($item->price, 0, ',', '.') }}</span>
            <span>{{ number_format($item->subtotal, 0, ',', '.') }}</span>
        </div>
    @endforeach

    <div class="r-hr"></div>
    <div class="r-row"><span>Subtotal</span><span>{{ number_format($order->subtotal, 0, ',', '.') }}</span></div>
    @if ($order->order_type === 'delivery')
        <div class="r-row">
            <span>Ongkir</span>
            <span>{{ ($order->shipping_fee ?? 0) > 0 ? number_format($order->shipping_fee, 0, ',', '.') : 'GRATIS' }}</span>
        </div>
    @endif
    <div class="r-row r-total"><span>TOTAL</span><span>{{ \App\Support\Format::rupiah($order->total) }}</span></div>
    <div class="r-row"><span>{{ $order->paymentLabel() }}</span><span>{{ number_format($order->paid_amount, 0, ',', '.') }}</span></div>
    @if ($order->payment_method === 'cash')
        <div class="r-row"><span>Kembali</span><span>{{ number_format($order->change_amount, 0, ',', '.') }}</span></div>
    @endif

    @if ($order->note)
        <div class="r-hr"></div>
        <div>Catatan: {{ $order->note }}</div>
    @endif

    @if ($order->status === \App\Models\Order::STATUS_BATAL)
        <div class="r-center r-void">*** DIBATALKAN ***</div>
    @endif

    <div class="r-hr"></div>
    <div class="r-center">
        {!! nl2br(e($settings->get('receipt_footer'))) !!}<br>
        <i>{{ $settings->get('store_tagline') }}</i>
    </div>
    <div class="r-center r-small">DimPOS · Order Fast, Close Smart</div>
</div>

@if ($autoPrint)
<script>
window.addEventListener('load', function () {
    setTimeout(function () { window.print(); }, 300);
});
</script>
@endif
</body>
</html>
