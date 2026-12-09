<?php

namespace Agent1o1\Toolbox\Integrations\Discord;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Delete Slash Command', 'Removes a slash command from the bot, by its name or id.', ActionEffect::Destructive)]
class DiscordDeleteCommandNode extends AbstractDiscordNode
{
    protected function configFields(): array
    {
        return [
            'command' => Field::required(Field::text('Command', 'Its name (without the slash) or its id.', 'ticket')),
            'guild' => Field::advanced($this->guildField('The server it was added to. Leave empty for a global command.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $application = $this->applicationId($run, $config);
        $guild = $this->id($config, 'guild', 'The server', required: false);
        $base = $guild === null ? "/applications/{$application}/commands" : "/applications/{$application}/guilds/{$guild}/commands";
        $command = ltrim(trim($this->requiredString($config, 'command', 'The command')), '/');

        if (preg_match('/^\d{15,25}$/', $command) !== 1) {
            $found = collect((array) $this->discord($run, $config, 'GET', $base))->first(fn (mixed $item): bool => is_array($item) && strcasecmp((string) ($item['name'] ?? ''), $command) === 0);
            $command = is_array($found) ? (string) $found['id'] : throw new InvalidArgumentException("There is no slash command named \"{$command}\".");
        }

        $this->discord($run, $config, 'DELETE', "{$base}/{$command}");

        return ['deleted' => true, 'command_id' => $command];
    }
}
