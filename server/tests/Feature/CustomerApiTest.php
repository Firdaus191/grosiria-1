<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Tests\TestCase;

class CustomerApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_api_returns_active_products_and_categories(): void
    {
        $category = $this->createCategory();
        $product = $this->createProduct($category);

        $this->getJson('/api/v1/catalog')
            ->assertOk()
            ->assertJsonPath('data.categories.0.id', $category->id)
            ->assertJsonPath('data.products.0.id', $product->id)
            ->assertJsonPath('meta.total_products', 1);
    }

    public function test_customer_session_authentication_works_through_the_api(): void
    {
        $user = User::factory()->create([
            'role' => 'customer',
            'email' => 'customer@example.test',
            'password' => bcrypt('password-123'),
        ]);

        $this->getJson('/api/v1/me')->assertOk()->assertJsonPath('data', null);

        $this->withHeader('Origin', 'http://localhost:5173')
            ->postJson('/api/v1/login', [
                'email' => 'customer@example.test',
                'password' => 'password-123',
            ])
            ->assertOk()
            ->assertJsonPath('data.id', $user->id);

        $this->withHeader('Origin', 'http://localhost:5173')
            ->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.email', 'customer@example.test');

        $this->withHeader('Origin', 'http://localhost:5173')
            ->postJson('/api/v1/logout')
            ->assertOk();

        Auth::forgetGuards();

        $this->withHeader('Origin', 'http://localhost:5173')
            ->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data', null);
    }

    public function test_registration_api_validates_input_and_creates_a_customer(): void
    {
        $this->postJson('/api/v1/register', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'phone', 'password']);

        $this->postJson('/api/v1/register', [
            'name' => 'Pelanggan API',
            'email' => 'api-customer@example.test',
            'phone' => '081234567899',
            'password' => 'password-123',
            'password_confirmation' => 'password-123',
        ])
            ->assertCreated()
            ->assertJsonPath('data.email', 'api-customer@example.test');

        $this->assertDatabaseHas('users', [
            'email' => 'api-customer@example.test',
            'role' => 'customer',
        ]);
    }

    public function test_customer_api_rejects_guests_for_private_resources(): void
    {
        $this->getJson('/api/v1/cart')->assertUnauthorized();
        $this->postJson('/api/v1/checkout', [])->assertUnauthorized();
        $this->getJson('/api/v1/orders')->assertUnauthorized();
    }

    public function test_customer_can_update_address_and_use_cart_and_checkout_apis(): void
    {
        $user = User::factory()->create([
            'role' => 'customer',
            'points_balance' => 0,
            'member_tier' => 'reguler',
        ]);
        $category = $this->createCategory();
        $product = $this->createProduct($category);

        $this->actingAs($user, 'customer')
            ->putJson('/api/v1/account/address', [
                'recipient_name' => 'Pelanggan QA',
                'phone' => '081234567890',
                'full_address' => 'Jalan Uji Nomor 1, Semarang',
                'postal_code' => '50123',
            ])
            ->assertOk()
            ->assertJsonPath('data.recipient_name', 'Pelanggan QA');

        $this->postJson('/api/v1/cart/update', [
            'product_id' => $product->id,
            'delta' => 1,
        ])
            ->assertOk()
            ->assertJsonPath('cart_count', 1);

        $this->getJson('/api/v1/cart')
            ->assertOk()
            ->assertJsonPath('data.items.0.quantity', 1)
            ->assertJsonPath('data.subtotal_discounted', 75000);

        $this->postJson('/api/v1/checkout', [
            'fulfillment_method' => 'delivery',
        ])
            ->assertCreated()
            ->assertJsonPath('data.order_status', 'pending_payment')
            ->assertJsonPath('data.payment.transaction_status', 'pending');

        $order = Order::query()->firstOrFail();
        $this->assertSame($user->id, $order->user_id);
        $this->assertSame(3, $product->fresh()->stock);
        $this->assertSame(1, $product->fresh()->sold_count);
        $this->assertDatabaseCount('cart_items', 0);

        $this->getJson('/api/v1/account')
            ->assertOk()
            ->assertJsonPath('data.addresses.0.recipient_name', 'Pelanggan QA');

        $this->getJson('/api/v1/orders')
            ->assertOk()
            ->assertJsonPath('data.0.order_number', $order->order_number);

        $this->getJson('/api/v1/loyalty')
            ->assertOk()
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('data.total_spent', 0);
    }

    public function test_cart_items_can_be_removed_through_the_api(): void
    {
        $user = User::factory()->create(['role' => 'customer']);
        $product = $this->createProduct($this->createCategory());
        $cart = Cart::query()->create(['user_id' => $user->id]);
        $cart->items()->create([
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        $this->actingAs($user, 'customer')
            ->deleteJson('/api/v1/cart/items', ['product_id' => $product->id])
            ->assertOk()
            ->assertJsonPath('cart_count', 0);

        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_existing_users_api_endpoint_remains_available(): void
    {
        $user = User::factory()->create(['role' => 'customer']);

        $this->getJson('/api/v1/users')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonFragment([
                'id' => $user->id,
                'email' => $user->email,
            ]);
    }

    public function test_unknown_api_routes_and_methods_return_json_http_errors(): void
    {
        $this->getJson('/api/v1/unknown')
            ->assertNotFound()
            ->assertJsonPath('code', 404);

        $this->postJson('/api/v1/users', [])
            ->assertStatus(405)
            ->assertJsonPath('code', 405);
    }

    private function createCategory(): Category
    {
        $suffix = Str::lower(Str::random(8));

        return Category::query()->create([
            'name' => 'Category '.$suffix,
            'slug' => 'category-'.$suffix,
            'is_active' => true,
        ]);
    }

    private function createProduct(Category $category): Product
    {
        $suffix = Str::lower(Str::random(8));

        return Product::query()->create([
            'category_id' => $category->id,
            'sku' => 'SKU-'.strtoupper($suffix),
            'name' => 'Product '.$suffix,
            'slug' => 'product-'.$suffix,
            'base_price' => 100000,
            'discount_price' => 75000,
            'stock' => 4,
            'unit' => 'pcs',
            'bonus_points' => 25,
            'sold_count' => 0,
            'is_active' => true,
        ]);
    }
}
