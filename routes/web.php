<?php

use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\PreorderPeriodController as AdminPreorderPeriodController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Public\PreorderPeriodController as PublicPreorderPeriodController;
use App\Models\PreorderPeriod;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

Route::get('/', function () {
    $periods = Schema::hasTable('preorder_periods')
        ? PreorderPeriod::query()->where('is_published', true)->latest()->get()
        : collect();

    return view('welcome', compact('periods'));
})->name('home');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [AdminAuthController::class, 'showLoginForm'])->name('login');
        Route::post('/login', [AdminAuthController::class, 'login']);
    });

<<<<<<< HEAD
    Route::middleware(['auth', 'admin', 'cache.headers:no_store;no_cache;must_revalidate;private'])->group(function () {
=======
    Route::middleware(['auth', 'admin'])->group(function () {
>>>>>>> 297422705371bda51c8492070b2259212dfb05ff
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');

        Route::resource('periods', AdminPreorderPeriodController::class)->except(['show']);
        Route::resource('products', AdminProductController::class);
        Route::put('/orders/{order}/customer', [AdminOrderController::class, 'updateCustomer'])->name('orders.customer.update');
        Route::get('/orders/{order}/gmail', [AdminOrderController::class, 'gmail'])->name('orders.gmail');
        Route::get('/orders/history', [AdminOrderController::class, 'history'])->name('orders.history');
        Route::get('/orders/export', [AdminOrderController::class, 'export'])->name('orders.export');
        Route::get('/production-summary', [AdminOrderController::class, 'productionSummary'])->name('production-summary');
        Route::get('/production-summary/export', [AdminOrderController::class, 'exportProductionSummary'])->name('production-summary.export');
        Route::resource('orders', AdminOrderController::class)->only(['index', 'show', 'update']);
    });

    Route::get('/orders/{order}/payment-proof', [AdminOrderController::class, 'paymentProof'])
<<<<<<< HEAD
        ->middleware(['admin', 'cache.headers:no_store;no_cache;must_revalidate;private'])
=======
        ->middleware('admin')
>>>>>>> 297422705371bda51c8492070b2259212dfb05ff
        ->name('orders.payment-proof');
});

Route::prefix('po')->name('public.po.')->group(function () {
    Route::get('/status', [PublicPreorderPeriodController::class, 'lookup'])->middleware('throttle:10,1')->name('status');
    Route::post('/status', [PublicPreorderPeriodController::class, 'lookup'])->middleware('throttle:10,1')->name('status.search');
    Route::get('/{slug}/cart', [PublicPreorderPeriodController::class, 'cart'])->name('cart.show');
    Route::post('/{slug}/cart', [PublicPreorderPeriodController::class, 'addToCart'])->name('cart');
    Route::delete('/{slug}/cart', [PublicPreorderPeriodController::class, 'removeFromCart'])->name('cart.remove');
    Route::get('/{slug}/checkout', [PublicPreorderPeriodController::class, 'checkout'])->name('checkout');
    Route::post('/{slug}/checkout', [PublicPreorderPeriodController::class, 'storeCheckout'])->name('checkout.store');
    Route::get('/{slug}/payment/{order:payment_token}', [PublicPreorderPeriodController::class, 'payment'])->name('payment');
    Route::post('/{slug}/payment/{order:payment_token}/proof', [PublicPreorderPeriodController::class, 'storePaymentProof'])->name('payment.proof');
    Route::post('/{slug}/payment/{order:payment_token}/cancel', [PublicPreorderPeriodController::class, 'cancelOrder'])->name('payment.cancel');
    Route::get('/{slug}', [PublicPreorderPeriodController::class, 'show'])->name('home');
});
