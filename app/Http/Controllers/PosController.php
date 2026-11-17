<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveDraftRequest;
use App\Http\Requests\StoreOrderRequest;
use App\Models\Category;
use App\Models\Menu;
use App\Models\Order;
use App\Services\OrderService;
use App\Services\SettingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PosController extends Controller
{
    public function index(SettingService $settings): View
    {
        $categories = Category::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $menus = Menu::query()
            ->with('category')
            ->orderBy('category_id')
            ->orderBy('name')
            ->get();

        $drafts = Order::query()
            ->drafts()
            ->with('items')
            ->orderByDesc('updated_at')
            ->get()
            ->map(fn (Order $d) => $this->serializeDraft($d))
            ->values();

        $qrisPath = $settings->get('qris_image');
        $qrisUrl = $qrisPath !== '' ? Storage::disk('public')->url($qrisPath) : null;

        return view('pos.index', [
            'categories' => $categories,
            'menus' => $menus,
            'drafts' => $drafts,
            'qrisUrl' => $qrisUrl,
        ]);
    }

    public function storeOrder(StoreOrderRequest $request, OrderService $orderService): JsonResponse
    {
        $validated = $request->validated();
        $draft = ! empty($validated['draft_id'])
            ? Order::query()->drafts()->find((int) $validated['draft_id'])
            : null;

        $order = $orderService->createOrFinalizeOrder($request->user(), $validated, $draft);

        return response()->json([
            'ok' => true,
            'id' => $order->id,
            'code' => $order->code,
            'queue_number' => $order->formattedQueue(),
            'receipt_url' => route('receipt.show', ['order' => $order->id, 'print' => 1, 'from' => 'pos']),
        ], 201);
    }

    public function saveDraft(SaveDraftRequest $request, OrderService $orderService): JsonResponse
    {
        $validated = $request->validated();
        $draft = ! empty($validated['draft_id'])
            ? Order::query()->drafts()->find((int) $validated['draft_id'])
            : null;

        $saved = $orderService->saveDraft($request->user(), $validated, $draft);

        return response()->json([
            'ok' => true,
            'draft' => $this->serializeDraft($saved),
        ], $draft ? 200 : 201);
    }

    public function destroyDraft(Order $order, OrderService $orderService): JsonResponse
    {
        $orderService->deleteDraft($order);

        return response()->json(['ok' => true]);
    }

    private function serializeDraft(Order $draft): array
    {
        return [
            'id' => $draft->id,
            'code' => $draft->code,
            'draft_label' => $draft->draft_label ?? $draft->customer_name ?? $draft->code,
            'order_type' => $draft->order_type,
            'customer_name' => $draft->customer_name ?? '',
            'customer_phone' => $draft->customer_phone ?? '',
            'address' => $draft->address ?? '',
            'distance_km' => (float) $draft->distance_km,
            'pickup_time' => $draft->pickup_time?->format('Y-m-d\TH:i') ?? '',
            'payment_method' => $draft->payment_method ?? 'cash',
            'paid_amount' => (int) $draft->paid_amount,
            'note' => $draft->note ?? '',
            'total' => (int) $draft->total,
            'item_count' => (int) $draft->items->sum('qty'),
            'items' => $draft->items->map(fn ($it) => [
                'id' => (int) $it->menu_id,
                'qty' => (int) $it->qty,
            ])->filter(fn ($it) => $it['id'] > 0)->values()->all(),
        ];
    }
}
