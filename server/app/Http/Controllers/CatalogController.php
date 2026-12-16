<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CatalogController extends Controller
{
    public function categories(): JsonResponse
    {
        return response()->json([
            'data' => Category::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function __invoke(Request $request): View|JsonResponse
    {
        $categories = Category::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $searchTerm = trim((string) $request->query('search', ''));
        $selectedCategory = $request->query('category');

        $query = Product::query()
            ->where('is_active', true)
            ->where('stock', '>', 0);

        if ($searchTerm !== '') {
            $query->where('name', 'like', '%'.$searchTerm.'%');
        }

        if ($selectedCategory !== null && $selectedCategory !== '') {
            $query->where('category_id', $selectedCategory);
        }

        $products = $query->orderByDesc('sold_count')->get();
        $cartQuantities = [];

        /** @var User|null $user */
        $user = Auth::guard('customer')->user();

        if ($user) {
            $cart = $user->cart()->with('items')->first();

            if ($cart) {
                $cartQuantities = $cart->items
                    ->pluck('quantity', 'product_id')
                    ->all();
            }
        }

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'data' => [
                    'categories' => $categories,
                    'products' => $products,
                    'cart_quantities' => $cartQuantities,
                ],
                'meta' => [
                    'search' => $searchTerm,
                    'category' => $selectedCategory,
                    'total_products' => $products->count(),
                ],
            ]);
        }

        return view('pages.home', compact(
            'categories',
            'products',
            'cartQuantities',
            'searchTerm',
            'selectedCategory'
        ));
    }
}
