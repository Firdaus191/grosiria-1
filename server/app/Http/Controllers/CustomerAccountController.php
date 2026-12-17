<?php

namespace App\Http\Controllers;

use App\Http\Resources\Api\V1\UserResource;
use App\Models\UserAddress;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CustomerAccountController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::guard('customer')->user();

        if ($request->expectsJson()) {
            return response()->json([
                'data' => [
                    'user' => UserResource::make($user)->resolve(),
                    'addresses' => $user->addresses()->latest()->get(),
                    'available_vouchers' => $user->userVouchers()
                        ->with('voucher')
                        ->where('status', 'available')
                        ->whereHas('voucher', fn ($query) => $query
                            ->where('is_active', true)
                            ->where('start_date', '<=', now())
                            ->where('end_date', '>=', now()))
                        ->latest('claimed_at')
                        ->get(),
                ],
            ]);
        }

        return view('pages.account.index', compact('user'));
    }

    public function storeAddress(Request $request)
    {
        $validated = $request->validate([
            'recipient_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'full_address' => ['required', 'string', 'max:1000'],
            'postal_code' => ['nullable', 'string', 'max:10'],
        ]);

        $user = Auth::guard('customer')->user();
        $address = UserAddress::updateOrCreate(
            ['user_id' => $user->id],
            [
                'label' => 'Rumah',
                'recipient_name' => $validated['recipient_name'],
                'phone' => $validated['phone'],
                'full_address' => $validated['full_address'],
                'postal_code' => $validated['postal_code'] ?? null,
                'is_primary' => true,
            ]
        );

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Alamat pengiriman berhasil disimpan.',
                'data' => $address,
            ]);
        }

        return redirect()
            ->route('account')
            ->with('success', 'Alamat pengiriman berhasil disimpan.');
    }
}
