<?php

namespace App\Http\Requests\Api\Internal\V1\Channels;

use App\Enums\Channels\Channel;
use App\Enums\Channels\DeploymentScope;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAgentChannelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Slack: a `scope`, and for `channel` the Slack channel's id. `replace`
     * takes over a place another agent holds instead of refusing.
     *
     * Email and hosted pages: `external_ref` is the address (local part) or
     * the page's link; left out, one is made from the agent's name. A hosted
     * page also takes its settings.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $isSlack = $this->input('channel') === Channel::Slack->value;

        return [
            'channel' => ['required', Rule::in([Channel::Slack->value, Channel::Email->value, Channel::Hosted->value])],
            'scope' => [Rule::requiredIf($isSlack), Rule::enum(DeploymentScope::class)],
            'external_ref' => $isSlack
                ? ['required_if:scope,'.DeploymentScope::Channel->value, 'nullable', 'string', 'max:64', 'regex:/^[A-Z0-9]+$/']
                : ['nullable', 'string', 'max:64'],
            'external_name' => ['nullable', 'string', 'max:255'],
            'replace' => ['sometimes', 'boolean'],
            ...HostedPageSettingsRules::rules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'external_ref.required_if' => 'Pick the channel the agent should answer in.',
            'external_ref.regex' => 'That is not a Slack channel id.',
        ];
    }
}
