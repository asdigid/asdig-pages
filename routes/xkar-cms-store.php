<?php

use App\Http\Controllers\XkarStoreController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\XkarStoreOrdersController as Orders;
use App\Http\Controllers\XkarStoreInsightsController as Insights;

Route::prefix('store')->group(function () {
    Route::get('/', [XkarStoreController::class, 'catalog'])->name('xkar.store.public.catalog');
    Route::get('cart/view', [Orders::class, 'cart'])->name('xkar.store.cart');
    Route::post('cart/{id}', [Orders::class, 'updateCart'])->whereNumber('id')->block(10, 5)->name('xkar.store.cart.update');
    Route::post('checkout', [Orders::class, 'checkout'])->middleware('throttle:10,1')->block(10, 5)->name('xkar.store.checkout');
    Route::get('orders/{reference}', [Orders::class, 'receipt'])->whereUuid('reference')->name('xkar.store.receipt');
    Route::get('{slug}', [XkarStoreController::class, 'product'])->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')->name('xkar.store.public.product');
    Route::post('{slug}/quote', [XkarStoreController::class, 'requestQuote'])
        ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')->middleware('throttle:5,1')->name('xkar.store.public.quote');
});

Route::middleware(['auth', 'cache.headers:private;no_store'])->prefix('admin/modules/store')->group(function () {
    Route::get('customers', [Insights::class, 'customers'])->name('xkar.store.customers');
    Route::get('reports', [Insights::class, 'reports'])->name('xkar.store.reports');
    Route::get('statistics', [Insights::class, 'statistics'])->name('xkar.store.statistics');
    Route::get('inventory', [Orders::class, 'inventory'])->name('xkar.store.inventory');
    Route::post('inventory/{id?}', [Orders::class, 'saveVariant'])->whereNumber('id')->name('xkar.store.inventory.save');
    Route::get('orders', [Orders::class, 'orders'])->name('xkar.store.orders');
    Route::get('orders/{id}', [Orders::class, 'order'])->whereNumber('id')->name('xkar.store.order');
    Route::patch('orders/{id}', [Orders::class, 'updateOrder'])->whereNumber('id')->name('xkar.store.order.update');
    Route::get('shipping', [Orders::class, 'shipping'])->name('xkar.store.shipping');
    Route::post('shipping/{id?}', [Orders::class, 'saveShipping'])->whereNumber('id')->name('xkar.store.shipping.save');
    Route::get('checkout-settings', [Orders::class, 'checkoutSettings'])->name('xkar.store.checkout-settings');
    Route::post('checkout-settings', [Orders::class, 'saveCheckoutSettings'])->name('xkar.store.checkout-settings.save');
    Route::get('products', [XkarStoreController::class, 'manageProducts'])->name('xkar.store.products');
    Route::post('products/{id?}', [XkarStoreController::class, 'saveProduct'])->whereNumber('id')->name('xkar.store.products.save');
    Route::get('categories', [XkarStoreController::class, 'categories'])->name('xkar.store.categories');
    Route::post('categories/{id?}', [XkarStoreController::class, 'saveCategory'])->whereNumber('id')->name('xkar.store.categories.save');
    Route::get('quotes', [XkarStoreController::class, 'quotes'])->name('xkar.store.quotes');
    Route::patch('quotes/{id}', [XkarStoreController::class, 'updateQuote'])->whereNumber('id')->name('xkar.store.quotes.update');
});
