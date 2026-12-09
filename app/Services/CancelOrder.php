<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

class CancelOrder
{
    public function handle(Order $order): Order
    {
        return DB::transaction(function () use ($order): Order {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);

            // Conditional transition means retries cannot return stock twice.
            $changed = Order::query()->whereKey($locked->id)
                ->where('status', 'placed')->update(['status' => 'cancelled']);

            if ($changed === 1) {
                foreach ($locked->items()->orderBy('product_id')->get() as $item) {
                    // Archived products still retain order history and inventory.
                    Product::withTrashed()->whereKey($item->product_id)->increment('stock', $item->quantity);
                }
            }

            return $locked->refresh()->load('items');
        }, attempts: 3);
    }
}
