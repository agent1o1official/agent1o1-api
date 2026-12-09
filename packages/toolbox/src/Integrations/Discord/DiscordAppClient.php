<?php

namespace Agent1o1\Toolbox\Integrations\Discord;

use Agent1o1\Toolbox\Http\Authentication;

/**
 * The Discord API for the agents' own Discord app. It sends the bot token
 * when there is one; an interaction's webhook and the install exchange
 * need none. Bodies go as given, since a command list can be empty.
 */
class DiscordAppClient extends DiscordClient
{
    protected function authentication(): Authentication
    {
        return $this->credentials->token === '' ? Authentication::none() : parent::authentication();
    }

    protected function encodeBody(array $body): array|object
    {
        return $body;
    }
}
