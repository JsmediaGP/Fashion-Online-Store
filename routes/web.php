<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AccountOrderController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DesignerOrderController;
use App\Http\Controllers\DesignerOrderStatusController;
use App\Http\Controllers\DesignerStorefrontController;
use App\Http\Controllers\DesignerStudioController;
use App\Http\Controllers\OrderPaymentVerificationController;
use App\Http\Controllers\PaymentInitiationController;
use App\Http\Controllers\PaystackCallbackController;
use App\Http\Controllers\PaystackWebhookController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ShopController;
use App\Http\Middleware\EnsureUserCanReviewDesignerApplications;
use App\Http\Middleware\EnsureUserIsDesigner;
use Illuminate\Support\Facades\Route;

Route::get('/', ShopController::class)->name('home');
Route::get('shop', ShopController::class)->name('shop');
Route::get('designers/{designerProfile:slug}', [DesignerStorefrontController::class, 'show'])->name('designers.show');
Route::get('products/{product:slug}', [ProductController::class, 'show'])->name('products.show');
Route::get('payments/paystack/callback', PaystackCallbackController::class)
    ->middleware('throttle:30,1')
    ->name('payments.paystack.callback');
Route::post('payments/paystack/webhook', PaystackWebhookController::class)
    ->name('payments.paystack.webhook');

Route::middleware('guest')->group(function (): void {
    Route::get('auth/google/redirect', [GoogleAuthController::class, 'redirect'])->name('auth.google.redirect');
    Route::get('auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('account', AccountController::class)->name('account.overview');
    Route::get('account/orders', [AccountOrderController::class, 'index'])->name('account.orders.index');
    Route::get('account/orders/{order}', [AccountOrderController::class, 'show'])->name('account.orders.show');
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::livewire('cart', 'pages::cart.index')->name('cart.index');
    Route::get('checkout', [CheckoutController::class, 'index'])->name('checkout.index');
    Route::post('checkout', [CheckoutController::class, 'store'])->name('checkout.store');
    Route::post('account/orders/{order}/payment', PaymentInitiationController::class)
        ->middleware('throttle:10,1')
        ->name('account.orders.payment.store');
    Route::post('account/orders/{order}/payment/verify', OrderPaymentVerificationController::class)
        ->middleware('throttle:10,1')
        ->name('account.orders.payment.verify');
    Route::livewire('designer/application', 'pages::designer.apply')->name('designer.application');
    Route::get('designer/studio', DesignerStudioController::class)
        ->middleware(EnsureUserIsDesigner::class)
        ->name('designer.studio');
    Route::livewire('designer/business-profile', 'pages::designer.business-profile')
        ->middleware(EnsureUserIsDesigner::class)
        ->name('designer.business-profile');
    Route::livewire('designer/products', 'pages::designer.products.index')
        ->middleware(EnsureUserIsDesigner::class)
        ->name('designer.products.index');
    Route::livewire('designer/products/create', 'pages::designer.products.form')
        ->middleware(EnsureUserIsDesigner::class)
        ->name('designer.products.create');
    Route::livewire('designer/products/{product}/edit', 'pages::designer.products.form')
        ->middleware(EnsureUserIsDesigner::class)
        ->name('designer.products.edit');
    Route::get('designer/orders', [DesignerOrderController::class, 'index'])
        ->middleware(EnsureUserIsDesigner::class)
        ->name('designer.orders.index');
    Route::get('designer/orders/{designerOrder}', [DesignerOrderController::class, 'show'])
        ->middleware(EnsureUserIsDesigner::class)
        ->name('designer.orders.show');
    Route::patch('designer/orders/{designerOrder}/status', DesignerOrderStatusController::class)
        ->middleware(EnsureUserIsDesigner::class)
        ->name('designer.orders.status.update');

    Route::middleware(EnsureUserCanReviewDesignerApplications::class)
        ->prefix('admin')
        ->name('admin.')
        ->group(function (): void {
            Route::livewire('designer-applications', 'pages::admin.designers.index')
                ->name('designer-applications.index');
            Route::livewire('designer-applications/{designerApplication}', 'pages::admin.designers.show')
                ->name('designer-applications.show');
            Route::livewire('categories', 'pages::admin.catalog.categories')
                ->name('categories.index');
        });
});

require __DIR__.'/settings.php';
