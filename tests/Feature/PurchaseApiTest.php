<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PurchaseApiTest extends TestCase
{
    use RefreshDatabase;

    private function product(array $attributes = []): Product
    {
        return Product::create(array_merge([
            'name' => 'Keyboard', 'sku' => fake()->unique()->bothify('SKU-####-????'),
            'price_cents' => 19900, 'stock' => 5,
        ], $attributes));
    }

    private function loginAs(bool $admin = false): User
    {
        $user = User::factory()->create();
        $user->forceFill(['is_admin' => $admin])->save();
        Sanctum::actingAs($user);

        return $user;
    }

    public function test_anonymous_requests_require_authentication(): void
    {
        $this->getJson('/api/products')->assertUnauthorized();
        $this->postJson('/api/orders', ['items' => []])->assertUnauthorized();
    }

    public function test_login_issues_a_working_token_and_logout_revokes_it(): void
    {
        $user = User::factory()->create(['password' => 'test-password']);
        $token = $this->postJson('/api/login', [
            'email' => $user->email, 'password' => 'test-password',
        ])->assertOk()->json('token');
        $this->withToken($token)->getJson('/api/products')->assertOk();
        $this->withToken($token)->postJson('/api/logout')->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_bad_login_returns_no_token(): void
    {
        $this->postJson('/api/login', [
            'email' => 'nobody@example.test', 'password' => 'wrong',
        ])->assertUnprocessable()->assertJsonMissingPath('token');
    }

    public function test_login_is_rate_limited(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/login', [
                'email' => 'nobody@example.test', 'password' => 'wrong',
            ])->assertUnprocessable();
        }
        $this->postJson('/api/login', [
            'email' => 'nobody@example.test', 'password' => 'wrong',
        ])->assertStatus(429);
    }

    public function test_admin_can_create_read_update_and_archive_a_product(): void
    {
        $this->loginAs(true);
        $body = ['name' => 'Mouse', 'sku' => 'M-1', 'price_cents' => 7900, 'stock' => 4];
        $id = $this->postJson('/api/products', $body)->assertCreated()->json('data.id');
        $this->getJson("/api/products/{$id}")->assertOk()->assertJsonPath('data.sku', 'M-1');
        $this->putJson("/api/products/{$id}", array_merge($body, ['name' => 'New mouse']))
            ->assertOk()->assertJsonPath('data.name', 'New mouse');
        $this->deleteJson("/api/products/{$id}")->assertNoContent();
        $this->getJson("/api/products/{$id}")->assertNotFound();
        $this->assertSoftDeleted('products', ['id' => $id]);
    }

    public function test_customer_cannot_modify_products_or_promote_itself(): void
    {
        $user = $this->loginAs();
        $product = $this->product();
        $this->postJson('/api/products', [])->assertForbidden();
        $this->putJson("/api/products/{$product->id}", ['is_admin' => true])->assertForbidden();
        $this->deleteJson("/api/products/{$product->id}")->assertForbidden();
        $this->assertFalse($user->fresh()->is_admin);
    }

    public function test_product_rejects_negative_stock_price_and_duplicate_sku(): void
    {
        $this->loginAs(true);
        $product = $this->product(['sku' => 'EXISTING']);
        $this->postJson('/api/products', [
            'name' => 'Invalid', 'sku' => $product->sku, 'price_cents' => -1, 'stock' => -1,
        ])->assertUnprocessable()->assertJsonValidationErrors(['sku', 'price_cents', 'stock']);
    }

    public function test_checkout_calculates_prices_and_decrements_inventory(): void
    {
        $buyer = $this->loginAs();
        $a = $this->product(['price_cents' => 19900, 'stock' => 5]);
        $b = $this->product(['price_cents' => 7900, 'stock' => 10]);
        $this->postJson('/api/orders', ['items' => [
            ['product_id' => $a->id, 'quantity' => 2],
            ['product_id' => $b->id, 'quantity' => 3],
        ]])->assertCreated()->assertJsonPath('data.total_cents', 63500)
            ->assertJsonPath('data.user_id', $buyer->id)->assertJsonCount(2, 'data.items');
        $this->assertSame(3, $a->fresh()->stock);
        $this->assertSame(7, $b->fresh()->stock);
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('order_items', 2);
    }

    public function test_later_stock_failure_rolls_back_earlier_decrement_and_order(): void
    {
        $this->loginAs();
        $first = $this->product(['stock' => 5]);
        $second = $this->product(['stock' => 0]);
        $this->postJson('/api/orders', ['items' => [
            ['product_id' => $first->id, 'quantity' => 2],
            ['product_id' => $second->id, 'quantity' => 1],
        ]])->assertUnprocessable();
        $this->assertSame(5, $first->fresh()->stock);
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
    }

    public function test_database_failure_during_item_insert_rolls_back_everything(): void
    {
        $this->loginAs();
        $product = $this->product(['stock' => 5]);
        DB::unprepared("CREATE TRIGGER reject_item BEFORE INSERT ON order_items BEGIN SELECT RAISE(ABORT, 'simulated failure'); END");
        $this->postJson('/api/orders', ['items' => [
            ['product_id' => $product->id, 'quantity' => 2],
        ]])->assertStatus(500);
        $this->assertSame(5, $product->fresh()->stock);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_checkout_rejects_duplicate_products_and_invalid_quantities(): void
    {
        $this->loginAs();
        $product = $this->product();
        $this->postJson('/api/orders', ['items' => [
            ['product_id' => $product->id, 'quantity' => 1],
            ['product_id' => $product->id, 'quantity' => 0],
        ]])->assertUnprocessable()->assertJsonValidationErrors([
            'items.0.product_id', 'items.1.product_id', 'items.1.quantity',
        ]);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_checkout_rejects_empty_cart_and_fractional_quantity(): void
    {
        $this->loginAs();
        $product = $this->product();
        $this->postJson('/api/orders', ['items' => []])->assertUnprocessable();
        $this->postJson('/api/orders', ['items' => [
            ['product_id' => $product->id, 'quantity' => 1.5],
        ]])->assertUnprocessable();
    }

    public function test_checkout_rejects_client_prices_and_order_owner(): void
    {
        $this->loginAs();
        $product = $this->product();
        $this->postJson('/api/orders', ['user_id' => 999, 'total_cents' => 1, 'items' => [
            ['product_id' => $product->id, 'quantity' => 1, 'unit_price_cents' => 1],
        ]])->assertUnprocessable();
        $this->assertSame(5, $product->fresh()->stock);
    }

    public function test_unknown_and_archived_products_cannot_be_purchased(): void
    {
        $this->loginAs();
        $product = $this->product();
        $product->delete();
        foreach ([$product->id, 99999] as $id) {
            $this->postJson('/api/orders', ['items' => [
                ['product_id' => $id, 'quantity' => 1],
            ]])->assertUnprocessable();
        }
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_second_buyer_cannot_buy_the_last_unit_again(): void
    {
        $this->loginAs();
        $product = $this->product(['stock' => 1]);
        $body = ['items' => [['product_id' => $product->id, 'quantity' => 1]]];
        $this->postJson('/api/orders', $body)->assertCreated();
        $this->loginAs();
        $this->postJson('/api/orders', $body)->assertUnprocessable();
        $this->assertSame(0, $product->fresh()->stock);
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_order_retains_price_and_name_after_product_changes_or_archival(): void
    {
        $this->loginAs();
        $product = $this->product(['name' => 'Original', 'price_cents' => 19900]);
        $id = $this->postJson('/api/orders', ['items' => [
            ['product_id' => $product->id, 'quantity' => 1],
        ]])->assertCreated()->json('data.id');
        $product->update(['name' => 'Changed', 'price_cents' => 1]);
        $product->delete();
        $this->getJson("/api/orders/{$id}")->assertOk()
            ->assertJsonPath('data.items.0.product_name', 'Original')
            ->assertJsonPath('data.items.0.unit_price_cents', 19900);
    }

    public function test_customers_cannot_read_or_cancel_other_peoples_orders(): void
    {
        $this->loginAs();
        $product = $this->product();
        $id = $this->postJson('/api/orders', ['items' => [
            ['product_id' => $product->id, 'quantity' => 1],
        ]])->assertCreated()->json('data.id');
        $this->loginAs();
        $this->getJson("/api/orders/{$id}")->assertForbidden();
        $this->postJson("/api/orders/{$id}/cancel")->assertForbidden();
        $this->getJson('/api/orders')->assertOk()->assertJsonCount(0, 'data');
        $this->assertSame(4, $product->fresh()->stock);
    }

    public function test_cancel_restores_stock_exactly_once_even_for_archived_products(): void
    {
        $this->loginAs();
        $product = $this->product();
        $id = $this->postJson('/api/orders', ['items' => [
            ['product_id' => $product->id, 'quantity' => 2],
        ]])->assertCreated()->json('data.id');
        $product->delete();
        for ($i = 0; $i < 2; $i++) {
            $this->postJson("/api/orders/{$id}/cancel")->assertOk()->assertJsonPath('data.status', 'cancelled');
        }
        $this->assertSame(5, Product::withTrashed()->findOrFail($product->id)->stock);
    }

    public function test_administrator_can_view_and_cancel_customer_order(): void
    {
        $this->loginAs();
        $product = $this->product();
        $id = $this->postJson('/api/orders', ['items' => [
            ['product_id' => $product->id, 'quantity' => 1],
        ]])->assertCreated()->json('data.id');
        $this->loginAs(true);
        $this->getJson('/api/orders')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson("/api/orders/{$id}")->assertOk();
        $this->postJson("/api/orders/{$id}/cancel")->assertOk();
        $this->assertSame(5, $product->fresh()->stock);
    }
}
