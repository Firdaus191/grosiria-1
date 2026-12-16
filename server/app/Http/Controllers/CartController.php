<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CartController extends Controller
{
    public function index()
    {
        $user = Auth::guard('customer')->user();
        $cart = Cart::query()
            ->with('items.product')
            ->where('user_id', $user->id)
            ->first();

        $items = $cart?->items ?? collect();
        $subtotalNormal = 0;
        $subtotalDiscounted = 0;
        $pointsEstimate = 0;

        foreach ($items as $item) {
            if (!$item->product) {
                continue;
            }

            $quantity = (int) $item->quantity;
            $subtotalNormal += (int) $item->product->base_price * $quantity;
            $subtotalDiscounted += (int) (
                $item->product->discount_price ?? $item->product->base_price
            ) * $quantity;
            $pointsEstimate += (int) $item->product->bonus_points * $quantity;
        }

        return response()->json([
            'data' => [
                'items' => $items,
                'cart_count' => (int) $items->sum('quantity'),
                'subtotal_normal' => $subtotalNormal,
                'subtotal_discounted' => $subtotalDiscounted,
                'product_discount' => $subtotalNormal - $subtotalDiscounted,
                'points_estimate' => $pointsEstimate,
            ],
        ]);
    }

    /**
     * Menambah atau mengurangi jumlah produk di keranjang.
     */
    public function update(Request $request)
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'delta' => ['required', 'integer', 'in:-1,1'],
        ]);

        $user = Auth::guard('customer')->user();

        $result = DB::transaction(function () use ($validated, $user) {
            $product = Product::whereKey($validated['product_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if (!$product->is_active || $product->stock <= 0) {
                return [
                    'success' => false,
                    'message' => 'Produk sedang tidak tersedia.',
                ];
            }

            $cart = Cart::firstOrCreate([
                'user_id' => $user->id,
            ]);

            $item = $cart->items()
                ->where('product_id', $product->id)
                ->lockForUpdate()
                ->first();

            $currentQty = $item?->quantity ?? 0;
            $newQty = $currentQty + $validated['delta'];

            if ($newQty > $product->stock) {
                return [
                    'success' => false,
                    'message' => 'Jumlah melebihi stok yang tersedia.',
                ];
            }

            if ($newQty <= 0) {
                $item?->delete();
            } elseif ($item) {
                $item->update(['quantity' => $newQty]);
            } else {
                $cart->items()->create([
                    'product_id' => $product->id,
                    'quantity' => $newQty,
                ]);
            }

            $cartCount = $cart->items()->sum('quantity');

            return [
                'success' => true,
                'message' => 'Keranjang berhasil diperbarui.',
                'quantity' => max(0, $newQty),
                'cart_count' => (int) $cartCount,
            ];
        });

        return response()->json($result);
    }


public function remove(Request $request)
{
    $validated = $request->validate([
        'product_id' => ['required', 'integer', 'exists:products,id'],
    ]);

    $user = Auth::guard('customer')->user();

    $cart = Cart::where('user_id', $user->id)->first();

    if (!$cart) {
        return response()->json([
            'success' => false,
            'message' => 'Keranjang tidak ditemukan.',
        ], 404);
    }

    $cart->items()
        ->where('product_id', $validated['product_id'])
        ->delete();

    return response()->json([
        'success' => true,
        'message' => 'Produk berhasil dihapus dari keranjang.',
        'cart_count' => (int) $cart->items()->sum('quantity'),
    ]);
}

}
