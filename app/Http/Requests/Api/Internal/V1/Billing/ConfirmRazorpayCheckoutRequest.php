<?php

namespace App\Http\Requests\Api\Internal\V1\Billing;

use Illuminate\Foundation\Http\FormRequest;

/**
 * What Razorpay's checkout modal hands the browser on success: the payment,
 * the subscription or order it paid for, and Razorpay's signature over both.
 */
class ConfirmRazorpayCheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'razorpay_payment_id' => ['required', 'string', 'max:64'],
            'razorpay_signature' => ['required', 'string', 'max:256'],
            'razorpay_subscription_id' => ['required_without:razorpay_order_id', 'nullable', 'string', 'max:64'],
            'razorpay_order_id' => ['required_without:razorpay_subscription_id', 'nullable', 'string', 'max:64'],
        ];
    }
}
