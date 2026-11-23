<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ReportService
{
    private const DAYS = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
    private const MONTHS = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];

    public function dailyReport(Carbon $date): array
    {
        $day = $date->copy()->startOfDay();
        $prev = $day->copy()->subDay();

        $cur = $this->dayStats($day);
        $old = $this->dayStats($prev);

        $pctOmset = $this->percentDelta($cur['omset'], $old['omset']);
        $pctTrx = $this->percentDelta($cur['count'], $old['count']);
        $avg = $cur['count'] > 0 ? (int) round($cur['omset'] / $cur['count']) : 0;

        $range = [$day->copy()->startOfDay(), $day->copy()->endOfDay()];

        $byTypeRows = Order::query()
            ->finalized()
            ->where('status', '!=', Order::STATUS_BATAL)
            ->whereBetween('created_at', $range)
            ->select('order_type', DB::raw('COUNT(*) as n'), DB::raw('COALESCE(SUM(total), 0) as t'))
            ->groupBy('order_type')
            ->get()
            ->keyBy('order_type');

        $byType = [];
        foreach ([Order::TYPE_TAKEAWAY, Order::TYPE_DELIVERY] as $typeKey) {
            $row = $byTypeRows->get($typeKey);
            $byType[$typeKey] = [
                'count' => (int) ($row->n ?? 0),
                'total' => (int) ($row->t ?? 0),
            ];
        }

        $byPayRows = Order::query()
            ->finalized()
            ->where('status', '!=', Order::STATUS_BATAL)
            ->whereBetween('created_at', $range)
            ->select('payment_method', DB::raw('COUNT(*) as n'), DB::raw('COALESCE(SUM(total), 0) as t'))
            ->groupBy('payment_method')
            ->get()
            ->keyBy('payment_method');

        $byPayment = [];
        foreach (['cash', 'qris', 'transfer'] as $payKey) {
            $row = $byPayRows->get($payKey);
            $byPayment[$payKey] = [
                'count' => (int) ($row->n ?? 0),
                'total' => (int) ($row->t ?? 0),
            ];
        }

        $topMenus = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.is_draft', false)
            ->where('orders.status', '!=', Order::STATUS_BATAL)
            ->whereBetween('orders.created_at', $range)
            ->select(
                'order_items.menu_name',
                DB::raw('SUM(order_items.qty) as total_qty'),
                DB::raw('SUM(order_items.subtotal) as total_revenue')
            )
            ->groupBy('order_items.menu_name')
            ->orderByDesc('total_qty')
            ->orderByDesc('total_revenue')
            ->limit(8)
            ->get();

        $orders = Order::query()
            ->finalized()
            ->with('cashier')
            ->whereBetween('created_at', $range)
            ->orderBy('created_at')
            ->get();

        $voidCount = $orders->where('status', Order::STATUS_BATAL)->count();

        $trend = [];
        for ($i = 6; $i >= 0; $i--) {
            $d = $day->copy()->subDays($i);
            $stats = $this->dayStats($d);
            $trend[] = [
                'date' => $d->format('Y-m-d'),
                'day_label' => self::DAYS[$d->dayOfWeek],
                'short_date' => $d->format('d/m'),
                'omset' => $stats['omset'],
                'is_selected' => $d->isSameDay($day),
            ];
        }

        $maxTrend = max(1, max(array_column($trend, 'omset')));
        $longDate = self::DAYS[$day->dayOfWeek] . ', ' . $day->day . ' ' . self::MONTHS[$day->month] . ' ' . $day->year;

        return [
            'date' => $day->format('Y-m-d'),
            'prev_date' => $prev->format('Y-m-d'),
            'next_date' => $day->copy()->addDay()->format('Y-m-d'),
            'long_date' => $longDate,
            'current' => $cur,
            'previous' => $old,
            'pct_omset' => $pctOmset,
            'pct_trx' => $pctTrx,
            'avg' => $avg,
            'void_count' => $voidCount,
            'by_type' => $byType,
            'by_payment' => $byPayment,
            'top_menus' => $topMenus,
            'orders' => $orders,
            'trend' => $trend,
            'max_trend' => $maxTrend,
        ];
    }

    public function dayStats(Carbon $day): array
    {
        $row = Order::query()
            ->finalized()
            ->where('status', '!=', Order::STATUS_BATAL)
            ->whereBetween('created_at', [$day->copy()->startOfDay(), $day->copy()->endOfDay()])
            ->selectRaw('COUNT(*) as n, COALESCE(SUM(total), 0) as omset, COALESCE(SUM(shipping_fee), 0) as ongkir')
            ->first();

        $omset = (int) ($row->omset ?? 0);
        $ongkir = (int) ($row->ongkir ?? 0);

        return [
            'count' => (int) ($row->n ?? 0),
            'omset' => $omset,
            'ongkir' => $ongkir,
            'net_omset' => $omset - $ongkir,
        ];
    }

    public function percentDelta(int $now, int $before): ?float
    {
        if ($before === 0) {
            return $now > 0 ? null : 0.0;
        }

        return round(($now - $before) / $before * 100, 1);
    }
}
