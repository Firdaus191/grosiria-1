<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Models\UserVoucher;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_api_authentication_issues_and_revokes_a_bearer_token(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'email' => 'admin-api@example.test',
            'password' => bcrypt('admin-password'),
        ]);

        $this->postJson('/api/v1/admin/login', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password']);

        $this->postJson('/api/v1/admin/login', [
            'email' => $admin->email,
            'password' => 'wrong-password',
        ])->assertUnauthorized();

        $response = $this->postJson('/api/v1/admin/login', [
            'email' => $admin->email,
            'password' => 'admin-password',
        ])
            ->assertOk()
            ->assertJsonPath('data.id', $admin->id);

        $token = $response->json('token');

        $this->withToken($token)
            ->getJson('/api/v1/admin/categories')
            ->assertOk();

        $this->withToken($token)
            ->postJson('/api/v1/admin/logout')
            ->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);
        Auth::forgetGuards();

        $this->withToken($token)
            ->getJson('/api/v1/admin/categories')
            ->assertUnauthorized();
    }

    public function test_admin_api_rejects_guests_and_customers(): void
    {
        $this->getJson('/api/v1/admin/products')->assertUnauthorized();

        $customer = User::factory()->create(['role' => 'customer']);
        Sanctum::actingAs($customer, ['*']);

        $this->getJson('/api/v1/admin/products')
            ->assertForbidden()
            ->assertJsonPath('message', 'Akses hanya tersedia untuk Admin.');
    }

    public function test_admin_api_rejects_expired_personal_access_tokens(): void
    {
        config(['sanctum.expiration' => 60]);

        $admin = User::factory()->create(['role' => 'admin']);
        $plainTextToken = $admin->createToken('grosiria-admin-api', ['admin'])->plainTextToken;
        $tokenId = explode('|', $plainTextToken, 2)[0];

        PersonalAccessToken::query()
            ->findOrFail($tokenId)
            ->forceFill(['created_at' => now()->subMinutes(61)])
            ->save();

        $this->withToken($plainTextToken)
            ->getJson('/api/v1/admin/categories')
            ->assertUnauthorized();
    }

    public function test_admin_can_create_read_update_and_delete_categories(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($admin, ['admin']);

        $created = $this->postJson('/api/v1/admin/categories', [
            'name' => 'Sembako',
            'slug' => 'sembako-api',
            'is_active' => true,
        ])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Sembako');

        $categoryId = $created->json('data.id');

        $this->getJson('/api/v1/admin/categories/'.$categoryId)
            ->assertOk()
            ->assertJsonPath('data.slug', 'sembako-api');

        $this->putJson('/api/v1/admin/categories/'.$categoryId, [
            'name' => 'Sembako Pokok',
            'slug' => 'sembako-pokok-api',
            'is_active' => false,
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Sembako Pokok')
            ->assertJsonPath('data.is_active', false);

        $this->deleteJson('/api/v1/admin/categories/'.$categoryId)
            ->assertNoContent();

        $this->getJson('/api/v1/admin/categories/'.$categoryId)->assertNotFound();
    }

    public function test_admin_can_create_read_update_and_delete_products(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = $this->createCategory();
        Sanctum::actingAs($admin, ['admin']);

        $created = $this->postJson('/api/v1/admin/products', [
            'category_id' => $category->id,
            'sku' => 'API-TEST-1',
            'name' => 'Beras API',
            'slug' => 'beras-api-test',
            'base_price' => 10000,
            'discount_price' => 9000,
            'stock' => 10,
            'unit' => 'pcs',
            'bonus_points' => 2,
            'sold_count' => 0,
            'is_active' => true,
        ])
            ->assertCreated()
            ->assertJsonPath('data.category.id', $category->id);

        $productId = $created->json('data.id');

        $this->getJson('/api/v1/admin/products')
            ->assertOk()
            ->assertJsonPath('data.0.id', $productId);

        $this->getJson('/api/v1/admin/products/'.$productId)
            ->assertOk()
            ->assertJsonPath('data.sku', 'API-TEST-1');

        $this->patchJson('/api/v1/admin/products/'.$productId, [
            'name' => 'Beras API Revisi',
            'stock' => 12,
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Beras API Revisi')
            ->assertJsonPath('data.stock', 12);

        $this->deleteJson('/api/v1/admin/categories/'.$category->id)
            ->assertStatus(409);

        $this->deleteJson('/api/v1/admin/products/'.$productId)
            ->assertNoContent();

        $this->deleteJson('/api/v1/admin/categories/'.$category->id)
            ->assertNoContent();
    }

    public function test_admin_can_create_read_update_and_delete_vouchers(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($admin, ['admin']);

        $created = $this->postJson('/api/v1/admin/vouchers', [
            'code' => 'APIHEMAT10',
            'title' => 'Voucher Hemat',
            'discount_type' => 'percentage',
            'discount_value' => 10,
            'min_purchase_amount' => 0,
            'quota' => 20,
            'start_date' => '2026-01-01 00:00:00',
            'end_date' => '2027-01-01 00:00:00',
            'is_active' => true,
        ])
            ->assertCreated()
            ->assertJsonPath('data.code', 'APIHEMAT10');

        $voucherId = $created->json('data.id');

        $this->getJson('/api/v1/admin/vouchers')
            ->assertOk()
            ->assertJsonPath('data.0.id', $voucherId);

        $this->getJson('/api/v1/admin/vouchers/'.$voucherId)
            ->assertOk()
            ->assertJsonPath('data.discount_type', 'percentage');

        $this->patchJson('/api/v1/admin/vouchers/'.$voucherId, [
            'title' => 'Voucher Hemat Baru',
        ])
            ->assertOk()
            ->assertJsonPath('data.title', 'Voucher Hemat Baru');

        $this->deleteJson('/api/v1/admin/vouchers/'.$voucherId)
            ->assertNoContent();
    }

    public function test_admin_cannot_delete_a_voucher_that_has_been_claimed(): void
    {
        $voucher = $this->createVoucher('CLAIMED-'.strtoupper(bin2hex(random_bytes(3))));
        $user = User::factory()->create(['role' => 'customer']);
        UserVoucher::query()->create([
            'user_id' => $user->id,
            'voucher_id' => $voucher->id,
            'status' => 'available',
            'claimed_at' => now(),
        ]);

        $admin = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($admin, ['admin']);

        $this->deleteJson('/api/v1/admin/vouchers/'.$voucher->id)
            ->assertStatus(409)
            ->assertJsonPath(
                'message',
                'Voucher sudah diklaim atau digunakan pada pesanan, sehingga tidak dapat dihapus.'
            );

        $this->assertDatabaseHas('vouchers', ['id' => $voucher->id]);
    }

    public function test_admin_cannot_delete_a_voucher_referenced_by_an_order(): void
    {
        $voucher = $this->createVoucher('ORDER-'.strtoupper(bin2hex(random_bytes(3))));
        $user = User::factory()->create(['role' => 'customer']);
        Order::query()->create([
            'order_number' => 'GR-VOUCHER-'.strtoupper(bin2hex(random_bytes(3))),
            'user_id' => $user->id,
            'voucher_id' => $voucher->id,
            'fulfillment_method' => 'delivery',
            'subtotal_amount' => 10000,
            'shipping_cost' => 0,
            'voucher_discount_amount' => 1000,
            'points_redeemed' => 0,
            'points_discount_amount' => 0,
            'grand_total' => 9000,
            'points_earned' => 0,
            'order_status' => 'pending_payment',
        ]);

        $admin = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($admin, ['admin']);

        $this->deleteJson('/api/v1/admin/vouchers/'.$voucher->id)
            ->assertStatus(409);

        $this->assertDatabaseHas('vouchers', ['id' => $voucher->id]);
    }

    public function test_admin_cannot_delete_a_product_in_order_history(): void
    {
        $category = $this->createCategory();
        $product = Product::query()->create([
            'category_id' => $category->id,
            'sku' => 'HISTORY-TEST',
            'name' => 'Historical Product',
            'slug' => 'historical-product',
            'base_price' => 10000,
            'stock' => 1,
            'unit' => 'pcs',
            'is_active' => true,
        ]);
        $user = User::factory()->create(['role' => 'customer']);
        $order = Order::query()->create([
            'order_number' => 'GR-HISTORY-'.strtoupper(bin2hex(random_bytes(3))),
            'user_id' => $user->id,
            'fulfillment_method' => 'delivery',
            'subtotal_amount' => 10000,
            'shipping_cost' => 0,
            'voucher_discount_amount' => 0,
            'points_redeemed' => 0,
            'points_discount_amount' => 0,
            'grand_total' => 10000,
            'points_earned' => 0,
            'order_status' => 'pending_payment',
        ]);
        OrderItem::query()->create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name_snapshot' => $product->name,
            'unit_price_snapshot' => 10000,
            'quantity' => 1,
            'subtotal' => 10000,
        ]);

        $admin = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($admin, ['admin']);

        $this->deleteJson('/api/v1/admin/products/'.$product->id)
            ->assertStatus(409);

        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }

    public function test_admin_api_validates_category_product_and_voucher_inputs(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($admin, ['admin']);

        $this->postJson('/api/v1/admin/categories', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'slug']);

        $this->postJson('/api/v1/admin/products', [
            'category_id' => 999999,
            'sku' => 'INVALID-CATEGORY',
            'name' => 'Invalid product',
            'slug' => 'invalid-product',
            'base_price' => 100,
            'stock' => 1,
            'unit' => 'pcs',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['category_id']);

        $this->postJson('/api/v1/admin/vouchers', [
            'code' => 'INVALID-PERCENT',
            'title' => 'Invalid discount',
            'discount_type' => 'percentage',
            'discount_value' => 101,
            'min_purchase_amount' => 0,
            'quota' => 1,
            'start_date' => '2026-01-01 00:00:00',
            'end_date' => '2027-01-01 00:00:00',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['discount_value']);
    }

    private function createCategory(): Category
    {
        return Category::query()->create([
            'name' => 'Test Category',
            'slug' => 'test-category-'.uniqid(),
            'is_active' => true,
        ]);
    }

    private function createVoucher(string $code): Voucher
    {
        return Voucher::query()->create([
            'code' => $code,
            'title' => 'Voucher Test',
            'discount_type' => 'percentage',
            'discount_value' => 10,
            'min_purchase_amount' => 0,
            'quota' => 20,
            'used_count' => 1,
            'start_date' => now()->subDay(),
            'end_date' => now()->addDay(),
            'is_active' => true,
        ]);
    }
}
