<?php

namespace App\Http\Requests\Api\Internal\V1\Channels;

use Agent1o1\Agents\Enums\Channel;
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
     * Slack, Teams, Discord: a `scope`, and for `channel` the channel's id.
     * `replace` takes over a place another agent holds instead of refusing.
     * Teams and Discord also take `connection_id`: which of the workspace's
     * linked organisations or servers the place is in (the first, left out).
     *
     * Email and hosted pages: `external_ref` is the address (local part) or
     * the page's link; left out, one is made from the agent's name. A hosted
     * page also takes its settings.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $channel = $this->input('channel');
        $isChat = in_array($channel, [Channel::Slack->value, Channel::Teams->value, Channel::Discord->value], true);

        return [
            'channel' => ['required', Rule::in([Channel::Slack->value, Channel::Email->value, Channel::Hosted->value, Channel::Teams->value, Channel::Discord->value])],
            'scope' => [Rule::requiredIf($isChat), Rule::enum(DeploymentScope::class)],
            'external_ref' => match ($channel) {
                Channel::Slack->value => ['required_if:scope,'.DeploymentScope::Channel->value, 'nullable', 'string', 'max:64', 'regex:/^[A-Z0-9]+$/'],
                Channel::Discord->value => ['required_if:scope,'.DeploymentScope::Channel->value, 'nullable', 'string', 'max:32', 'regex:/^[0-9]+$/'],
                Channel::Teams->value => ['required_if:scope,'.DeploymentScope::Channel->value, 'nullable', 'string', 'max:255'],
                default => ['nullable', 'string', 'max:64'],
            },
            'external_name' => ['nullable', 'string', 'max:255'],
            'connection_id' => ['nullable', 'uuid'],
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
            'external_ref.regex' => 'That is not a channel id.',
        ];
    }
}
