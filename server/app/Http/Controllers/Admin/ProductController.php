<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\Admin\ProductResource;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class ProductController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return ProductResource::collection(
            Product::query()->with('category')->orderBy('name')->paginate(50)
        );
    }

    public function store(Request $request): JsonResponse
    {
        $product = Product::query()->create($this->validatedData($request));

        return ProductResource::make($product->load('category'))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Product $product): ProductResource
    {
        return ProductResource::make($product->load('category'));
    }

    public function update(Request $request, Product $product): ProductResource
    {
        $product->update($this->validatedData($request, $product));

        return ProductResource::make($product->fresh()->load('category'));
    }

    public function destroy(Product $product): Response
    {
        $hasOrderHistory = DB::table('order_items')
            ->where('product_id', $product->id)
            ->exists();

        if ($hasOrderHistory) {
            return response()->json([
                'message' => 'Produk tidak dapat dihapus karena sudah tercatat pada riwayat pesanan.',
            ], 409);
        }

        $product->delete();

        return response()->noContent();
    }

    private function validatedData(Request $request, ?Product $product = null): array
    {
        $required = $product ? 'sometimes' : 'required';

        $validated = $request->validate([
            'category_id' => [$required, 'integer', 'exists:categories,id'],
            'sku' => [
                $required,
                'string',
                'max:50',
                Rule::unique('products', 'sku')->ignore($product?->id),
            ],
            'name' => [$required, 'string', 'max:150'],
            'slug' => [
                $required,
                'string',
                'max:180',
                Rule::unique('products', 'slug')->ignore($product?->id),
            ],
            'description' => ['sometimes', 'nullable', 'string'],
            'image_path' => ['sometimes', 'nullable', 'string', 'max:255'],
            'base_price' => [$required, 'numeric', 'min:0'],
            'discount_price' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'stock' => [$required, 'integer', 'min:0'],
            'unit' => [$required, 'string', 'max:30'],
            'bonus_points' => ['sometimes', 'integer', 'min:0'],
            'sold_count' => ['sometimes', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $basePrice = $validated['base_price'] ?? $product?->base_price;
        $discountPrice = array_key_exists('discount_price', $validated)
            ? $validated['discount_price']
            : $product?->discount_price;

        if ($discountPrice !== null && $basePrice !== null && (float) $discountPrice > (float) $basePrice) {
            throw ValidationException::withMessages([
                'discount_price' => 'Harga promo tidak boleh melebihi harga normal.',
            ]);
        }

        return $validated;
    }
}
