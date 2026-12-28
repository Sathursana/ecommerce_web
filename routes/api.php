<?php

use App\Http\Controllers\Api\Admin\AdminController as ApiAdminController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CartController as ApiCartController;
use App\Http\Controllers\Api\CatalogController;
use App\Http\Controllers\Api\OrderController as ApiOrderController;
use App\Http\Controllers\Api\WishlistController as ApiWishlistController;
use App\Http\Middleware\AuthenticateApiToken;
use App\Http\Middleware\EnsureApiAdmin;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
| Base URL: /api
| Auth header: Authorization: Bearer {token}
*/

Route::prefix('v1')->group(function () {
    // Public
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);

    Route::get('/home', [CatalogController::class, 'home']);
    Route::get('/products', [CatalogController::class, 'products']);
    Route::get('/products/{slugOrId}', [CatalogController::class, 'productDetails']);
    Route::get('/categories', [CatalogController::class, 'categories']);
    Route::get('/brands', [CatalogController::class, 'brands']);
    Route::get('/search', [CatalogController::class, 'search']);

    // Authenticated user
    Route::middleware([AuthenticateApiToken::class])->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::post('/logout-all', [AuthController::class, 'logoutAll']);

        Route::get('/cart', [ApiCartController::class, 'index']);
        Route::post('/cart', [ApiCartController::class, 'store']);
        Route::post('/cart/coupon', [ApiCartController::class, 'applyCoupon']);
        Route::delete('/cart/coupon', [ApiCartController::class, 'removeCoupon']);
        Route::delete('/cart', [ApiCartController::class, 'clear']);
        Route::put('/cart/{id}', [ApiCartController::class, 'update']);
        Route::delete('/cart/{id}', [ApiCartController::class, 'destroy']);

        Route::get('/wishlist', [ApiWishlistController::class, 'index']);
        Route::post('/wishlist', [ApiWishlistController::class, 'store']);
        Route::delete('/wishlist', [ApiWishlistController::class, 'clear']);
        Route::post('/wishlist/{id}/move-to-cart', [ApiWishlistController::class, 'moveToCart']);
        Route::delete('/wishlist/{id}', [ApiWishlistController::class, 'destroy']);

        Route::get('/orders', [ApiOrderController::class, 'index']);
        Route::get('/orders/{id}', [ApiOrderController::class, 'show']);
        Route::post('/orders', [ApiOrderController::class, 'store']);
        Route::post('/orders/{id}/cancel', [ApiOrderController::class, 'cancel']);

        // Admin
        Route::prefix('admin')->middleware([EnsureApiAdmin::class])->group(function () {
            Route::get('/dashboard', [ApiAdminController::class, 'dashboard']);
            Route::get('/search', [ApiAdminController::class, 'search']);

            Route::get('/products', [ApiAdminController::class, 'products']);
            Route::post('/products', [ApiAdminController::class, 'storeProduct']);
            Route::put('/products/{id}', [ApiAdminController::class, 'updateProduct']);
            Route::delete('/products/{id}', [ApiAdminController::class, 'deleteProduct']);

            Route::get('/orders', [ApiAdminController::class, 'orders']);
            Route::get('/orders/{id}', [ApiAdminController::class, 'orderDetails']);
            Route::put('/orders/{id}/status', [ApiAdminController::class, 'updateOrderStatus']);

            Route::get('/brands', [ApiAdminController::class, 'brands']);
            Route::get('/categories', [ApiAdminController::class, 'categories']);
            Route::get('/coupons', [ApiAdminController::class, 'coupons']);
            Route::get('/slides', [ApiAdminController::class, 'slides']);
            Route::get('/contacts', [ApiAdminController::class, 'contacts']);
        });
    });
});
