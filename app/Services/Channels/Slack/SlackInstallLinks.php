<?php

namespace App\Services\Channels\Slack;

use App\Models\User;
use App\Models\Workspaces\Workspace;
use Illuminate\Support\Facades\Crypt;

/**
 * "Add to Slack" links for the platform's Slack app. The `state` is
 * encrypted and expires, so the OAuth callback can trust which workspace,
 * person and return path it names.
 */
class SlackInstallLinks
{
    public const int LINK_MINUTES = 15;

    public function configured(): bool
    {
        return filled(config('assistant.channels.slack.client_id'))
            && filled(config('assistant.channels.slack.client_secret'))
            && filled(config('assistant.channels.slack.signing_secret'));
    }

    /**
     * @param  string|null  $returnTo  a path in the app to come back to
     */
    public function url(Workspace $workspace, User $user, ?string $returnTo = null): string
    {
        $state = Crypt::encrypt(array_filter([
            'workspace_id' => $workspace->id,
            'user_id' => $user->id,
            'expires' => now()->addMinutes(self::LINK_MINUTES)->getTimestamp(),
            'return_to' => $returnTo,
        ], fn (mixed $value): bool => $value !== null));

        return 'https://slack.com/oauth/v2/authorize?'.http_build_query([
            'client_id' => config('assistant.channels.slack.client_id'),
            'scope' => config('assistant.channels.slack.scopes'),
            'redirect_uri' => route('hooks.assistant.slack.oauth'),
            'state' => $state,
        ]);
    }
}
