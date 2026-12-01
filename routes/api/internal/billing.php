<?php

use App\Http\Controllers\Api\Internal\V1\Billing\BillingController;
use App\Http\Controllers\Api\Internal\V1\Billing\BillingPortalController;
use App\Http\Controllers\Api\Internal\V1\Billing\CreditController;
use App\Http\Controllers\Api\Internal\V1\Billing\CreditNotificationController;
use App\Http\Controllers\Api\Internal\V1\Billing\CreditOverageController;
use App\Http\Controllers\Api\Internal\V1\Billing\CreditPackController;
use App\Http\Controllers\Api\Internal\V1\Billing\InvoiceController;
use App\Http\Controllers\Api\Internal\V1\Billing\PlanController;
use App\Http\Controllers\Api\Internal\V1\Billing\RazorpayCheckoutController;
use App\Http\Controllers\Api\Internal\V1\Billing\SubscriptionCancellationController;
use App\Http\Controllers\Api\Internal\V1\Billing\SubscriptionController;
use App\Http\Controllers\Api\Internal\V1\Billing\UsageInsightsController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:api', 'workspace.context'])
    ->prefix('workspaces/{workspace}/billing')
    ->scopeBindings()
    ->as('billing.')
    ->group(function () {
        Route::get('/', [BillingController::class, 'overview'])->name('overview');
        Route::get('plans', [PlanController::class, 'index'])->name('plans.index');
        Route::get('subscription', [SubscriptionController::class, 'show'])->name('subscription.show');
        Route::post('subscription/checkout', [SubscriptionController::class, 'checkout'])->name('subscription.checkout');
        Route::get('subscription/preview', [SubscriptionController::class, 'previewSwap'])->name('subscription.preview');
        Route::get('subscription/cancellation', [SubscriptionCancellationController::class, 'show'])->name('subscription.cancellation.show');
        Route::post('subscription/cancellation/accept-offer', [SubscriptionCancellationController::class, 'accept'])->name('subscription.cancellation.accept');
        Route::post('subscription/cancel', [SubscriptionController::class, 'cancel'])->name('subscription.cancel');
        Route::post('subscription/resume', [SubscriptionController::class, 'resume'])->name('subscription.resume');

        Route::get('credit-packs', [CreditPackController::class, 'index'])->name('credit-packs.index');
        Route::get('credit-packs/purchased', [CreditPackController::class, 'purchased'])->name('credit-packs.purchased');
        Route::post('credit-packs/checkout', [CreditPackController::class, 'checkout'])->name('credit-packs.checkout');

        Route::get('credits', [CreditController::class, 'index'])->name('credits.index');
        Route::get('usage-insights', UsageInsightsController::class)->name('usage-insights');

        Route::get('overage', [CreditOverageController::class, 'show'])->name('overage.show');
        Route::put('overage', [CreditOverageController::class, 'update'])->name('overage.update');

        Route::get('credit-notifications', [CreditNotificationController::class, 'show'])->name('credit-notifications.show');
        Route::put('credit-notifications', [CreditNotificationController::class, 'update'])->name('credit-notifications.update');

        // `upcoming` is declared before `{invoiceId}` so the literal isn't
        // swallowed as an invoice id.
        Route::get('invoices', [InvoiceController::class, 'index'])->name('invoices.index');
        Route::get('invoices/upcoming', [InvoiceController::class, 'upcoming'])->name('invoices.upcoming');
        Route::get('invoices/{invoiceId}', [InvoiceController::class, 'show'])->name('invoices.show');

        Route::post('portal', [BillingPortalController::class, 'store'])->name('portal.store');

        // Razorpay's checkout modal reports success to the browser, which
        // hands it here so the purchase is settled without waiting for the
        // webhook.
        Route::post('razorpay/confirm', [RazorpayCheckoutController::class, 'confirm'])->name('razorpay.confirm');
    });
