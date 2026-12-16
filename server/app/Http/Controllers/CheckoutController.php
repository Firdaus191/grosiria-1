<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\UserAddress;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'fulfillment_method' => [
                'required',
                'in:delivery,pickup',
            ],
        ]);

        $user = Auth::guard('customer')->user();

        $order = DB::transaction(function () use ($validated, $user) {

            $cart = Cart::where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if (!$cart) {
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
                if (!$address) {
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

                if (!$product || !$product->is_active) {
                    throw ValidationException::withMessages([
                        'checkout' => 'Ada produk yang sudah tidak tersedia.',
                    ]);
                }

                if ($product->stock < $cartItem->quantity) {
                    throw ValidationException::withMessages([
                        'checkout' => 'Stok produk ' . $product->name . ' tidak mencukupi.',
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

            $shippingCost = 0;

            if ($validated['fulfillment_method'] === 'delivery') {
                $shippingCost = $subtotal >= 100000 ? 0 : 10000;
            }

            $grandTotal = $subtotal + $shippingCost;

            $orderNumber = 'GR-' . now()->format('Ymd') . '-'
                . strtoupper(Str::random(6));

            $pickupCode = null;

            if ($validated['fulfillment_method'] === 'pickup') {
                $pickupCode = strtoupper(Str::random(6));
            }

            $order = Order::create([
                'order_number' => $orderNumber,
                'user_id' => $user->id,
                'user_address_id' => $address?->id,
                'voucher_id' => null,
                'fulfillment_method' => $validated['fulfillment_method'],
                'pickup_code' => $pickupCode,
                'subtotal_amount' => $subtotal,
                'shipping_cost' => $shippingCost,
                'voucher_discount_amount' => 0,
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
                'message' => 'Pesanan ' . $order->order_number . ' berhasil dibuat. Pembayaran dilakukan secara tunai.',
                'data' => $order->load(['items', 'payment', 'address']),
            ], 201);
        }

        return redirect()
            ->route('orders')
            ->with(
                'success',
                'Pesanan ' . $order->order_number . ' berhasil dibuat. Pembayaran dilakukan secara tunai.'
            );
    }
}
