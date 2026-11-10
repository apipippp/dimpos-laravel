<?php

namespace App\Services;

use App\Models\Menu;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function createTakeawayOrder(User $cashier, array $data): Order
    {
        $mergedItems = $this->mergeItems($data['items'] ?? []);

        if ($mergedItems === []) {
            throw ValidationException::withMessages([
                'items' => 'Keranjang pesanan masih kosong.',
            ]);
        }

        return DB::transaction(function () use ($cashier, $data, $mergedItems): Order {
            [$lineItems, $subtotal] = $this->resolveMenusAndSubtotal($mergedItems);
            $total = $subtotal;

            $paidAmount = (int) ($data['paid_amount'] ?? 0);
            if ($paidAmount < $total) {
                throw ValidationException::withMessages([
                    'paid_amount' => 'Uang yang diterima kurang dari total pembayaran.',
                ]);
            }

            $pickupTime = ! empty($data['pickup_time'])
                ? Carbon::parse($data['pickup_time'])
                : null;

            $order = Order::create([
                'code' => $this->generateOrderCode(),
                'queue_number' => $this->nextDailyQueueNumber(),
                'order_type' => Order::TYPE_TAKEAWAY,
                'customer_name' => $this->cleanText($data['customer_name'] ?? null, 100),
                'customer_phone' => $this->cleanText($data['customer_phone'] ?? null, 30),
                'pickup_time' => $pickupTime,
                'subtotal' => $subtotal,
                'total' => $total,
                'payment_method' => 'cash',
                'paid_amount' => $paidAmount,
                'change_amount' => $paidAmount - $total,
                'status' => Order::STATUS_BARU,
                'note' => $this->cleanText($data['note'] ?? null, 255),
                'user_id' => $cashier->id,
            ]);

            $order->items()->createMany($lineItems);

            return $order->load(['items', 'cashier']);
        }, 5);
    }

    /**
     * @param array<int, array{id:int, qty:int}> $rawItems
     * @return array<int, int> map of menu_id => total_qty
     */
    protected function mergeItems(array $rawItems): array
    {
        $merged = [];
        foreach ($rawItems as $item) {
            $id = (int) ($item['id'] ?? 0);
            $qty = (int) ($item['qty'] ?? 0);
            if ($id <= 0 || $qty <= 0) {
                continue;
            }
            $merged[$id] = ($merged[$id] ?? 0) + $qty;
        }

        return $merged;
    }

    /**
     * @param array<int, int> $mergedItems
     * @return array{0: array<int, array<string, mixed>>, 1: int}
     */
    protected function resolveMenusAndSubtotal(array $mergedItems): array
    {
        $menus = Menu::query()
            ->whereIn('id', array_keys($mergedItems))
            ->get()
            ->keyBy('id');

        $lineItems = [];
        $subtotal = 0;

        foreach ($mergedItems as $menuId => $qty) {
            $menu = $menus->get($menuId);
            if (! $menu) {
                throw ValidationException::withMessages([
                    'items' => 'Menu yang dipilih tidak ditemukan.',
                ]);
            }
            if (! $menu->is_available) {
                throw ValidationException::withMessages([
                    'items' => "Menu \"{$menu->name}\" sedang habis.",
                ]);
            }

            $lineSubtotal = $menu->price * $qty;
            $lineItems[] = [
                'menu_id' => $menu->id,
                'menu_name' => $menu->name,
                'price' => $menu->price,
                'qty' => $qty,
                'subtotal' => $lineSubtotal,
            ];
            $subtotal += $lineSubtotal;
        }

        return [$lineItems, $subtotal];
    }

    protected function generateOrderCode(): string
    {
        $prefix = 'DM' . now()->format('ymd');
        $sequence = Order::query()
            ->where('code', 'like', $prefix . '-%')
            ->count() + 1;

        do {
            $code = $prefix . '-' . str_pad((string) $sequence, 3, '0', STR_PAD_LEFT);
            $sequence++;
        } while (Order::query()->where('code', $code)->exists());

        return $code;
    }

    protected function nextDailyQueueNumber(): int
    {
        $max = Order::query()
            ->whereDate('created_at', today())
            ->max('queue_number');

        return ((int) $max) + 1;
    }

    protected function cleanText(?string $value, int $limit): ?string
    {
        $trimmed = trim((string) $value);

        return $trimmed === '' ? null : mb_substr($trimmed, 0, $limit);
    }
}
