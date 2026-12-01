<?php

namespace App\Http\Requests\Api\Internal\V1\Billing;

use App\Enums\Billing\PaymentGateway;
use App\Services\Billing\PackCatalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\In;

class CheckoutCreditPackRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * The gateway the customer picked, or null to use the default.
     */
    public function gateway(): ?PaymentGateway
    {
        return PaymentGateway::tryFrom((string) $this->validated('gateway'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'pack_key' => ['required', 'string', new In(array_keys(app(PackCatalog::class)->sellable()))],
            'gateway' => ['sometimes', 'nullable', new Enum(PaymentGateway::class)],
        ];
    }
}
