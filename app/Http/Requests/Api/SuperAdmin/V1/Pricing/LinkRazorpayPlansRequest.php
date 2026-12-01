<?php

namespace App\Http\Requests\Api\SuperAdmin\V1\Pricing;

use App\Http\Requests\Api\SuperAdmin\V1\StepUpRequest;

/**
 * Razorpay Plan ids for a plan's recurring intervals; null unlinks one.
 */
class LinkRazorpayPlansRequest extends StepUpRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'plans' => ['required', 'array:monthly,quarterly,yearly', 'min:1'],
            'plans.*' => ['nullable', 'string', 'regex:/^plan_[A-Za-z0-9]+$/'],
        ];
    }
}
