<?php

namespace App\Http\Requests\Api\SuperAdmin\V1\System;

use Agent1o1\Agents\Enums\Channel;
use App\Enums\Channels\ChannelBadge;
use App\Enums\Channels\ChannelStatus;
use App\Http\Requests\Api\SuperAdmin\V1\StepUpRequest;
use App\Services\Channels\ChannelSettings;
use App\Services\SuperAdmin\System\SuperAdminChannelSettingsService;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * A change to an agent channel's switches (`ChannelSettings`). Always needs
 * a written reason. Closing a channel that takes messages (coming soon or
 * disabled) also needs a fresh authenticator code: it silences every agent
 * deployed there, straight away. `notify` says whether to tell the
 * workspaces a status change pauses or brings back: `none`, `in_app`, or
 * `email` (in-app and email).
 */
class UpdateChannelSettingRequest extends StepUpRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'totp_code' => [$this->closesChannel() ? 'required' : 'nullable', 'string'],
            'status' => ['sometimes', Rule::enum(ChannelStatus::class)],
            'notify' => ['sometimes', Rule::in(SuperAdminChannelSettingsService::NOTIFY_OPTIONS)],
            'sort_order' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:999'],
            'badge' => ['sometimes', 'nullable', Rule::enum(ChannelBadge::class)],
            'badge_until' => ['sometimes', 'nullable', 'date'],
            'tagline' => ['sometimes', 'nullable', 'string', 'max:200'],
            'planned' => ['sometimes', 'nullable', 'array', 'max:8'],
            'planned.*' => ['string', 'max:120'],
            'coming_soon_message' => ['sometimes', 'nullable', 'string', 'max:500'],
            'maintenance_message' => ['sometimes', 'nullable', 'string', 'max:500'],
            'disabled_message' => ['sometimes', 'nullable', 'string', 'max:500'],
            'allowed_plan_ids' => ['sometimes', 'nullable', 'array'],
            'allowed_plan_ids.*' => ['string', 'uuid'],
            'limits' => ['sometimes', 'nullable', 'array'],
            'limits.*' => ['nullable', 'integer', 'min:1', 'max:100000000'],
            'available_from' => ['sometimes', 'nullable', 'date', 'after:now'],
            'scheduled_status' => ['sometimes', 'nullable', Rule::in([ChannelStatus::Enabled->value, ChannelStatus::Beta->value])],
            'show_launch_date' => ['sometimes', 'boolean'],
            'launch_changelog_entry_id' => ['sometimes', 'nullable', 'uuid', 'exists:changelog_entries,id'],
            'auto_pause_enabled' => ['sometimes', 'boolean'],
            'auto_pause_failure_rate' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'auto_pause_min_messages' => ['sometimes', 'integer', 'min:1', 'max:100000'],
            'auto_pause_window_minutes' => ['sometimes', 'integer', 'min:5', 'max:1440'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->closesChannel()) {
                    $this->requireFreshAuthenticatorCode($validator);
                }
            },
        ];
    }

    /**
     * The fields to save, with empty limits dropped (back to the config's).
     *
     * @return array<string, mixed>
     */
    public function fields(): array
    {
        $fields = $this->safe()->only([...SuperAdminChannelSettingsService::FIELDS, 'status']);

        if (array_key_exists('limits', $fields) && is_array($fields['limits'])) {
            $fields['limits'] = array_filter($fields['limits'], fn (mixed $value): bool => $value !== null);
        }

        return $fields;
    }

    private function closesChannel(): bool
    {
        $channel = Channel::tryFrom((string) $this->route('channel'));
        $to = ChannelStatus::tryFrom((string) $this->input('status'));

        return $channel !== null && $to !== null
            && ! $to->acceptsMessages()
            && app(ChannelSettings::class)->status($channel)->acceptsMessages();
    }
}
