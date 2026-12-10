<?php

namespace App\Http\Requests\Api\Internal\V1\Channels;

use Agent1o1\Agents\Enums\Channel;
use App\Services\Channels\ChannelSettings;

/**
 * Validation for a hosted page's settings, shared by adding a page and
 * changing one. `password` sets the password; an empty one removes it.
 */
final class HostedPageSettingsRules
{
    /**
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return [
            'settings' => ['sometimes', 'array'],
            'settings.title' => ['nullable', 'string', 'max:120'],
            'settings.greeting' => ['nullable', 'string', 'max:500'],
            'settings.password' => ['nullable', 'string', 'max:200'],
            'settings.allow_actions' => ['sometimes', 'boolean'],
            'settings.allow_attachments' => ['sometimes', 'boolean'],
            'settings.daily_message_limit' => ['nullable', 'integer', 'min:1', 'max:'.(int) app(ChannelSettings::class)->limit(Channel::Hosted, 'daily_message_limit')],
            'settings.show_branding' => ['sometimes', 'boolean'],
        ];
    }
}
