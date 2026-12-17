<?php

use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\VoucherController as AdminVoucherController;
use App\Http\Controllers\AdminApiAuthController;
use App\Http\Controllers\Api\V1\UserController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CustomerAccountController;
use App\Http\Controllers\CustomerAuthController;
use App\Http\Controllers\LoyaltyController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OrderReceiptController;
use App\Http\Resources\Api\V1\UserResource;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware(['throttle:api'])->group(function () {
    // Endpoint Pengujian UTS T08 (/api/v1/users)
    Route::get('/users', [UserController::class, 'index'])
        ->middleware(['auth:sanctum', 'admin'])
        ->name('api.v1.users.index');

    Route::get('/catalog', CatalogController::class)->name('api.v1.catalog');
    Route::get('/categories', [CatalogController::class, 'categories'])->name('api.v1.categories');
    Route::post('/register', [CustomerAuthController::class, 'register'])
        ->middleware('throttle:5,1')
        ->name('api.v1.register');
    Route::post('/login', [CustomerAuthController::class, 'login'])
        ->middleware('throttle:5,1')
        ->name('api.v1.login');
    Route::post('/admin/login', [AdminApiAuthController::class, 'login'])
        ->middleware('throttle:5,1')
        ->name('api.v1.admin.login');
    Route::get('/me', function () {
        $user = Auth::guard('customer')->user();

        return response()->json([
            'data' => $user ? UserResource::make($user)->resolve() : null,
        ]);
    })->name('api.v1.me');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [CustomerAuthController::class, 'logout'])->name('api.v1.logout');
        Route::get('/account', [CustomerAccountController::class, 'index'])->name('api.v1.account');
        Route::put('/account/address', [CustomerAccountController::class, 'storeAddress'])
            ->name('api.v1.account.address');
        Route::get('/cart', [CartController::class, 'index'])->name('api.v1.cart');
        Route::post('/cart/update', [CartController::class, 'update'])->name('api.v1.cart.update');
        Route::delete('/cart/items', [CartController::class, 'remove'])->name('api.v1.cart.remove');
        Route::post('/checkout', [CheckoutController::class, 'store'])
            ->middleware('throttle:10,1')
            ->name('api.v1.checkout');
        Route::get('/orders', [OrderController::class, 'index'])->name('api.v1.orders');
        Route::get('/orders/{order}/receipt', [OrderReceiptController::class, 'download'])
            ->name('api.v1.orders.receipt');
        Route::get('/loyalty', [LoyaltyController::class, 'index'])->name('api.v1.loyalty');
        Route::post('/vouchers/{voucher}/claim', [LoyaltyController::class, 'claim'])
            ->middleware('throttle:10,1')
            ->name('api.v1.vouchers.claim');
    });

    Route::prefix('admin')
        ->name('api.v1.admin.')
        ->middleware(['auth:sanctum', 'admin'])
        ->group(function () {
            Route::post('/logout', [AdminApiAuthController::class, 'logout'])->name('logout');
            Route::apiResource('categories', AdminCategoryController::class);
            Route::apiResource('products', AdminProductController::class);
            Route::apiResource('vouchers', AdminVoucherController::class);
        });
});
