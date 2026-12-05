<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Harian {{ $report['date'] }} · DimPOS</title>
    <style>
        @page { margin: 16mm 14mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #23255E; margin: 0; }
        .header { border-bottom: 3px solid #23255E; padding-bottom: 10px; margin-bottom: 14px; }
        .header h1 { margin: 0; font-size: 18px; color: #23255E; }
        .header p { margin: 3px 0 0; color: #666; font-size: 10px; }
        .kpi-table { width: 100%; border-collapse: separate; border-spacing: 6px; margin: 0 -6px 14px; }
        .kpi-box { background: #FBF5F1; border: 1px solid #EBDCD2; border-radius: 6px; padding: 10px; width: 25%; vertical-align: top; }
        .kpi-main { background: #23255E; color: #fff; border-color: #23255E; }
        .kpi-label { font-size: 9px; text-transform: uppercase; letter-spacing: .5px; color: #766D7D; font-weight: bold; }
        .kpi-main .kpi-label, .kpi-main .kpi-sub { color: #F1DDD2; }
        .kpi-val { font-size: 15px; font-weight: bold; margin: 4px 0; }
        .kpi-main .kpi-val { color: #F79953; }
        .kpi-sub { font-size: 9px; color: #666; }
        h3 { font-size: 12px; margin: 12px 0 6px; color: #23255E; border-left: 3px solid #F79953; padding-left: 6px; }
        table.data { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        table.data th { background: #F8ECE4; text-align: left; padding: 6px 8px; font-size: 9.5px; text-transform: uppercase; border-bottom: 1.5px solid #23255E; }
        table.data td { padding: 5px 8px; border-bottom: 1px solid #EBDCD2; }
        table.data tfoot td { border-top: 1.5px solid #23255E; border-bottom: 0; font-weight: bold; }
        .num { text-align: right; }
        .void td { color: #999; text-decoration: line-through; }
        .two-col { width: 100%; border-collapse: collapse; }
        .two-col > tbody > tr > td { width: 50%; vertical-align: top; padding-right: 8px; }
        .two-col > tbody > tr > td:last-child { padding-right: 0; padding-left: 8px; }
        .footer { margin-top: 16px; border-top: 1px dashed #ccc; padding-top: 6px; font-size: 9px; color: #777; text-align: center; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Laporan Penjualan Harian — {{ $settings->get('store_name', 'Cemil.Land') }}</h1>
        <p>
            Tanggal Laporan: <b>{{ $report['long_date'] }}</b> ·
            Dicetak: {{ $printedAt }} oleh {{ $printedBy }} ·
            {{ $settings->get('store_address') }}
        </p>
    </div>

    <table class="kpi-table">
        <tr>
            <td class="kpi-box kpi-main">
                <div class="kpi-label">Omset Harian</div>
                <div class="kpi-val">{{ \App\Support\Format::rupiah($report['current']['omset']) }}</div>
                <div class="kpi-sub">
                    Kemarin: {{ \App\Support\Format::rupiah($report['previous']['omset']) }}
                    @if ($report['pct_omset'] === null)
                        (Baru)
                    @else
                        ({{ $report['pct_omset'] >= 0 ? '+' : '' }}{{ str_replace('.', ',', (string) $report['pct_omset']) }}%)
                    @endif
                </div>
            </td>
            <td class="kpi-box">
                <div class="kpi-label">Jumlah Transaksi</div>
                <div class="kpi-val">{{ $report['current']['count'] }}</div>
                <div class="kpi-sub">Kemarin: {{ $report['previous']['count'] }} · Batal: {{ $report['void_count'] }}</div>
            </td>
            <td class="kpi-box">
                <div class="kpi-label">Rata-rata / Trx</div>
                <div class="kpi-val">{{ \App\Support\Format::rupiah($report['avg']) }}</div>
                <div class="kpi-sub">Per transaksi selesai/aktif</div>
            </td>
            <td class="kpi-box">
                <div class="kpi-label">Ongkir Terkumpul</div>
                <div class="kpi-val">{{ \App\Support\Format::rupiah($report['current']['ongkir']) }}</div>
                <div class="kpi-sub">Bersih ongkir: {{ \App\Support\Format::rupiah($report['current']['net_omset']) }}</div>
            </td>
        </tr>
    </table>

    <table class="two-col">
        <tbody>
            <tr>
                <td>
                    <h3>Rekap Per Tipe Pesanan</h3>
                    <table class="data">
                        <thead><tr><th>Tipe</th><th class="num">Trx</th><th class="num">Omset</th></tr></thead>
                        <tbody>
                            @foreach (\App\Support\Format::typeLabels() as $k => $label)
                                <tr>
                                    <td>{{ $label }}</td>
                                    <td class="num">{{ $report['by_type'][$k]['count'] ?? 0 }}</td>
                                    <td class="num">{{ \App\Support\Format::rupiah($report['by_type'][$k]['total'] ?? 0) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </td>
                <td>
                    <h3>Rekap Per Metode Bayar</h3>
                    <table class="data">
                        <thead><tr><th>Metode</th><th class="num">Trx</th><th class="num">Nominal</th></tr></thead>
                        <tbody>
                            @foreach (\App\Support\Format::paymentLabels() as $k => $label)
                                <tr>
                                    <td>{{ $label }}</td>
                                    <td class="num">{{ $report['by_payment'][$k]['count'] ?? 0 }}</td>
                                    <td class="num">{{ \App\Support\Format::rupiah($report['by_payment'][$k]['total'] ?? 0) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </td>
            </tr>
        </tbody>
    </table>

    @if ($report['top_menus']->isNotEmpty())
        <h3>Menu Terlaris</h3>
        <table class="data">
            <thead>
                <tr><th>#</th><th>Menu</th><th class="num">Qty Terjual</th><th class="num">Total Penjualan</th></tr>
            </thead>
            <tbody>
                @foreach ($report['top_menus'] as $idx => $item)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td>{{ $item->menu_name }}</td>
                        <td class="num">{{ (int) $item->total_qty }} porsi</td>
                        <td class="num">{{ \App\Support\Format::rupiah((int) $item->total_revenue) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <h3>Rincian Transaksi</h3>
    <table class="data">
        <thead>
            <tr>
                <th>Jam</th>
                <th>No. Nota</th>
                <th>Tipe</th>
                <th>Pelanggan</th>
                <th>Bayar</th>
                <th>Status</th>
                <th class="num">Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($report['orders'] as $order)
                <tr class="{{ $order->status === \App\Models\Order::STATUS_BATAL ? 'void' : '' }}">
                    <td>{{ $order->created_at->format('H:i') }}</td>
                    <td>{{ $order->code }}</td>
                    <td>{{ $order->typeLabel() }}</td>
                    <td>{{ $order->customer_name ?: '-' }}</td>
                    <td>{{ $order->paymentLabel() }}</td>
                    <td>{{ $order->statusLabel() }}</td>
                    <td class="num">{{ \App\Support\Format::rupiah($order->total) }}</td>
                </tr>
            @empty
                <tr><td colspan="7" style="text-align:center;color:#777">Tidak ada transaksi pada tanggal ini.</td></tr>
            @endforelse
        </tbody>
        @if ($report['orders']->isNotEmpty())
            <tfoot>
                <tr>
                    <td colspan="6">Total Omset (tanpa transaksi batal)</td>
                    <td class="num">{{ \App\Support\Format::rupiah($report['current']['omset']) }}</td>
                </tr>
            </tfoot>
        @endif
    </table>

    <div class="footer">
        DimPOS — Sistem POS Dimsum Store · Order Fast, Close Smart · Dokumen resmi dihasilkan otomatis oleh Laravel DomPDF
    </div>
</body>
</html>
