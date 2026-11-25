<?php

namespace App\Contracts\Channels;

/**
 * A Slack app installed in a Slack workspace: the platform's shared app
 * (`AssistantSlackInstall`) or an agent's own (`SlackAppConnection`). The
 * Slack code works with either.
 */
interface SlackWorkspace extends ChannelConnection
{
    public function slackBotToken(): string;

    public function slackBotUserId(): ?string;

    public function slackTeamId(): string;

    /**
     * The secret Slack signs this app's requests with.
     */
    public function slackSigningSecret(): string;
}
