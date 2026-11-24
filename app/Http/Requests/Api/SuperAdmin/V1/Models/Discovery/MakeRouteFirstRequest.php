<?php

namespace App\Http\Requests\Api\SuperAdmin\V1\Models\Discovery;

use App\Http\Requests\Api\SuperAdmin\V1\ReasonRequest;
use Illuminate\Validation\Rule;

/**
 * Putting one route of a catalog entry first, from the compare view.
 */
class MakeRouteFirstRequest extends ReasonRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [...parent::rules(), 'route_id' => ['required', 'uuid', Rule::exists('model_routes', 'id')]];
    }
}
