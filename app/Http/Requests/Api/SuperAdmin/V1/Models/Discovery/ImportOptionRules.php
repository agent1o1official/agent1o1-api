<?php

namespace App\Http\Requests\Api\SuperAdmin\V1\Models\Discovery;

use App\Enums\SuperAdmin\SuperAdminAbility;
use App\Models\SuperAdmin\SuperAdmin;
use App\Services\SuperAdmin\Models\Discovery\ProviderModelImporter;
use Illuminate\Validation\Rule;

/**
 * The options of an import (and of its preview): how each model goes in.
 * Importing prices writes to the price book, so asking for it needs the
 * `models.prices` ability.
 */
trait ImportOptionRules
{
    public function authorize(): bool
    {
        if (! $this->boolean('options.import_prices')) {
            return true;
        }

        $admin = $this->user('super-admin');

        return $admin instanceof SuperAdmin && $admin->hasAbility(SuperAdminAbility::ModelsPrices);
    }

    /**
     * @return array<string, mixed>
     */
    protected function optionRules(): array
    {
        $slug = 'regex:/^[a-z0-9]+(?:[.-][a-z0-9]+)*$/';

        return [
            'options' => ['sometimes', 'array'],
            'options.mode' => ['sometimes', Rule::in(ProviderModelImporter::MODES)],
            'options.attach_to' => ['required_if:options.mode,attach', 'nullable', 'uuid', Rule::exists('model_catalog', 'id')],
            'options.enable_routes' => ['sometimes', 'boolean'],
            'options.route_priority' => ['sometimes', 'nullable', 'integer', 'between:0,1000'],
            'options.import_prices' => ['sometimes', 'boolean'],
            'options.min_plan_id' => ['sometimes', 'nullable', 'uuid', Rule::exists('plans', 'id')],
            'options.include_non_chat' => ['sometimes', 'boolean'],
            'options.slug_prefix' => ['sometimes', 'nullable', 'string', 'max:20', 'regex:/^[a-z0-9]+(?:[.-][a-z0-9]+)*-?$/'],
            'options.slugs' => ['sometimes', 'array', 'max:1000'],
            'options.slugs.*' => ['string', 'max:72', $slug],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function options(): array
    {
        return (array) $this->validated('options', []);
    }
}
