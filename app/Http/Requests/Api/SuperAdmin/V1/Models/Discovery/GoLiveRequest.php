<?php

namespace App\Http\Requests\Api\SuperAdmin\V1\Models\Discovery;

use App\Http\Requests\Api\SuperAdmin\V1\ReasonRequest;
use App\Models\Ai\ProviderModel;
use App\Services\SuperAdmin\Models\Discovery\ProviderModelGoLive;
use Closure;

/**
 * Taking a few staged models live in one step: import, route on, model on.
 */
class GoLiveRequest extends ReasonRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'ids' => ['required', 'array', 'min:1', 'max:'.ProviderModelGoLive::MAX_MODELS, function (string $attribute, mixed $value, Closure $fail): void {
                $ids = array_values(array_unique(array_filter((array) $value, 'is_string')));

                if (count($ids) !== count((array) $value) || ProviderModel::query()->whereKey($ids)->count() !== count($ids)) {
                    $fail('Every id must be a staged provider model, listed once.');
                }
            }],
            'ids.*' => ['uuid'],
        ];
    }
}
