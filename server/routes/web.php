<?php

use App\Http\Controllers\CartController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CustomerAccountController;
use App\Http\Controllers\CustomerAuthController;
use App\Http\Controllers\LoyaltyController;
use App\Http\Controllers\OrderReceiptController;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Halaman Login pelanggan
Route::middleware('guest:customer')->group(function () {
    Route::get('/login', [CustomerAuthController::class, 'showLogin'])
        ->name('login');

    Route::post('/login', [CustomerAuthController::class, 'login'])
        ->name('login.process');

    // Halaman Register pelanggan
    Route::get('/register', [CustomerAuthController::class, 'showRegister'])
        ->name('register');

    Route::post('/register', [CustomerAuthController::class, 'register'])
        ->name('register.process');
});

// Logout pelanggan
Route::post('/logout', [CustomerAuthController::class, 'logout'])
    ->middleware('auth:customer')
    ->name('logout');

// Halaman Akun Saya
Route::get('/account', [CustomerAccountController::class, 'index'])
    ->middleware('auth:customer')
    ->name('account');

Route::post('/account/address', [CustomerAccountController::class, 'storeAddress'])
    ->middleware('auth:customer')
    ->name('account.address.store');

// Halaman utama Grosiria
Route::get('/', CatalogController::class)->name('home');

// Alihkan katalog ke halaman utama Grosiria
Route::get('/catalog', function (Request $request) {
    return redirect()->route('home', $request->query());
})->name('catalog');

// Member Loyalty
Route::get('/loyalty', [LoyaltyController::class, 'index'])
    ->middleware('auth:customer')
    ->name('loyalty');

Route::post('/loyalty/vouchers/{voucher}/claim', [LoyaltyController::class, 'claim'])
    ->middleware('auth:customer')
    ->name('loyalty.vouchers.claim');

// Checkout / Keranjang
Route::get('/checkout', function () {
    /** @var User|null $user */
    $user = Auth::guard('customer')->user();

    $cart = $user
        ? $user->cart()->with('items.product')->first()
        : null;

    $cartItems = $cart ? $cart->items : collect();

    $primaryAddress = $user
        ? $user->addresses()
            ->orderByDesc('is_primary')
            ->first()
        : null;

    $availableVouchers = $user
        ? $user->userVouchers()
            ->with('voucher')
            ->where('status', 'available')
            ->whereHas('voucher', fn ($query) => $query
                ->where('is_active', true)
                ->where('start_date', '<=', now())
                ->where('end_date', '>=', now()))
            ->latest('claimed_at')
            ->get()
        : collect();

    return view('pages.checkout.omnichannel', compact(
        'cartItems',
        'primaryAddress',
        'availableVouchers'
    ));
})->middleware('auth:customer')->name('checkout');

Route::post('/checkout', [CheckoutController::class, 'store'])
    ->middleware('auth:customer')
    ->name('checkout.process');

// Lacak pesanan
Route::get('/orders', function () {
    $user = Auth::guard('customer')->user();

    $orders = Order::with([
        'items',
        'payment',
        'address',
    ])
        ->where('user_id', $user->id)
        ->latest()
        ->get();

    return view('pages.orders.tracker', compact('orders'));
})->middleware('auth:customer')->name('orders');

Route::get('/orders/{order}/receipt', [OrderReceiptController::class, 'download'])
    ->middleware('auth:customer')
    ->name('orders.receipt');

// UTS API Diagnostic
Route::view('/diagnostics/uts-users-api', 'pages.diagnostics.uts-users-api')
    ->name('uts');

// Update keranjang pelanggan
Route::post('/cart/update', [CartController::class, 'update'])
    ->middleware('auth:customer')
    ->name('cart.update');
Route::post('/cart/remove', [CartController::class, 'remove'])
    ->middleware('auth:customer')
    ->name('cart.remove');
