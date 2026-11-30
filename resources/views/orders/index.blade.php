@extends('layouts.app', ['active' => 'orders'])
@section('title', 'Log & Antrean')

@section('content')
<div class="mobile-action-row">
    <button type="button" class="btn btn-primary btn-sm" data-open-sheet="filter-open">Filter &amp; Cari</button>
    <span class="muted small">{{ $from === $to ? $from : $from . ' s/d ' . $to }}</span>
</div>

<form class="card filters" method="get" action="{{ route('orders.index') }}">
    <div class="sheet-head mobile-only" style="width:100%">
        <b>Filter Transaksi</b>
        <button type="button" class="sheet-close" data-close-sheet="filter-open" aria-label="Tutup">&times;</button>
    </div>
    <label>Dari
        <input type="date" name="from" value="{{ $from }}">
    </label>
    <label>Sampai
        <input type="date" name="to" value="{{ $to }}">
    </label>
    <label>Tipe
        <select name="type">
            <option value="">Semua</option>
            @foreach (\App\Support\Format::typeLabels() as $k => $label)
                <option value="{{ $k }}" @selected($type === $k)>{{ $label }}</option>
            @endforeach
        </select>
    </label>
    <label>Status
        <select name="status">
            <option value="">Semua</option>
            @foreach (\App\Support\Format::statusLabels() as $k => $label)
                <option value="{{ $k }}" @selected($status === $k)>{{ $label }}</option>
            @endforeach
        </select>
    </label>
    <label class="grow">Cari
        <input name="s" type="search" value="{{ $search }}" placeholder="No. nota / nama / HP">
    </label>
    <button class="btn btn-primary" type="submit">Tampilkan</button>
</form>

<div class="summary-line">
    <span>
        <b>{{ $totalCount }}</b> transaksi
        @if ($totalCount > $orders->count())
            <span class="muted">· menampilkan {{ $orders->count() }} terbaru, persempit filter untuk melihat sisanya</span>
        @endif
    </span>
    <span>Total (tanpa batal): <b>{{ \App\Support\Format::rupiah($totalOmset) }}</b></span>
</div>

<div class="card table-wrap">
    <table class="table">
        <thead>
            <tr>
                <th>No. Nota</th>
                <th>Waktu</th>
                <th>Tipe</th>
                <th>Pelanggan</th>
                <th>Pesanan</th>
                <th class="num">Total</th>
                <th>Bayar</th>
                <th>Status</th>
                <th><span class="sr-only">Aksi</span></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($orders as $order)
                <tr class="{{ $order->status === \App\Models\Order::STATUS_BATAL ? 'is-void' : '' }}">
                    <td>
                        <b>{{ $order->code }}</b>
                        @if ($order->formattedQueue())
                            <span class="queue-pill">{{ $order->formattedQueue() }}</span>
                        @endif
                        <small class="muted d-block">{{ $order->cashier?->name ?? '-' }}</small>
                    </td>
                    <td>{{ $order->created_at->format('d/m H:i') }}</td>
                    <td>
                        <span class="tag tag-{{ $order->order_type }}">{{ $order->typeLabel() }}</span>
                        <small class="muted d-block">
                            @if ($order->order_type === 'delivery')
                                {{ rtrim(rtrim(number_format($order->distance_km, 2, ',', ''), '0'), ',') }} km ·
                                {{ $order->shipping_fee > 0 ? \App\Support\Format::rupiah($order->shipping_fee) : 'Gratis' }}
                            @elseif ($order->pickup_time)
                                Ambil {{ $order->pickup_time->format('H:i') }}
                            @else
                                Ambil langsung
                            @endif
                        </small>
                    </td>
                    <td>
                        {{ $order->customer_name ?: '-' }}
                        @if ($order->customer_phone)
                            <small class="muted d-block">{{ $order->customer_phone }}</small>
                        @endif
                    </td>
                    <td class="items-cell">
                        {{ $order->items->map(fn ($i) => $i->qty . '× ' . $i->menu_name)->implode(', ') }}
                    </td>
                    <td class="num"><b>{{ \App\Support\Format::rupiah($order->total) }}</b></td>
                    <td>{{ $order->paymentLabel() }}</td>
                    <td>
                        <form method="post" action="{{ route('orders.status', $order) }}" class="inline">
                            @csrf
                            @method('PATCH')
                            <select
                                name="status"
                                aria-label="Status {{ $order->code }}"
                                class="status status-{{ $order->status }}"
                                data-prev="{{ $order->status }}"
                                data-confirm-value="batal"
                                data-confirm-msg="Batalkan transaksi {{ $order->code }}? Omset tidak akan dihitung."
                            >
                                @foreach (\App\Support\Format::statusLabels() as $k => $v)
                                    <option value="{{ $k }}" @selected($order->status === $k)>{{ $v }}</option>
                                @endforeach
                            </select>
                        </form>
                    </td>
                    <td>
                        <a class="btn btn-ghost btn-sm" href="{{ route('receipt.show', $order) }}">Struk</a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="empty-row">Belum ada transaksi pada filter ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
