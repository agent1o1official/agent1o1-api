<?php

namespace App\Http\Requests\Api\SuperAdmin\V1\Models\Discovery;

use App\Http\Requests\Api\SuperAdmin\V1\ReasonRequest;

/**
 * Marking price changes as looked at.
 */
class AcknowledgePriceChangesRequest extends ReasonRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [...parent::rules(), 'ids' => ['required', 'array', 'min:1', 'max:500'], 'ids.*' => ['uuid']];
    }
}
