<?php

use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\DesignerStorefrontController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ShopController;
use App\Http\Middleware\EnsureUserCanReviewDesignerApplications;
use App\Http\Middleware\EnsureUserIsDesigner;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');
Route::get('shop', ShopController::class)->name('shop');
Route::get('designers/{designerProfile:slug}', [DesignerStorefrontController::class, 'show'])->name('designers.show');
Route::get('products/{product:slug}', [ProductController::class, 'show'])->name('products.show');

Route::middleware('guest')->group(function (): void {
    Route::get('auth/google/redirect', [GoogleAuthController::class, 'redirect'])->name('auth.google.redirect');
    Route::get('auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
    Route::livewire('cart', 'pages::cart.index')->name('cart.index');
    Route::livewire('designer/application', 'pages::designer.apply')->name('designer.application');
    Route::view('designer/studio', 'designer.studio')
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
