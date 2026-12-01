<?php

namespace App\Services\SuperAdmin\System\Checks;

use App\Enums\Billing\PaymentGateway;

/**
 * Razorpay's keys are present and none of its webhook events are failing.
 */
class RazorpayCheck extends PaymentGatewayCheck
{
    protected function gateway(): PaymentGateway
    {
        return PaymentGateway::Razorpay;
    }
}
