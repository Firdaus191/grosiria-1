<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\Voucher;
use App\Services\GrosiriaOrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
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

    public function test_customer_login_is_rate_limited(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson('/api/v1/login', [
                'email' => 'unknown@example.test',
                'password' => 'invalid-password',
            ])->assertUnprocessable();
        }

        $this->postJson('/api/v1/login', [
            'email' => 'unknown@example.test',
            'password' => 'invalid-password',
        ])->assertTooManyRequests();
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

    public function test_customer_can_claim_a_free_voucher_once(): void
    {
        $user = User::factory()->create(['role' => 'customer']);
        $voucher = $this->createVoucher();

        $this->actingAs($user, 'customer')
            ->postJson("/api/v1/vouchers/{$voucher->id}/claim")
            ->assertCreated()
            ->assertJsonPath('data.user_voucher.voucher_id', $voucher->id)
            ->assertJsonPath('data.user.points_balance', 0);

        $this->assertDatabaseHas('user_vouchers', [
            'user_id' => $user->id,
            'voucher_id' => $voucher->id,
            'status' => 'available',
        ]);
        $this->assertSame(1, $voucher->fresh()->used_count);

        $this->actingAs($user, 'customer')
            ->postJson("/api/v1/vouchers/{$voucher->id}/claim")
            ->assertUnprocessable()
            ->assertJsonValidationErrors('voucher');

        $this->assertSame(1, $voucher->fresh()->used_count);
    }

    public function test_customer_can_redeem_points_for_a_voucher_and_ledger_is_updated(): void
    {
        $user = User::factory()->create([
            'role' => 'customer',
            'points_balance' => 600,
        ]);
        $voucher = $this->createVoucher(['points_cost' => 500]);

        $this->actingAs($user, 'customer')
            ->postJson("/api/v1/vouchers/{$voucher->id}/claim")
            ->assertCreated()
            ->assertJsonPath('data.user.points_balance', 100);

        $this->assertDatabaseHas('point_ledgers', [
            'user_id' => $user->id,
            'order_id' => null,
            'transaction_type' => 'redeem',
            'points_amount' => -500,
            'balance_after' => 100,
        ]);
        $this->assertSame(100, $user->fresh()->points_balance);
    }

    public function test_customer_can_claim_a_voucher_and_use_it_in_the_blade_checkout(): void
    {
        $user = User::factory()->create([
            'role' => 'customer',
            'member_tier' => 'reguler',
        ]);
        $voucher = $this->createVoucher(['discount_value' => 5000]);
        $product = $this->createProduct($this->createCategory());

        $this->actingAs($user, 'customer')
            ->get('/loyalty')
            ->assertOk()
            ->assertSee('Klaim Gratis')
            ->assertDontSee('Simulasi Level Member');

        $this->post(route('loyalty.vouchers.claim', $voucher))
            ->assertRedirect(route('loyalty'));

        $userVoucherId = $user->userVouchers()->sole()->id;
        $cart = Cart::query()->create(['user_id' => $user->id]);
        $cart->items()->create([
            'product_id' => $product->id,
            'quantity' => 1,
        ]);

        $this->get(route('checkout', ['voucher' => $userVoucherId]))
            ->assertOk()
            ->assertSee($voucher->code)
            ->assertSee('user_voucher_id', false);

        $this->post(route('checkout.process'), [
            'fulfillment_method' => 'pickup',
            'user_voucher_id' => $userVoucherId,
        ])->assertRedirect(route('orders'));

        $this->assertDatabaseHas('orders', [
            'user_id' => $user->id,
            'voucher_id' => $voucher->id,
            'voucher_discount_amount' => 5000,
            'grand_total' => 70000,
        ]);
    }

    public function test_customer_can_apply_a_claimed_voucher_to_checkout_and_it_is_used_after_payment(): void
    {
        $user = User::factory()->create(['role' => 'customer']);
        $voucher = $this->createVoucher(['discount_value' => 5000]);
        $product = $this->createProduct($this->createCategory());

        $claim = $this->actingAs($user, 'customer')
            ->postJson("/api/v1/vouchers/{$voucher->id}/claim")
            ->assertCreated();
        $userVoucherId = $claim->json('data.user_voucher.id');

        $this->postJson('/api/v1/cart/update', [
            'product_id' => $product->id,
            'delta' => 1,
        ])->assertOk();

        $checkout = $this->postJson('/api/v1/checkout', [
            'fulfillment_method' => 'pickup',
            'user_voucher_id' => $userVoucherId,
        ])
            ->assertCreated()
            ->assertJsonPath('data.voucher_discount_amount', 5000)
            ->assertJsonPath('data.grand_total', 70000);

        $order = Order::query()->findOrFail($checkout->json('data.id'));
        $this->assertSame($voucher->id, $order->voucher_id);
        $this->assertDatabaseHas('user_vouchers', [
            'id' => $userVoucherId,
            'status' => 'available',
        ]);

        app(GrosiriaOrderService::class)->confirmCashPayment($order);

        $this->assertDatabaseHas('user_vouchers', [
            'id' => $userVoucherId,
            'status' => 'used',
        ]);
    }

    public function test_voucher_claim_rejects_insufficient_points_and_expired_vouchers(): void
    {
        $user = User::factory()->create(['role' => 'customer', 'points_balance' => 10]);
        $paidVoucher = $this->createVoucher(['points_cost' => 500]);
        $expiredVoucher = $this->createVoucher([
            'code' => 'EXPIRED-'.strtoupper(Str::random(6)),
            'end_date' => now()->subDay(),
        ]);

        $this->actingAs($user, 'customer')
            ->postJson("/api/v1/vouchers/{$paidVoucher->id}/claim")
            ->assertUnprocessable()
            ->assertJsonValidationErrors('voucher');

        $this->postJson("/api/v1/vouchers/{$expiredVoucher->id}/claim")
            ->assertUnprocessable()
            ->assertJsonValidationErrors('voucher');

        $this->assertSame(10, $user->fresh()->points_balance);
        $this->assertDatabaseCount('user_vouchers', 0);
    }

    public function test_checkout_applies_the_member_points_multiplier(): void
    {
        $user = User::factory()->create([
            'role' => 'customer',
            'member_tier' => 'gold',
        ]);
        $product = $this->createProduct($this->createCategory());

        $this->actingAs($user, 'customer')
            ->postJson('/api/v1/cart/update', [
                'product_id' => $product->id,
                'delta' => 1,
            ])
            ->assertOk();

        $this->postJson('/api/v1/checkout', ['fulfillment_method' => 'pickup'])
            ->assertCreated()
            ->assertJsonPath('data.points_earned', 38);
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

    public function test_users_api_endpoint_rejects_guests_and_customers(): void
    {
        $this->getJson('/api/v1/users')->assertUnauthorized();

        $customer = User::factory()->create(['role' => 'customer']);
        Sanctum::actingAs($customer, ['*']);

        $this->getJson('/api/v1/users')
            ->assertForbidden()
            ->assertJsonPath('message', 'Akses hanya tersedia untuk Admin.');
    }

    public function test_admin_users_api_response_contract_remains_unchanged(): void
    {
        $user = User::factory()->create(['role' => 'customer']);
        $admin = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($admin, ['admin']);

        $this->getJson('/api/v1/users')
            ->assertOk()
            ->assertJsonPath('total', 2)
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

    public function test_web_errors_are_branded_and_api_errors_do_not_leak_exception_details(): void
    {
        Route::get('/qa/forbidden', fn () => abort(403));
        Route::get('/api/v1/qa-error', fn () => throw new \RuntimeException('private trace detail'));

        $this->get('/qa/forbidden')
            ->assertForbidden()
            ->assertSee('Akses tidak diizinkan')
            ->assertDontSee('private trace detail');

        $this->getJson('/api/v1/qa-error')
            ->assertStatus(500)
            ->assertJsonPath('message', 'Layanan sedang mengalami gangguan. Silakan coba beberapa saat lagi.')
            ->assertDontSee('private trace detail');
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

    private function createVoucher(array $overrides = []): Voucher
    {
        return Voucher::query()->create(array_merge([
            'code' => 'QA-'.strtoupper(Str::random(8)),
            'title' => 'Voucher QA',
            'discount_type' => 'fixed',
            'discount_value' => 5000,
            'min_purchase_amount' => 0,
            'points_cost' => 0,
            'quota' => 5,
            'used_count' => 0,
            'start_date' => now()->subDay(),
            'end_date' => now()->addDay(),
            'is_active' => true,
        ], $overrides));
    }
}
