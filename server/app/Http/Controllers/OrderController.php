<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class OrderController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $orders = Order::query()
            ->with(['items', 'payment', 'address', 'voucher'])
            ->where('user_id', Auth::guard('customer')->id())
            ->latest()
            ->get();

        if ($request->expectsJson()) {
            return response()->json(['data' => $orders]);
        }

        return view('pages.orders.tracker', compact('orders'));
    }
}
