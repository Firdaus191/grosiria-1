<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\UserAddress;
use App\Models\UserVoucher;
use App\Models\Voucher;
use App\Services\MemberTierService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    public function store(Request $request, MemberTierService $memberTierService)
    {
        $validated = $request->validate([
            'fulfillment_method' => [
                'required',
                'in:delivery,pickup',
            ],
            'user_voucher_id' => ['nullable', 'integer'],
        ]);

        $user = Auth::guard('customer')->user();

        $order = DB::transaction(function () use ($validated, $user, $memberTierService) {

            $cart = Cart::where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if (! $cart) {
                throw ValidationException::withMessages([
                    'checkout' => 'Keranjang Anda masih kosong.',
                ]);
            }

            $cartItems = $cart->items()
                ->with('product')
                ->lockForUpdate()
                ->get();

            if ($cartItems->isEmpty()) {
                throw ValidationException::withMessages([
                    'checkout' => 'Keranjang Anda masih kosong.',
                ]);
            }

            $address = null;

            if ($validated['fulfillment_method'] === 'delivery') {
                $address = UserAddress::where('user_id', $user->id)
                    ->orderByDesc('is_primary')
                    ->first();
                if (! $address) {
                    throw ValidationException::withMessages([
                        'checkout' => 'Alamat utama belum tersedia. Silakan lengkapi alamat akun demo terlebih dahulu.',
                    ]);
                }
            }

            $subtotal = 0;
            $totalPoints = 0;
            $orderItems = [];

            foreach ($cartItems as $cartItem) {
                $product = Product::whereKey($cartItem->product_id)
                    ->lockForUpdate()
                    ->first();

                if (! $product || ! $product->is_active) {
                    throw ValidationException::withMessages([
                        'checkout' => 'Ada produk yang sudah tidak tersedia.',
                    ]);
                }

                if ($product->stock < $cartItem->quantity) {
                    throw ValidationException::withMessages([
                        'checkout' => 'Stok produk '.$product->name.' tidak mencukupi.',
                    ]);
                }

                $price = (int) (
                    $product->discount_price ?? $product->base_price
                );

                $lineTotal = $price * $cartItem->quantity;

                $subtotal += $lineTotal;
                $totalPoints +=
                    (int) $product->bonus_points * $cartItem->quantity;

                $orderItems[] = [
                    'product' => $product,
                    'price' => $price,
                    'quantity' => $cartItem->quantity,
                    'subtotal' => $lineTotal,
                ];
            }

            $totalPoints = $memberTierService->pointsFor($user->member_tier, $totalPoints);

            $shippingCost = 0;

            if ($validated['fulfillment_method'] === 'delivery') {
                $shippingCost = $subtotal >= 100000 ? 0 : 10000;
            }

            $voucherId = null;
            $voucherDiscount = 0;

            if (! empty($validated['user_voucher_id'])) {
                $userVoucher = UserVoucher::query()
                    ->whereKey($validated['user_voucher_id'])
                    ->where('user_id', $user->id)
                    ->where('status', 'available')
                    ->lockForUpdate()
                    ->first();

                if (! $userVoucher) {
                    throw ValidationException::withMessages([
                        'voucher' => 'Voucher tidak tersedia di dompet Anda.',
                    ]);
                }

                $voucher = Voucher::query()->lockForUpdate()->findOrFail($userVoucher->voucher_id);

                if (
                    ! $voucher->is_active
                    || $voucher->start_date->isFuture()
                    || $voucher->end_date->isPast()
                ) {
                    throw ValidationException::withMessages([
                        'voucher' => 'Voucher sudah tidak aktif atau tidak berlaku.',
                    ]);
                }

                if ($subtotal < (int) $voucher->min_purchase_amount) {
                    throw ValidationException::withMessages([
                        'voucher' => 'Subtotal belanja belum memenuhi minimum voucher.',
                    ]);
                }

                $hasPendingOrder = Order::query()
                    ->where('user_id', $user->id)
                    ->where('voucher_id', $voucher->id)
                    ->where('order_status', 'pending_payment')
                    ->exists();

                if ($hasPendingOrder) {
                    throw ValidationException::withMessages([
                        'voucher' => 'Voucher ini sedang digunakan pada pesanan yang menunggu pembayaran.',
                    ]);
                }

                $voucherDiscount = $voucher->discount_type === 'percentage'
                    ? (int) round($subtotal * ((float) $voucher->discount_value / 100), 0, PHP_ROUND_HALF_UP)
                    : (int) $voucher->discount_value;

                if ($voucher->max_discount_amount !== null) {
                    $voucherDiscount = min($voucherDiscount, (int) $voucher->max_discount_amount);
                }

                $voucherDiscount = min($voucherDiscount, $subtotal);
                $voucherId = $voucher->id;
            }

            $grandTotal = max(0, $subtotal - $voucherDiscount) + $shippingCost;

            $orderNumber = 'GR-'.now()->format('Ymd').'-'
                .strtoupper(Str::random(6));

            $order = Order::create([
                'order_number' => $orderNumber,
                'user_id' => $user->id,
                'user_address_id' => $address?->id,
                'voucher_id' => $voucherId,
                'fulfillment_method' => $validated['fulfillment_method'],
                'pickup_code' => null,
                'subtotal_amount' => $subtotal,
                'shipping_cost' => $shippingCost,
                'voucher_discount_amount' => $voucherDiscount,
                'points_redeemed' => 0,
                'points_discount_amount' => 0,
                'grand_total' => $grandTotal,
                'points_earned' => $totalPoints,
                'order_status' => 'pending_payment',
                'notes' => 'Pembayaran tunai (Cash Only).',
            ]);

            foreach ($orderItems as $item) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $item['product']->id,
                    'product_name_snapshot' => $item['product']->name,
                    'unit_price_snapshot' => $item['price'],
                    'quantity' => $item['quantity'],
                    'subtotal' => $item['subtotal'],
                ]);

                $item['product']->decrement(
                    'stock',
                    $item['quantity']
                );

                $item['product']->increment(
                    'sold_count',
                    $item['quantity']
                );
            }

            Payment::create([
                'order_id' => $order->id,
                'payment_type' => 'cash',
                'gross_amount' => $grandTotal,
                'transaction_status' => 'pending',
                'paid_at' => null,
            ]);

            $cart->items()->delete();

            return $order;
        });

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Pesanan '.$order->order_number.' berhasil dibuat. Pembayaran dilakukan secara tunai.',
                'data' => $order->load(['items', 'payment', 'address']),
            ], 201);
        }

        return redirect()
            ->route('orders')
            ->with(
                'success',
                'Pesanan '.$order->order_number.' berhasil dibuat. Pembayaran dilakukan secara tunai.'
            );
    }
}
