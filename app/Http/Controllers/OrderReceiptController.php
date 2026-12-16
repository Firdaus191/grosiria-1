<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Auth;

class OrderReceiptController extends Controller
{
    public function download(Order $order)
    {
        abort_unless((int) $order->user_id === (int) Auth::guard('customer')->id(), 404);

        $order->load(['items', 'payment', 'address', 'user']);

        abort_unless($order->payment?->isPaid(), 404);

        return Pdf::loadView('pages.orders.receipt', compact('order'))
            ->setPaper('a4')
            ->download("struk-{$order->order_number}.pdf");
    }
}
