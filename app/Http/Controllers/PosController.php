<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrderRequest;
use App\Models\Category;
use App\Models\Menu;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class PosController extends Controller
{
    public function index(): View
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

        return view('pos.index', [
            'categories' => $categories,
            'menus' => $menus,
        ]);
    }

    public function storeOrder(StoreOrderRequest $request, OrderService $orderService): JsonResponse
    {
        $order = $orderService->createTakeawayOrder($request->user(), $request->validated());

        return response()->json([
            'ok' => true,
            'id' => $order->id,
            'code' => $order->code,
            'queue_number' => $order->formattedQueue(),
            'receipt_url' => route('receipt.show', ['order' => $order->id, 'print' => 1, 'from' => 'pos']),
        ], 201);
    }
}
