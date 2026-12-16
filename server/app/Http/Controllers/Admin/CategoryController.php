<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\Admin\CategoryResource;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class CategoryController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return CategoryResource::collection(
            Category::query()->with('parent')->orderBy('name')->paginate(50)
        );
    }

    public function store(Request $request): JsonResponse
    {
        $category = Category::query()->create($this->validatedData($request));

        return CategoryResource::make($category->load('parent'))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Category $category): CategoryResource
    {
        return CategoryResource::make($category->load('parent'));
    }

    public function update(Request $request, Category $category): CategoryResource
    {
        $category->update($this->validatedData($request, $category));

        return CategoryResource::make($category->fresh()->load('parent'));
    }

    public function destroy(Category $category): Response
    {
        if ($category->products()->exists()) {
            return response()->json([
                'message' => 'Kategori tidak dapat dihapus selama masih memiliki produk.',
            ], 409);
        }

        $category->delete();

        return response()->noContent();
    }

    private function validatedData(Request $request, ?Category $category = null): array
    {
        $required = $category ? 'sometimes' : 'required';

        $validated = $request->validate([
            'parent_id' => ['sometimes', 'nullable', 'integer', 'exists:categories,id'],
            'name' => [$required, 'string', 'max:100'],
            'slug' => [
                $required,
                'string',
                'max:120',
                Rule::unique('categories', 'slug')->ignore($category?->id),
            ],
            'icon_path' => ['sometimes', 'nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if ($category && (int) ($validated['parent_id'] ?? 0) === $category->id) {
            throw ValidationException::withMessages([
                'parent_id' => 'Kategori tidak dapat menjadi parent untuk dirinya sendiri.',
            ]);
        }

        return $validated;
    }
}
