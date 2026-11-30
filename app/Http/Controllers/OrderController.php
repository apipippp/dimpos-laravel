<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateOrderStatusRequest;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $from = $this->parseDate($request->query('from'), today());
        $to = $this->parseDate($request->query('to'), $from);
        if ($from->gt($to)) {
            [$from, $to] = [$to, $from];
        }
        $type = (string) $request->query('type', '');
        $status = (string) $request->query('status', '');
        $search = trim((string) $request->query('s', ''));

        $query = Order::query()
            ->finalized()
            ->with(['items', 'cashier'])
            ->whereBetween('created_at', [
                $from->copy()->startOfDay(),
                $to->copy()->endOfDay(),
            ]);

        if (in_array($type, [Order::TYPE_TAKEAWAY, Order::TYPE_DELIVERY], true)) {
            $query->where('order_type', $type);
        }

        if (in_array($status, [
            Order::STATUS_BARU,
            Order::STATUS_DIPROSES,
            Order::STATUS_SIAP,
            Order::STATUS_SELESAI,
            Order::STATUS_BATAL,
        ], true)) {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('customer_phone', 'like', "%{$search}%");
            });
        }

        // Hitung total dari seluruh hasil filter, bukan dari 500 baris yang ditampilkan.
        $totalCount = (clone $query)->count();
        $totalOmset = (int) (clone $query)->where('status', '!=', Order::STATUS_BATAL)->sum('total');
        $orders = $query->orderByDesc('created_at')->limit(500)->get();

        return view('orders.index', [
            'orders' => $orders,
            'totalCount' => $totalCount,
            'totalOmset' => $totalOmset,
            'from' => $from->format('Y-m-d'),
            'to' => $to->format('Y-m-d'),
            'type' => $type,
            'status' => $status,
            'search' => $search,
        ]);
    }

    public function updateStatus(
        UpdateOrderStatusRequest $request,
        Order $order,
        OrderService $orderService
    ): RedirectResponse {
        $orderService->updateStatus($order, $request->validated('status'));

        return back()->with('success', "Status pesanan {$order->code} diperbarui.");
    }

    private function parseDate(mixed $value, Carbon $fallback): Carbon
    {
        if (! is_string($value) || trim($value) === '') {
            return $fallback->copy();
        }

        try {
            return Carbon::parse($value);
        } catch (\Throwable) {
            return $fallback->copy();
        }
    }
}
