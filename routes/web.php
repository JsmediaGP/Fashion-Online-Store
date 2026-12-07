<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AccountNotificationController;
use App\Http\Controllers\AccountOrderController;
use App\Http\Controllers\AdminOrderCancellationController;
use App\Http\Controllers\AdminRefundController;
use App\Http\Controllers\AdminReportController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\CouponPreviewController;
use App\Http\Controllers\CustomerCustomQuoteController;
use App\Http\Controllers\CustomerDeliveryConfirmationController;
use App\Http\Controllers\CustomerDeliveryQuoteController;
use App\Http\Controllers\CustomerFittingAppointmentController;
use App\Http\Controllers\CustomerMissingDeliveryController;
use App\Http\Controllers\CustomerOrderCancellationController;
use App\Http\Controllers\CustomProductionImageController;
use App\Http\Controllers\CustomRequestAttachmentController;
use App\Http\Controllers\CustomRequestController;
use App\Http\Controllers\CustomRequestMessageController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeliveryAddressController;
use App\Http\Controllers\DesignerCustomQuoteController;
use App\Http\Controllers\DesignerCustomRequestController;
use App\Http\Controllers\DesignerDeliveryConfirmationController;
use App\Http\Controllers\DesignerDeliveryProofController;
use App\Http\Controllers\DesignerDeliveryQuoteController;
use App\Http\Controllers\DesignerEarningsController;
use App\Http\Controllers\DesignerFittingAppointmentController;
use App\Http\Controllers\DesignerOrderController;
use App\Http\Controllers\DesignerOrderDispatchController;
use App\Http\Controllers\DesignerOrderStatusController;
use App\Http\Controllers\DesignerPayoutAccountController;
use App\Http\Controllers\DesignerProductionUpdateController;
use App\Http\Controllers\DesignerReviewController;
use App\Http\Controllers\DesignerStatementExportController;
use App\Http\Controllers\DesignerStorefrontController;
use App\Http\Controllers\DesignerStudioController;
use App\Http\Controllers\FulfilmentProofController;
use App\Http\Controllers\LegalAcceptanceController;
use App\Http\Controllers\MeasurementProfileController;
use App\Http\Controllers\OrderIssueActionController;
use App\Http\Controllers\OrderIssueAttachmentController;
use App\Http\Controllers\OrderIssueController;
use App\Http\Controllers\OrderPaymentVerificationController;
use App\Http\Controllers\PaymentInitiationController;
use App\Http\Controllers\PaystackCallbackController;
use App\Http\Controllers\PaystackWebhookController;
use App\Http\Controllers\PolicyPageController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductReviewController;
use App\Http\Controllers\RobotsController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\WishlistController;
use App\Http\Middleware\EnsureUserCanReviewDesignerApplications;
use App\Http\Middleware\EnsureUserIsDesigner;
use Illuminate\Support\Facades\Route;

Route::get('/', ShopController::class)->name('home');
Route::get('sitemap.xml', SitemapController::class)->name('sitemap');
Route::get('robots.txt', RobotsController::class)->name('robots');
Route::get('shop', ShopController::class)->name('shop');
Route::get('designers/{designerProfile:slug}', [DesignerStorefrontController::class, 'show'])->name('designers.show');
Route::get('products/{product:slug}', [ProductController::class, 'show'])->name('products.show');
foreach (['terms', 'privacy', 'returns', 'help', 'designers' => 'designer-agreement'] as $page => $path) {
    $page = is_int($page) ? $path : $page;
    Route::get($path, PolicyPageController::class)->name("policies.{$page}");
}

Route::get('contact', [ContactController::class, 'create'])->name('contact.create');
Route::post('contact', [ContactController::class, 'store'])->middleware('throttle:contact')->name('contact.store');

Route::get('payments/paystack/callback', PaystackCallbackController::class)
    ->middleware('throttle:actions')
    ->name('payments.paystack.callback');
Route::post('payments/paystack/webhook', PaystackWebhookController::class)
    ->name('payments.paystack.webhook');

Route::middleware(['guest', 'throttle:actions'])->group(function (): void {
    Route::get('auth/google/redirect', [GoogleAuthController::class, 'redirect'])->name('auth.google.redirect');
    Route::get('auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('agreements', [LegalAcceptanceController::class, 'show'])->name('legal.accept');
    Route::post('agreements', [LegalAcceptanceController::class, 'store'])->middleware('throttle:actions')->name('legal.accept.store');
    Route::get('account', AccountController::class)->name('account.overview');
    Route::get('account/orders', [AccountOrderController::class, 'index'])->name('account.orders.index');
    Route::get('account/orders/{order}', [AccountOrderController::class, 'show'])->name('account.orders.show');
    Route::post('account/orders/{order}/designer-orders/{designerOrder}/cancellation-requests', CustomerOrderCancellationController::class)
        ->middleware('throttle:sensitive')
        ->name('account.orders.cancellation-requests.store');
    Route::resource('account/measurements', MeasurementProfileController::class)
        ->only(['index', 'store', 'update', 'destroy'])
        ->parameters(['measurements' => 'measurementProfile'])
        ->names('account.measurements');
    Route::get('account/wishlist', WishlistController::class)->name('account.wishlist');
    Route::post('checkout/coupon', CouponPreviewController::class)->middleware('throttle:actions')->name('checkout.coupon');
    Route::resource('account/addresses', DeliveryAddressController::class)
        ->only(['index', 'store', 'update', 'destroy'])
        ->parameters(['addresses' => 'deliveryAddress'])
        ->names('account.addresses')
        ->middlewareFor(['store', 'update', 'destroy'], 'throttle:actions');
    Route::get('account/custom-requests', [CustomRequestController::class, 'index'])->name('account.custom-requests.index');
    Route::get('account/custom-requests/create/{designerProfile:slug}', [CustomRequestController::class, 'create'])->name('account.custom-requests.create');
    Route::post('account/custom-requests', [CustomRequestController::class, 'store'])->middleware('throttle:sensitive')->name('account.custom-requests.store');
    Route::get('account/custom-requests/{customRequest}', [CustomRequestController::class, 'show'])->name('account.custom-requests.show');
    Route::post('account/custom-requests/{customRequest}/quotes/{customQuote}/accept', [CustomerCustomQuoteController::class, 'accept'])->middleware('throttle:actions')->name('account.custom-requests.quotes.accept');
    Route::post('account/custom-requests/{customRequest}/quotes/{customQuote}/decline', [CustomerCustomQuoteController::class, 'decline'])->middleware('throttle:actions')->name('account.custom-requests.quotes.decline');
    Route::patch('account/custom-requests/{customRequest}/fittings/{fittingAppointment}', [CustomerFittingAppointmentController::class, 'update'])->middleware('throttle:actions')->name('account.custom-requests.fittings.update');
    Route::post('custom-requests/{customRequest}/messages', CustomRequestMessageController::class)->middleware('throttle:actions')->name('custom-requests.messages.store');
    Route::get('custom-request-attachments/{attachment}', CustomRequestAttachmentController::class)->name('custom-request-attachments.show');
    Route::get('custom-production-updates/{productionUpdate}/image', CustomProductionImageController::class)->name('custom-production-updates.image');
    Route::get('issues', [OrderIssueController::class, 'index'])->name('issues.index');
    Route::get('issues/{issue}', [OrderIssueController::class, 'show'])->name('issues.show');
    Route::get('issue-attachments/{attachment}', OrderIssueAttachmentController::class)->name('issue-attachments.show');
    Route::get('account/deliveries/{designerOrder}/report', [OrderIssueController::class, 'create'])->name('account.issues.create');
    Route::post('account/deliveries/{designerOrder}/report', [OrderIssueController::class, 'store'])
        ->middleware('throttle:sensitive')
        ->name('account.issues.store');
    Route::controller(OrderIssueActionController::class)
        ->prefix('issues/{issue}')
        ->name('issues.')
        ->middleware('throttle:actions')
        ->group(function (): void {
            Route::post('messages', 'message')->name('messages.store');
            Route::post('respond', 'respond')->name('respond');
            Route::post('accept-fee', 'acceptFee')->name('accept-fee');
            Route::post('return', 'sendReturn')->name('return');
            Route::post('receive', 'receiveReturn')->name('receive');
            Route::post('altered', 'sendAltered')->name('altered');
            Route::post('confirm-alteration', 'confirmAlteration')->name('confirm-alteration');
            Route::post('withdraw', 'withdraw')->name('withdraw');
            Route::post('decide', 'decide')->name('decide');
            Route::post('refund', 'recordRefund')->name('refund');
        });
    Route::get('account/notifications', [AccountNotificationController::class, 'index'])
        ->name('account.notifications.index');
    Route::post('account/notifications/read', [AccountNotificationController::class, 'markAllRead'])
        ->name('account.notifications.read');
    Route::post('account/notifications/{notification}/open', [AccountNotificationController::class, 'open'])
        ->name('account.notifications.open');
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::livewire('cart', 'pages::cart.index')->name('cart.index');
    Route::get('checkout', [CheckoutController::class, 'index'])->name('checkout.index');
    Route::post('checkout', [CheckoutController::class, 'store'])->middleware('throttle:sensitive')->name('checkout.store');
    Route::post('account/orders/{order}/payment', PaymentInitiationController::class)
        ->middleware('throttle:sensitive')
        ->name('account.orders.payment.store');
    Route::post('account/orders/{order}/payment/verify', OrderPaymentVerificationController::class)
        ->middleware('throttle:sensitive')
        ->name('account.orders.payment.verify');
    Route::post('account/orders/{order}/delivery-quotes/{deliveryQuote}/accept', CustomerDeliveryQuoteController::class)
        ->middleware('throttle:actions')
        ->name('account.orders.delivery-quotes.accept');
    Route::post('account/orders/{order}/designer-orders/{designerOrder}/confirm-delivery', CustomerDeliveryConfirmationController::class)
        ->middleware('throttle:sensitive')
        ->name('account.orders.delivery-confirmation.store');
    Route::post('account/orders/{order}/designer-orders/{designerOrder}/not-received', CustomerMissingDeliveryController::class)
        ->middleware('throttle:sensitive')
        ->name('account.orders.not-received.store');
    Route::post('account/orders/{order}/designer-orders/{designerOrder}/review', DesignerReviewController::class)
        ->middleware('throttle:sensitive')
        ->name('account.orders.reviews.store');
    Route::post('account/orders/{order}/items/{item}/review', ProductReviewController::class)
        ->middleware('throttle:sensitive')
        ->whereNumber('item')
        ->name('account.orders.product-reviews.store');
    Route::get('fulfilments/{fulfilment}/proof', FulfilmentProofController::class)
        ->whereNumber('fulfilment')
        ->middleware('throttle:actions')
        ->name('fulfilments.proof');
    Route::livewire('designer/application', 'pages::designer.apply')->name('designer.application');
    Route::get('designer/studio', DesignerStudioController::class)
        ->middleware(EnsureUserIsDesigner::class)
        ->name('designer.studio');
    Route::livewire('designer/business-profile', 'pages::designer.business-profile')
        ->middleware(EnsureUserIsDesigner::class)
        ->name('designer.business-profile');
    Route::livewire('designer/availability', 'pages::designer.availability')
        ->middleware(EnsureUserIsDesigner::class)
        ->name('designer.availability');
    Route::livewire('designer/products', 'pages::designer.products.index')
        ->middleware(EnsureUserIsDesigner::class)
        ->name('designer.products.index');
    Route::livewire('designer/products/create', 'pages::designer.products.form')
        ->middleware(EnsureUserIsDesigner::class)
        ->name('designer.products.create');
    Route::livewire('designer/products/{product}/edit', 'pages::designer.products.form')
        ->middleware(EnsureUserIsDesigner::class)
        ->name('designer.products.edit');
    Route::middleware(EnsureUserIsDesigner::class)->group(function (): void {
        Route::get('designer/earnings', DesignerEarningsController::class)->name('designer.earnings');
        Route::get('designer/earnings/statement.csv', DesignerStatementExportController::class)->middleware('throttle:actions')->name('designer.earnings.export');
        Route::get('designer/payout-account', [DesignerPayoutAccountController::class, 'edit'])->name('designer.payout-account');
        Route::get('designer/payout-account/account-name', [DesignerPayoutAccountController::class, 'resolve'])
            ->middleware('throttle:actions')
            ->name('designer.payout-account.resolve');
        Route::put('designer/payout-account', [DesignerPayoutAccountController::class, 'update'])
            ->middleware('throttle:sensitive')
            ->name('designer.payout-account.update');
    });
    Route::get('designer/orders', [DesignerOrderController::class, 'index'])
        ->middleware(EnsureUserIsDesigner::class)
        ->name('designer.orders.index');
    Route::get('designer/orders/{designerOrder}', [DesignerOrderController::class, 'show'])
        ->middleware(EnsureUserIsDesigner::class)
        ->name('designer.orders.show');
    Route::patch('designer/orders/{designerOrder}/status', DesignerOrderStatusController::class)
        ->middleware([EnsureUserIsDesigner::class, 'throttle:actions'])
        ->name('designer.orders.status.update');
    Route::post('designer/orders/{designerOrder}/dispatch', DesignerOrderDispatchController::class)
        ->middleware([EnsureUserIsDesigner::class, 'throttle:sensitive'])
        ->name('designer.orders.dispatch.store');
    Route::post('designer/orders/{designerOrder}/confirm-delivery', DesignerDeliveryConfirmationController::class)
        ->middleware([EnsureUserIsDesigner::class, 'throttle:sensitive'])
        ->name('designer.orders.delivery-confirmation.store');
    Route::post('designer/orders/{designerOrder}/delivery-proof', DesignerDeliveryProofController::class)
        ->middleware([EnsureUserIsDesigner::class, 'throttle:sensitive'])
        ->name('designer.orders.delivery-proof.store');
    Route::patch('designer/orders/{designerOrder}/delivery-quote', DesignerDeliveryQuoteController::class)
        ->middleware([EnsureUserIsDesigner::class, 'throttle:actions'])
        ->name('designer.orders.delivery-quote.update');
    Route::get('designer/custom-requests', [DesignerCustomRequestController::class, 'index'])
        ->middleware(EnsureUserIsDesigner::class)
        ->name('designer.custom-requests.index');
    Route::get('designer/custom-requests/{customRequest}', [DesignerCustomRequestController::class, 'show'])
        ->middleware(EnsureUserIsDesigner::class)
        ->name('designer.custom-requests.show');
    Route::patch('designer/custom-requests/{customRequest}', [DesignerCustomRequestController::class, 'update'])
        ->middleware([EnsureUserIsDesigner::class, 'throttle:actions'])
        ->name('designer.custom-requests.update');
    Route::post('designer/custom-requests/{customRequest}/quotes', DesignerCustomQuoteController::class)
        ->middleware([EnsureUserIsDesigner::class, 'throttle:actions'])
        ->name('designer.custom-requests.quotes.store');
    Route::post('designer/custom-requests/{customRequest}/production-updates', DesignerProductionUpdateController::class)
        ->middleware([EnsureUserIsDesigner::class, 'throttle:actions'])
        ->name('designer.custom-requests.production-updates.store');
    Route::post('designer/custom-requests/{customRequest}/fittings', DesignerFittingAppointmentController::class)
        ->middleware([EnsureUserIsDesigner::class, 'throttle:actions'])
        ->name('designer.custom-requests.fittings.store');

    Route::middleware(EnsureUserCanReviewDesignerApplications::class)
        ->prefix('admin')
        ->name('admin.')
        ->group(function (): void {
            Route::livewire('designer-applications', 'pages::admin.designers.index')
                ->name('designer-applications.index');
            Route::livewire('designer-applications/{designerApplication}', 'pages::admin.designers.show')
                ->name('designer-applications.show');
            Route::livewire('users', 'pages::admin.users.index')
                ->middleware('can:manage-users')
                ->name('users.index');
            Route::livewire('orders', 'pages::admin.orders.index')
                ->name('orders.index');
            Route::livewire('orders/{order:order_number}', 'pages::admin.orders.show')
                ->name('orders.show');
            Route::livewire('custom-orders', 'pages::admin.custom-orders.index')
                ->name('custom-orders.index');
            Route::livewire('custom-orders/{customRequest:reference}', 'pages::admin.custom-orders.show')
                ->name('custom-orders.show');
            Route::livewire('payments', 'pages::admin.payments.index')
                ->middleware('can:view-payments')
                ->name('payments.index');
            Route::livewire('payouts', 'pages::admin.payouts.index')
                ->middleware('can:manage-payouts')
                ->name('payouts.index');
            Route::livewire('products', 'pages::admin.products.index')
                ->name('products.index');
            Route::livewire('support-messages', 'pages::admin.support-messages.index')
                ->name('support-messages.index');
            Route::livewire('coupons', 'pages::admin.coupons.index')
                ->middleware('can:view-payments')
                ->name('coupons.index');
            Route::get('reports', [AdminReportController::class, 'index'])
                ->middleware('can:view-payments')
                ->name('reports.index');
            Route::get('reports/{report}.csv', [AdminReportController::class, 'export'])
                ->middleware(['can:view-payments', 'throttle:actions'])
                ->whereIn('report', ['orders', 'payments', 'refunds', 'payouts'])
                ->name('reports.export');
            Route::livewire('audit-log', 'pages::admin.audit-log.index')
                ->middleware('can:view-audit-log')
                ->name('audit-log.index');
            Route::livewire('categories', 'pages::admin.catalog.categories')
                ->name('categories.index');
            Route::get('cancellation-requests', [AdminOrderCancellationController::class, 'index'])
                ->name('cancellation-requests.index');
            Route::middleware(['can:record-refunds', 'throttle:actions'])->group(function (): void {
                Route::post('cancellation-requests/{cancellationRequest}/refund', [AdminRefundController::class, 'cancellation'])->name('cancellation-requests.refund');
                Route::post('issues/{issue}/refund', [AdminRefundController::class, 'issue'])->name('issues.refund');
                Route::post('refunds/{refund}/check', [AdminRefundController::class, 'check'])->name('refunds.check');
            });
            Route::patch('cancellation-requests/{cancellationRequest}', [AdminOrderCancellationController::class, 'update'])
                ->middleware('throttle:actions')
                ->name('cancellation-requests.update');
        });
});

require __DIR__.'/settings.php';
