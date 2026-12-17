<?php

namespace App\Http\Controllers;

use App\Http\Resources\Api\V1\UserResource;
use App\Models\Voucher;
use App\Services\GrosiriaOrderService;
use App\Services\MemberTierService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoyaltyController extends Controller
{
    public function index(Request $request, MemberTierService $memberTierService)
    {
        $user = Auth::guard('customer')->user();

        $totalSpent = $memberTierService->qualifyingSpend($user);

        $userVouchers = $user->userVouchers()
            ->with('voucher')
            ->latest('claimed_at')
            ->get();

        $vouchers = Voucher::where('is_active', true)
            ->where('start_date', '<=', now())
            ->where('end_date', '>=', now())
            ->orderBy('points_cost')
            ->get();

        $pointLedgers = $user->pointLedgers()
            ->with('order')
            ->latest()
            ->get();

        if ($request->expectsJson()) {
            return response()->json([
                'data' => [
                    'user' => UserResource::make($user)->resolve(),
                    'total_spent' => (int) $totalSpent,
                    'user_vouchers' => $userVouchers,
                    'vouchers' => $vouchers,
                    'point_ledgers' => $pointLedgers,
                ],
            ]);
        }

        return view('pages.loyalty.index', compact(
            'user',
            'totalSpent',
            'userVouchers',
            'vouchers',
            'pointLedgers'
        ));
    }

    public function claim(
        Request $request,
        Voucher $voucher,
        GrosiriaOrderService $orderService
    ) {
        $user = Auth::guard('customer')->user();
        $userVoucher = $orderService
            ->redeemVoucherWithPoints($user, $voucher)
            ->load('voucher');

        if (! $request->expectsJson()) {
            return redirect()
                ->route('loyalty')
                ->with('success', 'Voucher berhasil diklaim.');
        }

        return response()->json([
            'message' => 'Voucher berhasil diklaim.',
            'data' => [
                'user_voucher' => $userVoucher,
                'user' => UserResource::make($user->fresh())->resolve(),
            ],
        ], 201);
    }
}
