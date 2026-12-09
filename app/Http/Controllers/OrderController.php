<?php

namespace App\Http\Controllers;

use App\Http\Requests\CheckoutRequest;
use App\Models\Order;
use App\Services\CancelOrder;
use App\Services\PlaceOrder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class OrderController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Order::query()->with('items')->orderByDesc('id');
        if (! $request->user()->is_admin) {
            $query->where('user_id', $request->user()->id);
        }

        return response()->json($query->paginate(20));
    }

    public function store(CheckoutRequest $request, PlaceOrder $placeOrder): JsonResponse
    {
        $order = $placeOrder->handle($request->user(), $request->validated('items'));

        return response()->json(['data' => $order], 201);
    }

    public function show(Order $order): JsonResponse
    {
        Gate::authorize('view', $order);

        return response()->json(['data' => $order->load('items')]);
    }

    public function cancel(Order $order, CancelOrder $cancelOrder): JsonResponse
    {
        Gate::authorize('cancel', $order);

        return response()->json(['data' => $cancelOrder->handle($order)]);
    }
}
