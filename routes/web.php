<?php

use App\Http\Controllers\CheckoutController;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\CustomerAccountController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\LoyaltyController;
use App\Http\Controllers\OrderReceiptController;
use Illuminate\Support\Facades\Route;
use App\Models\Category;
use App\Models\Product;
use App\Http\Controllers\CustomerAuthController;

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

Route::post('/account/address', function (\Illuminate\Http\Request $request) {
    $user = \Illuminate\Support\Facades\Auth::guard('customer')->user();

    $validated = $request->validate([
        'recipient_name' => ['required', 'string', 'max:255'],
        'phone' => ['required', 'string', 'max:30'],
        'full_address' => ['required', 'string', 'max:1000'],
        'postal_code' => ['nullable', 'string', 'max:10'],
    ]);

    \App\Models\UserAddress::updateOrCreate(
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

    return redirect()
        ->route('account')
        ->with('success', 'Alamat pengiriman berhasil disimpan.');
})->middleware('auth:customer')->name('account.address.store');


// Halaman utama Grosiria
Route::get('/', function (\Illuminate\Http\Request $request) {
    $categories = Category::where('is_active', true)
        ->orderBy('name')
        ->get();

    // Ambil kata pencarian dari URL
    $searchTerm = trim((string) $request->query('search', ''));

    // Ambil kategori dari URL
    $selectedCategory = $request->query('category');

    $query = Product::query()
        ->where('is_active', true)
        ->where('stock', '>', 0);

    // Filter pencarian nama produk
    if ($searchTerm !== '') {
        $query->where('name', 'like', '%' . $searchTerm . '%');
    }

    // Filter kategori
    if ($selectedCategory !== null && $selectedCategory !== '') {
        $query->where('category_id', $selectedCategory);
    }

    // Ambil produk sesuai filter
    $products = $query
        ->orderByDesc('sold_count')
        ->get();

    // Ambil jumlah produk di keranjang pelanggan
    $cartQuantities = [];

    /** @var \App\Models\User|null $user */
    $user = Auth::guard('customer')->user();

    if ($user) {
        $cart = $user->cart()->with('items')->first();

        if ($cart) {
            $cartQuantities = $cart->items
                ->pluck('quantity', 'product_id')
                ->all();
        }
    }

    return view('pages.home', compact(
        'categories',
        'products',
        'cartQuantities',
        'searchTerm',
        'selectedCategory'
    ));
})->name('home');

// Alihkan katalog ke halaman utama Grosiria
Route::get('/catalog', function (\Illuminate\Http\Request $request) {
    return redirect()->route('home', $request->query());
})->name('catalog');
Route::get('/catalog', function (\Illuminate\Http\Request $request) {
    return redirect()->route('home', $request->query());
})->name('catalog');

// Member Loyalty
Route::get('/loyalty', [LoyaltyController::class, 'index'])
    ->middleware('auth:customer')
    ->name('loyalty');

// Checkout / Keranjang
Route::get('/checkout', function () {
    /** @var \App\Models\User|null $user */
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

    return view('pages.checkout.omnichannel', compact(
        'cartItems',
        'primaryAddress'
    ));
})->middleware('auth:customer')->name('checkout');

    Route::post('/checkout', [CheckoutController::class, 'store'])
    ->middleware('auth:customer')
    ->name('checkout.process');

// Lacak pesanan
Route::get('/orders', function () {
    $user = Auth::guard('customer')->user();

    $orders = \App\Models\Order::with([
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