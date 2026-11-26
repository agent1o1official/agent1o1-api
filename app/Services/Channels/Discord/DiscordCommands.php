<?php

namespace App\Services\Channels\Discord;

/**
 * The slash commands the platform's Discord app offers, registered with
 * `php artisan channels:discord-commands`.
 */
class DiscordCommands
{
    /**
     * Server channels only (`contexts: [0]`): agents belong to a server.
     *
     * @return list<array<string, mixed>>
     */
    public static function definitions(): array
    {
        $agentOption = ['type' => 3, 'name' => 'agent', 'description' => 'Which agent', 'autocomplete' => true];

        return [
            [
                'name' => 'ask',
                'description' => 'Ask an agent. Use /ask in the thread it opens to carry on.',
                'contexts' => [0],
                'options' => [
                    ['type' => 3, 'name' => 'message', 'description' => 'Your question or request', 'required' => true, 'max_length' => 4000],
                    [...$agentOption, 'description' => 'Ask a specific agent instead of this channel\'s'],
                    ['type' => 11, 'name' => 'file', 'description' => 'An image, PDF or text file for the agent to read'],
                ],
            ],
            [
                'name' => 'agents',
                'description' => 'Which agents answer in this channel',
                'contexts' => [0],
                'options' => [
                    ['type' => 1, 'name' => 'list', 'description' => 'Which agents you can ask here'],
                    ['type' => 1, 'name' => 'use', 'description' => 'Set the agent that answers /ask in this channel', 'options' => [[...$agentOption, 'required' => true]]],
                    ['type' => 1, 'name' => 'clear', 'description' => 'This channel goes back to the default agent'],
                ],
            ],
        ];
    }
}
