<?php

use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\DesignerStorefrontController;
use App\Http\Middleware\EnsureUserCanReviewDesignerApplications;
use App\Http\Middleware\EnsureUserIsDesigner;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');
Route::get('designers/{designerProfile:slug}', [DesignerStorefrontController::class, 'show'])->name('designers.show');

Route::middleware('guest')->group(function (): void {
    Route::get('auth/google/redirect', [GoogleAuthController::class, 'redirect'])->name('auth.google.redirect');
    Route::get('auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
    Route::livewire('designer/application', 'pages::designer.apply')->name('designer.application');
    Route::view('designer/studio', 'designer.studio')
        ->middleware(EnsureUserIsDesigner::class)
        ->name('designer.studio');
    Route::livewire('designer/business-profile', 'pages::designer.business-profile')
        ->middleware(EnsureUserIsDesigner::class)
        ->name('designer.business-profile');

    Route::middleware(EnsureUserCanReviewDesignerApplications::class)
        ->prefix('admin')
        ->name('admin.')
        ->group(function (): void {
            Route::livewire('designer-applications', 'pages::admin.designers.index')
                ->name('designer-applications.index');
            Route::livewire('designer-applications/{designerApplication}', 'pages::admin.designers.show')
                ->name('designer-applications.show');
        });
});

require __DIR__.'/settings.php';
