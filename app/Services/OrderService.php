<?php

namespace App\Services;

use App\Models\Menu;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(private readonly ShippingCalculator $shipping) {}

    public function createOrFinalizeOrder(User $cashier, array $data, ?Order $draft = null): Order
    {
        $mergedItems = $this->mergeItems($data['items'] ?? []);

        if ($mergedItems === []) {
            throw ValidationException::withMessages([
                'items' => 'Keranjang pesanan masih kosong.',
            ]);
        }

        $orderType = (string) ($data['order_type'] ?? Order::TYPE_TAKEAWAY);
        $paymentMethod = (string) ($data['payment_method'] ?? 'cash');

        return DB::transaction(function () use ($cashier, $data, $mergedItems, $orderType, $paymentMethod, $draft): Order {
            [$lineItems, $subtotal] = $this->resolveMenusAndSubtotal($mergedItems);

            $address = null;
            $distanceKm = 0.0;
            $shippingFee = 0;
            $pickupTime = null;

            if ($orderType === Order::TYPE_DELIVERY) {
                $address = $this->cleanText($data['address'] ?? null, 255);
                if ($address === null) {
                    throw ValidationException::withMessages([
                        'address' => 'Alamat pengiriman wajib diisi untuk pesanan Delivery.',
                    ]);
                }
                $distanceKm = round(max(0.0, (float) ($data['distance_km'] ?? 0)), 2);
                $shippingFee = $this->shipping->calculate($distanceKm);
            } else {
                $pickupTime = ! empty($data['pickup_time'])
                    ? Carbon::parse($data['pickup_time'])
                    : null;
            }

            $total = $subtotal + $shippingFee;
            $paidAmount = $paymentMethod === 'cash'
                ? (int) ($data['paid_amount'] ?? 0)
                : $total;

            if ($paymentMethod === 'cash' && $paidAmount < $total) {
                throw ValidationException::withMessages([
                    'paid_amount' => 'Uang yang diterima kurang dari total pembayaran.',
                ]);
            }

            $payload = [
                'code' => $this->generateOrderCode(),
                'queue_number' => $this->nextDailyQueueNumber(),
                'order_type' => $orderType,
                'is_draft' => false,
                'draft_label' => null,
                'customer_name' => $this->cleanText($data['customer_name'] ?? null, 100),
                'customer_phone' => $this->cleanText($data['customer_phone'] ?? null, 30),
                'address' => $address,
                'distance_km' => $distanceKm,
                'shipping_fee' => $shippingFee,
                'pickup_time' => $pickupTime,
                'subtotal' => $subtotal,
                'total' => $total,
                'payment_method' => $paymentMethod,
                'paid_amount' => $paidAmount,
                'change_amount' => max(0, $paidAmount - $total),
                'status' => Order::STATUS_BARU,
                'note' => $this->cleanText($data['note'] ?? null, 255),
                'user_id' => $cashier->id,
            ];

            if ($draft !== null && $draft->is_draft) {
                $draft->update($payload);
                $draft->items()->delete();
                $draft->items()->createMany($lineItems);
                $order = $draft->fresh();
            } else {
                $order = Order::create($payload);
                $order->items()->createMany($lineItems);
            }

            return $order->load(['items', 'cashier']);
        }, 5);
    }

    public function saveDraft(User $cashier, array $data, ?Order $draft = null): Order
    {
        $mergedItems = $this->mergeItems($data['items'] ?? []);

        if ($mergedItems === []) {
            throw ValidationException::withMessages([
                'items' => 'Tambahkan minimal 1 item untuk menyimpan draft antrean.',
            ]);
        }

        $orderType = (string) ($data['order_type'] ?? Order::TYPE_TAKEAWAY);
        $paymentMethod = (string) ($data['payment_method'] ?? 'cash');

        return DB::transaction(function () use ($cashier, $data, $mergedItems, $orderType, $paymentMethod, $draft): Order {
            [$lineItems, $subtotal] = $this->resolveMenusAndSubtotal($mergedItems);

            $address = $orderType === Order::TYPE_DELIVERY
                ? $this->cleanText($data['address'] ?? null, 255)
                : null;
            $distanceKm = $orderType === Order::TYPE_DELIVERY
                ? round(max(0.0, (float) ($data['distance_km'] ?? 0)), 2)
                : 0.0;
            $shippingFee = $orderType === Order::TYPE_DELIVERY
                ? $this->shipping->calculate($distanceKm)
                : 0;
            $pickupTime = ($orderType === Order::TYPE_TAKEAWAY && ! empty($data['pickup_time']))
                ? Carbon::parse($data['pickup_time'])
                : null;

            $customerName = $this->cleanText($data['customer_name'] ?? null, 100);
            $draftLabel = $this->cleanText($data['draft_label'] ?? null, 80)
                ?? $customerName
                ?? ('Antrean ' . now()->format('H:i'));

            $payload = [
                'order_type' => $orderType,
                'is_draft' => true,
                'draft_label' => $draftLabel,
                'customer_name' => $customerName,
                'customer_phone' => $this->cleanText($data['customer_phone'] ?? null, 30),
                'address' => $address,
                'distance_km' => $distanceKm,
                'shipping_fee' => $shippingFee,
                'pickup_time' => $pickupTime,
                'subtotal' => $subtotal,
                'total' => $subtotal + $shippingFee,
                'payment_method' => $paymentMethod,
                'paid_amount' => (int) ($data['paid_amount'] ?? 0),
                'change_amount' => 0,
                'status' => Order::STATUS_DRAFT,
                'note' => $this->cleanText($data['note'] ?? null, 255),
                'user_id' => $cashier->id,
            ];

            if ($draft !== null && $draft->is_draft) {
                $draft->update($payload);
                $draft->items()->delete();
                $draft->items()->createMany($lineItems);
                $saved = $draft->fresh();
            } else {
                $payload['code'] = 'DRF-' . now()->format('ymdHis') . '-' . strtoupper(Str::random(4));
                $saved = Order::create($payload);
                $saved->items()->createMany($lineItems);
            }

            return $saved->load('items');
        }, 5);
    }

    public function deleteDraft(Order $draft): void
    {
        if (! $draft->is_draft) {
            throw ValidationException::withMessages([
                'draft' => 'Hanya pesanan berstatus draft yang dapat dihapus.',
            ]);
        }

        $draft->delete();
    }

    public function updateStatus(Order $order, string $status): Order
    {
        if ($order->is_draft) {
            throw ValidationException::withMessages([
                'status' => 'Draft belum menjadi transaksi resmi.',
            ]);
        }

        $order->update(['status' => $status]);

        return $order;
    }

    /**
     * @param array<int, array{id:int, qty:int}> $rawItems
     * @return array<int, int>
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
            ->finalized()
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
