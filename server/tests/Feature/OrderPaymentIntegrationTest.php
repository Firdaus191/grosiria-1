<?php

namespace Tests\Feature;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PointLedger;
use App\Models\Product;
use App\Models\User;
use App\Services\GrosiriaOrderService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderPaymentIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_cash_payment_confirmation_updates_order_payment_and_g_points_once(): void
    {
        [$user, $order, $payment] = $this->createOrder('pickup', 'cash', 'pending_payment', 'QA1234');
        $service = app(GrosiriaOrderService::class);

        $this->assertTrue($service->confirmCashPayment($order));

        $order->refresh();
        $payment->refresh();
        $user->refresh();

        $this->assertSame('settlement', $payment->transaction_status);
        $this->assertNotNull($payment->paid_at);
        $this->assertSame('ready_for_pickup', $order->order_status);
        $this->assertSame('QA1234', $order->pickup_code);
        $this->assertSame(150, $user->points_balance);
        $this->assertDatabaseHas('point_ledgers', [
            'user_id' => $user->id,
            'order_id' => $order->id,
            'transaction_type' => 'earn',
            'points_amount' => 150,
            'balance_after' => 150,
        ]);

        $this->assertFalse($service->confirmCashPayment($order->fresh()));
        $this->assertSame(150, $user->fresh()->points_balance);
        $this->assertSame(1, PointLedger::query()
            ->where('order_id', $order->id)
            ->where('transaction_type', 'earn')
            ->count());

        $this->actingAs($user, 'customer')
            ->get('/loyalty')
            ->assertOk()
            ->assertSee('150 Poin')
            ->assertSee($order->order_number);

        $this->get('/orders')
            ->assertOk()
            ->assertSee('Pembayaran terkonfirmasi')
            ->assertSee('Unduh Struk PDF');
    }

    public function test_payment_confirmation_does_not_decrement_checkout_reserved_stock_again(): void
    {
        [, $order] = $this->createOrder('delivery', 'cash', 'pending_payment');
        $category = Category::query()->create([
            'name' => 'Kategori QA',
            'slug' => 'kategori-qa-'.strtolower(bin2hex(random_bytes(3))),
            'is_active' => true,
        ]);
        $product = Product::query()->create([
            'category_id' => $category->id,
            'sku' => 'QA-'.strtoupper(bin2hex(random_bytes(3))),
            'name' => 'Produk QA',
            'slug' => 'produk-qa-'.strtolower(bin2hex(random_bytes(3))),
            'base_price' => 100000,
            'stock' => 3,
            'unit' => 'pcs',
            'bonus_points' => 150,
            'sold_count' => 1,
            'is_active' => true,
        ]);
        OrderItem::query()->create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name_snapshot' => $product->name,
            'unit_price_snapshot' => 100000,
            'quantity' => 1,
            'subtotal' => 100000,
        ]);

        app(GrosiriaOrderService::class)->confirmCashPayment($order);

        $this->assertSame(3, $product->fresh()->stock);
        $this->assertSame(1, $product->fresh()->sold_count);
    }

    public function test_delivery_payment_confirmation_moves_pending_order_to_processing(): void
    {
        [$user, $order, $payment] = $this->createOrder('delivery', 'cash', 'pending_payment');

        app(GrosiriaOrderService::class)->confirmCashPayment($order);

        $this->assertSame('processing', $order->fresh()->order_status);
        $this->assertNull($order->fresh()->pickup_code);
        $this->assertSame('settlement', $payment->fresh()->transaction_status);
        $this->assertSame(150, $user->fresh()->points_balance);
    }

    public function test_pickup_code_is_created_only_after_payment_is_confirmed(): void
    {
        [$user, $order] = $this->createOrder('pickup', 'cash', 'pending_payment');

        $this->assertNull($order->pickup_code);

        $this->actingAs($user, 'customer')
            ->get('/orders')
            ->assertOk()
            ->assertSee('Kode Pickup diterbitkan setelah pembayaran dikonfirmasi oleh Admin.')
            ->assertDontSee('KODE PENGAMBILAN');

        app(GrosiriaOrderService::class)->confirmCashPayment($order);
        $pickupCode = $order->fresh()->pickup_code;

        $this->assertNotNull($pickupCode);
        $this->assertMatchesRegularExpression('/^[A-Z0-9]{6}$/', $pickupCode);

        $this->get('/orders')
            ->assertOk()
            ->assertSee('KODE PENGAMBILAN')
            ->assertSee($pickupCode);
    }

    public function test_payment_confirmation_updates_member_tier_from_paid_spending(): void
    {
        [, $order] = $this->createOrder('delivery', 'cash', 'pending_payment');
        $order->update(['grand_total' => 1000000]);

        app(GrosiriaOrderService::class)->confirmCashPayment($order);

        $this->assertSame('silver', $order->user->fresh()->member_tier);
    }

    public function test_cash_confirmation_rejects_non_cash_and_cancelled_orders(): void
    {
        [, $cardOrder] = $this->createOrder('delivery', 'card', 'pending_payment');
        [, $cancelledOrder] = $this->createOrder('pickup', 'cash', 'cancelled');
        $service = app(GrosiriaOrderService::class);

        try {
            $service->confirmCashPayment($cardOrder);
            $this->fail('Non-cash payments must not be manually confirmed.');
        } catch (DomainException $exception) {
            $this->assertSame(
                'Konfirmasi manual hanya tersedia untuk pembayaran tunai.',
                $exception->getMessage()
            );
        }

        try {
            $service->confirmCashPayment($cancelledOrder);
            $this->fail('Cancelled orders must not be confirmed as paid.');
        } catch (DomainException $exception) {
            $this->assertSame(
                'Pesanan yang dibatalkan tidak dapat dikonfirmasi pembayarannya.',
                $exception->getMessage()
            );
        }
    }

    public function test_paid_delivery_order_advances_through_valid_workflow_steps(): void
    {
        [, $order, $payment] = $this->createOrder('delivery', 'cash', 'processing');
        $payment->update([
            'transaction_status' => 'settlement',
            'paid_at' => now(),
        ]);
        $service = app(GrosiriaOrderService::class);

        $this->assertSame('on_delivery', $service->advanceFulfillmentStatus($order));
        $this->assertSame('completed', $service->advanceFulfillmentStatus($order->fresh()));
        $this->assertSame('completed', $order->fresh()->order_status);

        try {
            $service->advanceFulfillmentStatus($order->fresh());
            $this->fail('Completed orders must not advance to another status.');
        } catch (DomainException $exception) {
            $this->assertSame('Transisi status pesanan tidak diizinkan.', $exception->getMessage());
        }
    }

    public function test_pickup_order_can_be_completed_only_after_payment_confirmation(): void
    {
        [, $order, $payment] = $this->createOrder('pickup', 'cash', 'ready_for_pickup');
        $service = app(GrosiriaOrderService::class);

        try {
            $service->advanceFulfillmentStatus($order);
            $this->fail('Unpaid orders must not advance.');
        } catch (DomainException $exception) {
            $this->assertSame(
                'Pesanan hanya dapat diproses setelah pembayaran dikonfirmasi.',
                $exception->getMessage()
            );
        }

        $payment->update([
            'transaction_status' => 'settlement',
            'paid_at' => now(),
        ]);

        $this->assertSame('completed', $service->advanceFulfillmentStatus($order->fresh()));
    }

    public function test_pending_order_cancellation_restores_stock_and_cannot_be_repeated(): void
    {
        [, $order, $payment] = $this->createOrder('delivery', 'cash', 'pending_payment');
        $category = Category::query()->create([
            'name' => 'Kategori Pembatalan',
            'slug' => 'kategori-pembatalan-'.strtolower(bin2hex(random_bytes(3))),
            'is_active' => true,
        ]);
        $product = Product::query()->create([
            'category_id' => $category->id,
            'sku' => 'CANCEL-'.strtoupper(bin2hex(random_bytes(3))),
            'name' => 'Produk Pembatalan',
            'slug' => 'produk-pembatalan-'.strtolower(bin2hex(random_bytes(3))),
            'base_price' => 10000,
            'stock' => 8,
            'sold_count' => 2,
            'unit' => 'pcs',
            'is_active' => true,
        ]);
        OrderItem::query()->create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name_snapshot' => $product->name,
            'unit_price_snapshot' => 10000,
            'quantity' => 2,
            'subtotal' => 20000,
        ]);

        $service = app(GrosiriaOrderService::class);
        $service->cancelPendingOrder($order);

        $this->assertSame('cancelled', $order->fresh()->order_status);
        $this->assertSame('cancel', $payment->fresh()->transaction_status);
        $this->assertSame(10, $product->fresh()->stock);
        $this->assertSame(0, $product->fresh()->sold_count);

        try {
            $service->cancelPendingOrder($order->fresh());
            $this->fail('A cancelled order must not restore its stock twice.');
        } catch (DomainException $exception) {
            $this->assertSame(
                'Hanya pesanan yang menunggu pembayaran dapat dibatalkan.',
                $exception->getMessage()
            );
        }
    }

    public function test_order_resource_exposes_only_the_workflow_managed_list_page(): void
    {
        $this->assertSame(['index'], array_keys(OrderResource::getPages()));
    }

    public function test_paid_receipt_is_downloadable_only_by_its_customer(): void
    {
        [$owner, $order, $payment] = $this->createOrder('pickup', 'cash', 'ready_for_pickup', 'QA1234');
        $payment->update([
            'transaction_status' => 'settlement',
            'paid_at' => now(),
        ]);

        $this->actingAs($owner, 'customer')
            ->get(route('orders.receipt', $order))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader('content-disposition', 'attachment; filename=struk-'.$order->order_number.'.pdf');

        $otherCustomer = User::factory()->create([
            'role' => 'customer',
            'points_balance' => 0,
            'member_tier' => 'reguler',
        ]);

        $this->actingAs($otherCustomer, 'customer')
            ->get(route('orders.receipt', $order))
            ->assertNotFound();
    }

    public function test_unpaid_order_does_not_expose_a_receipt(): void
    {
        [$user, $order] = $this->createOrder('delivery', 'cash', 'pending_payment');

        $this->actingAs($user, 'customer')
            ->get(route('orders.receipt', $order))
            ->assertNotFound();

        $this->get('/orders')
            ->assertOk()
            ->assertDontSee('Unduh Struk PDF');
    }

    private function createOrder(
        string $fulfillmentMethod,
        string $paymentType,
        string $orderStatus,
        ?string $pickupCode = null
    ): array {
        $user = User::factory()->create([
            'role' => 'customer',
            'points_balance' => 0,
            'member_tier' => 'reguler',
        ]);

        $order = Order::query()->create([
            'order_number' => 'GR-TEST-'.strtoupper(bin2hex(random_bytes(3))),
            'user_id' => $user->id,
            'fulfillment_method' => $fulfillmentMethod,
            'pickup_code' => $pickupCode,
            'subtotal_amount' => 100000,
            'shipping_cost' => 0,
            'voucher_discount_amount' => 0,
            'points_redeemed' => 0,
            'points_discount_amount' => 0,
            'grand_total' => 100000,
            'points_earned' => 150,
            'order_status' => $orderStatus,
        ]);

        $payment = Payment::query()->create([
            'order_id' => $order->id,
            'payment_type' => $paymentType,
            'gross_amount' => 100000,
            'transaction_status' => 'pending',
        ]);

        return [$user, $order, $payment];
    }
}
