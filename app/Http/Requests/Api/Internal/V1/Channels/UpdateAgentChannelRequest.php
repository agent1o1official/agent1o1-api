<?php

namespace App\Http\Requests\Api\Internal\V1\Channels;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAgentChannelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * `external_ref` renames an email address or a page's link; `settings`
     * changes a hosted page.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'enabled' => ['sometimes', 'boolean'],
            'external_ref' => ['sometimes', 'string', 'max:64'],
            ...HostedPageSettingsRules::rules(),
        ];
    }
}
