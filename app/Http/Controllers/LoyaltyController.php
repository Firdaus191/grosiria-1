<?php

namespace App\Http\Controllers;

use App\Models\Voucher;
use Illuminate\Support\Facades\Auth;

class LoyaltyController extends Controller
{
    public function index()
    {
        $user = Auth::guard('customer')->user();

        $totalSpent = $user->orders()
            ->where('order_status', 'completed')
            ->sum('grand_total');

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

        return view('pages.loyalty.index', compact(
            'user',
            'totalSpent',
            'userVouchers',
            'vouchers',
            'pointLedgers'
        ));
    }
}
