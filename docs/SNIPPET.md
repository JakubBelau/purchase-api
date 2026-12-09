# Transakcja zakupu - wyciąg z działającej aplikacji

Poniższy serwis jest używany przez `POST /api/orders`; nie jest osobnym programem PHP. Modele, walidacja i testy znajdują się w repozytorium.

Sprawdza kolejno: dostępność produktu, atomowe zmniejszenie zapasu, zapis historycznej ceny i sumy. Wyjątek powoduje rollback wszystkich zapisów. Ceny pochodzą z bazy; użytkownik jest ustalany z tokenu. Form Request ogranicza ilości i odrzuca zduplikowane ID produktów.

```php
<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PlaceOrder
{
    /** @param array<int, array{product_id: int, quantity: int}> $items */
    public function handle(User $buyer, array $items): Order
    {
        // Request validation bounds the input and rejects duplicate product IDs.
        // A stable lock order reduces deadlock risk on MySQL/PostgreSQL.
        usort($items, fn (array $a, array $b) => $a['product_id'] <=> $b['product_id']);

        return DB::transaction(function () use ($buyer, $items): Order {
            $products = Product::query()
                ->whereIn('id', array_column($items, 'product_id'))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $order = Order::create(['user_id' => $buyer->id, 'status' => 'placed']);
            $total = 0;

            foreach ($items as $item) {
                $product = $products->get($item['product_id']);
                $quantity = (int) $item['quantity'];

                if (! $product) {
                    throw ValidationException::withMessages(['items' => 'A product is unavailable.']);
                }

                // Guarded decrement prevents negative inventory even without row locks
                // (SQLite does not implement SELECT ... FOR UPDATE).
                $updated = Product::query()
                    ->whereKey($product->id)
                    ->where('stock', '>=', $quantity)
                    ->decrement('stock', $quantity);

                if ($updated !== 1) {
                    throw ValidationException::withMessages(['items' => "Insufficient stock for product {$product->id}."]);
                }

                $total += $product->price_cents * $quantity;
                $order->items()->create([
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'unit_price_cents' => $product->price_cents,
                    'quantity' => $quantity,
                ]);
            }

            $order->update(['total_cents' => $total]);

            return $order->load('items');
        }, attempts: 3);
    }
}
```

Weryfikacja: 19 testów PHPUnit / 91 asercji. Testy wykonano na SQLite. Nie stanowią one testu równoległych operacji w MySQL/PostgreSQL. Powtórzenie zakupu nie ma klucza idempotencji - jest nowym zamówieniem; szczegóły i świadome ograniczenia są w README.
