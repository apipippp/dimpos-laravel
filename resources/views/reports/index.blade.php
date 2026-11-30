@extends('layouts.app', ['active' => 'reports'])
@section('title', 'Laporan Harian')

@section('content')
@php
    $deltaBadge = function (?float $pct): string {
        if ($pct === null) {
            return '<span class="delta up">baru (kemarin 0)</span>';
        }
        $cls = $pct > 0 ? 'up' : ($pct < 0 ? 'down' : 'flat');
        $arrow = $pct > 0 ? '▲' : ($pct < 0 ? '▼' : '•');
        $num = str_replace('.', ',', (string) abs($pct));

        return "<span class=\"delta {$cls}\">{$arrow} {$num}% vs kemarin</span>";
    };
@endphp

<form class="report-bar no-print" method="get" action="{{ route('reports.index') }}">
    <a class="btn btn-ghost btn-sm" href="{{ route('reports.index', ['date' => $report['prev_date']]) }}" aria-label="Hari sebelumnya" title="Hari sebelumnya">‹</a>
    <input type="date" name="date" value="{{ $report['date'] }}" aria-label="Tanggal laporan" onchange="this.form.submit()">
    <a class="btn btn-ghost btn-sm" href="{{ route('reports.index', ['date' => $report['next_date']]) }}" aria-label="Hari berikutnya" title="Hari berikutnya">›</a>
    <a class="btn btn-ghost btn-sm" href="{{ route('reports.index', ['date' => now()->format('Y-m-d')]) }}">Hari ini</a>
    <span class="grow"></span>
    <a class="btn btn-accent" href="{{ route('reports.pdf', ['date' => $report['date']]) }}">Ekspor PDF</a>
    <button type="button" class="btn btn-primary" onclick="window.print()">Cetak via Browser</button>
</form>

<div class="print-head">
    <img src="{{ asset('img/logo.png') }}" alt="">
    <div>
        <h2>Laporan Harian {{ $settings->get('store_name', 'Cemil.Land') }}</h2>
        <p>{{ $report['long_date'] }} · dicetak {{ now()->format('d/m/Y H:i') }} oleh {{ auth()->user()->name }}</p>
    </div>
</div>

<div class="stats">
    <div class="stat stat-main">
        <small>Omset</small>
        <b>{{ \App\Support\Format::rupiah($report['current']['omset']) }}</b>
        {!! $deltaBadge($report['pct_omset']) !!}
        <em>Kemarin: {{ \App\Support\Format::rupiah($report['previous']['omset']) }}</em>
    </div>
    <div class="stat">
        <small>Jumlah Transaksi</small>
        <b>{{ $report['current']['count'] }}</b>
        {!! $deltaBadge($report['pct_trx']) !!}
        <em>Kemarin: {{ $report['previous']['count'] }} · Batal: {{ $report['void_count'] }}</em>
    </div>
    <div class="stat">
        <small>Rata-rata / Transaksi</small>
        <b>{{ \App\Support\Format::rupiah($report['avg']) }}</b>
        <em>Omset ÷ {{ $report['current']['count'] }} transaksi</em>
    </div>
    <div class="stat">
        <small>Ongkir Terkumpul</small>
        <b>{{ \App\Support\Format::rupiah($report['current']['ongkir']) }}</b>
        <em>Omset bersih ongkir: {{ \App\Support\Format::rupiah($report['current']['net_omset']) }}</em>
    </div>
</div>

<div class="grid2">
    <div class="card">
        <h3>Tren Omset 7 Hari</h3>
        @if (collect($report['trend'])->sum('omset') <= 0)
            <p class="muted chart-empty">Belum ada omset dalam 7 hari sampai tanggal ini.</p>
        @else
        <div class="bars" role="img" aria-label="Grafik omset 7 hari">
            @foreach ($report['trend'] as $t)
                <div class="bar{{ $t['is_selected'] ? ' on' : '' }}">
                    <span class="val">{{ $t['omset'] > 0 ? number_format($t['omset'] / 1000, 0, ',', '.') . 'k' : '0' }}</span>
                    <i style="height:{{ max(2, (int) round($t['omset'] / $report['max_trend'] * 100)) }}%"></i>
                    <small>{{ $t['day_label'] }}<br>{{ $t['short_date'] }}</small>
                </div>
            @endforeach
        </div>
        @endif
    </div>

    <div class="card">
        <h3>Menu Terlaris</h3>
        @if ($report['top_menus']->isNotEmpty())
            @php $maxQ = max(1, (int) $report['top_menus']->max('total_qty')); @endphp
            <div class="toplist">
                @foreach ($report['top_menus'] as $idx => $item)
                    <div class="top">
                        <span class="rank">{{ $idx + 1 }}</span>
                        <div class="grow">
                            <b>{{ $item->menu_name }}</b>
                            <div class="meter"><i style="width:{{ (int) round($item->total_qty / $maxQ * 100) }}%"></i></div>
                        </div>
                        <span class="num">
                            <b>{{ (int) $item->total_qty }}</b> porsi
                            <small class="d-block muted">{{ \App\Support\Format::rupiah((int) $item->total_revenue) }}</small>
                        </span>
                    </div>
                @endforeach
            </div>
        @else
            <p class="muted">Belum ada penjualan pada tanggal ini.</p>
        @endif
    </div>
</div>

<div class="grid2">
    <div class="card">
        <h3>Per Tipe Pesanan</h3>
        <table class="table compact">
            <thead>
                <tr><th>Tipe</th><th class="num">Trx</th><th class="num">Omset</th></tr>
            </thead>
            <tbody>
                @foreach (\App\Support\Format::typeLabels() as $k => $label)
                    <tr>
                        <td><span class="tag tag-{{ $k }}">{{ $label }}</span></td>
                        <td class="num">{{ $report['by_type'][$k]['count'] ?? 0 }}</td>
                        <td class="num">{{ \App\Support\Format::rupiah($report['by_type'][$k]['total'] ?? 0) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="card">
        <h3>Per Metode Bayar</h3>
        <table class="table compact">
            <thead>
                <tr><th>Metode</th><th class="num">Trx</th><th class="num">Nominal</th></tr>
            </thead>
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
    </div>
</div>

<div class="card table-wrap">
    <h3>Rincian Transaksi ({{ $report['long_date'] }})</h3>
    <table class="table compact">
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
                <tr class="{{ $order->status === \App\Models\Order::STATUS_BATAL ? 'is-void' : '' }}">
                    <td>{{ $order->created_at->format('H:i') }}</td>
                    <td>{{ $order->code }}</td>
                    <td>{{ $order->typeLabel() }}</td>
                    <td>{{ $order->customer_name ?: '-' }}</td>
                    <td>{{ $order->paymentLabel() }}</td>
                    <td>{{ $order->statusLabel() }}</td>
                    <td class="num">{{ \App\Support\Format::rupiah($order->total) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="empty-row">Tidak ada transaksi pada tanggal ini.</td>
                </tr>
            @endforelse
        </tbody>
        @if ($report['orders']->isNotEmpty())
            <tfoot>
                <tr>
                    <td colspan="6">Total omset (tanpa transaksi batal)</td>
                    <td class="num"><b>{{ \App\Support\Format::rupiah($report['current']['omset']) }}</b></td>
                </tr>
            </tfoot>
        @endif
    </table>
</div>
@endsection
