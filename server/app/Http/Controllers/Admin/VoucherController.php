<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\Admin\VoucherResource;
use App\Models\Voucher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class VoucherController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return VoucherResource::collection(
            Voucher::query()->orderBy('code')->paginate(50)
        );
    }

    public function store(Request $request): JsonResponse
    {
        $voucher = Voucher::query()->create($this->validatedData($request));

        return VoucherResource::make($voucher)
            ->response()
            ->setStatusCode(201);
    }

    public function show(Voucher $voucher): VoucherResource
    {
        return VoucherResource::make($voucher);
    }

    public function update(Request $request, Voucher $voucher): VoucherResource
    {
        $request->merge([
            'start_date' => $request->input('start_date', $voucher->start_date->toDateTimeString()),
        ]);

        $voucher->update($this->validatedData($request, $voucher));

        return VoucherResource::make($voucher->fresh());
    }

    public function destroy(Voucher $voucher): Response
    {
        if (! $voucher->deleteIfUnreferenced()) {
            return response()->json([
                'message' => 'Voucher sudah diklaim atau digunakan pada pesanan, sehingga tidak dapat dihapus.',
            ], 409);
        }

        return response()->noContent();
    }

    private function validatedData(Request $request, ?Voucher $voucher = null): array
    {
        $required = $voucher ? 'sometimes' : 'required';
        $discountValueRules = [$required, 'numeric', 'min:0'];

        if ($request->input('discount_type', $voucher?->discount_type) === 'percentage') {
            $discountValueRules[] = 'max:100';
        }

        return $request->validate([
            'code' => [
                $required,
                'string',
                'max:50',
                Rule::unique('vouchers', 'code')->ignore($voucher?->id),
            ],
            'title' => [$required, 'string', 'max:150'],
            'description' => ['sometimes', 'nullable', 'string'],
            'banner_path' => ['sometimes', 'nullable', 'string', 'max:255'],
            'discount_type' => [$required, Rule::in(['percentage', 'fixed'])],
            'discount_value' => $discountValueRules,
            'max_discount_amount' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'min_purchase_amount' => [$required, 'numeric', 'min:0'],
            'points_cost' => ['sometimes', 'integer', 'min:0'],
            'quota' => [$required, 'integer', 'min:0'],
            'used_count' => ['sometimes', 'integer', 'min:0'],
            'start_date' => [$required, 'date'],
            'end_date' => [$required, 'date', 'after_or_equal:start_date'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
    }
}
