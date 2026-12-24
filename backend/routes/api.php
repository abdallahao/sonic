<?php

use App\Http\Controllers\Api\AddressController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CartController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\CheckoutController;
use App\Http\Controllers\Api\ContactController;
use App\Http\Controllers\Api\CouponController;
use App\Http\Controllers\Api\DriverLocationController;
use App\Http\Controllers\Api\DriverOrderController;
use App\Http\Controllers\Api\DriverReportController;
use App\Http\Controllers\Api\FavoriteController;
use App\Http\Controllers\Api\MobileController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\OfferController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\OtpController;
use App\Http\Controllers\Api\PasswordController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\PricingController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\RatingController;
use App\Http\Controllers\Api\RegisterController;
use App\Http\Controllers\Api\TrackingController;
use App\Http\Controllers\Api\VendorController;
use App\Http\Middleware\RejectDisabledAccount;
use Illuminate\Support\Facades\Route;

// API v1 routes; Sanctum guards bearer-token access to authenticated endpoints.
Route::prefix('v1')->group(function (): void {
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:identity');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:identity');
    Route::post('/otp/resend', [OtpController::class, 'resend'])->middleware('throttle:identity');
    Route::post('/otp/verify', [OtpController::class, 'verify'])->middleware('throttle:identity');
    Route::post('/password/forgot', [PasswordController::class, 'forgot'])->middleware('throttle:identity');
    Route::post('/password/reset', [PasswordController::class, 'reset'])->middleware('throttle:identity');
    Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:identity');

    Route::get('/categories', [CategoryController::class, 'index']);

    Route::get('/vendors', [VendorController::class, 'index']);
    Route::get('/vendors/{vendor}', [VendorController::class, 'show'])->whereNumber('vendor');

    Route::get('/products', [ProductController::class, 'index']);
    Route::get('/products/{product}', [ProductController::class, 'show'])->whereNumber('product');

    Route::get('/config', [MobileController::class, 'config']);
    Route::get('/home', [MobileController::class, 'home']);
    Route::get('/pages/{slug}', [MobileController::class, 'page'])->where('slug', '[a-z0-9_-]+');
    Route::get('/public/offers', [OfferController::class, 'index']);
    Route::middleware(['auth:sanctum', RejectDisabledAccount::class])->group(function () {
        Route::post('/password/change', [PasswordController::class, 'change']);

        Route::post('/logout', [AuthController::class, 'logout']);

        Route::get('/cart', [CartController::class, 'show']);
        Route::post('/cart/items', [CartController::class, 'store']);
        Route::patch('/cart/items/{item}', [CartController::class, 'update'])->whereNumber('item');
        Route::delete('/cart/items/{item}', [CartController::class, 'destroy'])->whereNumber('item');

        Route::get('/coupons', [CouponController::class, 'index']);
        Route::post('/coupons/validate', [CouponController::class, 'validate']);

        Route::get('/offers', [OfferController::class, 'index']);

        Route::post('/checkout/quote', [PricingController::class, 'quote']);
        Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:checkout');

        Route::patch('/driver/location', [DriverLocationController::class, 'update']);

        Route::get('/driver/requests', [DriverOrderController::class, 'index']);
        Route::post('/driver/requests/{order}/accept', [DriverOrderController::class, 'accept'])
            ->whereNumber('order');
        Route::post('/driver/requests/{order}/reject', [DriverOrderController::class, 'reject'])
            ->whereNumber('order');

        Route::get('/driver/orders', [DriverReportController::class, 'archive']);
        Route::get('/driver/orders/{order}', [DriverReportController::class, 'show'])
            ->whereNumber('order');
        Route::get('/driver/reports', [DriverReportController::class, 'reports']);

        Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])->whereNumber('order');
        Route::get('/orders', [OrderController::class, 'index']);
        Route::get('/orders/{order}', [OrderController::class, 'show'])->whereNumber('order');
        Route::get('/orders/{order}/tracking', [TrackingController::class, 'show'])
            ->whereNumber('order');
        Route::patch('/orders/{order}/status', [OrderController::class, 'updateStatus'])
            ->whereNumber('order');
        Route::post('/orders/{order}/ratings', [RatingController::class, 'store'])
            ->whereNumber('order');

        // Sandbox payment simulation is intentionally unavailable outside local/testing.
        if (config('sonic.sandbox') && app()->environment(['local', 'testing'])) {
            Route::post('/orders/{order}/payment', [PaymentController::class, 'store'])
                ->whereNumber('order')

                ->name('orders.payment');
            Route::post('/orders/{order}/payment/confirm', [PaymentController::class, 'confirm'])
                ->whereNumber('order')
                ->middleware('signed')
                ->name('orders.payment.confirm');
        }

        Route::get('/favorites', [FavoriteController::class, 'index']);
        Route::post('/favorites/{product}', [FavoriteController::class, 'store'])->whereNumber('product');
        Route::delete('/favorites/{product}', [FavoriteController::class, 'destroy'])->whereNumber('product');

        Route::get('/notifications', [NotificationController::class, 'index']);
        Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->whereUuid('notification');

        Route::get('/profile', [ProfileController::class, 'show']);
        Route::patch('/profile', [ProfileController::class, 'update']);

        Route::apiResource('/addresses', AddressController::class)->whereNumber('address');

        Route::get('/sessions', [MobileController::class, 'sessions']);
        Route::delete('/sessions/{session}', [MobileController::class, 'revoke'])->whereNumber('session');
        Route::post('/logout-all', [MobileController::class, 'logoutAll']);
        Route::post('/devices', [MobileController::class, 'device']);
        Route::delete('/devices', [MobileController::class, 'removeDevice']);
        Route::delete('/account', [MobileController::class, 'close'])->middleware('throttle:5,1');
        Route::delete('/cart', [CartController::class, 'clear']);
        Route::post('/cart/merge', [CartController::class, 'merge'])->middleware('throttle:checkout');
        Route::patch('/notifications/read-all', [NotificationController::class, 'readAll']);
        Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);
        Route::get('/me', [ProfileController::class, 'me']);
    });
});
