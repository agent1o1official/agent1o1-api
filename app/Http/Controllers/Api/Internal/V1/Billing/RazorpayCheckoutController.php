<?php

namespace App\Http\Controllers\Api\Internal\V1\Billing;

use App\Actions\Billing\ConfirmRazorpayCheckoutAction;
use App\Enums\Workspaces\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Internal\V1\Billing\ConfirmRazorpayCheckoutRequest;
use App\Http\Resources\Api\Internal\V1\Billing\CreditPackResource;
use App\Http\Resources\Api\Internal\V1\Billing\PlanGrantResource;
use App\Http\Resources\Api\Internal\V1\Billing\SubscriptionResource;
use App\Http\Responses\ApiResponse;
use App\Models\Billing\CreditPack;
use App\Models\Workspaces\Workspace;

class RazorpayCheckoutController extends Controller
{
    /**
     * Called by the frontend with what Razorpay's checkout modal returned on
     * success. Settles the purchase right away (see
     * `ConfirmRazorpayCheckoutAction`) and returns its new state; the
     * webhook remains the backstop for a browser that never gets here.
     */
    public function confirm(ConfirmRazorpayCheckoutRequest $request, Workspace $workspace, ConfirmRazorpayCheckoutAction $confirm)
    {
        $this->requirePermission(Permission::BillingManage);

        $paymentId = (string) $request->validated('razorpay_payment_id');
        $signature = (string) $request->validated('razorpay_signature');
        $subscriptionId = $request->validated('razorpay_subscription_id');

        if ($subscriptionId !== null) {
            $subscription = $confirm->confirmSubscription($workspace, (string) $subscriptionId, $paymentId, $signature);

            return ApiResponse::success(['subscription' => SubscriptionResource::make($subscription->load('plan'))], 'Payment confirmed.');
        }

        $purchase = $confirm->confirmOrder($workspace, (string) $request->validated('razorpay_order_id'), $paymentId, $signature);

        return ApiResponse::success($purchase instanceof CreditPack
            ? ['credit_pack' => CreditPackResource::make($purchase)]
            : ['plan_grant' => PlanGrantResource::make($purchase->load('plan'))], 'Payment confirmed.');
    }
}
