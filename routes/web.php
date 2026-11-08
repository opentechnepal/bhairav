<?php

use App\Http\Controllers\Account\AddressController as AccountAddressController;
use App\Http\Controllers\Account\OrderController as AccountOrderController;
use App\Http\Controllers\Account\ProfileController as AccountProfileController;
use App\Http\Controllers\PaymentWebhookController;
use App\Http\Controllers\RobotsController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\Store\CartController;
use App\Http\Controllers\Store\CheckoutController;
use App\Http\Controllers\Store\HomeController;
use App\Http\Controllers\Store\MarketingUnsubscribeController;
use App\Http\Controllers\Store\OrderController;
use App\Http\Controllers\Store\PaymentController;
use App\Http\Controllers\Store\ProductController;
use App\Http\Controllers\Store\ProductSearchController;
use App\Http\Controllers\Store\ShopPageController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::get('/health', function () {
    try {
        DB::connection()->getPdo();
        $db = 'ok';
    } catch (Exception) {
        $db = 'error';
    }

    return response()->json([
        'status' => $db === 'ok' ? 'healthy' : 'degraded',
        'db' => $db,
        'env' => app()->environment(),
    ], $db === 'ok' ? 200 : 503);
})->middleware('throttle:60,1')->name('health');

// Former obfuscated panel path — keep dead so old bookmarks do not leak a live UI.
Route::any('/parrot', fn () => abort(404));
Route::any('/parrot/{path}', fn () => abort(404))->where('path', '.*');

Route::get('/robots.txt', RobotsController::class)->name('robots');

Route::middleware('shop')->group(function () {
    Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
    Route::get('/', HomeController::class)->name('home');
    Route::get('/products/suggest', [ProductSearchController::class, 'suggest'])->name('products.suggest');
    Route::get('/products', [ProductController::class, 'index'])->name('products.index');
    Route::get('/products/{slug}/variant', [ProductController::class, 'variantInfo'])->name('products.variant');
    Route::get('/products/{slug}', [ProductController::class, 'show'])->name('products.show');
    Route::get('/pages/{slug}', [ShopPageController::class, 'show'])->name('pages.show');
    Route::middleware('throttle:30,1')->group(function () {
        Route::get('/email/unsubscribe/{token}', [MarketingUnsubscribeController::class, 'show'])->name('marketing.unsubscribe');
        Route::post('/email/unsubscribe/{token}', [MarketingUnsubscribeController::class, 'confirm'])->name('marketing.unsubscribe.confirm');
    });

    Route::middleware('checkout')->group(function () {
        Route::get('/cart/drawer', [CartController::class, 'drawer'])->name('cart.drawer');
        Route::get('/cart/badge', [CartController::class, 'badge'])->name('cart.badge');
        Route::get('/cart/mini', [CartController::class, 'mini'])->name('cart.mini');
        Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
        Route::post('/cart', [CartController::class, 'store'])->name('cart.store');
        Route::post('/cart/coupon', [CartController::class, 'applyCoupon'])->name('cart.coupon.apply');
        Route::delete('/cart/coupon', [CartController::class, 'removeCoupon'])->name('cart.coupon.remove');
        Route::patch('/cart/items/{cartItem}', [CartController::class, 'updateItem'])->name('cart.items.update');
        Route::delete('/cart/items/{cartItem}', [CartController::class, 'removeItem'])->name('cart.items.destroy');
        Route::patch('/cart/{cartItem}', [CartController::class, 'update'])->name('cart.update');
        Route::delete('/cart/{cartItem}', [CartController::class, 'destroy'])->name('cart.destroy');

        Route::middleware(['auth', 'not.banned', 'verified'])->group(function () {
            Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout.show');
            Route::get('/checkout/address', [CheckoutController::class, 'addressStep'])->name('checkout.address');
            Route::post('/checkout/address', [CheckoutController::class, 'storeAddress'])->name('checkout.address.store');
            Route::get('/checkout/delivery', [CheckoutController::class, 'deliveryStep'])->name('checkout.delivery');
            Route::get('/checkout/review', [CheckoutController::class, 'reviewStep'])->name('checkout.review');
            Route::post('/checkout/coupon', [CheckoutController::class, 'applyCoupon'])->name('checkout.coupon.apply');
            Route::delete('/checkout/coupon', [CheckoutController::class, 'removeCoupon'])->name('checkout.coupon.remove');
            Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
            Route::get('/checkout/confirmation/{order}', [CheckoutController::class, 'confirmation'])->name('checkout.confirmation');
        });

        Route::any('/payments/esewa/success', [PaymentController::class, 'esewaSuccess'])->name('payments.esewa.success');
        Route::get('/payments/esewa/failure', [PaymentController::class, 'esewaFailure'])->name('payments.esewa.failure');
        Route::get('/payments/khalti/return', [PaymentController::class, 'khaltiReturn'])->name('payments.khalti.return');
        Route::post('/payments/esewa/webhook', [PaymentWebhookController::class, 'esewa'])
            ->middleware('throttle:60,1')
            ->name('payments.esewa.webhook');
        Route::post('/payments/khalti/webhook', [PaymentWebhookController::class, 'khalti'])
            ->middleware('throttle:60,1')
            ->name('payments.khalti.webhook');

        Route::middleware(['auth', 'not.banned', 'verified'])->group(function () {
            Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
            Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
            Route::get('/orders/{order}/payment-instructions', [OrderController::class, 'paymentInstructions'])
                ->name('orders.payment-instructions');
            Route::post('/orders/{order}/pay', [OrderController::class, 'pay'])->name('orders.pay');
        });
    });

    Route::middleware(['auth', 'not.banned'])->group(function () {
        Route::redirect('/profile', '/account/profile');

        Route::prefix('account')->name('account.')->group(function () {
            Route::redirect('/', '/account/profile')->name('index');

            Route::get('/profile', [AccountProfileController::class, 'edit'])->name('profile.edit');
            Route::patch('/profile', [AccountProfileController::class, 'update'])->name('profile.update');
            Route::patch('/profile/password', [AccountProfileController::class, 'updatePassword'])->name('profile.password');
            Route::delete('/profile', [AccountProfileController::class, 'destroy'])->name('profile.destroy');

            Route::middleware('verified')->group(function () {
                Route::get('/orders', [AccountOrderController::class, 'index'])->name('orders.index');
                Route::get('/orders/{order}', [AccountOrderController::class, 'show'])->name('orders.show');
                Route::post('/orders/{order}/cancel', [AccountOrderController::class, 'cancel'])->name('orders.cancel');

                Route::get('/addresses', [AccountAddressController::class, 'index'])->name('addresses.index');
                Route::post('/addresses', [AccountAddressController::class, 'store'])->name('addresses.store');
                Route::patch('/addresses/{address}', [AccountAddressController::class, 'update'])->name('addresses.update');
                Route::delete('/addresses/{address}', [AccountAddressController::class, 'destroy'])->name('addresses.destroy');
                Route::patch('/addresses/{address}/default', [AccountAddressController::class, 'setDefault'])->name('addresses.default');
            });
        });

    });
});

require __DIR__.'/auth.php';
